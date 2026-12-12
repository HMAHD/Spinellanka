<?php

declare(strict_types=1);

namespace App\Domain\Media\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Media\BrandMediaRegistry;
use App\Models\ManagedMediaAsset;
use App\Models\User;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Imagick;
use InvalidArgumentException;
use Throwable;

class BrandMediaService
{
    public const string CACHE_KEY = 'brand_media.resolved_map';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * @return array{
     *     slot: string,
     *     label: string,
     *     category: string,
     *     url: ?string,
     *     webp_srcset: ?string,
     *     avif_srcset: ?string,
     *     mime_type: ?string,
     *     width: int,
     *     height: int,
     *     alt: string,
     *     exists: bool,
     *     is_custom: bool,
     *     source_credit: ?string,
     *     license_name: ?string,
     *     license_url: ?string,
     * }
     */
    public function resolve(string $slot): array
    {
        $all = $this->resolveAll();

        if (! isset($all[$slot])) {
            BrandMediaRegistry::getSlot($slot);
        }

        return $all[$slot];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function resolveAll(): array
    {
        $customAssets = $this->loadCustomAssetsMap();
        $resolved = [];

        foreach (BrandMediaRegistry::slots() as $slot => $def) {
            $custom = $customAssets[$slot] ?? null;

            if ($custom !== null && $this->diskFileExists($custom['disk'], $custom['file_path'])) {
                $url = Storage::disk($custom['disk'])->url($custom['file_path']);
                $webpUrl = ($custom['webp_path'] && $this->diskFileExists($custom['disk'], $custom['webp_path']))
                    ? Storage::disk($custom['disk'])->url($custom['webp_path'])
                    : null;
                $avifUrl = ($custom['avif_path'] && $this->diskFileExists($custom['disk'], $custom['avif_path']))
                    ? Storage::disk($custom['disk'])->url($custom['avif_path'])
                    : null;

                $resolved[$slot] = [
                    'slot' => $slot,
                    'label' => $def['label'],
                    'category' => $def['category'],
                    'url' => $url,
                    'webp_srcset' => $webpUrl ? "{$webpUrl} ".($custom['width'] ?: $def['default_width']).'w' : null,
                    'avif_srcset' => $avifUrl ? "{$avifUrl} ".($custom['width'] ?: $def['default_width']).'w' : null,
                    'mime_type' => $custom['mime_type'],
                    'width' => $custom['width'] ?: $def['default_width'],
                    'height' => $custom['height'] ?: $def['default_height'],
                    'alt' => $custom['alt_text'] ?: $def['default_alt'],
                    'exists' => true,
                    'is_custom' => true,
                    'source_credit' => $custom['source_credit'],
                    'license_name' => $custom['license_name'],
                    'license_url' => $custom['license_url'],
                ];

                continue;
            }

            $fallbackRel = ltrim($def['fallback_path'], '/');
            $fallbackExists = file_exists(public_path($fallbackRel));
            $responsiveBase = $def['responsive_base'];

            $webpParts = [];
            $avifParts = [];
            if ($responsiveBase !== null) {
                foreach ([640, 1200] as $w) {
                    $wPath = "images/responsive/{$responsiveBase}-{$w}.webp";
                    $aPath = "images/responsive/{$responsiveBase}-{$w}.avif";
                    if (file_exists(public_path($wPath))) {
                        $webpParts[] = asset($wPath)." {$w}w";
                    }
                    if (file_exists(public_path($aPath))) {
                        $avifParts[] = asset($aPath)." {$w}w";
                    }
                }
            }

            $resolved[$slot] = [
                'slot' => $slot,
                'label' => $def['label'],
                'category' => $def['category'],
                'url' => $fallbackExists ? asset($fallbackRel) : null,
                'webp_srcset' => $webpParts !== [] ? implode(', ', $webpParts) : null,
                'avif_srcset' => $avifParts !== [] ? implode(', ', $avifParts) : null,
                'mime_type' => str_ends_with($fallbackRel, '.svg') ? 'image/svg+xml' : (str_ends_with($fallbackRel, '.png') ? 'image/png' : 'image/webp'),
                'width' => $def['default_width'],
                'height' => $def['default_height'],
                'alt' => $def['default_alt'],
                'exists' => $fallbackExists,
                'is_custom' => false,
                'source_credit' => $def['default_credit'],
                'license_name' => $def['default_license_name'],
                'license_url' => $def['default_license_url'],
            ];
        }

        return $resolved;
    }

    /**
     * Validate, sanitize, convert to WebP/AVIF derivatives when supported, and save a managed brand/site image.
     *
     * @param  array{alt_text?: ?string, source_credit?: ?string, license_name?: ?string, license_url?: ?string}  $metadata
     */
    public function replaceSlot(string $slot, UploadedFile|string $fileOrPath, array $metadata, ?User $actor = null): ManagedMediaAsset
    {
        $def = BrandMediaRegistry::getSlot($slot);
        $altText = trim((string) ($metadata['alt_text'] ?? $def['default_alt']));
        if ($altText === '') {
            throw new InvalidArgumentException('Accessible alt text is required.');
        }

        [$rawContents, $mimeType] = $this->readAndValidateUpload($fileOrPath, $def);

        $dirSlug = str_replace(['.', '_'], '-', $slot);
        $baseDir = "brand-media/{$dirSlug}";
        $webpPath = null;
        $avifPath = null;
        $width = $def['default_width'];
        $height = $def['default_height'];

        if ($mimeType === 'image/svg+xml') {
            $sanitized = $this->sanitizeSvg($rawContents);
            $hash = hash('sha256', $sanitized);
            $filePath = "{$baseDir}/{$hash}.svg";
            Storage::disk('public')->put($filePath, $sanitized);
            $fileSize = strlen($sanitized);
        } else {
            $info = @getimagesizefromstring($rawContents);
            if ($info === false) {
                throw new InvalidArgumentException('Uploaded file is not a valid raster image.');
            }
            [$width, $height] = [(int) $info[0], (int) $info[1]];

            $minDim = $slot === 'brand.favicon' ? 16 : 64;
            if ($width < $minDim || $height < $minDim || $width > 6000 || $height > 6000) {
                throw new InvalidArgumentException("Image dimensions ({$width}x{$height}) must be between {$minDim}x{$minDim} and 6000x6000.");
            }

            [$cleanBytes, $ext, $webpBytes, $avifBytes] = $this->processRaster($rawContents, $mimeType);
            $hash = hash('sha256', $cleanBytes);
            $filePath = "{$baseDir}/{$hash}.{$ext}";
            Storage::disk('public')->put($filePath, $cleanBytes);
            $fileSize = strlen($cleanBytes);

            if ($webpBytes !== null) {
                $webpPath = "{$baseDir}/{$hash}.webp";
                Storage::disk('public')->put($webpPath, $webpBytes);
            }

            if ($avifBytes !== null) {
                $avifPath = "{$baseDir}/{$hash}.avif";
                Storage::disk('public')->put($avifPath, $avifBytes);
            }
        }

        $previous = ManagedMediaAsset::query()->where('slot', $slot)->first();
        if ($previous !== null) {
            $this->deleteAssetFiles($previous);
        }

        $asset = ManagedMediaAsset::query()->updateOrCreate(
            ['slot' => $slot],
            [
                'disk' => 'public',
                'file_path' => $filePath,
                'webp_path' => $webpPath,
                'avif_path' => $avifPath,
                'mime_type' => $mimeType,
                'width' => $width,
                'height' => $height,
                'file_size' => $fileSize,
                'sha256' => $hash,
                'alt_text' => mb_substr($altText, 0, 255),
                'source_credit' => filled($metadata['source_credit'] ?? null) ? trim((string) $metadata['source_credit']) : null,
                'license_name' => filled($metadata['license_name'] ?? null) ? trim((string) $metadata['license_name']) : null,
                'license_url' => filled($metadata['license_url'] ?? null) ? trim((string) $metadata['license_url']) : null,
                'updated_by_user_id' => $actor?->id,
            ]
        );

        $this->invalidateCache();

        $this->auditService->record(
            action: 'media.brand_updated',
            actor: $actor,
            summary: "Replaced managed media slot '{$slot}'",
            metadata: [
                'slot' => $slot,
                'mime_type' => $mimeType,
                'sha256' => $hash,
                'has_webp' => $webpPath !== null,
                'has_avif' => $avifPath !== null,
            ],
            auditable: $asset
        );

        return $asset;
    }

    public function restoreDefault(string $slot, ?User $actor = null): void
    {
        BrandMediaRegistry::getSlot($slot);

        $existing = ManagedMediaAsset::query()->where('slot', $slot)->first();
        if ($existing === null) {
            $this->invalidateCache();

            return;
        }

        $this->deleteAssetFiles($existing);
        $assetId = $existing->id;
        $existing->delete();

        $this->invalidateCache();

        $this->auditService->record(
            action: 'media.brand_restored',
            actor: $actor,
            summary: "Restored managed media slot '{$slot}' to default approved asset",
            metadata: [
                'slot' => $slot,
                'deleted_asset_id' => $assetId,
            ],
            actorType: $actor instanceof User ? 'staff' : 'system'
        );
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, array{disk: string, file_path: string, webp_path: ?string, avif_path: ?string, mime_type: string, width: ?int, height: ?int, alt_text: string, source_credit: ?string, license_name: ?string, license_url: ?string}>
     */
    protected function loadCustomAssetsMap(): array
    {
        try {
            if (! Schema::hasTable('managed_media_assets')) {
                return [];
            }

            /** @var array<string, array{disk: string, file_path: string, webp_path: ?string, avif_path: ?string, mime_type: string, width: ?int, height: ?int, alt_text: string, source_credit: ?string, license_name: ?string, license_url: ?string}> $map */
            $map = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $rows = ManagedMediaAsset::query()->get();
                $result = [];

                foreach ($rows as $row) {
                    $result[$row->slot] = [
                        'disk' => $row->disk ?: 'public',
                        'file_path' => $row->file_path,
                        'webp_path' => $row->webp_path,
                        'avif_path' => $row->avif_path,
                        'mime_type' => $row->mime_type,
                        'width' => $row->width,
                        'height' => $row->height,
                        'alt_text' => $row->alt_text,
                        'source_credit' => $row->source_credit,
                        'license_name' => $row->license_name,
                        'license_url' => $row->license_url,
                    ];
                }

                return $result;
            });

            return $map;
        } catch (Throwable) {
            return [];
        }
    }

    protected function diskFileExists(string $disk, string $path): bool
    {
        try {
            return Storage::disk($disk)->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    protected function deleteAssetFiles(ManagedMediaAsset $asset): void
    {
        $disk = Storage::disk($asset->disk ?: 'public');
        foreach ([$asset->file_path, $asset->webp_path, $asset->avif_path] as $path) {
            if (is_string($path) && $path !== '' && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $def
     * @return array{0: string, 1: string}
     */
    protected function readAndValidateUpload(UploadedFile|string $fileOrPath, array $def): array
    {
        if (is_string($fileOrPath)) {
            $disk = Storage::disk('public');
            if (! $disk->exists($fileOrPath)) {
                throw new InvalidArgumentException('Uploaded media file could not be found.');
            }
            $contents = (string) $disk->get($fileOrPath);
            $size = strlen($contents);
            $mime = (string) ($disk->mimeType($fileOrPath) ?: '');
            // Clean up Filament temporary uploaded file once consumed
            $disk->delete($fileOrPath);
        } else {
            $contents = (string) file_get_contents((string) $fileOrPath->getRealPath());
            $size = (int) $fileOrPath->getSize();
            $mime = (string) ($fileOrPath->getMimeType() ?: $fileOrPath->getClientMimeType());
        }

        if ($mime === 'image/svg' || (str_starts_with(ltrim($contents), '<svg') && $mime === 'text/plain')) {
            $mime = 'image/svg+xml';
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (($def['allow_svg'] ?? false) === true) {
            $allowed[] = 'image/svg+xml';
        }

        if (! in_array($mime, $allowed, true)) {
            throw new InvalidArgumentException("Unsupported or disallowed media MIME type '{$mime}'.");
        }

        $maxBytes = ((int) ($def['max_kb'] ?? 5120)) * 1024;
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException('Media file exceeds allowed size limit.');
        }

        return [$contents, $mime];
    }

    /**
     * Strictly validate SVG XML structure and reject active scripts, event handlers, or external URLs.
     */
    protected function sanitizeSvg(string $rawSvg): string
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)|<\?xml-stylesheet/i', $rawSvg)) {
            throw new InvalidArgumentException('SVG DOCTYPE/ENTITY declarations are prohibited.');
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $loaded = $dom->loadXML($rawSvg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded || ! $dom->documentElement instanceof DOMElement || strtolower($dom->documentElement->localName) !== 'svg') {
            throw new InvalidArgumentException('Uploaded SVG is malformed or missing an <svg> root.');
        }

        $forbiddenTags = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'link', 'meta', 'base', 'animate', 'set', 'animatemotion'];

        $elements = $dom->getElementsByTagName('*');
        foreach ($elements as $el) {
            $tag = strtolower($el->localName ?: $el->nodeName);
            if (in_array($tag, $forbiddenTags, true)) {
                throw new InvalidArgumentException("SVG contains disallowed element <{$tag}>.");
            }

            if ($el->hasAttributes()) {
                foreach ($el->attributes as $attr) {
                    $attrName = strtolower($attr->nodeName);
                    $attrValue = trim($attr->nodeValue ?? '');

                    if (str_starts_with($attrName, 'on')) {
                        throw new InvalidArgumentException("SVG contains disallowed event handler attribute '{$attrName}'.");
                    }

                    if (preg_match('/javascript:|vbscript:|data:text\/html|data:image\/svg/i', $attrValue)) {
                        throw new InvalidArgumentException('SVG contains unsafe script or data URI.');
                    }

                    if (in_array($attrName, ['href', 'xlink:href', 'src'], true) && preg_match('/^(https?:)?\/\//i', $attrValue)) {
                        throw new InvalidArgumentException('SVG external resource links are prohibited.');
                    }

                    if ($attrName === 'style' && preg_match('/url\s*\(\s*["\']?\s*(https?:|javascript:|data:)/i', $attrValue)) {
                        throw new InvalidArgumentException('SVG inline style external/script URLs are prohibited.');
                    }
                }
            }
        }

        return (string) $dom->saveXML($dom->documentElement);
    }

    /**
     * Re-encode raster image cleanly (stripping EXIF) and create WebP + AVIF derivatives when supported.
     *
     * @return array{0: string, 1: string, 2: ?string, 3: ?string}
     */
    protected function processRaster(string $rawContents, string $mimeType): array
    {
        $ext = match ($mimeType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $cleanBytes = $rawContents;
        $webpBytes = null;
        $avifBytes = null;

        if (function_exists('imagecreatefromstring')) {
            $gd = @imagecreatefromstring($rawContents);
            if ($gd !== false) {
                imagealphablending($gd, true);
                imagesavealpha($gd, true);

                ob_start();
                if ($ext === 'png') {
                    imagepng($gd);
                } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                    imagewebp($gd, null, 86);
                } else {
                    imagejpeg($gd, null, 88);
                }
                $captured = ob_get_clean();
                if ($captured !== false && strlen($captured) > 0) {
                    $cleanBytes = $captured;
                }

                if ($ext !== 'webp' && function_exists('imagewebp')) {
                    ob_start();
                    imagewebp($gd, null, 84);
                    $wCap = ob_get_clean();
                    if ($wCap !== false && strlen($wCap) > 0) {
                        $webpBytes = $wCap;
                    }
                } elseif ($ext === 'webp') {
                    $webpBytes = $cleanBytes;
                }

                if (function_exists('imageavif')) {
                    ob_start();
                    imageavif($gd, null, 65);
                    $aCap = ob_get_clean();
                    if ($aCap !== false && strlen($aCap) > 0) {
                        $avifBytes = $aCap;
                    }
                }

                imagedestroy($gd);
            }
        }

        if ($avifBytes === null && class_exists(Imagick::class)) {
            try {
                if (in_array('AVIF', Imagick::queryFormats('AVIF'), true)) {
                    $im = new Imagick;
                    $im->readImageBlob($cleanBytes);
                    $im->stripImage();
                    $im->setImageFormat('avif');
                    $im->setImageCompressionQuality(65);
                    $blob = $im->getImageBlob();
                    $im->clear();
                    if ($blob !== '') {
                        $avifBytes = $blob;
                    }
                }
            } catch (Throwable) {
                $avifBytes = null;
            }
        }

        return [$cleanBytes, $ext, $webpBytes, $avifBytes];
    }
}
