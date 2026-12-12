@extends('install.layout')

@section('title', 'Installation Unlock — Spinellanka')

@section('install_content')
  <h2>Installation Unlock</h2>
  <p class="install-hint" style="margin-bottom: 1.25rem;">
    Enter the high-entropy <code>APP_INSTALL_TOKEN</code> configured in your server environment. Query-string tokens are never accepted, and repeated invalid attempts are rate-limited.
  </p>

  @if ($errors->any())
    <div class="install-alert install-alert-error" role="alert">
      <strong>Unable to unlock:</strong> {{ $errors->first() }}
    </div>
  @endif

  <form method="POST" action="{{ route('install.unlock') }}">
    @csrf

    <div class="install-field">
      <label for="install_token">Deployment Installation Token</label>
      <span id="install_token_hint" class="install-hint">Must match your server <code>APP_INSTALL_TOKEN</code> (&ge; 32 characters).</span>
      <input
        id="install_token"
        name="token"
        type="password"
        autocomplete="off"
        spellcheck="false"
        minlength="32"
        required
        aria-describedby="install_token_hint"
        data-error="install_token_error"
        enterkeyhint="done"
      >
      <span id="install_token_error" class="install-error-text">Enter a valid installation token (&ge; 32 characters).</span>
    </div>

    <button type="submit" class="install-btn install-btn-primary">
      Verify Token &amp; Continue
    </button>
  </form>
@endsection

