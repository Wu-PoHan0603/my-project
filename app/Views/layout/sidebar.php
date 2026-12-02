<?php
$accountRole = (string) session()->get('role');
$sections = [
    '' => '首頁',
    'clients' => '案主管理',
    'delivery_staff' => '送餐員管理',
];
if (in_array($accountRole, ['admin', 'staff'], true)) {
    $sections['operations'] = '配送任務';
    $sections['operations/map'] = '即時地圖';
} elseif ($accountRole === 'courier') {
    $sections = ['operations' => '我的配送任務'];
}

if ($accountRole !== 'courier') {
    $sections['trash'] = '資源回收桶';
}
$path = trim(service('request')->getUri()->getRoutePath(), '/');
$section = match (true) {
    $path === 'operations/map', $path === 'route-planner' => 'operations/map',
    str_starts_with($path, 'delivery-routes') => 'operations',
    default => explode('/', $path, 2)[0],
};
?>
<aside class="sidebar care-sidebar">
    <h2>暖途 CareRoute</h2>
    <nav aria-label="主要導覽">
        <?php foreach ($sections as $url => $label): ?>
            <?php if ($url === 'clients'): ?>
                <details class="sidebar-client-group"<?= $section === 'clients' ? ' open' : '' ?>>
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
        <form method="post" action="<?= esc(site_url('logout'), 'attr') ?>" class="sidebar-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout-button">登出</button>
        </form>
    </div>
</aside>
