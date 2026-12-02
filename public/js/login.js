document.addEventListener('DOMContentLoaded', () => {
    const usernameInput = document.getElementById('username');
    const rememberCheckbox = document.getElementById('remember-username');
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.querySelector('[data-password-toggle]');
    const passwordToggleLabel = document.querySelector(
        '[data-password-toggle-label]'
    );

    const rememberedUsernameKey = 'careroute_remembered_username';

    // 讀取先前由使用者選擇記住的帳號。
    try {
        const rememberedUsername = localStorage.getItem(
            rememberedUsernameKey
        );

        if (rememberedUsername && usernameInput && rememberCheckbox) {
            if (!usernameInput.value) usernameInput.value = rememberedUsername;
            rememberCheckbox.checked = true;
        }
    } catch (error) {
        // 瀏覽器停用 localStorage 時，登入表單仍可正常使用。
    }

    // 只記住帳號，不儲存密碼。
    const loginForm = document.querySelector('.login-form');

    if (loginForm && usernameInput && rememberCheckbox) {
        loginForm.addEventListener('submit', () => {
            try {
                if (rememberCheckbox.checked) {
                    localStorage.setItem(
                        rememberedUsernameKey,
                        usernameInput.value.trim()
                    );
                } else {
                    localStorage.removeItem(rememberedUsernameKey);
                }
            } catch (error) {
                // localStorage 無法使用時，不影響表單送出。
            }
        });
    }

    // 切換密碼顯示或隱藏。
    if (
        passwordInput
        && passwordToggle
        && passwordToggleLabel
    ) {
        passwordToggle.addEventListener('click', () => {
            const isPasswordHidden = passwordInput.type === 'password';

            passwordInput.type = isPasswordHidden ? 'text' : 'password';
            passwordToggle.setAttribute(
                'aria-pressed',
                String(isPasswordHidden)
            );

            const label = isPasswordHidden ? '隱藏密碼' : '顯示密碼';

            passwordToggle.setAttribute('aria-label', label);
            passwordToggleLabel.textContent = label;
        });
    }
});