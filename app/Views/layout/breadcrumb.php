<?php
$path = trim(service('request')->getUri()->getRoutePath(), '/');
$parts = explode('/', $path);
$group = $parts[0];
$courier = session()->get('role') === 'courier';
$home = $courier ? 'operations' : '';
$items = $path === 'login' ? [] : [[$home, $courier ? '我的配送任務' : '首頁']];
$parent = null;
$label = match ($group) {
    'login' => '登入',
    'change-password' => '個人設定',
    '' => null,
    'clients' => match (true) {
        $path === 'clients' => '案主資料',
        $path === 'clients/create' => '新增案主',
        $path === 'clients/import/preview' => '匯入預覽',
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
        $path === 'operations/map' => '即時地圖',
        isset($parts[1]) => '任務 #' . $parts[1],
        isset($client) && $client => '案主錨點',
        default => $title ?? ($courier ? null : '配送任務'),
    },
    'smarty-demo' => 'Smarty 測試',
    default => '目前頁面',
};
if ($group === 'clients' && $path !== 'clients') {
    $parent = ['clients', '案主資料'];
} elseif ($group === 'delivery_staff' && $path !== 'delivery_staff') {
    $parent = ['delivery_staff', '送餐員管理'];
} elseif ($group === 'delivery-routes') {
    $parent = ['delivery_staff', '送餐員管理'];
} elseif ($group === 'route-planner') {
    $parent = ['operations/map', '即時地圖'];
} elseif ($group === 'trash' && $path !== 'trash') {
    $parent = ['trash', '資源回收桶'];
} elseif ($group === 'operations' && $path !== 'operations/map' && !$courier && $label !== '配送任務') {
    $parent = isset($client) && $client ? ['clients/' . $client['id'] . '/details', '案主詳細資料'] : ['operations', '配送任務'];
}
if ($path === 'clients/import/preview') {
    $items[] = $parent;
    $parent = ['clients/import', '匯入 Excel'];
} elseif ($group === 'delivery-routes' && $path !== 'delivery-routes') {
    $items[] = $parent;
    $parent = ['delivery-routes', '路線指派'];
} elseif ($courier && $path === 'operations' && !isset($parts[1])) {
    $label = null;
}
if ($parent !== null) {
    $items[] = $parent;
}
if ($label !== null) {
    $items[] = [null, $label];
}
?>
<nav class="page-breadcrumb" aria-label="麵包屑導覽">
    <?php foreach ($items as $index => [$url, $text]): ?>
        <?php if ($index > 0): ?><span class="page-breadcrumb-separator" aria-hidden="true">›</span><?php endif ?>
        <?php if ($index === array_key_last($items)): ?><span aria-current="page"><?= esc($text) ?></span>
        <?php else: ?><a href="<?= esc(site_url($url), 'attr') ?>"><?= esc($text) ?></a><?php endif ?>
    <?php endforeach ?>
</nav>
