<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Forms\Components\FileUpload;

final class PhotoField
{
    public static function make(string $name, string $label): FileUpload
    {
        return NewPhotoUpload::make($name)->label($label)
            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)->preventFilePathTampering()
            ->helperText('JPEG, PNG or WebP up to 5 MB per photo.');
    }
}
