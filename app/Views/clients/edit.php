<?php
/**
 * 案主修改表單由 ClientController::edit() 傳入。
 *
 * @var array<string, mixed> $client
 */
$client = is_array($client ?? null) ? $client : [];

$cityOptions = [
    '臺北市', '新北市', '桃園市', '臺中市', '臺南市', '高雄市',
    '基隆市', '新竹市', '嘉義市',
    '新竹縣', '苗栗縣', '彰化縣', '南投縣', '雲林縣',
    '嘉義縣', '屏東縣', '宜蘭縣', '花蓮縣', '臺東縣',
    '澎湖縣', '金門縣', '連江縣',
];

$currentRole = session()->get('role') ?? '';
$roleLabels = [
    'admin' => '系統管理員',
    'staff' => '工作人員',
    'viewer' => '唯讀使用者',
];
$currentUsername = session()->get('username') ?? '未取得帳號';
$currentDisplayName = session()->get('display_name') ?: $currentUsername;
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';
$canManageClients = in_array($currentRole, ['admin', 'staff'], true);

// 驗證錯誤用 errors 儲存；一般操作錯誤用 error 儲存。
$errors = session()->getFlashdata('errors') ?? [];
$errors = is_array($errors) ? $errors : [];
$errorMessage = session()->getFlashdata('error');
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>修改案主資料｜暖途 CareRoute</title>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout">
    <!-- 系統側邊導覽 -->
    <aside class="sidebar">
        <h2>暖途 CareRoute</h2>
        <nav aria-label="主要導覽">
            <a href="<?= base_url('/') ?>">首頁</a>
            <details class="sidebar-menu-group" open>
                <summary>案主管理</summary>
                <div class="sidebar-submenu">
                    <a class="active" href="<?= base_url('clients') ?>">案主資料</a>
                    <?php if ($canManageClients): ?>
                        <a href="<?= base_url('clients/create') ?>">新增案主</a>
                    <?php endif; ?>
                </div>
            </details>
            <details class="sidebar-menu-group">
                <summary>送餐員管理</summary>
                <div class="sidebar-submenu">
                    <a href="<?= base_url('delivery_staff') ?>">送餐員資料</a>
                    <?php if ($canManageClients): ?>
                        <a href="<?= base_url('delivery-routes') ?>">路線指派</a>
                    <?php endif; ?>
                </div>
            </details>
            <?php if ($canManageClients): ?>
                <a href="<?= base_url('route-planner') ?>">地圖總覽</a>
            <?php endif; ?>
            <a href="<?= base_url('clients/trash') ?>">資源回收桶</a>
        </nav>

        <div class="sidebar-footer">
            <details class="sidebar-settings">
                <summary class="sidebar-settings-trigger">個人設定</summary>
                <div class="sidebar-settings-panel">
                    <div class="sidebar-account-info">
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">登入帳號</span>
                            <strong class="sidebar-account-value"><?= esc($currentUsername) ?></strong>
                        </p>
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">顯示名稱</span>
                            <strong class="sidebar-account-value"><?= esc($currentDisplayName) ?></strong>
                        </p>
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">角色</span>
                            <strong class="sidebar-account-value"><?= esc($currentRoleLabel) ?></strong>
                        </p>
                    </div>
                    <a class="sidebar-settings-link" href="<?= base_url('change-password') ?>">更新密碼</a>
                    <form action="<?= base_url('logout') ?>" method="post" class="sidebar-logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="sidebar-logout-button">登出</button>
                    </form>
                </div>
            </details>
        </div>
    </aside>

    <!-- 修改案主表單 -->
    <main class="content">
        <section class="client-detail-page client-edit-page">
            <nav class="page-breadcrumb" aria-label="麵包屑導覽">
                <a href="<?= base_url('/') ?>">首頁</a>
                <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
                <a href="<?= base_url('clients') ?>">案主資料</a>
                <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
                <span aria-current="page">修改案主</span>
            </nav>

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

            <form
                action="<?= base_url('clients/update/' . (int) ($client['id'] ?? 0)) ?>"
                method="post"
                class="client-detail-form"
            >
                <?= csrf_field() ?>

                <p class="client-edit-id">案主編號：<strong><?= esc((string) ($client['id'] ?? '')) ?></strong></p>

                <div class="client-detail-form-grid">
                    <div class="client-detail-form-field">
                        <label for="ct_name">案主姓名</label>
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
                        <label for="city">縣市</label>
                        <?php $selectedCity = old('city', $client['city'] ?? ''); ?>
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
                        <label for="ct_addr">案主地址</label>
                        <input
                            type="text"
                            id="ct_addr"
                            name="ct_addr"
                            value="<?= esc(old('ct_addr', $client['ct_addr'] ?? ''), 'attr') ?>"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="route_no">路線編號</label>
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
                    <button type="submit" class="btn btn-primary">儲存修改</button>
                    <a href="<?= base_url('clients') ?>" class="btn btn-secondary">取消</a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
