<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Identity\Role;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class MfaPolicyService
{
    public function __construct(
        protected SiteSettingsService $settings,
        protected AuditService $auditService,
        protected SessionRevocationService $sessionRevocationService,
    ) {}

    public function isMfaRequired(): bool
    {
        $configured = $this->settings->get('security.mfa_policy');

        if ($configured === 'required') {
            return true;
        }

        if ($configured === 'optional') {
            return false;
        }

        return ! app()->environment(['local', 'staging']);
    }

    /**
     * @return array{required: bool, mode: 'required'|'optional', source: 'owner_policy'|'environment_default'}
     */
    public function currentPolicy(): array
    {
        $configured = $this->settings->get('security.mfa_policy');

        if ($configured === 'required' || $configured === 'optional') {
            return [
                'required' => $configured === 'required',
                'mode' => $configured,
                'source' => 'owner_policy',
            ];
        }

        $envDefault = ! app()->environment(['local', 'staging']);

        return [
            'required' => $envDefault,
            'mode' => $envDefault ? 'required' : 'optional',
            'source' => 'environment_default',
        ];
    }

    /**
     * Update global MFA policy after explicit Owner authorization & justification.
     * Changing the policy never clears existing enrolled users' MFA secrets or recovery codes.
     */
    public function updatePolicy(string $policy, User $actor, string $reason): void
    {
        if (! $actor->hasRole(Role::OwnerAdmin->value) || ! $actor->is_active) {
            throw new AuthorizationException('Only an active Owner/Admin may alter the global MFA policy.');
        }

        if (! in_array($policy, ['required', 'optional', 'default'], true)) {
            throw new AuthorizationException("Unsupported MFA policy mode '{$policy}'.");
        }

        $previous = $this->currentPolicy()['mode'];

        if ($policy === 'default') {
            $this->settings->clearKey('security.mfa_policy', $actor);
        } else {
            $this->settings->saveGroup('security', [
                'security.mfa_policy' => $policy,
            ], $actor, 'security.mfa_policy.updated');
        }

        $this->auditService->record(
            action: 'security.mfa_policy.updated',
            actor: $actor,
            summary: "Changed global staff MFA policy from {$previous} to {$policy}",
            metadata: [
                'from' => $previous,
                'to' => $policy,
                'reason' => trim($reason),
            ],
            auditable: $actor
        );
    }

    /**
     * Disable MFA for a specific staff user: wipes TOTP secret + recovery codes,
     * increments token_version, revokes all active sessions, and logs an immutable audit event.
     */
    public function disableUserMfa(User $actor, User $target, string $reason): int
    {
        if (! $actor->hasRole(Role::OwnerAdmin->value) || ! $actor->is_active) {
            throw new AuthorizationException('Only an active Owner/Admin may reset another account\'s MFA configuration.');
        }

        return DB::transaction(function () use ($actor, $target, $reason): int {
            $hadSecret = filled($target->app_authentication_secret);

            $target->app_authentication_secret = null;
            $target->app_authentication_recovery_codes = null;
            $target->save();

            $revokedSessions = $this->sessionRevocationService->revokeUserSessions($target);

            $this->auditService->record(
                action: 'security.mfa.disabled',
                actor: $actor,
                summary: "Disabled TOTP MFA & recovery codes for {$target->email} and revoked {$revokedSessions} session(s)",
                metadata: [
                    'target_user_id' => $target->id,
                    'target_email' => $target->email,
                    'had_secret' => $hadSecret,
                    'revoked_sessions' => $revokedSessions,
                    'reason' => trim($reason),
                ],
                auditable: $target
            );

            return $revokedSessions;
        });
    }
}
