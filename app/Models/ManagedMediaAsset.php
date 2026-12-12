<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $slot
 * @property string $disk
 * @property string $file_path
 * @property string|null $webp_path
 * @property string|null $avif_path
 * @property string $mime_type
 * @property int|null $width
 * @property int|null $height
 * @property int $file_size
 * @property string $sha256
 * @property string $alt_text
 * @property string|null $source_credit
 * @property string|null $license_name
 * @property string|null $license_url
 * @property int|null $updated_by_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $updatedBy
 */
class ManagedMediaAsset extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
