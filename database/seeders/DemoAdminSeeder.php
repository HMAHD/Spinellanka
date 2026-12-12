<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Identity\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Local-only demonstration administrator (`admin@gmail.com` / `admin`).
 * Strictly forbidden outside local/testing environments when APP_DEMO_MODE=true.
 */
class DemoAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || ! app()->environment(['local', 'testing']) || ! config('installer.demo_mode')) {
            throw new RuntimeException('DemoAdminSeeder is permitted only in explicitly enabled local/demo environments.');
        }

        $this->call(RoleAndPermissionSeeder::class);

        $user = User::query()->updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Demo Operations Admin',
                'password' => Hash::make('admin'),
                'is_active' => true,
                'must_change_password' => true,
                'is_demo_account' => true,
                'token_version' => 1,
            ]
        );

        $user->syncRoles([Role::OwnerAdmin->value]);

        app(AuditService::class)->record(
            action: 'user.demo_seeded',
            actor: null,
            summary: 'Seeded local/demo administrator account requiring immediate first-login password replacement',
            metadata: ['email' => $user->email, 'is_demo_account' => true],
            auditable: $user,
            actorType: 'system'
        );
    }
}
