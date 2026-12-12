<?php

declare(strict_types=1);

namespace App\Domain\Installation\Services;

use App\Models\InstallationState;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InstallationStateService
{
    public function lockPath(): string
    {
        return (string) config('installer.lock_path', storage_path('app/private/installed.lock'));
    }

    public function isInstalled(): bool
    {
        if (File::exists($this->lockPath())) {
            return true;
        }

        try {
            if (! Schema::hasTable('installation_states')) {
                return false;
            }

            return InstallationState::query()
                ->where('status', 'installed')
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public function currentRecord(): ?InstallationState
    {
        try {
            if (! Schema::hasTable('installation_states')) {
                return null;
            }

            return InstallationState::query()->latest('id')->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $steps
     */
    public function recordProgress(array $steps): void
    {
        if (! Schema::hasTable('installation_states')) {
            return;
        }

        $record = InstallationState::query()->first();
        $merged = array_merge($record !== null ? ($record->completed_steps ?? []) : [], $steps);

        if ($record === null) {
            InstallationState::query()->create([
                'status' => 'in_progress',
                'completed_steps' => $merged,
            ]);
        } else {
            $record->update([
                'status' => $record->status === 'installed' ? 'installed' : 'in_progress',
                'completed_steps' => $merged,
            ]);
        }
    }

    public function markInstalled(?string $ownerEmail, ?string $appUrl): void
    {
        $completedAt = now()->utc();

        if (Schema::hasTable('installation_states')) {
            $record = InstallationState::query()->first();
            $steps = array_merge($record !== null ? ($record->completed_steps ?? []) : [], [
                'installed_at' => $completedAt->toIso8601String(),
            ]);

            if ($record === null) {
                InstallationState::query()->create([
                    'status' => 'installed',
                    'completed_steps' => $steps,
                    'installed_at' => $completedAt,
                    'installed_by_email' => $ownerEmail,
                    'app_url' => $appUrl,
                    'version' => '1.0',
                ]);
            } else {
                $record->update([
                    'status' => 'installed',
                    'completed_steps' => $steps,
                    'installed_at' => $completedAt,
                    'installed_by_email' => $ownerEmail,
                    'app_url' => $appUrl,
                    'version' => '1.0',
                ]);
            }
        }

        $lockPath = $this->lockPath();
        $dir = dirname($lockPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $payload = json_encode([
            'status' => 'installed',
            'installed_at' => $completedAt->toIso8601String(),
            'installed_by_email' => $ownerEmail,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        file_put_contents($lockPath, $payload, LOCK_EX);
        @chmod($lockPath, 0444);
    }
}
