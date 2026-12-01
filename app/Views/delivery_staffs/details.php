<?php
/**
 * Controller 傳入的指定送餐員資料。
 *
 * 支援欄位：
 * id、app_account、staff_name、gender、age、phone、
 * address、route_numbers、hire_date、is_active、
 * created_at、updated_at。
 *
 * @var array $staff
 */

// 確保資料格式正確。
$staff = is_array($staff ?? null) ? $staff : [];

// 統一處理空值，避免頁面出現空白欄位。
$displayValue = static function ($value, string $fallback = '尚未填寫'): string {
    $value = trim((string) ($value ?? ''));

    return $value !== '' ? $value : $fallback;
};

// 取得登入者資訊。
$currentUsername = session()->get('username') ?? '未取得帳號';
$currentDisplayName = session()->get('display_name') ?: $currentUsername;

$roleLabels = [
    'admin'  => '系統管理員',
    'staff'  => '工作人員',
    'viewer' => '唯讀使用者',
];

$currentRole = session()->get('role') ?? '';
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

// 只有管理員與工作人員可以使用管理操作。
$canManageStaff = in_array($currentRole, ['admin', 'staff'], true);

// 將資料庫時間轉換成台灣時間。
$formatTaipeiTime = static function ($value): string {
    if (empty($value)) {
        return '尚未記錄';
    }

    try {
        return \CodeIgniter\I18n\Time::parse((string) $value, 'UTC')
            ->setTimezone('Asia/Taipei')
            ->format('Y-m-d H:i:s');
    } catch (\Throwable $exception) {
        return '時間格式不正確';
    }
};

$createdAtTaipei = $formatTaipeiTime($staff['created_at'] ?? null);
$updatedAtTaipei = $formatTaipeiTime($staff['updated_at'] ?? null);

// 將資料庫狀態轉成中文。
$isActive = (int) ($staff['is_active'] ?? 0) === 1;
$statusLabel = $isActive ? '啟用' : '停用';
$statusClass = $isActive ? 'staff-status-active' : 'staff-status-inactive';

// 取得送餐員姓名，供標題與頁面標題使用。
$staffName = $displayValue($staff['staff_name'] ?? null, '未命名送餐員');
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= esc(base_url('css/style.css')) ?>">
    <title>送餐員詳細資料｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    <!-- 系統側邊導覽 -->
    <aside class="sidebar">
        <h2>案主管理系統</h2>

        <nav aria-label="主要導覽">
            <a href="<?= esc(base_url('/')) ?>">首頁</a>

            <details class="sidebar-menu-group">
                <summary>案主管理</summary>
                <div class="sidebar-submenu">
                    <a href="<?= esc(base_url('clients')) ?>">案主資料</a>
                </div>
            </details>

            <details class="sidebar-menu-group" open>
                <summary>送餐員管理</summary>
                <div class="sidebar-submenu">
                    <a
                        href="<?= esc(base_url('delivery_staff')) ?>"
                        aria-current="page"
                    >
                        送餐員資料
                    </a>

                    <?php if ($canManageStaff): ?>
                        <a href="<?= esc(base_url('delivery-routes')) ?>">
                            路線指派
                        </a>
                        <a href="<?= esc(base_url('route-planner')) ?>">
                            地圖總覽
                        </a>
                    <?php endif; ?>
                </div>
            </details>

            <a href="<?= esc(base_url('clients/trash')) ?>">資源回收桶</a>
        </nav>

        <!-- 登入者資訊與帳號操作 -->
        <div class="sidebar-footer">
            <details class="sidebar-settings">
                <summary class="sidebar-settings-trigger">個人設定</summary>

                <div class="sidebar-settings-panel">
                    <div class="sidebar-account-info">
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">登入帳號</span>
                            <strong class="sidebar-account-value">
                                <?= esc($currentUsername) ?>
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">顯示名稱</span>
                            <strong class="sidebar-account-value">
                                <?= esc($currentDisplayName) ?>
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">角色</span>
                            <strong class="sidebar-account-value">
                                <?= esc($currentRoleLabel) ?>
                            </strong>
                        </p>
                    </div>

                    <a
                        href="<?= esc(base_url('change-password')) ?>"
                        class="sidebar-settings-link"
                    >
                        更新密碼
                    </a>

                    <form
                        action="<?= esc(base_url('logout')) ?>"
                        method="post"
                        class="sidebar-logout-form"
                    >
                        <?= csrf_field() ?>

                        <button type="submit" class="sidebar-logout-button">
                            登出
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </aside>

    <!-- 頁面主要內容 -->
    <main class="content">
        <nav class="page-breadcrumb" aria-label="麵包屑導覽">
            <a href="<?= esc(base_url('/')) ?>">首頁</a>
            <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
            <span>送餐員管理</span>
            <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
            <a href="<?= esc(base_url('delivery_staff')) ?>">送餐員資料</a>
            <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
            <span aria-current="page">詳細資料</span>
        </nav>

        <h1>送餐員詳細資料：<?= esc($staffName) ?></h1>

        <section class="delivery-staff-card" aria-labelledby="staff-detail-title">
            <h2 id="staff-detail-title">基本資料</h2>

            <dl class="client-detail-grid">
                <div class="client-detail-item">
                    <dt>送餐員編號</dt>
                    <dd><?= esc($displayValue($staff['id'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>APP 帳號</dt>
                    <dd><?= esc($displayValue($staff['app_account'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>送餐員姓名</dt>
                    <dd><?= esc($staffName) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>性別</dt>
                    <dd><?= esc($displayValue($staff['gender'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>年齡</dt>
                    <dd><?= esc($displayValue($staff['age'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>聯絡電話</dt>
                    <dd><?= esc($displayValue($staff['phone'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>地址</dt>
                    <dd><?= esc($displayValue($staff['address'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>負責餐線</dt>
                    <dd><?= esc($displayValue($staff['route_numbers'] ?? null, '未指派')) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>到職日</dt>
                    <dd><?= esc($displayValue($staff['hire_date'] ?? null)) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>狀態</dt>
                    <dd>
                        <span class="staff-status <?= esc($statusClass) ?>">
                            <?= esc($statusLabel) ?>
                        </span>
                    </dd>
                </div>

                <div class="client-detail-item">
                    <dt>建立時間（台灣時間）</dt>
                    <dd><?= esc($createdAtTaipei) ?></dd>
                </div>

                <div class="client-detail-item">
                    <dt>修改時間（台灣時間）</dt>
                    <dd><?= esc($updatedAtTaipei) ?></dd>
                </div>
            </dl>

            <div class="client-detail-form-actions">
                <a href="<?= esc(base_url('delivery_staff')) ?>" class="btn btn-secondary">
                    返回送餐員列表
                </a>

                <?php if ($canManageStaff && ! empty($staff['id'])): ?>
                    <a
                        href="<?= esc(base_url('delivery_staff/' . (int) $staff['id'] . '/edit')) ?>"
                        class="btn btn-primary"
                    >
                        修改資料
                    </a>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>