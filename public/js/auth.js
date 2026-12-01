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

        try {
            var res = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            var json = await res.json();

            if (!res.ok || !json.success) {
                var message = (json.error && json.error.message) || 'Username/Password salah! Silakan coba lagi.';
                if (res.status === 401) message = 'Username/Password salah! Silakan coba lagi.';
                showError(message);
                return;
            }

            var store = rememberBox && rememberBox.checked ? localStorage : sessionStorage;
            store.setItem('absensi_token', json.data.access_token);
            store.setItem('absensi_user', JSON.stringify(json.data.user));

            var role = json.data.user && json.data.user.role ? json.data.user.role : 'peserta';
            var home = {
                peserta: '/peserta/dashboard',
                admin: '/admin/dashboard',
                pembimbing: '/pembimbing/dashboard',
                kabid: '/kabid/dashboard',
            };
            window.location.href = home[role] || '/dashboard/' + role;
        } catch (err) {
            showError('Tidak dapat menghubungi server. Periksa koneksi Anda.');
        }
    });
})();
