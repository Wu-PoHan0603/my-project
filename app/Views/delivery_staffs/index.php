<?php

/**
 * 以下變數由 ClientController::index() 傳入。
 *
 * @var int $pageSize
 * @var int[] $pageSizeOptions
 * @var int $currentPage
 * @var int $pageCount
 * @var string $keyword
 */

use League\Uri\BaseUri;

// 管理員與工作人員可以新增、匯入及匯出案主資料
$canManageClients = in_array(
    // 執行組好的查詢。
    session()->get('role'),
    ['admin', 'staff'],
    true
);
// Controller 會傳入送餐員清單 $staffList
/** @var array $staffList */

// 確認送餐員清單是陣列；沒有收到資料時使用空陣列
$staffList = is_array($staffList ?? null) ? $staffList : [];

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
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">

    <!-- 設定頁面在不同視窗尺寸下的顯示方式 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 載入專案共用 CSS -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

    <!-- 設定瀏覽器分頁標題 -->
    <title>送餐員資料</title>
</head>

<body>
    <!-- 整頁版面容器：排列側邊欄與主要內容 -->
    <div class="layout">

        <!-- 系統左側導覽欄 -->
        <?= view('layout/sidebar', [], ['saveData' => false]) ?>

        <!-- 網頁右側的主要內容 -->
        <main class="content">

            <!-- 頁面麵包屑導覽 -->
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <!-- 頁面主標題 -->
            <h1>送餐員資料</h1>

            <!-- 顯示新增成功訊息 -->
            <?php $successMessage = session()->getFlashdata('success'); ?>
            <?php if (is_string($successMessage) && $successMessage !== ''): ?>
                <p class="message-success">
                    <?= esc($successMessage) ?>
                </p>
            <?php endif; ?>

            <!-- 顯示操作錯誤訊息 -->
            <?php $errorMessage = session()->getFlashdata('error'); ?>
            <?php if (is_string($errorMessage) && $errorMessage !== ''): ?>
                <p class="message-error">
                    <?= esc($errorMessage) ?>
                </p>
            <?php endif; ?>

            <!-- 送餐員資料列表區 -->
            <section class="delivery-staff-section">

                <!-- 列表標題與新增按鈕並排 -->
                <div class="delivery-staff-list-heading">
                    <h2>送餐員資料列表</h2>

                    <!-- 前往獨立的新增送餐員頁面 -->
                    <div class="delivery-staff-toolbar">
                        <a
                            href="<?= base_url('delivery_staff/create') ?>"
                            class="btn btn-danger"
                        >
                            新增送餐員
                        </a>
                    </div>
                </div>

                <!-- 有送餐員資料時顯示表格 -->
                <?php if (! empty($staffList)): ?>
<?php /* 使用表格呈現可按欄位對照的資料。 */ ?>
                    <table class="delivery-staff-table">
<?php /* 表頭定義各欄位名稱，供視覺及輔助工具識別。 */ ?>
                        <thead>
                            <tr>
                                <th>編號</th>
                                <th>送餐員姓名</th>
                                <th>聯絡電話</th>
                                <th>地址</th>
                                <th>狀態</th>
                                <th>建立時間</th>
                                <th>修改時間</th>
                                <th>操作</th>
                            </tr>
                        </thead>

<?php /* 表身放置查詢結果或空資料提示。 */ ?>
                        <tbody>
                            <!-- 逐筆輸出 Controller 傳入的送餐員資料 -->
                            <?php foreach ($staffList as $staff): ?>
                                <?php
                                // 建立時間預設顯示「尚未記錄」
                                $createdAtTaipei = '尚未記錄';

                                // 有建立時間時，將資料庫 UTC 時間轉成台灣時間
                                if (! empty($staff['created_at'])) {
                                    $createdAtTaipei = \CodeIgniter\I18n\Time::parse(
                                        $staff['created_at'],
                                        'UTC'
                                    )
                                        ->setTimezone('Asia/Taipei')
                                        ->format('Y-m-d H:i:s');
                                }

                                // 修改時間預設顯示「尚未記錄」
                                $updatedAtTaipei = '尚未記錄';

                                // 有修改時間時，將資料庫 UTC 時間轉成台灣時間
                                if (! empty($staff['updated_at'])) {
                                    $updatedAtTaipei = \CodeIgniter\I18n\Time::parse(
                                        $staff['updated_at'],
                                        'UTC'
                                    )
                                        ->setTimezone('Asia/Taipei')
                                        ->format('Y-m-d H:i:s');
                                }

                                // 將資料庫的 1/0 狀態轉成中文
                                $statusLabel = (int) ($staff['is_active'] ?? 0) === 1
                                    ? '啟用'
                                    : '停用';
                                ?>

                                <tr>
                                    <!-- 顯示送餐員編號 -->
                                    <td><?= esc((string) ($staff['id'] ?? '')) ?></td>

                                    <!-- 顯示送餐員姓名 -->
                                    <td><?= esc($staff['staff_name'] ?? '尚未填寫') ?></td>

                                    <!-- 顯示聯絡電話 -->
                                    <td><?= esc($staff['phone'] ?? '尚未填寫') ?></td>

                                    <!-- 顯示地址 -->
                                    <td><?= esc($staff['address'] ?? '尚未填寫') ?></td>

                                    <!-- 顯示啟用或停用狀態 -->
                                    <td><?= esc($statusLabel) ?></td>

                                    <!-- 顯示轉換成台灣時間的建立時間 -->
                                    <td><?= esc($createdAtTaipei) ?></td>

                                    <!-- 顯示轉換成台灣時間的修改時間 -->
                                    <td><?= esc($updatedAtTaipei) ?></td>

                                    <!-- 操作欄：查看、修改或刪除這位送餐員 -->
                                    <td>
                                        <div class="action-buttons">

                                            <!-- 前往這位送餐員的詳細資料頁 -->
                                            <a
                                                class="btn btn-primary"
                                                href="<?= base_url(
                                                    'delivery_staff/'
                                                    . $staff['id']
                                                    . '/detail'
                                                ) ?>"
                                            >
                                                詳細資料
                                            </a>

                                            <!-- 前往路線指派頁 -->
                                            <a
                                                class="btn btn-warning"
                                                href="<?= base_url('delivery-routes') ?>"
                                            >
                                                指派路線
                                            </a>

                                            <!-- 前往這位送餐員的修改表單 -->
                                            <a
                                                class="btn btn-warning"
                                                href="<?= base_url(
                                                    'delivery_staff/'
                                                    . $staff['id']
                                                    . '/edit'
                                                ) ?>"
                                            >
                                                修改
                                            </a>

                                            <!-- 刪除會改變資料庫，所以使用 POST 表單 -->
                                            <form
                                                action="<?= base_url(
                                                    'delivery_staff/delete/'
                                                    . $staff['id']
                                                ) ?>"
                                                method="post"
                                                class="action-form"
                                                onsubmit="return confirm('確定要將這位送餐員移至資源回收桶嗎？')"
                                            >
                                                <!-- 產生 CSRF Token，供系統驗證表單來源 -->
                                                <?= csrf_field() ?>

                                                <!-- 送出刪除請求 -->
                                                <button type="submit" class="btn btn-danger">
                                                    刪除
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <!-- 清單為空時顯示提示文字 -->
                <?php else: ?>
                    <p>目前還沒有送餐員資料。</p>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>