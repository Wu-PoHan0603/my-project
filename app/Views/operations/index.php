<?= $this->include('operations/header') ?>
<?php
$meals = \App\Services\DeliveryOperations::MEALS;
// 整理 $labels使用的欄位與值。
$labels = ['pending' => '待執行', 'active' => '配送中', 'completed' => '已完成', 'cancelled' => '已取消'];
?>
<?php if ($panel === 'tasks'): ?>
<?php if ($manager): ?>
<?php /* 將相關導覽連結集中，輔助工具可依標籤區分用途。 */ ?>
<nav class="page-actions" aria-label="配送任務操作">
    <a href="<?= site_url('operations') ?>?view=assign" class="btn btn-primary">指派送餐</a>
    <a href="<?= site_url('operations') ?>?view=publish" class="btn btn-secondary">發布餐線</a>
    <a href="<?= site_url('delivery-routes') ?>" class="btn btn-secondary">管理餐線</a>
    <a href="<?= site_url('operations') ?>?view=collision" class="btn btn-secondary">碰撞測試回報</a>
    <?php if ($admin): ?><a href="<?= site_url('operations') ?>?view=radius" class="btn btn-secondary">打卡距離設定</a><?php endif ?>
</nav>
<?php endif ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <h2><?= $manager ? '任務列表' : '我的任務' ?></h2>
    <?php if (!$tasks): ?><p>目前沒有配送任務。</p><?php endif ?>
    <ul>
        <?php foreach ($tasks as $task): ?>
            <li><a href="<?= site_url('operations/' . $task['id']) ?>">任務 #<?= (int) $task['id'] ?></a> · <?= esc($task['service_date'] . ' ' . $meals[$task['meal']] . ' · 餐線 ' . ($task['route_name'] ?? $task['route_no'] ?? $task['route_id']) . ' · ' . $task['staff_name'] . ' · ' . $labels[$task['status']]) ?></li>
        <?php endforeach ?>
    </ul>
</section>
<?php else: ?>
<div class="page-actions">
    <?php if ($panel === 'anchor'): ?><a href="<?= site_url('clients/' . $client['id'] . '/details') ?>" class="btn btn-secondary">返回案主詳細資料</a>
    <?php else: ?><a href="<?= site_url('operations') ?>" class="btn btn-secondary">返回配送任務</a><?php endif ?>
</div>
<div class="operations-panel">
<?php endif ?>
<?php if ($panel === 'anchor'): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
        <p><?= esc($client['ct_name'] . ' · ' . $client['ct_addr']) ?></p>
        <?php if ($client['confirmed_address'] !== $client['ct_addr']): ?><p>目前地址的錨點尚未確認。</p><?php endif ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form action="<?= site_url('operations/setup/anchor') ?>" method="post">
            <?= csrf_field() ?>
<?php /* 隱藏欄位把識別值一併提交，後端仍需檢查是否可操作。 */ ?>
            <input type="hidden" name="client_id" value="<?= (int) $client['id'] ?>">
<?php /* 提供點選並預覽錨點經緯度的地圖容器。 */ ?>
            <div class="map" data-anchor aria-label="點選地圖設定錨點"></div>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>緯度 <input name="latitude" type="number" step="any" min="-90" max="90" value="<?= esc($client['latitude'] ?? '', 'attr') ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>經度 <input name="longitude" type="number" step="any" min="-180" max="180" value="<?= esc($client['longitude'] ?? '', 'attr') ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>打卡距離（公尺） <input name="radius" type="number" min="10" max="300" value="<?= esc($client['radius'] ?? '', 'attr') ?>" placeholder="預設 <?= (int) $radius ?>"></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
            <button>確認並儲存錨點</button>
        </form>
</section>
<?php elseif ($panel === 'publish'): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <?php $draft = session()->getFlashdata('route_draft') ?? []; ?>
    <p>站序沿用<a href="<?= site_url('delivery-routes') ?>">餐線管理</a>設定。</p>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
    <form action="<?= site_url('operations/setup/publish') ?>" method="post">
        <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>餐線 <select name="route_id" required><?php foreach ($routes as $route): ?><option value="<?= (int) $route['id'] ?>" <?= (int) ($draft['route_id'] ?? 0) === (int) $route['id'] ? 'selected' : '' ?>>餐線 <?= esc($route['route_name'] ?: (string) $route['route_no']) ?><?= $route['service_area'] ? ' · ' . esc($route['service_area']) : '' ?></option><?php endforeach ?></select></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>版本名稱 <input name="name" maxlength="100" value="<?= esc($draft['name'] ?? '', 'attr') ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>起點緯度 <input name="latitude" type="number" step="any" min="-90" max="90" value="<?= esc($draft['latitude'] ?? '', 'attr') ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>起點經度 <input name="longitude" type="number" step="any" min="-180" max="180" value="<?= esc($draft['longitude'] ?? '', 'attr') ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>終點緯度（選填） <input name="end_latitude" type="number" step="any" min="-90" max="90" value="<?= esc($draft['end_latitude'] ?? '', 'attr') ?>"></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>終點經度（選填） <input name="end_longitude" type="number" step="any" min="-180" max="180" value="<?= esc($draft['end_longitude'] ?? '', 'attr') ?>"></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
        <button>發布</button>
    </form>
</section>
<?php elseif ($panel === 'assign'): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
    <form action="<?= site_url('operations/setup/assign') ?>" method="post">
        <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>餐線版本 <select name="version_id" required><?php foreach ($versions as $version): ?><option value="<?= (int) $version['id'] ?>"><?= esc($version['name']) ?>（#<?= (int) $version['id'] ?>）</option><?php endforeach ?></select></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>送餐員 <select name="staff_id" required><?php foreach ($staff as $person): ?><option value="<?= (int) $person['id'] ?>"><?= esc($person['staff_name']) ?></option><?php endforeach ?></select></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>日期 <input name="service_date" type="date" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>餐別 <select name="meal"><?php foreach ($meals as $key => $label): ?><option value="<?= esc($key) ?>"><?= esc($label) ?></option><?php endforeach ?></select></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
        <button <?= !$versions || !$staff ? 'disabled' : '' ?>>建立任務</button>
    </form>
</section>
<?php elseif ($panel === 'radius'): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <h2>預設打卡距離</h2>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
    <form action="<?= site_url('operations/setup/radius') ?>" method="post">
        <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>距離（公尺） <input name="radius" type="number" min="10" max="300" value="<?= (int) $radius ?>" required></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
        <button>更新距離</button>
    </form>
</section>
<?php elseif ($panel === 'collision'): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section id="collision-reports">
    <?php if ($admin): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
    <form action="<?= site_url('operations/setup/collision') ?>" method="post">
        <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>測試強度 <input type="number" name="intensity" min="1" max="5" value="1" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>關聯任務 <select name="task_id"><option value="">無</option><?php foreach ($tasks as $task): ?><option value="<?= (int) $task['id'] ?>">#<?= (int) $task['id'] ?></option><?php endforeach ?></select></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
        <button>送出模擬事件</button>
    </form>
    <?php endif ?>
<?php /* 此表單將控制項交給指定端點，提交方式由 method 決定。 */ ?>
    <form action="<?= site_url('operations') ?>" method="get">
<?php /* 隱藏欄位把識別值一併提交，後端仍需檢查是否可操作。 */ ?>
        <input type="hidden" name="view" value="collision">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>回報日期 <input type="date" name="test_date" value="<?= esc($eventFilters['date'], 'attr') ?>"></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>任務編號 <input type="number" name="test_task" min="1" value="<?= esc((string) $eventFilters['task'], 'attr') ?>"></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>測試強度 <input type="number" name="intensity" min="1" max="5" value="<?= esc((string) $eventFilters['level'], 'attr') ?>"></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
        <label>處理狀態 <select name="test_status"><option value="">全部</option><option value="received" <?= $eventFilters['status'] === 'received' ? 'selected' : '' ?>>待處理</option><option value="reviewed" <?= $eventFilters['status'] === 'reviewed' ? 'selected' : '' ?>>已處理</option></select></label>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
        <button>查詢</button>
    </form>
    <?php if (!$events): ?><p>目前沒有符合的測試回報。</p><?php endif ?>
    <ul><?php foreach ($events as $event): $detail = json_decode($event['details'], true); ?>
        <li>測試 #<?= (int) $event['id'] ?> · 強度 <?= (int) $detail['intensity'] ?> · <?= $detail['status'] === 'reviewed' ? '已處理' : '待處理' ?> ·
            <?= esc(\CodeIgniter\I18n\Time::createFromTimestamp((int) $event['created_at'], 'Asia/Taipei')->format('Y-m-d H:i:s')) ?>
            · 操作者 #<?= (int) $event['actor_id'] ?>
            <?php if ($event['task_id']): ?>· 任務 #<?= (int) $event['task_id'] ?><?php endif ?>
            <?php if (isset($detail['review'])): ?>
                <p><?= esc($detail['review']['note']) ?> · 處理人 #<?= (int) $detail['review']['actor_id'] ?> · <?= esc(\CodeIgniter\I18n\Time::createFromTimestamp((int) $detail['review']['time'], 'Asia/Taipei')->format('Y-m-d H:i:s')) ?></p>
            <?php elseif ($admin): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
                <form action="<?= site_url('operations/collision/' . $event['id'] . '/review') ?>" method="post">
                    <?= csrf_field() ?><label>處理說明 <input name="note" maxlength="500" required></label><button>標記已處理</button>
                </form>
            <?php endif ?>
        </li>
    <?php endforeach ?></ul>
</section>
<?php endif ?>
<?php if ($panel !== 'tasks'): ?></div><?php endif ?>
</main>
</div>
</body>
</html>
