<?php
// 取得登入帳號；Session 沒有帳號時顯示提示文字
$currentUsername = session()->get('username') ?? '未取得帳號';

// 取得顯示名稱；沒有設定時使用登入帳號
$currentDisplayName = session()->get('display_name')
    ?: $currentUsername;

// 將角色代碼轉成中文名稱
$roleLabels = [
    'admin'  => '系統管理員',
    'staff'  => '工作人員',
    'viewer' => '唯讀使用者',
];

// 取得目前角色；未知角色顯示預設文字
$currentRole = session()->get('role') ?? '';
// 有值時沿用原資料，缺值時才以預設值填入 $currentRoleLabel。
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

// 取得 Controller 傳回的驗證錯誤；沒有錯誤時使用空陣列
$errors = session()->getFlashdata('errors') ?? [];

// 確認錯誤資料是陣列，避免後續 foreach 發生錯誤
$errors = is_array($errors) ? $errors : [];
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">

    <!-- 設定頁面在不同視窗尺寸下的顯示方式 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 載入專案共用樣式 -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

    <!-- 設定瀏覽器分頁標題 -->
    <title>新增送餐員</title>
</head>

<body>
    <!-- 整頁版面容器：排列側邊欄和主要內容 -->
    <div class="layout">

        <!-- 系統左側導覽欄 -->
        <?= view('layout/sidebar', [], ['saveData' => false]) ?>

        <!-- 網頁右側的主要內容 -->
        <main class="content">

            <!-- 新增頁的麵包屑導覽 -->
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <!-- 頁面主標題 -->
            <h1>新增送餐員</h1>

            <!-- 顯示新增或驗證錯誤訊息 -->
            <?php if (! empty($errors)): ?>
                <div class="detail-alert detail-alert-error">
                    <p>請檢查以下欄位：</p>

                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li><?= esc($message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- 新增送餐員表單區 -->
            <section class="delivery-staff-card">
                <h2>送餐員資料</h2>

                <!-- 表單以 POST 送到 delivery_staff，由 store() 處理 -->
                <form
                    action="<?= base_url('delivery_staff') ?>"
                    method="post"
                    class="client-detail-form"
                >
                    <!-- CSRF Token 用來驗證表單是從本站送出 -->
                    <?= csrf_field() ?>

                    <div class="client-detail-form-grid">
                        <!-- 送餐員姓名欄位 -->
                        <div class="client-detail-form-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                            <label for="staff_name">送餐員姓名</label>

<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                            <input
                                type="text"
                                id="staff_name"
                                name="staff_name"
                                value="<?= esc(old('staff_name', ''), 'attr') ?>"
                                maxlength="100"
                                required
                            >
                        </div>

                        <!-- 聯絡電話欄位；電話可以留空 -->
                        <div class="client-detail-form-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                            <label for="phone">聯絡電話</label>

<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= esc(old('phone', ''), 'attr') ?>"
                                maxlength="30"
                            >
                        </div>
                    </div>

                    <!-- 表單操作按鈕 -->
                    <div class="client-detail-form-actions">
                        <!-- 送出表單並新增送餐員 -->
                        <button type="submit" class="btn btn-primary">
                            儲存送餐員
                        </button>

                        <!-- 取消新增並回到送餐員列表 -->
                        <a
                            href="<?= base_url('delivery_staff') ?>"
                            class="btn btn-secondary"
                        >
                            取消
                        </a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>