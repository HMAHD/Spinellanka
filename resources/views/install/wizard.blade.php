@extends('install.layout')

@section('title', 'Spinellanka Guided Installation')

@section('install_content')
  <nav aria-label="Installation steps">
    <ol class="install-steps">
      <li @if($step === 'preflight') aria-current="step" @endif>1. Environment Preflight</li>
      <li @if($step === 'migrations') aria-current="step" @endif>2. Database Migrations</li>
      <li @if($step === 'owner') aria-current="step" @endif>3. Owner Account</li>
      <li @if($step === 'configure') aria-current="step" @endif>4. Site &amp; Security</li>
    </ol>
  </nav>

  @if (session('install_status'))
    <div class="install-alert install-alert-ok" role="status">
      {{ session('install_status') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="install-alert install-alert-error" role="alert">
      <strong>Action needs correction:</strong>
      <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if ($step === 'preflight' || $step === 'migrations')
    <section aria-labelledby="preflight-heading">
      <h2 id="preflight-heading" style="margin-top: 0;">Environment Preflight &amp; Migrations</h2>
      <p class="install-hint">
        Verify PHP runtime, permissions, database connection, queue/cron readiness, and prebuilt Vite assets. No Composer, npm, or shell scripts execute from the web installer.
      </p>

      <div tabindex="0" role="region" aria-label="Environment preflight table" style="overflow-x: auto;">
        <table class="install-check-table">
          <thead>
            <tr>
              <th scope="col">Check</th>
              <th scope="col">Status</th>
              <th scope="col">Details</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($checks as $check)
              <tr>
                <td><strong>{{ $check['label'] }}</strong></td>
                <td data-label="Status">{{ $check['ok'] ? 'Pass' : ($check['blocking'] ? 'Blocking Failure' : 'Advisory') }}</td>
                <td data-label="Details">
                  {{ $check['detail'] }}
                  @if (! $check['ok'] && $check['remediation'])
                    <div class="install-hint" style="color: #7f1d1d;">Action: {{ $check['remediation'] }}</div>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form method="POST" action="{{ route('install.migrations') }}" style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
        @csrf
        <button type="submit" class="install-btn install-btn-primary">
          Run Migrations &amp; Role Setup Safely
        </button>
        @if ($migrationsDone)
          <a href="{{ route('install.index', ['step' => 'owner']) }}" class="install-btn install-btn-secondary">
            Continue to Owner Account
          </a>
        @endif
      </form>
    </section>
  @elseif ($step === 'owner')
    <section aria-labelledby="owner-heading">
      <h2 id="owner-heading" style="margin-top: 0;">Provision Initial Owner / Admin</h2>
      <p class="install-hint" style="margin-bottom: 1rem;">
        Create the primary Owner/Admin account using a unique email and strong password. Re-running with the same email safely updates credentials without duplicating accounts.
        @if ($isProduction)
          Known demo credentials (<code>admin@gmail.com</code> / <code>admin</code>) are strictly blocked in production.
        @endif
      </p>

      <form method="POST" action="{{ route('install.owner') }}">
        @csrf

        <div class="install-field">
          <label for="owner_name">Owner Full Name</label>
          <input
            id="owner_name"
            name="name"
            type="text"
            value="{{ old('name') }}"
            autocomplete="name"
            required
            maxlength="128"
            enterkeyhint="next"
            data-error="owner_name_error"
          >
          <span id="owner_name_error" class="install-error-text">Enter the Owner's full name.</span>
        </div>

        <div class="install-field">
          <label for="owner_email">Owner Email Address</label>
          <input
            id="owner_email"
            name="email"
            type="email"
            value="{{ old('email', $ownerEmail) }}"
            autocomplete="username"
            spellcheck="false"
            required
            maxlength="191"
            enterkeyhint="next"
            data-error="owner_email_error"
          >
          <span id="owner_email_error" class="install-error-text">Enter a valid Owner email address (not admin@gmail.com in production).</span>
        </div>

        <div class="install-field">
          <label for="owner_password">Strong Password</label>
          <ul id="owner-password-rules" class="install-hint" style="margin-left: 1.125rem; padding: 0;">
            <li>Minimum 12 characters</li>
            <li>Uppercase and lowercase letters</li>
            <li>At least one number and one symbol</li>
          </ul>
          <div class="install-password-wrap">
            <input
              id="owner_password"
              name="password"
              type="password"
              autocomplete="new-password"
              minlength="12"
              required
              aria-describedby="owner-password-rules"
              data-error="owner_password_error"
              enterkeyhint="next"
            >
            <button type="button" class="install-btn install-btn-secondary" data-toggle-password="owner_password" aria-pressed="false" aria-label="Show password">
              Show password
            </button>
          </div>
          <span id="owner_password_error" class="install-error-text">Enter a strong password matching all requirements above.</span>
        </div>

        <div class="install-field">
          <label for="owner_password_confirmation">Confirm Strong Password</label>
          <input
            id="owner_password_confirmation"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
            minlength="12"
            required
            enterkeyhint="done"
          >
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
          <button type="submit" class="install-btn install-btn-primary">
            Create Owner Account &amp; Continue
          </button>
          @if ($ownerCount > 0)
            <a href="{{ route('install.index', ['step' => 'configure']) }}" class="install-btn install-btn-secondary">
              Continue to Site &amp; Security
            </a>
          @endif
        </div>
      </form>
    </section>
  @else
    <section aria-labelledby="configure-heading">
      <h2 id="configure-heading" style="margin-top: 0;">Site Identity, MFA Policy &amp; Starter Content</h2>
      <p class="install-hint" style="margin-bottom: 1rem;">
        Completing this step writes allowlisted configuration to encrypted storage, creates the immutable lock file, and permanently locks all <code>/install</code> routes to 404.
      </p>

      <form method="POST" action="{{ route('install.configure') }}">
        @csrf

        <div class="install-field">
          <label for="site_name">Site / Brand Name</label>
          <input id="site_name" name="site_name" type="text" value="{{ old('site_name', config('app.name', 'Spinellanka')) }}" required maxlength="120">
        </div>

        <div class="install-field">
          <label for="site_tagline">Public Tagline</label>
          <input id="site_tagline" name="site_tagline" type="text" value="{{ old('site_tagline', 'Advance-booked transport in Sri Lanka') }}" maxlength="180">
        </div>

        <div class="install-field">
          <label for="base_url">Canonical Base URL</label>
          <input id="base_url" name="base_url" type="url" value="{{ old('base_url', config('app.url', 'https://spinellanka.com')) }}" required maxlength="255">
        </div>

        <div class="install-field">
          <label for="site_timezone">Schedule Authority Timezone (Fixed)</label>
          <input id="site_timezone" type="text" value="Asia/Colombo" disabled>
          <span class="install-hint">Locked to Asia/Colombo for all scheduling, holds, and availability windows.</span>
        </div>

        <fieldset style="border: 1px solid #cbd5e1; border-radius: 0.625rem; padding: 1rem; margin-bottom: 1.125rem;">
          <legend style="font-weight: 700; padding: 0 0.375rem;">Staff MFA Enforcement Policy</legend>
          <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
              <input type="radio" name="mfa_policy" value="required" @checked(old('mfa_policy', $isProduction ? 'required' : 'optional') === 'required')>
              <span>Required (Recommended for production &amp; public servers)</span>
            </label>
            <label style="display: flex; align-items: center; gap: 0.5rem;">
              <input type="radio" name="mfa_policy" value="optional" @checked(old('mfa_policy', $isProduction ? 'required' : 'optional') === 'optional')>
              <span>Optional (Intended only for isolated local development)</span>
            </label>
          </div>
        </fieldset>

        <div class="install-field">
          <label for="maps_provider">Maps &amp; Route Estimate Provider</label>
          <select id="maps_provider" name="maps_provider">
            <option value="null" @selected(old('maps_provider', 'null') === 'null')>No API key yet — Approximate connectors only</option>
            <option value="google_maps" @selected(old('maps_provider') === 'google_maps')>Google Maps Places &amp; Routes v2</option>
          </select>
        </div>

        <div class="install-field">
          <label for="maps_api_key">Optional Maps API Key (Encrypted in database)</label>
          <input id="maps_api_key" name="maps_api_key" type="password" autocomplete="off" placeholder="Optional; can be configured later in Operations">
        </div>

        <div class="install-field">
          <label for="map_tiles_provider">Base Map Tiles</label>
          <select id="map_tiles_provider" name="map_tiles_provider">
            <option value="osm_standard" @selected(old('map_tiles_provider', 'osm_standard') === 'osm_standard')>OpenStreetMap Standard (Best-effort fallback)</option>
            <option value="none" @selected(old('map_tiles_provider') === 'none')>Disabled (Typed itinerary only)</option>
          </select>
        </div>

        <div style="margin-bottom: 1.25rem; display: flex; align-items: flex-start; gap: 0.625rem;">
          <input id="install_starter_content" type="checkbox" name="install_starter_content" value="1" @checked(old('install_starter_content', true)) style="margin-top: 0.25rem; width: 1.125rem; height: 1.125rem;">
          <label for="install_starter_content" style="font-size: 0.9375rem;">
            <strong>Install production-safe starter packages &amp; offers (marked Sample)</strong><br>
            <span class="install-hint">Installs idempotent route templates labeled <em>Sample</em> without creating fake bookings, vehicles, drivers, prices, or reviews.</span>
          </label>
        </div>

        <button type="submit" class="install-btn install-btn-primary">
          Finalize Installation &amp; Lock Installer
        </button>
      </form>
    </section>
  @endif
@endsection

