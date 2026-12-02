<?php
/**
 * 暖途 CareRoute 首頁。
 * Home Controller 傳入：$greeting、$username、$displayName、$roleLabel。
 */
$username = (string) ($username ?? session()->get('username') ?? '未取得帳號');
// 有值時沿用原資料，缺值時才以預設值填入 $displayName。
$displayName = (string) ($displayName ?? '');
if ($displayName === '') {
    // 執行組好的查詢。
    $displayName = (string) (session()->get('display_name') ?: $username);
}
// 有值時沿用原資料，缺值時才以預設值填入 $roleLabel。
$roleLabel = (string) ($roleLabel ?? '未設定角色');
// 執行組好的查詢。
$currentRole = (string) (session()->get('role') ?? '');
$canManage = in_array($currentRole, ['admin', 'staff'], true);
// 有值時沿用原資料，缺值時才以預設值填入 $greeting。
$greeting = (string) ($greeting ?? '您好');

// 整理 $clientCards使用的欄位與值。
$clientCards = [
    [
        'icon' => '案',
        'title' => '案主資料',
        'description' => '查詢案主名單，查看基本資料與照護資訊。',
        'url' => base_url('clients'),
        'action' => '開啟案主資料',
        'class' => 'home-card-client',
    ],
];

if ($canManage) {
    $clientCards[] = [
        'icon' => '＋',
        'title' => '新增案主',
        'description' => '建立新的案主基本資料。',
        'url' => base_url('clients/create'),
        'action' => '建立案主資料',
        'class' => 'home-card-create',
    ];
}

// 整理 $deliveryCards使用的欄位與值。
$deliveryCards = [
    [
        'icon' => '員',
        'title' => '送餐員資料',
        'description' => '查看送餐員名單、聯絡資訊與服務狀態。',
        'url' => base_url('delivery_staff'),
        'action' => '開啟送餐員資料',
        'class' => 'home-card-staff',
    ],
];

if ($canManage) {
    $deliveryCards[] = [
        'icon' => '圖',
        'title' => '即時地圖',
        'description' => '查看配送中的位置與停靠狀態。',
        'url' => site_url('operations/map'),
        'action' => '開啟即時地圖',
        'class' => 'home-card-map',
    ];
    $deliveryCards[] = [
        'icon' => '線',
        'title' => '配送任務',
        'description' => '指派並追蹤每日配送任務。',
        'url' => site_url('operations'),
        'action' => '開啟配送任務',
        'class' => 'home-card-route',
    ];
}

?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>首頁｜暖途 CareRoute</title>
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout home-layout">
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>

<?php /* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 */ ?>
    <main class="content home-dashboard">
        <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
        <section class="home-welcome">
            <div>
                <p class="home-welcome-eyebrow">CARE ROUTE WORKSPACE</p>
                <h1><?= esc($greeting) ?>，<?= esc($displayName) ?></h1>
                <p>歡迎回到暖途智慧照護暨送餐管理系統。從下方選擇要處理的工作。</p>
            </div>
            <div class="home-welcome-mark" aria-hidden="true">暖途</div>
        </section>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
        <section class="home-feature-section" aria-labelledby="client-tools-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="client-tools-title">案主管理</h2>
                    <p>案主名單與基本資料</p>
                </div>
            </div>
            <div class="home-feature-grid">
                <?php foreach ($clientCards as $card): ?>
                    <a class="home-feature-card <?= esc($card['class'], 'attr') ?>" href="<?= esc($card['url'], 'attr') ?>">
                        <span class="home-feature-icon" aria-hidden="true"><?= esc($card['icon']) ?></span>
                        <span class="home-feature-card-copy">
                            <strong><?= esc($card['title']) ?></strong>
                            <span><?= esc($card['description']) ?></span>
                        </span>
                        <span class="home-feature-action"><?= esc($card['action']) ?> <span aria-hidden="true">→</span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
        <section class="home-feature-section" aria-labelledby="delivery-tools-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="delivery-tools-title">送餐與路線</h2>
                    <p>送餐員名單、餐線指派與地圖總覽</p>
                </div>
            </div>
            <div class="home-feature-grid">
                <?php foreach ($deliveryCards as $card): ?>
                    <a class="home-feature-card <?= esc($card['class'], 'attr') ?>" href="<?= esc($card['url'], 'attr') ?>">
                        <span class="home-feature-icon" aria-hidden="true"><?= esc($card['icon']) ?></span>
                        <span class="home-feature-card-copy">
                            <strong><?= esc($card['title']) ?></strong>
                            <span><?= esc($card['description']) ?></span>
                        </span>
                        <span class="home-feature-action"><?= esc($card['action']) ?> <span aria-hidden="true">→</span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <footer class="home-page-footer">
            <span>暖途 CareRoute</span>
            <span>讓每一份關懷，準確抵達。</span>
        </footer>
    </main>
</div>
</body>
</html>
