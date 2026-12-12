<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Domain\Audit\Services\AuditService;
use App\Filament\Pages\Dashboard;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ForcePasswordChange extends Page
{
    protected string $view = 'filament.pages.auth.force-password-change';

    protected static ?string $slug = 'auth/replace-password';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Replace Temporary Password';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function isMultiFactorAuthenticationRequired(Panel $panel): bool
    {
        return false;
    }

    public function mount(): void
    {
        $user = auth()->user();
        if ($user instanceof User && ! $user->must_change_password) {
            $this->redirect(Dashboard::getUrl());

            return;
        }

        $this->getSchema('form')?->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Password Replacement Required')
                    ->description('For security, temporary or demo credentials must be replaced with a strong 12+ character password before entering Operations.')
                    ->schema([
                        TextInput::make('current_password')
                            ->label('Current Password')
                            ->password()
                            ->currentPassword()
                            ->required()
                            ->autocomplete('current-password'),
                        TextInput::make('password')
                            ->label('New Strong Password')
                            ->password()
                            ->required()
                            ->different('current_password')
                            ->rule(
                                Password::min(12)
                                    ->mixedCase()
                                    ->letters()
                                    ->numbers()
                                    ->symbols()
                            )
                            ->autocomplete('new-password')
                            ->helperText('Minimum 12 characters containing uppercase, lowercase, numbers, and symbols.'),
                        TextInput::make('password_confirmation')
                            ->label('Confirm New Password')
                            ->password()
                            ->same('password')
                            ->required()
                            ->autocomplete('new-password'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(AuditService $auditService): void
    {
        $state = $this->getSchema('form')?->getState() ?? [];
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $user->password = Hash::make((string) $state['password']);
        $user->must_change_password = false;
        $user->token_version++;
        $user->save();

        Auth::guard('web')->login($user);

        if (request()->hasSession()) {
            request()->session()->put('token_version', (int) $user->token_version);
            request()->session()->put('password_hash_'.Auth::getDefaultDriver(), $user->getAuthPassword());
            request()->session()->regenerate();
        }

        $auditService->record(
            action: 'auth.password_replaced',
            actor: $user,
            summary: "Staff account {$user->email} replaced its initial/demo password",
            metadata: [
                'is_demo_account' => (bool) $user->is_demo_account,
            ],
            auditable: $user
        );

        Notification::make()
            ->title('Password updated')
            ->body('Your new password is active.')
            ->success()
            ->send();

        $this->redirect(Dashboard::getUrl());
    }
}
