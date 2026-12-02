<?php
// 取得一次性錯誤訊息；沒有錯誤時使用空字串
$errorMessage = session()->getFlashdata('error') ?? '';

// 取得登入帳號；沒有帳號時顯示提示文字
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

// 取得目前角色及對應中文名稱
$currentRole = session()->get('role') ?? '';
// 有值時沿用原資料，缺值時才以預設值填入 $currentRoleLabel。
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

// 管理員和工作人員可以使用案主資料管理功能
$canManageClients = in_array(
    $currentRole,
    ['admin', 'staff'],
    true
);
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">

    <!-- 讓頁面配合不同裝置的畫面寬度 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 載入專案共用 CSS -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

    <!-- 設定瀏覽器分頁標題 -->
    <title>匯入案主 Excel</title>
</head>

<body>
    <!-- 整頁容器：排列側邊欄與主要內容 -->
    <div class="layout">

        <!-- 左側系統導覽欄 -->
        <?= view('layout/sidebar', [], ['saveData' => false]) ?>

        <!-- 右側主要內容 -->
        <main class="content">

            <!-- 顯示目前頁面的導覽路徑 -->
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <!-- 頁面標題 -->
            <h1>匯入案主 Excel</h1>

            <!-- 有錯誤訊息時顯示 -->
            <?php if (is_string($errorMessage) && $errorMessage !== ''): ?>
                <p class="message-error">
                    <?= esc($errorMessage) ?>
                </p>
            <?php endif; ?>

            <!-- Excel 檔案上傳表單 -->
            <section class="delivery-staff-card">
                <h2>選擇匯入檔案</h2>

<?php /* 此表單將控制項交給指定端點，提交方式由 method 決定。 */ ?>
                <form
                    action="<?= base_url('clients/import/preview') ?>"
                    method="post"
                    enctype="multipart/form-data"
                >
                    <!-- 產生 CSRF 欄位，供 CI4 驗證表單來源 -->
                    <?= csrf_field() ?>

                    <!-- 提示使用者選擇 Excel 檔案 -->
                    <label for="excel_file">選擇 Excel 檔案</label>

                    <!-- 接受 .xlsx 或 .xls 檔案 -->
                    <input
                        type="file"
                        id="excel_file"
                        name="excel_file"
                        accept=".xlsx,.xls"
                        required
                    >

                    <!-- 送出檔案並前往資料預覽 -->
                    <button type="submit" class="btn btn-primary">
                        上傳並預覽
                    </button>

                    <!-- 取消匯入並返回案主列表 -->
                    <a
                        href="<?= base_url('clients') ?>"
                        class="btn btn-secondary"
                    >
                        取消
                    </a>
                </form>
            </section>
        </main>
    </div>
</body>
</html>