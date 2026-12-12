<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Installation\Services\InstallationService;
use App\Domain\Installation\Services\InstallationStateService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

class InstallerController extends Controller
{
    public function __construct(
        protected InstallationService $installer,
        protected InstallationStateService $stateService,
    ) {}

    public function index(Request $request): Response
    {
        if (! (bool) $request->session()->get('installer.unlocked', false)) {
            return response()->view('install.unlock');
        }

        $checks = $this->installer->runPreflightChecks();
        $hasBlockingFailure = collect($checks)->contains(
            static fn (array $c): bool => $c['blocking'] && ! $c['ok']
        );

        $stateRecord = $this->stateService->currentRecord();
        $progress = $stateRecord !== null ? ($stateRecord->completed_steps ?? []) : [];
        $migrationsDone = ! empty($progress['migrations_completed_at']);
        $ownerEmail = is_string($progress['owner_email'] ?? null) ? $progress['owner_email'] : null;

        $step = (string) $request->query('step', '');
        if (! in_array($step, ['preflight', 'migrations', 'owner', 'configure'], true)) {
            if (! $migrationsDone) {
                $step = 'preflight';
            } elseif (! $ownerEmail) {
                $step = 'owner';
            } else {
                $step = 'configure';
            }
        }

        $canRunDbQueries = false;
        try {
            $canRunDbQueries = Schema::hasTable('users');
        } catch (Throwable) {
            $canRunDbQueries = false;
        }

        $ownerCount = 0;
        if ($canRunDbQueries) {
            try {
                $ownerCount = User::role('owner_admin')->where('is_active', true)->count();
            } catch (Throwable) {
                $ownerCount = 0;
            }
        }

        return response()->view('install.wizard', [
            'step' => $step,
            'checks' => $checks,
            'hasBlockingFailure' => $hasBlockingFailure,
            'migrationsDone' => $migrationsDone,
            'ownerEmail' => $ownerEmail,
            'ownerCount' => $ownerCount,
            'isProduction' => app()->isProduction(),
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $configuredToken = trim((string) config('installer.token', ''));
        if ($configuredToken === '' || ! hash_equals($configuredToken, (string) $validated['token'])) {
            return redirect()
                ->route('install.index')
                ->withErrors(['token' => 'Invalid deployment installation token. Verify APP_INSTALL_TOKEN in server environment configuration.']);
        }

        $request->session()->regenerate();
        $request->session()->put('installer.unlocked', true);

        return redirect()->route('install.index');
    }

    public function runMigrations(): RedirectResponse
    {
        try {
            $this->installer->runMigrationsLocked();
        } catch (Throwable $e) {
            return redirect()
                ->route('install.index', ['step' => 'migrations'])
                ->withErrors(['migrations' => $e->getMessage()]);
        }

        return redirect()
            ->route('install.index', ['step' => 'owner'])
            ->with('install_status', 'Database migrations and RBAC roles verified under lock.');
    }

    public function createOwner(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:128'],
            'email' => ['required', 'email', 'max:191'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols(),
            ],
        ];

        if (app()->isProduction()) {
            $rules['email'][] = Rule::notIn(['admin@gmail.com']);
        }

        $validated = $request->validate($rules, [
            'email.not_in' => 'Known demo accounts such as admin@gmail.com cannot be provisioned in production.',
        ]);

        try {
            $owner = $this->installer->createInitialOwner([
                'name' => (string) $validated['name'],
                'email' => (string) $validated['email'],
                'password' => (string) $validated['password'],
            ]);
        } catch (Throwable $e) {
            return redirect()
                ->route('install.index', ['step' => 'owner'])
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['owner' => $e->getMessage()]);
        }

        $request->session()->put('installer.owner_id', $owner->id);

        return redirect()
            ->route('install.index', ['step' => 'configure'])
            ->with('install_status', "Owner account ready for {$owner->email}. Complete final site & security preferences below.");
    }

    public function configure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:180'],
            'base_url' => ['required', 'url', 'max:255'],
            'mfa_policy' => ['required', Rule::in(['required', 'optional', 'default'])],
            'maps_provider' => ['nullable', Rule::in(['', 'null', 'google_maps'])],
            'maps_api_key' => ['nullable', 'string', 'max:255'],
            'map_tiles_provider' => ['nullable', Rule::in(['osm_standard', 'custom', 'none'])],
            'install_starter_content' => ['nullable', 'boolean'],
        ]);

        /** @var User|null $owner */
        $owner = null;
        if ($request->session()->has('installer.owner_id')) {
            $owner = User::find((int) $request->session()->get('installer.owner_id'));
        }

        try {
            $this->installer->completeInstallation($validated, $owner);
        } catch (Throwable $e) {
            return redirect()
                ->route('install.index', ['step' => 'configure'])
                ->withInput($request->except(['maps_api_key']))
                ->withErrors(['configure' => $e->getMessage()]);
        }

        $request->session()->forget(['installer.unlocked', 'installer.owner_id']);

        return redirect()->route('home');
    }
}
