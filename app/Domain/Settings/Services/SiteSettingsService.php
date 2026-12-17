<?php

declare(strict_types=1);

namespace App\Domain\Settings\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Settings\SiteSettingsRegistry;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class SiteSettingsService
{
    public const string CACHE_KEY = 'site_settings.runtime_map';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    public function get(string $key, mixed $default = null): ?string
    {
        $def = SiteSettingsRegistry::getDefinition($key);
        $dbMap = $this->loadRuntimeMap();

        if (array_key_exists($key, $dbMap) && $dbMap[$key]['value'] !== null && $dbMap[$key]['value'] !== '') {
            return $dbMap[$key]['value'];
        }

        $fallbackConfig = $def['config_fallback'];
        if ($fallbackConfig !== null) {
            $configVal = config($fallbackConfig);
            if (is_bool($configVal)) {
                return $configVal ? '1' : '0';
            }
            if ($configVal !== null && trim((string) $configVal) !== '') {
                return trim((string) $configVal);
            }
        }

        if ($default !== null) {
            return (string) $default;
        }

        $registryDefault = $def['default'];
        if (is_bool($registryDefault)) {
            return $registryDefault ? '1' : '0';
        }

        return $registryDefault !== null ? (string) $registryDefault : null;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $val = $this->get($key);
        if ($val === null || $val === '') {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOL);
    }

    public function getInt(string $key, int $default = 0): int
    {
        $val = $this->get($key);
        if ($val === null || $val === '' || ! is_numeric($val)) {
            return $default;
        }

        return (int) $val;
    }

    /**
     * Non-secret descriptor safe for UI, Livewire state, exports, and logs.
     *
     * @return array{
     *     key: string,
     *     group: string,
     *     label: string,
     *     is_secret: bool,
     *     configured: bool,
     *     source: 'database'|'env'|'default'|'unset',
     *     masked: string,
     *     value_for_plain: ?string,
     *     updated_at: ?string,
     * }
     */
    public function describeSetting(string $key): array
    {
        $def = SiteSettingsRegistry::getDefinition($key);
        $dbMap = $this->loadRuntimeMap();

        $dbRow = $dbMap[$key] ?? null;
        if ($dbRow !== null && $dbRow['value'] !== null && $dbRow['value'] !== '') {
            $masked = $this->maskValue($key, $def['is_secret'], $def['show_last4'], $dbRow['last4'], $dbRow['value']);

            return [
                'key' => $key,
                'group' => $def['group'],
                'label' => $def['label'],
                'is_secret' => $def['is_secret'],
                'configured' => true,
                'source' => 'database',
                'masked' => $masked,
                'value_for_plain' => $def['is_secret'] ? null : $dbRow['value'],
                'updated_at' => $dbRow['updated_at'],
            ];
        }

        $fallbackConfig = $def['config_fallback'];
        $configVal = $fallbackConfig !== null ? config($fallbackConfig) : null;
        $hasEnvVal = is_bool($configVal) || ($configVal !== null && trim((string) $configVal) !== '');

        if ($hasEnvVal) {
            $strVal = is_bool($configVal) ? ($configVal ? '1' : '0') : trim((string) $configVal);
            $last4 = ($def['show_last4'] && strlen($strVal) >= 4) ? substr($strVal, -4) : null;

            return [
                'key' => $key,
                'group' => $def['group'],
                'label' => $def['label'],
                'is_secret' => $def['is_secret'],
                'configured' => true,
                'source' => 'env',
                'masked' => $this->maskValue($key, $def['is_secret'], $def['show_last4'], $last4, $strVal),
                'value_for_plain' => $def['is_secret'] ? null : $strVal,
                'updated_at' => null,
            ];
        }

        $registryDefault = $def['default'];
        $hasDefault = is_bool($registryDefault) || ($registryDefault !== null && $registryDefault !== '');

        return [
            'key' => $key,
            'group' => $def['group'],
            'label' => $def['label'],
            'is_secret' => $def['is_secret'],
            'configured' => false,
            'source' => $hasDefault ? 'default' : 'unset',
            'masked' => $def['is_secret'] ? 'Not configured' : ((string) ($registryDefault ?? 'Not set')),
            'value_for_plain' => $def['is_secret'] ? null : ($hasDefault ? (is_bool($registryDefault) ? ($registryDefault ? '1' : '0') : (string) $registryDefault) : null),
            'updated_at' => null,
        ];
    }

    /**
     * Save one allowlisted settings group transactionally and invalidate runtime cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function saveGroup(string $group, array $values, ?User $actor = null, string $auditAction = 'settings.updated'): void
    {
        if (! Schema::hasTable('site_settings')) {
            throw new InvalidArgumentException('Site settings table has not been migrated yet.');
        }

        DB::transaction(function () use ($group, $values, $actor, $auditAction): void {
            $changedKeys = [];

            foreach ($values as $key => $rawValue) {
                if (! SiteSettingsRegistry::isAllowed((string) $key)) {
                    throw new InvalidArgumentException("Setting key '{$key}' is not allowlisted.");
                }

                $def = SiteSettingsRegistry::getDefinition((string) $key);
                if ($def['group'] !== $group) {
                    throw new InvalidArgumentException("Setting key '{$key}' does not belong to group '{$group}'.");
                }

                $normalized = SiteSettingsRegistry::validateValue((string) $key, $rawValue);

                if ($normalized === null) {
                    SiteSetting::query()->where('key', $key)->delete();
                    $changedKeys[] = $key.' (cleared)';

                    continue;
                }

                if ($key === 'map_tiles.url' && (($values['map_tiles.provider'] ?? $this->get('map_tiles.provider')) === 'custom')) {
                    SiteSettingsRegistry::validatePublicHttpsUrl($normalized, allowTilePlaceholders: true);
                }

                $payload = [
                    'group' => $group,
                    'is_secret' => $def['is_secret'],
                    'updated_by_user_id' => $actor?->id,
                ];

                if ($def['is_secret']) {
                    $payload['value_plain'] = null;
                    $payload['value_encrypted'] = Crypt::encryptString($normalized);
                    $payload['value_last4'] = ($def['show_last4'] && strlen($normalized) >= 4)
                        ? substr($normalized, -4)
                        : null;
                    $changedKeys[] = $key.' (rotated secret)';
                } else {
                    $payload['value_plain'] = $normalized;
                    $payload['value_encrypted'] = null;
                    $payload['value_last4'] = null;
                    $changedKeys[] = $key;
                }

                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    $payload
                );
            }

            $this->auditService->record(
                action: $auditAction,
                actor: $actor,
                summary: "Updated allowlisted settings group '{$group}'",
                metadata: [
                    'group' => $group,
                    'changed_keys' => $changedKeys,
                ],
                actorType: $actor instanceof User ? 'staff' : 'system'
            );
        });

        $this->invalidateCache();
    }

    public function clearKey(string $key, ?User $actor = null): void
    {
        $def = SiteSettingsRegistry::getDefinition($key);

        if (! Schema::hasTable('site_settings')) {
            return;
        }

        SiteSetting::query()->where('key', $key)->delete();

        $this->auditService->record(
            action: 'settings.cleared',
            actor: $actor,
            summary: "Cleared override for setting '{$key}' (reverted to environment fallback)",
            metadata: [
                'group' => $def['group'],
                'key' => $key,
            ],
            actorType: $actor instanceof User ? 'staff' : 'system'
        );

        $this->invalidateCache();
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, array{value: ?string, is_secret: bool, last4: ?string, updated_at: ?string}>
     */
    protected function loadRuntimeMap(): array
    {
        if (! $this->settingsTableAvailable()) {
            return [];
        }

        try {
            /** @var array<string, array{value: ?string, is_secret: bool, last4: ?string, updated_at: ?string}> $map */
            $map = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $rows = SiteSetting::query()->get();
                $result = [];

                foreach ($rows as $row) {
                    if (! SiteSettingsRegistry::isAllowed($row->key)) {
                        continue;
                    }

                    $decrypted = null;
                    if ($row->is_secret && filled($row->value_encrypted)) {
                        try {
                            $decrypted = Crypt::decryptString((string) $row->value_encrypted);
                        } catch (Throwable) {
                            $decrypted = null;
                        }
                    }

                    $result[$row->key] = [
                        'value' => $row->is_secret ? $decrypted : $row->value_plain,
                        'is_secret' => (bool) $row->is_secret,
                        'last4' => $row->value_last4,
                        'updated_at' => $row->updated_at->toIso8601String(),
                    ];
                }

                return $result;
            });

            return $map;
        } catch (Throwable) {
            return [];
        }
    }

    protected function settingsTableAvailable(): bool
    {
        try {
            return Schema::hasTable('site_settings');
        } catch (Throwable) {
            return false;
        }
    }

    protected function maskValue(string $key, bool $isSecret, bool $showLast4, ?string $last4, string $plainValue): string
    {
        if (! $isSecret) {
            if ($key === 'payments.enabled') {
                return filter_var($plainValue, FILTER_VALIDATE_BOOL) ? 'Enabled' : 'Disabled';
            }
            if ($key === 'payments.payhere_sandbox') {
                return filter_var($plainValue, FILTER_VALIDATE_BOOL) ? 'Sandbox' : 'Live';
            }

            return $plainValue;
        }

        if ($showLast4 && filled($last4)) {
            return '••••'.$last4;
        }

        return 'Configured';
    }
}
