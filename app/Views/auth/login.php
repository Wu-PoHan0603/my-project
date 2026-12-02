<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>登入｜暖途 CareRoute</title>

<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

<?php /* 由這裡載入或執行本頁需要的瀏覽器程式。 */ ?>
    <script src="<?= base_url('js/login.js') ?>" defer></script>
</head>

<body class="login-page">
<?php /* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 */ ?>
    <main class="login-layout">

        <!-- 左側品牌展示區 -->
        <section class="login-brand" aria-label="暖途 CareRoute 系統介紹">

            <!-- 背景使用沒有文字與表單的純背景圖 -->
            <img
                class="login-brand-background"
                src="<?= base_url('images/login-background.webp') ?>"
                alt=""
                aria-hidden="true"
            >

            <!-- 背景遮罩，稍後由 CSS 調整透明度 -->
            <div class="login-brand-overlay" aria-hidden="true"></div>

            <div class="login-brand-content">

                <!-- 暖途品牌識別 -->
                <div class="login-brand-logo" aria-label="暖途 CareRoute">
                    <span class="login-brand-symbol" aria-hidden="true">
                        <svg viewBox="0 0 64 64" focusable="false">
                            <path
                                d="M32 53S8 39 8 22A13 13 0 0 1 32 14 13 13 0 0 1 56 22C56 39 32 53 32 53Z"
                                fill="currentColor"
                            />
                            <path
                                d="M20 31h24M24 27c1-5 5-8 8-8s7 3 8 8M18 35h28"
                                fill="none"
                                stroke="white"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="3"
                            />
                        </svg>
                    </span>

                    <span class="login-brand-name-group">
                        <span class="login-brand-name">暖途</span>
                        <span class="login-brand-english">CareRoute</span>
                    </span>
                </div>

                <p class="login-brand-system-name">
                    智慧照護暨送餐管理系統
                </p>

                <p class="login-brand-tagline">
                    讓每一份關懷，準確抵達。
                </p>

                <p class="login-brand-description">
                    Smart Care &amp; Delivery Management System
                </p>

                <ul class="login-brand-features" aria-label="系統功能">
                    <li>案主管理</li>
                    <li>送餐員管理</li>
                    <li>地圖路線管理</li>
                </ul>
            </div>
        </section>

        <!-- 右側登入操作區 -->
        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-card">

                <header class="login-card-header">
                    <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>
                    <h1 id="login-title">系統登入</h1>
                    <p class="login-description">
                        請輸入帳號與密碼以登入系統。
                    </p>
                </header>

                <!-- 顯示登入失敗訊息 -->
                <?php if ($error = session()->getFlashdata('error')): ?>
                    <div id="login-error" class="login-error" role="alert">
                        <?= esc($error) ?>
                    </div>
                <?php endif; ?>

                <!-- 登入表單使用 POST，並加入 CSRF Token -->
                <form
                    action="<?= base_url('login') ?>"
                    method="post"
                    class="login-form"
                >
                    <?= csrf_field() ?>

                    <div class="login-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="username">帳號</label>

<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= esc(session()->getFlashdata('login_username') ?? '', 'attr') ?>"
                            autocomplete="username"
                            <?= $error ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>
                            placeholder="請輸入登入帳號"
                            required
                            autofocus
                        >
                    </div>

                    <div class="login-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="password">密碼</label>

                        <div class="login-password-wrapper">
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                <?= $error ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>
                                placeholder="請輸入密碼"
                                required
                            >

<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                            <button
                                type="button"
                                class="login-password-toggle"
                                data-password-toggle
                                aria-label="顯示密碼"
                                aria-controls="password"
                                aria-pressed="false"
                            >
                                <svg
                                    class="login-password-eye"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                    focusable="false"
                                >
                                    <path
                                        d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    />
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="3"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    />
                                </svg>

                                <span class="visually-hidden" data-password-toggle-label>
                                    顯示密碼
                                </span>
                            </button>
                        </div>
                    </div>

<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                    <label class="login-remember">
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="checkbox"
                            id="remember-username"
                            name="remember_username"
                        >
                        <span>記住帳號</span>
                    </label>

<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                    <button type="submit" class="login-button">
                        登入
                    </button>
                </form>

                <footer class="login-footer">
                    <p>系統版本：<?= esc((string) env('careRoute.version', '開發版')) ?></p>
                    <p>&copy; <?= date('Y') ?> 暖途 CareRoute</p>
                </footer>
            </div>
        </section>
    </main>
</body>
</html>