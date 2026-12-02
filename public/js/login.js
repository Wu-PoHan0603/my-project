// 在 DOMContentLoaded 事件發生時執行下列回呼。
document.addEventListener('DOMContentLoaded', () => {
    // 取得或初始化帳號欄位。
    const usernameInput = document.getElementById('username');
    const rememberCheckbox = document.getElementById('remember-username');
    // 取得或初始化密碼欄位。
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.querySelector('[data-password-toggle]');
    const passwordToggleLabel = document.querySelector(
        '[data-password-toggle-label]'
    );

    // 只用這個鍵保存使用者同意記住的帳號。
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
        // 在 submit 事件發生時執行下列回呼。
        loginForm.addEventListener('submit', () => {
            // 此操作可能因網路或資料格式失敗，由例外分支接手。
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
        // 在 click 事件發生時執行下列回呼。
        passwordToggle.addEventListener('click', () => {
            // 同時切換輸入型態與無障礙狀態，讓鍵盤和螢幕閱讀器可以操作。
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