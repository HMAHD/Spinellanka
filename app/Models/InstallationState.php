<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $status
 * @property array<string, mixed>|null $completed_steps
 * @property Carbon|null $installed_at
 * @property string|null $installed_by_email
 * @property string|null $app_url
 * @property string|null $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class InstallationState extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'completed_steps' => 'array',
            'installed_at' => 'datetime',
        ];
    }
}
