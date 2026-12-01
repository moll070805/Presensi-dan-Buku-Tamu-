(function () {
    function box(id) { return document.getElementById(id); }
    function errMsg(json, fallback) {
        if (json && json.error && json.error.message) return json.error.message;
        if (json && json.message) return json.message;
        return fallback;
    }

    var loginForm = box('tamu-login-form');
    if (loginForm) {
        var loginErr = box('login-error');
        loginForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            loginErr.classList.add('hidden');
            try {
                var res = await fetch('/api/tamu/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({
                        username: box('username').value.trim(),
                        password: box('password').value,
                    }),
                });
                var json = await res.json();
                if (!res.ok || !json.success) {
                    loginErr.textContent = errMsg(json, 'Username atau password salah.');
                    loginErr.classList.remove('hidden');
                    return;
                }
                localStorage.setItem('tamu_token', json.data.access_token);
                localStorage.setItem('tamu_user', JSON.stringify(json.data.user));
                window.location.href = '/tamu/dashboard';
            } catch (err) {
                loginErr.textContent = 'Tidak dapat menghubungi server.';
                loginErr.classList.remove('hidden');
            }
        });
    }
})();
