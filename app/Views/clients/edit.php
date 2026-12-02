<?php
/**
 * 案主修改表單由 ClientController::edit() 傳入。
 *
 * @var array<string, mixed> $client
 */
$client = is_array($client ?? null) ? $client : [];

// 整理 $cityOptions使用的欄位與值。
$cityOptions = [
    '臺北市', '新北市', '桃園市', '臺中市', '臺南市', '高雄市',
    '基隆市', '新竹市', '嘉義市',
    '新竹縣', '苗栗縣', '彰化縣', '南投縣', '雲林縣',
    '嘉義縣', '屏東縣', '宜蘭縣', '花蓮縣', '臺東縣',
    '澎湖縣', '金門縣', '連江縣',
];

// 執行組好的查詢。
$currentRole = session()->get('role') ?? '';
// 整理 $roleLabels使用的欄位與值。
$roleLabels = [
    'admin' => '系統管理員',
    'staff' => '工作人員',
    'viewer' => '唯讀使用者',
];
// 執行組好的查詢。
$currentUsername = session()->get('username') ?? '未取得帳號';
// 執行組好的查詢。
$currentDisplayName = session()->get('display_name') ?: $currentUsername;
// 有值時沿用原資料，缺值時才以預設值填入 $currentRoleLabel。
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';
$canManageClients = in_array($currentRole, ['admin', 'staff'], true);

// 驗證錯誤用 errors 儲存；一般操作錯誤用 error 儲存。
$errors = session()->getFlashdata('errors') ?? [];
// 取得本步驟後續使用的驗證或操作訊息。
$errors = is_array($errors) ? $errors : [];
$errorMessage = session()->getFlashdata('error');
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>修改案主資料｜暖途 CareRoute</title>
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
<?php /* 由這裡載入或執行本頁需要的瀏覽器程式。 */ ?>
    <script src="<?= base_url('js/client-geocode.js') ?>" defer></script>
</head>
<body>
<div class="layout">
    <!-- 系統側邊導覽 -->
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>

    <!-- 修改案主表單 -->
    <main class="content">
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
        <section class="client-detail-page client-edit-page">
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <p class="client-page-eyebrow">CLIENT PROFILE</p>
            <h1>修改案主資料</h1>
            <p class="client-page-description">更新案主基本資料與所屬餐線。</p>

            <?php if (is_string($errorMessage) && $errorMessage !== ''): ?>
                <p class="client-notice client-notice-error" role="alert"><?= esc($errorMessage) ?></p>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="client-notice client-notice-error" role="alert">
                    <p>請檢查以下欄位：</p>
                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li><?= esc((string) $message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

<?php /* 此表單將控制項交給指定端點，提交方式由 method 決定。 */ ?>
            <form
                action="<?= base_url('clients/update/' . (int) ($client['id'] ?? 0)) ?>"
                method="post"
                class="client-detail-form"
            >
                <?= csrf_field() ?>

                <p class="client-edit-id">案主編號：<strong><?= esc((string) ($client['id'] ?? '')) ?></strong></p>

                <div class="client-detail-form-grid">
                    <div class="client-detail-form-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="ct_name">案主姓名</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="text"
                            id="ct_name"
                            name="ct_name"
                            value="<?= esc(old('ct_name', $client['ct_name'] ?? ''), 'attr') ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="city">縣市</label>
                        <?php $selectedCity = old('city', $client['city'] ?? ''); ?>
<?php /* 下拉選單顯示可選值，提交選項的 value。 */ ?>
                        <select id="city" name="city" required>
                            <option value="">請選擇縣市</option>
                            <?php foreach ($cityOptions as $cityOption): ?>
                                <option
                                    value="<?= esc($cityOption, 'attr') ?>"
                                    <?= $selectedCity === $cityOption ? 'selected' : '' ?>
                                ><?= esc($cityOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="client-detail-form-field is-wide">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="ct_addr">案主地址</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="text"
                            id="ct_addr"
                            data-geocode-url="<?= esc(site_url('clients/geocode'), 'attr') ?>"
                            data-geocode-token="<?= esc(csrf_token(), 'attr') ?>"
                            data-geocode-city="<?= esc($client['city'] ?? '', 'attr') ?>"
                            name="ct_addr"
                            value="<?= esc(old('ct_addr', $client['ct_addr'] ?? ''), 'attr') ?>"
                            maxlength="255"
                            required
                        >
                            <output data-geocode-status aria-live="polite"><?php if (isset($client['latitude'], $client['longitude'])): ?>緯度 <?= esc($client['latitude']) ?>，經度 <?= esc($client['longitude']) ?><?php endif ?></output>
                    </div>

                    <div class="client-detail-form-field">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="route_no">路線編號</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="number"
                            id="route_no"
                            name="route_no"
                            value="<?= esc(old('route_no', $client['route_no'] ?? ''), 'attr') ?>"
                            min="1"
                            step="1"
                            required
                        >
                    </div>
                </div>

                <div class="client-detail-form-actions">
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                    <button type="submit" class="btn btn-primary">儲存修改</button>
                    <a href="<?= base_url('clients') ?>" class="btn btn-secondary">取消</a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
