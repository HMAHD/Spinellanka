<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="text-scale" content="scale">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <meta name="referrer" content="no-referrer">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Spinellanka Installation')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    .install-shell {
      min-height: 100vh;
      background: #f8fafc;
      color: #0f172a;
      padding: 2rem 1rem 3.5rem;
    }
    .install-wrap {
      max-width: 52rem;
      margin: 0 auto;
    }
    .install-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 1.25rem 1.5rem;
      background: #0c1445;
      color: #ffffff;
      border-radius: 1rem 1rem 0 0;
    }
    .install-header-title {
      font-size: 1.125rem;
      font-weight: 700;
      margin: 0;
      color: #ffffff;
    }
    .install-header-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      background: #b45309;
      color: #ffffff;
      font-size: 0.8125rem;
      font-weight: 700;
    }
    .install-card {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-top: 0;
      border-radius: 0 0 1rem 1rem;
      padding: 1.5rem;
      box-shadow: 0 10px 25px -10px rgba(12, 20, 69, 0.14);
    }
    .install-steps {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr));
      gap: 0.5rem;
      list-style: none;
      padding: 0;
      margin: 0 0 1.5rem;
    }
    .install-steps li {
      padding: 0.625rem 0.75rem;
      border-radius: 0.625rem;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      font-size: 0.875rem;
      color: #334155;
    }
    .install-steps li[aria-current="step"] {
      background: #0c1445;
      border-color: #0c1445;
      color: #ffffff;
      font-weight: 700;
    }
    .install-alert {
      border-radius: 0.75rem;
      padding: 0.875rem 1rem;
      margin-bottom: 1.25rem;
      font-size: 0.9375rem;
    }
    .install-alert-error {
      border: 1px solid #b91c1c;
      background: #fef2f2;
      color: #7f1d1d;
    }
    .install-alert-ok {
      border: 1px solid #047857;
      background: #ecfdf5;
      color: #064e3b;
    }
    .install-field {
      display: flex;
      flex-direction: column;
      gap: 0.375rem;
      margin-bottom: 1.125rem;
    }
    .install-field label {
      font-weight: 700;
      font-size: 0.9375rem;
      color: #0f172a;
    }
    .install-field input,
    .install-field select {
      font: inherit;
      font-size: max(1rem, 1em);
      min-height: 48px;
      padding: 0.625rem 0.75rem;
      border: 1.5px solid #475569;
      border-radius: 0.5rem;
      background: #ffffff;
      color: #0f172a;
      width: 100%;
      box-sizing: border-box;
    }
    .install-field input:focus-visible,
    .install-field select:focus-visible,
    .install-btn:focus-visible {
      outline: 3px solid #d97706;
      outline-offset: 2px;
    }
    .install-field input:user-invalid {
      border-color: #b91c1c;
      background: #fef2f2;
    }
    .install-hint {
      font-size: 0.875rem;
      color: #475569;
      margin: 0;
    }
    .install-error-text {
      display: none;
      color: #b91c1c;
      font-size: 0.875rem;
      font-weight: 600;
    }
    .install-field input:user-invalid ~ .install-error-text {
      display: block;
    }
    .install-password-wrap {
      display: flex;
      gap: 0.5rem;
      align-items: center;
    }
    .install-password-wrap input {
      flex: 1 1 auto;
      min-width: 0;
    }
    .install-password-wrap .install-btn {
      white-space: nowrap;
      flex-shrink: 0;
    }
    .install-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 48px;
      padding: 0.625rem 1.25rem;
      border-radius: 0.5rem;
      font: inherit;
      font-weight: 700;
      border: 1.5px solid transparent;
      cursor: pointer;
      text-decoration: none;
    }
    .install-btn-primary {
      background: #0c1445;
      color: #ffffff;
    }
    .install-btn-secondary {
      background: #ffffff;
      color: #0c1445;
      border-color: #475569;
    }
    .install-check-table {
      width: 100%;
      border-collapse: collapse;
      margin: 1rem 0 1.5rem;
      font-size: 0.9375rem;
    }
    .install-check-table th,
    .install-check-table td {
      text-align: left;
      padding: 0.625rem 0.5rem;
      border-bottom: 1px solid #e2e8f0;
      vertical-align: top;
      overflow-wrap: break-word;
    }
    @media (min-width: 641px) {
      .install-check-table th:nth-child(2),
      .install-check-table td[data-label="Status"] {
        white-space: nowrap;
      }
    }
    @media (max-width: 640px) {
      .install-password-wrap {
        flex-wrap: wrap;
      }
      .install-check-table thead {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
      }
      .install-check-table tbody,
      .install-check-table tr,
      .install-check-table td {
        display: block;
        width: 100%;
      }
      .install-check-table tr {
        border: 1px solid #cbd5e1;
        border-radius: 0.625rem;
        padding: 0.75rem;
        margin-bottom: 0.625rem;
        background: #f8fafc;
      }
      .install-check-table td {
        border-bottom: 0;
        padding: 0.2rem 0;
      }
      .install-check-table td[data-label]::before {
        content: attr(data-label) ": ";
        font-weight: 700;
        color: #334155;
      }
    }
    @media (prefers-reduced-motion: no-preference) {
      @view-transition {
        navigation: none;
      }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        animation: none !important;
        transition: none !important;
      }
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#install-main">Skip to installer content</a>

  <div class="install-shell">
    <div class="install-wrap">
      <header class="install-header">
        <div>
          <h1 class="install-header-title">Spinellanka Deployment Installer</h1>
          <p style="margin: 0.25rem 0 0; font-size: 0.875rem; color: #e2e8f0;">
            One-time setup wizard &bull; Schedule authority fixed to Asia/Colombo
          </p>
        </div>
        <span class="install-header-badge">{{ app()->isProduction() ? 'Production Mode' : 'Local / Staging Mode' }}</span>
      </header>

      <main id="install-main" tabindex="-1" class="install-card">
        @yield('install_content')
      </main>
    </div>
  </div>

  <div id="install-live-announcer" class="visually-hidden" aria-live="polite"></div>

  <script>
    (() => {
      document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const targetId = btn.getAttribute('data-toggle-password');
          const input = targetId ? document.getElementById(targetId) : null;
          if (!input) return;
          const isHidden = input.type === 'password';
          input.type = isHidden ? 'text' : 'password';
          btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
          btn.textContent = isHidden ? 'Hide password' : 'Show password';
        });
      });

      const announcer = document.getElementById('install-live-announcer');
      const syncInvalid = (el, shouldAnnounce = false) => {
        if (!el.matches?.('input, select')) return;
        const invalid = el.matches(':user-invalid');
        el.setAttribute('aria-invalid', invalid ? 'true' : 'false');
        const errId = el.getAttribute('data-error');
        if (errId) {
          const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errId);
          if (invalid) ids.push(errId);
          if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
          else el.removeAttribute('aria-describedby');
          if (shouldAnnounce && invalid && announcer) {
            const errNode = document.getElementById(errId);
            if (errNode) announcer.textContent = errNode.textContent.trim();
          }
        }
      };

      document.querySelectorAll('.install-field input, .install-field select').forEach((el) => {
        el.setAttribute('aria-invalid', 'false');
      });
      document.addEventListener('blur', (e) => syncInvalid(e.target, true), true);
      document.addEventListener('input', (e) => syncInvalid(e.target, false));
    })();
  </script>
</body>
</html>

