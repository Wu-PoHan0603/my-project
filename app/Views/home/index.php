<?php
/**
 * 暖途 CareRoute 首頁。
 * Home Controller 傳入：$greeting、$username、$displayName、$roleLabel。
 */
$username = (string) ($username ?? session()->get('username') ?? '未取得帳號');
$displayName = (string) ($displayName ?? '');
if ($displayName === '') {
    $displayName = (string) (session()->get('display_name') ?: $username);
}
$roleLabel = (string) ($roleLabel ?? '未設定角色');
$currentRole = (string) (session()->get('role') ?? '');
$canManage = in_array($currentRole, ['admin', 'staff'], true);
$greeting = (string) ($greeting ?? '您好');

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
        'title' => '地圖總覽',
        'description' => '依縣市與餐線查看案主位置及配送路線。',
        'url' => base_url('route-planner'),
        'action' => '開啟地圖總覽',
        'class' => 'home-card-map',
    ];
    $deliveryCards[] = [
        'icon' => '線',
        'title' => '路線指派',
        'description' => '管理送餐員負責的路線。',
        'url' => base_url('delivery-routes'),
        'action' => '管理路線指派',
        'class' => 'home-card-route',
    ];
}

$otherCards = [
    [
        'icon' => '回',
        'title' => '資源回收桶',
        'description' => '查看已移除的案主資料，並依權限進行還原。',
        'url' => base_url('clients/trash'),
        'action' => '查看回收桶',
        'class' => 'home-card-trash',
    ],
];
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>首頁｜暖途 CareRoute</title>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout home-layout">
    <aside class="sidebar">
        <h2>暖途 CareRoute</h2>
        <nav aria-label="主要導覽">
            <a class="home-nav-current" href="<?= base_url('/') ?>" aria-current="page">首頁</a>

            <details class="sidebar-menu-group">
                <summary>案主管理</summary>
                <div class="sidebar-submenu">
                    <a href="<?= base_url('clients') ?>">案主資料</a>
                    <?php if ($canManage): ?>
                        <a href="<?= base_url('clients/create') ?>">新增案主</a>
                    <?php endif; ?>
                    <a href="<?= base_url('clients/trash') ?>">資源回收桶</a>
                </div>
            </details>

            <details class="sidebar-menu-group">
                <summary>送餐員管理</summary>
                <div class="sidebar-submenu">
                    <a href="<?= base_url('delivery_staff') ?>">送餐員資料</a>
                    <?php if ($canManage): ?>
                        <a href="<?= base_url('delivery-routes') ?>">路線指派</a>
                        <a href="<?= base_url('route-planner') ?>">地圖總覽</a>
                    <?php endif; ?>
                </div>
            </details>
        </nav>

        <div class="sidebar-footer">
            <details class="sidebar-settings">
                <summary class="sidebar-settings-trigger">個人設定</summary>
                <div class="sidebar-settings-panel">
                    <div class="sidebar-account-info">
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">登入帳號</span>
                            <strong class="sidebar-account-value"><?= esc($username) ?></strong>
                        </p>
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">顯示名稱</span>
                            <strong class="sidebar-account-value"><?= esc($displayName) ?></strong>
                        </p>
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">角色</span>
                            <strong class="sidebar-account-value"><?= esc($roleLabel) ?></strong>
                        </p>
                    </div>
                    <a href="<?= base_url('change-password') ?>" class="sidebar-settings-link">更新密碼</a>
                    <form action="<?= base_url('logout') ?>" method="post" class="sidebar-logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="sidebar-logout-button">登出</button>
                    </form>
                </div>
            </details>
        </div>
    </aside>

    <main class="content home-dashboard">
        <nav class="page-breadcrumb" aria-label="麵包屑導覽">
            <span aria-current="page">首頁</span>
        </nav>

        <section class="home-welcome">
            <div>
                <p class="home-welcome-eyebrow">CARE ROUTE WORKSPACE</p>
                <h1><?= esc($greeting) ?>，<?= esc($displayName) ?></h1>
                <p>歡迎回到暖途智慧照護暨送餐管理系統。從下方選擇要處理的工作。</p>
            </div>
            <div class="home-welcome-mark" aria-hidden="true">暖途</div>
        </section>

        <section class="home-feature-section" aria-labelledby="client-tools-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="client-tools-title">案主管理</h2>
                    <p>案主名單與基本資料</p>
                </div>
                <a href="<?= base_url('clients') ?>" class="home-section-link">查看全部</a>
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

        <section class="home-feature-section" aria-labelledby="other-tools-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="other-tools-title">其他功能</h2>
                    <p>資料還原與個人帳號設定</p>
                </div>
            </div>
            <div class="home-feature-grid home-feature-grid-compact">
                <?php foreach ($otherCards as $card): ?>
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
