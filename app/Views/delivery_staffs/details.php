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
    // 透過 trim 統一 $value的型態或寫法。
    $value = trim((string) ($value ?? ''));

    return $value !== '' ? $value : $fallback;
};

// 取得登入者資訊。
$currentUsername = session()->get('username') ?? '未取得帳號';
// 執行組好的查詢。
$currentDisplayName = session()->get('display_name') ?: $currentUsername;

// 整理 $roleLabels使用的欄位與值。
$roleLabels = [
    'admin'  => '系統管理員',
    'staff'  => '工作人員',
    'viewer' => '唯讀使用者',
];

// 執行組好的查詢。
$currentRole = session()->get('role') ?? '';
// 有值時沿用原資料，缺值時才以預設值填入 $currentRoleLabel。
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

// 只有管理員與工作人員可以使用管理操作。
$canManageStaff = in_array($currentRole, ['admin', 'staff'], true);

// 將資料庫時間轉換成台灣時間。
$formatTaipeiTime = static function ($value): string {
    // 用 empty 檢查資料是否符合接下來操作需要的條件。
    if (empty($value)) {
        return '尚未記錄';
    }

    // 此區段可能失敗，由對應的例外分支處理。
    try {
        return \CodeIgniter\I18n\Time::parse((string) $value, 'UTC')
            ->setTimezone('Asia/Taipei')
            ->format('Y-m-d H:i:s');
    } catch (\Throwable $exception) {
        return '時間格式不正確';
    }
};

// 有值時沿用原資料，缺值時才以預設值填入 $createdAtTaipei。
$createdAtTaipei = $formatTaipeiTime($staff['created_at'] ?? null);
// 有值時沿用原資料，缺值時才以預設值填入 $updatedAtTaipei。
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
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= esc(base_url('css/style.css')) ?>">
    <title>送餐員詳細資料｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    <!-- 系統側邊導覽 -->
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>

    <!-- 頁面主要內容 -->
    <main class="content">
        <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

        <h1>送餐員詳細資料：<?= esc($staffName) ?></h1>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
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