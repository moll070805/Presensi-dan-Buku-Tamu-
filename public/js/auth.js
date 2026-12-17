(function () {
    var form = document.getElementById('login-form');
    if (!form) return;

    var errorBox = document.getElementById('login-error');
    var usernameInput = document.getElementById('username');
    var passwordInput = document.getElementById('password');
    var toggleBtn = document.getElementById('toggle-password');
    var rememberBox = document.getElementById('remember');

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
        [usernameInput, passwordInput].forEach(function (el) {
            el.classList.remove('border-slate-300');
            el.classList.add('border-red-500', 'ring-2', 'ring-red-200');
        });
    }

    function clearError() {
        errorBox.classList.add('hidden');
        [usernameInput, passwordInput].forEach(function (el) {
            el.classList.add('border-slate-300');
            el.classList.remove('border-red-500', 'ring-2', 'ring-red-200');
        });
    }

    [usernameInput, passwordInput].forEach(function (el) {
        el.addEventListener('input', clearError);
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            var show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            toggleBtn.textContent = show ? 'Sembunyi' : 'Lihat';
        });
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearError();

        var payload = {
            username: usernameInput.value.trim(),
            password: passwordInput.value,
        };

        console.log('[auth] Login attempt:', { username: payload.username });

        try {
            var res = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            console.log('[auth] Response status:', res.status);
            var json = await res.json();
            console.log('[auth] Response data:', json);

            if (!res.ok || !json.success) {
                var message = (json.error && json.error.message) || 'Username/Password salah! Silakan coba lagi.';
                if (res.status === 401) message = 'Username/Password salah! Silakan coba lagi.';
                showError(message);
                return;
            }

            if (!json.data || !json.data.access_token) {
                showError('Token tidak diterima dari server. Coba login ulang.');
                console.error('[auth] No access_token in response:', json);
                return;
            }

            var store = rememberBox && rememberBox.checked ? localStorage : sessionStorage;
            store.setItem('absensi_token', json.data.access_token);
            store.setItem('absensi_user', JSON.stringify(json.data.user));
            console.log('[auth] Token saved to:', rememberBox && rememberBox.checked ? 'localStorage' : 'sessionStorage');
            console.log('[auth] Token preview:', json.data.access_token.substring(0, 20) + '...');

            var role = json.data.user && json.data.user.role ? json.data.user.role : 'peserta';
            var home = {
                peserta: '/peserta/dashboard',
                admin: '/admin/dashboard',
                pembimbing: '/pembimbing/dashboard',
                kabid: '/kabid/dashboard',
            };
            window.location.href = home[role] || '/dashboard/' + role;
        } catch (err) {
            console.error('[auth] Login error:', err);
            showError('Tidak dapat menghubungi server: ' + err.message);
        }
    });
})();
