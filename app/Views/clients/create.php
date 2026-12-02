<?php
// 取得登入帳號；沒有帳號時顯示提示文字
$currentUsername = session()->get('username') ?? '未取得帳號';

// 取得顯示名稱；未設定時使用登入帳號
$currentDisplayName = session()->get('display_name')
    ?: $currentUsername;

// 將角色代碼轉成中文名稱
$roleLabels = [
    'admin'  => '系統管理員',
    'staff'  => '工作人員',
    'viewer' => '唯讀使用者',
];

// 取得目前角色及中文名稱
$currentRole = session()->get('role') ?? '';
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

// 管理員與工作人員可以新增、匯入及匯出案主資料
$canManageClients = in_array(
    $currentRole,
    ['admin', 'staff'],
    true
);

// 取得 Controller 傳回的驗證錯誤
$errors = session()->getFlashdata('errors') ?? [];

// 確認錯誤資料是陣列，避免 foreach 發生錯誤
$errors = is_array($errors) ? $errors : [];
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">

    <!-- 讓頁面在不同視窗尺寸下正確顯示 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 載入專案共用 CSS -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

    <!-- 設定瀏覽器分頁標題 -->
    <title>新增案主</title>
</head>

<body>
    <!-- 整頁容器：排列側邊欄和主要內容 -->
    <div class="layout">

        <!-- 左側系統導覽欄 -->
        <?= view('layout/sidebar', [], ['saveData' => false]) ?>

        <!-- 右側主要內容 -->
        <main class="content">

            <!-- 顯示目前頁面的導覽路徑 -->
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <!-- 頁面標題 -->
            <h1>新增案主</h1>

            <!-- 有驗證錯誤時顯示錯誤清單 -->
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

            <!-- 案主新增表單區 -->
            <section class="delivery-staff-card">
                <h2>案主基本資料</h2>

                <!-- 表單以 POST 傳送至 clients，由 ClientController::store() 處理 -->
                <form
                    action="<?= base_url('clients') ?>"
                    method="post"
                    class="client-detail-form"
                >
                    <!-- 產生 CSRF 欄位，供系統驗證表單來源 -->
                    <?= csrf_field() ?>

                    <div class="client-detail-form-grid">
                        <!-- 案主姓名 -->
                        <div class="client-detail-form-field">
                            <label for="ct_name">案主姓名</label>

                            <input
                                type="text"
                                id="ct_name"
                                name="ct_name"
                                value="<?= esc(old('ct_name', ''), 'attr') ?>"
                                maxlength="100"
                                required
                            >
                        </div>

                        <!-- 案主縣市 -->
                        <div class="client-detail-form-field">
                            <label for="city">縣市</label>

                            <select id="city" name="city" required>
                                <option value="">請選擇縣市</option>
                                <?php
                                $cities = [
                                    '臺北市', '新北市', '桃園市', '臺中市', '臺南市', '高雄市',
                                    '基隆市', '新竹市', '嘉義市',
                                    '新竹縣', '苗栗縣', '彰化縣', '南投縣', '雲林縣',
                                    '嘉義縣', '屏東縣', '宜蘭縣', '花蓮縣', '臺東縣',
                                    '澎湖縣', '金門縣', '連江縣',
                                ];
                                ?>

                                <?php foreach ($cities as $cityOption): ?>
                                    <option
                                        value="<?= esc($cityOption, 'attr') ?>"
                                        <?= old('city') === $cityOption ? 'selected' : '' ?>
                                    >
                                        <?= esc($cityOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 案主地址 -->
                        <div class="client-detail-form-field">
                            <label for="ct_addr">案主地址</label>

                            <input
                                type="text"
                                id="ct_addr"
                                name="ct_addr"
                                value="<?= esc(old('ct_addr', ''), 'attr') ?>"
                                maxlength="255"
                                required
                            >
                        </div>

                        <!-- 路線編號必須是整數 -->
                        <div class="client-detail-form-field">
                            <label for="route_no">路線編號</label>

                            <input
                                type="number"
                                id="route_no"
                                name="route_no"
                                value="<?= esc(old('route_no', ''), 'attr') ?>"
                                step="1"
                                required
                            >
                        </div>
                    </div>

                    <!-- 表單操作按鈕 -->
                    <div class="client-detail-form-actions">
                        <!-- 送出表單並新增案主 -->
                        <button type="submit" class="btn btn-primary">
                            儲存案主
                        </button>

                        <!-- 取消新增並回到案主列表 -->
                        <a
                            href="<?= base_url('clients') ?>"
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