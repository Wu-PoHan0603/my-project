<?php
// 同一組側欄交給 PHP 與 Smarty 使用，在這裡依角色配置可見入口。
$accountRole = (string) session()->get('role');
// 整理 $sections使用的欄位與值。
$sections = [
    '' => '首頁',
    'clients' => '案主管理',
    'delivery_staff' => '送餐員管理',
];
// 用 in_array 檢查資料是否符合接下來操作需要的條件。
if (in_array($accountRole, ['admin', 'staff'], true)) {
    $sections['operations'] = '配送任務';
    $sections['operations/map'] = '即時地圖';
} elseif ($accountRole === 'courier') {
    // 整理 $sections使用的欄位與值。
    $sections = ['operations' => '我的配送任務'];
}

if ($accountRole !== 'courier') {
    $sections['trash'] = '資源回收桶';
}
// 用路由相對路徑判斷選取狀態，與實際部署子目錄無關。
$path = trim(service('request')->getUri()->getRoutePath(), '/');
// 將子頁對應到所屬選單項目，例如餐線規劃屬於地圖。
$section = match (true) {
    // 取得本步驟後續使用的目標路徑。
    $path === 'operations/map', $path === 'route-planner' => 'operations/map',
    str_starts_with($path, 'delivery-routes') => 'operations',
    default => explode('/', $path, 2)[0],
};
?>
<?php /* 側欄使用獨立區塊，與目前頁面的主要內容分開。 */ ?>
<aside class="sidebar care-sidebar">
    <h2>暖途 CareRoute</h2>
<?php /* 將相關導覽連結集中，輔助工具可依標籤區分用途。 */ ?>
    <nav aria-label="主要導覽">
        <?php foreach ($sections as $url => $label): ?>
            <?php if ($url === 'clients'): ?>
                <?php /* 位於案主管理區段時加上 open，讓側欄初始展開。 */ ?>
                <details class="sidebar-client-group"<?= $section === 'clients' ? ' open' : '' ?>>
                    <?php /* 瀏覽器會在 summary 前顯示三角形：收合時朝右，展開時朝下。點擊標題即可切換。 */ ?>
                    <summary>案主管理</summary>
                    <a href="<?= esc(site_url('clients'), 'attr') ?>"<?= $section === 'clients' ? ' class="active" aria-current="page"' : '' ?>>案主資料</a>
                </details>
                <?php continue; ?>
            <?php endif ?>
            <a href="<?= esc(site_url($url), 'attr') ?>"<?= $section === $url ? ' class="active" aria-current="page"' : '' ?>><?= esc($label) ?></a>
        <?php endforeach ?>
    </nav>
    <div class="sidebar-footer">
        <p class="sidebar-account-value"><?= esc((string) (session()->get('display_name') ?: session()->get('username'))) ?></p>
        <a href="<?= esc(site_url('change-password'), 'attr') ?>" class="sidebar-settings-link">個人設定</a>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form method="post" action="<?= esc(site_url('logout'), 'attr') ?>" class="sidebar-logout-form">
            <?= csrf_field() ?>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
            <button type="submit" class="sidebar-logout-button">登出</button>
        </form>
    </div>
</aside>
