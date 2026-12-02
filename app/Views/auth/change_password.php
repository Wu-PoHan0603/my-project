<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>修改密碼</title>

    <!-- 載入 public/css/style.css -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>

<body class="password-page">
<?php /* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 */ ?>
    <main class="password-card">
        <header class="password-header">
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>
            <p class="password-eyebrow">帳號安全</p>
            <h1>修改密碼</h1>
            <p class="password-description">請輸入目前密碼，再設定新的登入密碼。</p>
        </header>

        <!-- 顯示目前密碼錯誤等一般訊息 -->
        <?php if ($error = session()->getFlashdata('error')): ?>
            <p class="password-alert password-alert-error">
                <?= esc($error) ?>
            </p>
        <?php endif; ?>

        <!-- 逐條顯示伺服器端驗證錯誤 -->
        <?php $errors = session()->getFlashdata('errors') ?? []; ?>
        <?php if (! empty($errors)): ?>
            <ul class="password-alert password-alert-error">
                <?php foreach ($errors as $message): ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <!-- 使用 POST 傳送密碼，並加入 CSRF Token -->
        <form
            action="<?= base_url('change-password') ?>"
            method="post"
            class="password-form"
        >
            <?= csrf_field() ?>

            <div class="password-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                <label for="current_password">目前密碼</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="password-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                <label for="new_password">新密碼</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    autocomplete="new-password"
                    required
                >
                <small>新密碼至少需要 8 個字元。</small>
            </div>

            <div class="password-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                <label for="confirm_password">再次輸入新密碼</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="password-actions">
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                <button type="submit" class="password-button password-button-primary">
                    更新密碼
                </button>

                <a
                    href="<?= base_url('clients') ?>"
                    class="password-button password-button-secondary"
                >
                    返回列表
                </a>
            </div>
        </form>
    </main>
</body>
</html>