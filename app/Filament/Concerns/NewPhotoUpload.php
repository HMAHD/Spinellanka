<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Forms\Components\FileUpload;

/** Upload-only fields never accept previously stored paths from the browser. */
final class NewPhotoUpload extends FileUpload
{
    public function getOriginalFilePaths(): array
    {
        return [];
    }
}
