<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123f32">
    <title>@yield('title', 'FIL Products | Year-end celebration')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/image 2.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/party.css') }}">
</head>
<body>
<div class="site-shell">
    @auth
        <header class="site-header">
            <div class="site-header-inner">
                <a class="brand" href="{{ url('/scan') }}" aria-label="FIL Products event portal">
                    <span class="brand-mark" aria-hidden="true">
                        <img class="brand-mark-image" src="{{ asset('images/image 2.png') }}" alt="">
                    </span>
                    <span class="brand-copy">
                        <strong>FIL Products</strong>
                        <small>Year-end celebration</small>
                    </span>
                </a>

                <nav class="primary-nav" aria-label="Main navigation">
                    <a class="nav-link" href="{{ url('/scan') }}" @if(request()->is('scan*')) aria-current="page" @endif>Check-in</a>
                    <a class="nav-link" href="{{ url('/employees') }}" @if(request()->is('employees*') || request()->is('tickets/*')) aria-current="page" @endif>Employees</a>
                    <a class="nav-link" href="{{ route('raffle.buttons') }}" @if(request()->is('raffle') || request()->is('raffle/buttons')) aria-current="page" @endif>Raffle Buttons</a>
                    <a class="nav-link" href="{{ route('raffle.preview') }}" target="_blank" rel="noopener noreferrer" @if(request()->is('raffle/preview*')) aria-current="page" @endif> Raffle Stage </a>
                </nav>

                <div class="header-actions">
                    <span class="user-label">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('logout', [], false) }}">
                        @csrf
                        <button class="button button-quiet button-small" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main class="page-main @auth page-main-app @else page-main-auth @endauth">
        @if(session('ok'))
            <div class="notice notice-success" role="status">
                <span class="notice-mark" aria-hidden="true">✓</span>
                <p>{{ session('ok') }}</p>
            </div>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">
                <span class="notice-mark" aria-hidden="true">!</span>
                <p>{{ $errors->first() }}</p>
            </div>
        @endif
        @yield('content')
    </main>

    @auth
        <dialog class="action-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
            <div class="action-dialog-content">
                <section id="delete-warning-stage">
                    <span class="eyebrow">Permanent action</span>
                    <h2 id="delete-dialog-title">Delete this item?</h2>
                    <p class="dialog-copy">You are about to permanently delete <strong id="delete-item-label"></strong>. There is no going back after you continue.</p>
                    <p class="dialog-copy" id="delete-force-copy" hidden>Force deletion will also remove this employee's linked QR ticket, check-in, and raffle result. Any assigned raffle number will become available again. This cannot be undone.</p>
                    <div class="dialog-actions">
                        <button class="button button-secondary" id="delete-cancel" type="button">Cancel</button>
                        <button class="button button-danger" id="delete-continue" type="button">Continue to password</button>
                    </div>
                </section>
                <section id="delete-password-stage" hidden>
                    <span class="eyebrow">Identity confirmation</span>
                    <h2>Confirm with your password</h2>
                    <p class="dialog-copy" id="delete-password-copy">After continuing, this confirmation cannot be canceled. Enter your current account password to complete the deletion.</p>
                    <form id="delete-form" method="post" action="">
                        @csrf
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="force" id="delete-force" value="0">
                        <div class="field">
                            <label for="delete-password">Current password</label>
                            <input id="delete-password" name="password" type="password" autocomplete="current-password" required>
                        </div>
                        <button class="button button-danger dialog-submit" type="submit">Authenticate and permanently delete</button>
                    </form>
                </section>
            </div>
        </dialog>

        @if(session('delete_confirmation'))
            <div id="delete-confirmation-state"
                 data-url="{{ session('delete_confirmation.url') }}"
                 data-label="{{ session('delete_confirmation.label') }}"
                 data-force="{{ session('delete_confirmation.force') ? 'true' : 'false' }}"
                 hidden></div>
        @endif
    @endauth

    <footer class="site-footer">
        <span class="footer-brand">FIL Products</span>
        <span class="footer-event">Year-end celebration 2026</span>
        @include('partials.developer-credit')
    </footer>
</div>
@auth
<script>
    const deleteDialog = document.getElementById('delete-dialog');
    const deleteWarningStage = document.getElementById('delete-warning-stage');
    const deletePasswordStage = document.getElementById('delete-password-stage');
    const deleteForm = document.getElementById('delete-form');
    const deletePassword = document.getElementById('delete-password');
    const deleteLabel = document.getElementById('delete-item-label');
    const deleteForceInput = document.getElementById('delete-force');
    const deleteForceCopy = document.getElementById('delete-force-copy');

    function openDeleteDialog(url, label, passwordStage = false, force = false) {
        deleteForm.action = url;
        deleteLabel.textContent = label;
        deleteWarningStage.hidden = passwordStage;
        deletePasswordStage.hidden = !passwordStage;
        deleteForceInput.value = force ? '1' : '0';
        deleteForceCopy.hidden = !force;
        deletePassword.value = '';
        deleteDialog.showModal();
        if (passwordStage) {
            deletePassword.focus();
        }
    }

    document.querySelectorAll('[data-delete-url]').forEach(button => {
        button.addEventListener('click', () => openDeleteDialog(button.dataset.deleteUrl, button.dataset.deleteLabel));
    });

    document.querySelectorAll('[data-force-delete-url]').forEach(button => {
        let clickTimer;
        button.addEventListener('click', event => {
            if (event.detail > 1 || clickTimer) {
                clearTimeout(clickTimer);
                clickTimer = null;
                openDeleteDialog(button.dataset.forceDeleteUrl, button.dataset.forceDeleteLabel, false, true);
                return;
            }

            clickTimer = setTimeout(() => {
                clickTimer = null;
            }, 500);
        });
    });

    deleteDialog.addEventListener('cancel', event => event.preventDefault());
    document.getElementById('delete-cancel').addEventListener('click', () => deleteDialog.close());
    document.getElementById('delete-continue').addEventListener('click', () => {
        deleteWarningStage.hidden = true;
        deletePasswordStage.hidden = false;
        deletePassword.focus();
    });

    const deleteConfirmationState = document.getElementById('delete-confirmation-state');
    if (deleteConfirmationState) {
        openDeleteDialog(
            deleteConfirmationState.dataset.url,
            deleteConfirmationState.dataset.label,
            true,
            deleteConfirmationState.dataset.force === 'true'
        );
    }
</script>
@endauth
</body>
</html>
