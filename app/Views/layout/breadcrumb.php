<?php
// 先取目前路由相對路徑，再拆出主要區域與頁面識別。
$path = trim(service('request')->getUri()->getRoutePath(), '/');
$parts = explode('/', $path);
$group = $parts[0];
// 執行組好的查詢。
$courier = session()->get('role') === 'courier';
$home = $courier ? 'operations' : '';
// 送餐員以任務列表為起點，登入頁則單獨顯示目前頁。
$items = $path === 'login' ? [] : [[$home, $courier ? '我的配送任務' : '首頁']];
$parent = null;
// 依頁面用途選擇末層名稱，過程不必查資料庫。
$label = match ($group) {
    'login' => '登入',
    'change-password' => '個人設定',
    '' => null,
    'clients' => match (true) {
        // 取得本步驟後續使用的目標路徑。
        $path === 'clients' => '案主資料',
        // 取得本步驟後續使用的目標路徑。
        $path === 'clients/create' => '新增案主',
        // 取得本步驟後續使用的目標路徑。
        $path === 'clients/import/preview' => '匯入預覽',
        // 取得本步驟後續使用的目標路徑。
        $path === 'clients/import' => '匯入 Excel',
        ($parts[1] ?? '') === 'edit' => '編輯案主',
        ($parts[2] ?? '') === 'details' => '案主詳細資料',
        default => '案主資料操作',
    },
    'delivery_staff' => match ($parts[2] ?? $parts[1] ?? '') {
        '' => '送餐員管理', 'create' => '新增送餐員', 'edit' => '編輯送餐員',
        'routes' => '送餐員路線指派', 'detail' => '送餐員詳細資料', default => '送餐員資料操作',
    },
    'delivery-routes' => $path === 'delivery-routes' ? '路線指派' : '路線站序',
    'route-planner' => '餐線規劃地圖',
    'trash' => $path === 'trash' ? '資源回收桶' : '確認永久刪除',
    'operations' => match (true) {
        // 取得本步驟後續使用的目標路徑。
        $path === 'operations/map' => '即時地圖',
        isset($parts[1]) => '任務 #' . $parts[1],
        isset($client) && $client => '案主錨點',
        default => $title ?? ($courier ? null : '配送任務'),
    },
    'smarty-demo' => 'Smarty 測試',
    default => '目前頁面',
};
// 依路由群組補上可以點擊的上層頁面。
if ($group === 'clients' && $path !== 'clients') {
    // 整理 $parent使用的欄位與值。
    $parent = ['clients', '案主資料'];
} elseif ($group === 'delivery_staff' && $path !== 'delivery_staff') {
    // 整理 $parent使用的欄位與值。
    $parent = ['delivery_staff', '送餐員管理'];
} elseif ($group === 'delivery-routes') {
    // 整理 $parent使用的欄位與值。
    $parent = ['delivery_staff', '送餐員管理'];
} elseif ($group === 'route-planner') {
    // 整理 $parent使用的欄位與值。
    $parent = ['operations/map', '即時地圖'];
} elseif ($group === 'trash' && $path !== 'trash') {
    // 整理 $parent使用的欄位與值。
    $parent = ['trash', '資源回收桶'];
} elseif ($group === 'operations' && $path !== 'operations/map' && !$courier && $label !== '配送任務') {
    $parent = isset($client) && $client ? ['clients/' . $client['id'] . '/details', '案主詳細資料'] : ['operations', '配送任務'];
}
// 匯入預覽與站序頁各補一層，保留原操作的返回路徑。
if ($path === 'clients/import/preview') {
    $items[] = $parent;
    // 整理 $parent使用的欄位與值。
    $parent = ['clients/import', '匯入 Excel'];
} elseif ($group === 'delivery-routes' && $path !== 'delivery-routes') {
    $items[] = $parent;
    // 整理 $parent使用的欄位與值。
    $parent = ['delivery-routes', '路線指派'];
} elseif ($courier && $path === 'operations' && !isset($parts[1])) {
    $label = null;
}
if ($parent !== null) {
    $items[] = $parent;
}
// 目前頁名稱只作為文字標示，連結由前幾層提供。
if ($label !== null) {
    $items[] = [null, $label];
}
?>
<?php /* 將相關導覽連結集中，輔助工具可依標籤區分用途。 */ ?>
<nav class="page-breadcrumb" aria-label="麵包屑導覽">
    <?php foreach ($items as $index => [$url, $text]): ?>
        <?php if ($index > 0): ?><span class="page-breadcrumb-separator" aria-hidden="true">›</span><?php endif ?>
        <?php if ($index === array_key_last($items)): ?><span aria-current="page"><?= esc($text) ?></span>
        <?php else: ?><a href="<?= esc(site_url($url), 'attr') ?>"><?= esc($text) ?></a><?php endif ?>
    <?php endforeach ?>
</nav>
