<?php
/**
 * 案主列表頁，由 ClientController::index() 傳入資料。
 *
 * @var array<int, array<string, mixed>> $clients
 * @var string $keyword
 * @var \CodeIgniter\Pager\Pager $pager
 * @var int $pageSize
 * @var int[] $pageSizeOptions
 * @var int $currentPage
 * @var int $pageCount
 */

// 僅管理員與工作人員可以新增、匯入、匯出、修改及刪除案主。
$canManageClients = in_array(session()->get('role'), ['admin', 'staff'], true);

// Flashdata 只讀取一次，避免同一請求內重複讀取而遺失顯示內容。
$successMessage = session()->getFlashdata('success');
$errorMessage = session()->getFlashdata('error');

// 將日期時間轉成台灣時間，空值以短橫線顯示。
$formatTaipeiTime = static function ($value): string {
    // 用 empty 檢查資料是否符合接下來操作需要的條件。
    if (empty($value)) {
        return '—';
    }

    return \CodeIgniter\I18n\Time::parse((string) $value, 'UTC')
        ->setTimezone('Asia/Taipei')
        ->format('Y-m-d H:i');
};
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102C3C">
    <title>案主資料管理｜暖途 CareRoute</title>
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout">
    <!-- 系統共用側邊導覽 -->
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>

    <!-- 案主列表主要內容 -->
    <main class="content client-index-page">
        <div class="client-sticky-top">
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

            <div class="client-page-heading">
                <div>
                    <p class="client-page-eyebrow">CLIENT MANAGEMENT</p>
                    <h1>案主資料</h1>
                    <p class="client-page-description">查詢、維護案主基本資料與送餐路線。</p>
                </div>
            </div>

            <!-- 搜尋支援姓名、縣市與地址；Controller 需同步套用下方提供的 index() 方法。 -->
            <form action="<?= base_url('clients') ?>" class="client-search-form" method="get" role="search">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                <label class="sr-only" for="keyword">搜尋案主</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                <input
                    type="search"
                    id="keyword"
                    name="keyword"
                    value="<?= esc($keyword ?? '', 'attr') ?>"
                    placeholder="搜尋姓名、縣市或地址"
                    autocomplete="off"
                >
<?php /* 隱藏欄位把識別值一併提交，後端仍需檢查是否可操作。 */ ?>
                <input type="hidden" name="perPage" value="<?= esc((string) $pageSize, 'attr') ?>">
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                <button type="submit" class="btn btn-primary">搜尋</button>
                <?php if (($keyword ?? '') !== ''): ?>
                    <a href="<?= base_url('clients') ?>" class="btn btn-secondary">清除</a>
                <?php endif; ?>
            </form>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
            <section class="client-list-toolbar" aria-label="案主資料操作">
                <div>
                    <h2>案主名單</h2>
                    <p>可由姓名、縣市或地址快速搜尋。</p>
                </div>
                <div class="client-table-toolbar">
                    <?php if ($canManageClients): ?>
                        <a href="<?= base_url('clients/import') ?>" class="btn btn-secondary">匯入 Excel</a>
                        <a href="<?= base_url('clients/export') ?>" class="btn btn-secondary">匯出 Excel</a>
                        <a href="<?= base_url('clients/create') ?>" class="btn btn-primary">新增案主</a>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <?php if (is_string($successMessage) && $successMessage !== ''): ?>
            <p class="client-notice client-notice-success" role="status"><?= esc($successMessage) ?></p>
        <?php endif; ?>

        <?php if (is_string($errorMessage) && $errorMessage !== ''): ?>
            <p class="client-notice client-notice-error" role="alert"><?= esc($errorMessage) ?></p>
        <?php elseif (is_array($errorMessage) && $errorMessage !== []): ?>
            <div class="client-notice client-notice-error" role="alert">
                <p>操作未完成，請檢查以下內容：</p>
                <ul>
                    <?php foreach ($errorMessage as $message): ?>
                        <li><?= esc((string) $message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
        <section class="client-table-section" aria-labelledby="client-table-title">
            <?php if (! empty($clients)): ?>
                <div class="client-table-scroll" role="region" aria-label="案主資料表格" tabindex="0">
<?php /* 使用表格呈現可按欄位對照的資料。 */ ?>
                    <table class="client-table">
                        <caption id="client-table-title" class="sr-only">案主資料列表</caption>
<?php /* 表頭定義各欄位名稱，供視覺及輔助工具識別。 */ ?>
                        <thead>
                        <tr>
                            <th scope="col">編號</th>
                            <th scope="col">案主姓名</th>
                            <th scope="col">縣市</th>
                            <th scope="col">案主地址</th>
                            <th scope="col">路線</th>
                            <th scope="col">建立時間</th>
                            <th scope="col">更新時間</th>
                            <th scope="col">操作</th>
                        </tr>
                        </thead>
<?php /* 表身放置查詢結果或空資料提示。 */ ?>
                        <tbody>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td data-label="編號"><?= esc((string) ($client['id'] ?? '')) ?></td>
                                <td data-label="案主姓名">
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                                    <button
                                        type="button"
                                        class="client-name-photo-trigger js-photo-preview"
                                        data-photo-url="<?= esc(base_url('clients/' . (int) $client['id'] . '/photo-preview'), 'attr') ?>"
                                    >
                                        <?= esc($client['ct_name'] ?? '未命名') ?>
                                        <span class="client-photo-popover" aria-hidden="true">
<?php /* 載入圖片，並用替代文字提供無法顯示時的資訊。 */ ?>
                                            <img
                                                alt="<?= esc(($client['ct_name'] ?? '案主') . '的照片', 'attr') ?>"
                                                class="client-photo-image"
                                                hidden
                                            >
                                            <span class="client-photo-message">移到姓名上載入照片</span>
                                        </span>
                                    </button>
                                </td>
                                <td data-label="縣市"><?= esc($client['city'] ?? '—') ?></td>
                                <td data-label="案主地址" class="client-address-cell"><?= esc($client['ct_addr'] ?? '—') ?></td>
                                <td data-label="路線">
                                    <?php if (! empty($client['route_no'])): ?>
                                        <span class="client-route-badge">路線 <?= esc($routeNames[$client['route_no']] ?? (string) $client['route_no']) ?></span>
                                    <?php else: ?>
                                        <span class="client-muted">未指派</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="建立時間"><?= esc($formatTaipeiTime($client['b_date'] ?? null)) ?></td>
                                <td data-label="更新時間"><?= esc($formatTaipeiTime($client['e_date'] ?? null)) ?></td>
                                <td data-label="操作">
                                    <div class="action-buttons">
                                        <a class="btn btn-primary" href="<?= base_url('clients/' . (int) $client['id'] . '/details') ?>">詳細資料</a>
                                        <?php if ($canManageClients): ?>
                                            <a class="btn btn-warning" href="<?= base_url('clients/edit/' . (int) $client['id']) ?>">修改</a>
<?php /* 此表單將控制項交給指定端點，提交方式由 method 決定。 */ ?>
                                            <form
                                                action="<?= base_url('clients/delete/' . (int) $client['id']) ?>"
                                                method="post"
                                                class="action-form"
                                                onsubmit="return confirm('確定要將這位案主移至資源回收桶嗎？')"
                                            >
                                                <?= csrf_field() ?>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                                                <button type="submit" class="btn btn-danger">刪除</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- 分頁控制保留搜尋條件，變更每頁筆數時自動回到第 1 頁。 -->
                <div class="client-pagination-toolbar">
<?php /* 此表單將控制項交給指定端點，提交方式由 method 決定。 */ ?>
                    <form action="<?= base_url('clients') ?>" method="get" class="client-pagination-form" id="client-pagination-form">
<?php /* 隱藏欄位把識別值一併提交，後端仍需檢查是否可操作。 */ ?>
                        <input type="hidden" name="keyword" value="<?= esc($keyword ?? '', 'attr') ?>">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="client-page-size">每頁顯示</label>
<?php /* 下拉選單顯示可選值，提交選項的 value。 */ ?>
                        <select id="client-page-size" name="perPage">
                            <?php foreach ($pageSizeOptions as $option): ?>
                                <option value="<?= esc((string) $option, 'attr') ?>" <?= (int) $pageSize === (int) $option ? 'selected' : '' ?>>
                                    <?= esc((string) $option) ?> 筆
                                </option>
                            <?php endforeach; ?>
                        </select>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label for="page_clients">跳到第</label>
<?php /* 輸入欄位使用 name 作為提交的鍵名。 */ ?>
                        <input
                            type="number"
                            id="page_clients"
                            name="page_clients"
                            min="1"
                            max="<?= max(1, (int) $pageCount) ?>"
                            value="<?= max(1, (int) $currentPage) ?>"
                            required
                        >
                        <span>頁，共 <?= max(1, (int) $pageCount) ?> 頁</span>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
                        <button type="submit" class="client-page-submit">跳轉</button>
                    </form>
                </div>
                <?= isset($pager) ? $pager->links('clients', 'client_numbers') : '' ?>
            <?php else: ?>
                <div class="client-empty-state">
                    <h3><?= ($keyword ?? '') !== '' ? '找不到符合的案主' : '目前沒有案主資料' ?></h3>
                    <p><?= ($keyword ?? '') !== '' ? '請調整姓名、縣市或地址關鍵字後再搜尋。' : '新增案主後，資料會顯示在這裡。' ?></p>
                    <?php if ($canManageClients && ($keyword ?? '') === ''): ?>
                        <a href="<?= base_url('clients/create') ?>" class="btn btn-primary">新增案主</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<!-- 案主姓名照片預覽沿用現有 JS。 -->
<script src="<?= base_url('js/client-detail.js?v=4') ?>" defer></script>
<?php /* 由這裡載入或執行本頁需要的瀏覽器程式。 */ ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pageSize = document.getElementById('client-page-size');
    if (pageSize) {
        pageSize.addEventListener('change', function () {
            const pageInput = this.form.querySelector('[name="page_clients"]');
            if (pageInput) pageInput.value = '1';
            this.form.requestSubmit();
        });
    }

});
</script>
</body>
</html>
