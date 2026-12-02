<?php
// 整理 $labels使用的欄位與值。
$labels = ['pending' => '待執行', 'active' => '配送中', 'completed' => '已完成', 'cancelled' => '已取消'];
$actionUrl = site_url('operations/' . $task['id']);
?>
<?= $this->include('operations/header') ?>
<div class="page-actions"><a href="<?= site_url('operations') ?>" class="btn btn-secondary">返回配送任務</a></div>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <h2><?= esc($route['name']) ?></h2>
    <p><?= esc($task['service_date'] . ' · ' . \App\Services\DeliveryOperations::MEALS[$task['meal']] . ' · ' . $task['staff_name'] . ' · ' . $labels[$task['status']]) ?></p>
    <?php if (!$manager && $task['status'] === 'pending'): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form action="<?= $actionUrl ?>/start" method="post"><?= csrf_field() ?><button>開始配送</button></form>
    <?php endif ?>
    <?php if (!$manager && $task['status'] === 'active'): ?>
<?php /* 定位介面從資料屬性讀取回傳網址與表單防偽權杖。 */ ?>
        <div data-tracking="<?= esc($actionUrl . '/position', 'attr') ?>" data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-csrf="<?= esc(csrf_hash(), 'attr') ?>">
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
            <button type="button" data-locate>啟用定位與自動打卡</button>
<?php /* 按鈕提供可用鍵盤操作的動作。 */ ?>
            <button type="button" data-stop disabled>停止定位</button>
            <p role="status" data-position-message>定位尚未啟用。配送時請保持本頁開啟。</p>
            <a href="<?= $actionUrl ?>">更新到訪與配送狀態</a>
        </div>
    <?php endif ?>
    <?php if ($manager && in_array($task['status'], ['pending', 'active'], true)): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form action="<?= $actionUrl ?>/reassign" method="post">
            <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>改派送餐員 <select name="staff_id" required><?php foreach ($staff as $person): ?><option value="<?= (int) $person['id'] ?>"><?= esc($person['staff_name']) ?></option><?php endforeach ?></select></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>原因 <input name="reason" maxlength="500" required></label><button>改派</button>
        </form>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form action="<?= $actionUrl ?>/cancel" method="post">
            <?= csrf_field() ?>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
            <label>取消原因 <input name="reason" maxlength="500" required></label><button>取消任務</button>
        </form>
    <?php endif ?>
</section>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <h2>配送站序</h2>
    <?php $points = [$route['start'], ...array_map(static function ($stop) {
        // 將 JSON 解析為程式後續需要的 $anchor。
        $anchor = json_decode($stop['snapshot'], true);
        return [(float) $anchor['latitude'], (float) $anchor['longitude']];
    }, $stops)];
    // 用 empty 檢查資料是否符合接下來操作需要的條件。
    if (!empty($route['end'])) {
        $points[] = $route['end'];
    }
    // 有值時沿用原資料，缺值時才以預設值填入 $road。
    $road = $route['road'] ?? null;
    ?>
    <?php if ($road): ?>
        <p>道路估算 <?= esc(number_format($road['distance'] / 1000, 1)) ?> 公里，約 <?= (int) ceil($road['duration'] / 60) ?> 分鐘</p>
    <?php else: ?>
        <p>依站序直線連接</p>
    <?php endif ?>
<?php /* 將此任務的座標及道路幾何放到地圖容器供 JavaScript 讀取。 */ ?>
    <div class="map" data-task-route="<?= esc(json_encode(['points' => $points, 'road' => $road['line'] ?? null, 'end' => !empty($route['end'])]), 'attr') ?>" aria-label="任務地圖"></div>
    <ol class="stops">
        <?php foreach ($stops as $stop):
            // 將 JSON 解析為程式後續需要的 $snapshot。
            $snapshot = json_decode($stop['snapshot'], true);
            // 將 JSON 解析為程式後續需要的 $arrival。
            $arrival = $stop['arrival'] ? json_decode($stop['arrival'], true) : null;
            // 將 JSON 解析為程式後續需要的執行結果。
            $result = $stop['result'] ? json_decode($stop['result'], true) : null;
        ?>
        <li data-stop-id="<?= (int) $stop['id'] ?>">
            <h3><?= esc($snapshot['name']) ?></h3>
            <p><?= esc($snapshot['address']) ?> · 打卡距離 <?= (int) $snapshot['radius'] ?> 公尺</p>
            <p><span data-arrival><?= $arrival ? ($arrival['source'] === 'gps' ? '已到訪（GPS）' : '已到訪（人工）') : '尚未打卡' ?></span> · <?= $result ? ($result['status'] === 'delivered' ? '已送達' : '未配送') : '尚無配送結果' ?></p>
            <?php if ($arrival): ?>
                <p>到訪時間 <?= esc(\CodeIgniter\I18n\Time::createFromTimestamp((int) $arrival['received_at'], 'Asia/Taipei')->format('Y-m-d H:i:s')) ?>
                    <?php if ($arrival['source'] === 'gps'): ?> · 距錨點 <?= esc(number_format($arrival['distance'], 1)) ?> 公尺<?php endif ?>
                </p>
            <?php endif ?>
            <?php if ($result && $result['reason'] !== ''): ?><p><?= esc($result['reason']) ?></p><?php endif ?>
            <?php if ($admin && !$arrival && !$result && in_array($task['status'], ['pending', 'active'], true)): ?>
<?php /* 用可展開區塊收納次要操作，點選標題後才顯示內容。 */ ?>
                <details>
<?php /* 作為可展開區塊的操作標題。 */ ?>
                    <summary>調整本次打卡距離</summary>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
                    <form action="<?= $actionUrl ?>/stop_radius" method="post">
                        <?= csrf_field() ?><input type="hidden" name="stop_id" value="<?= (int) $stop['id'] ?>">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label>距離（公尺） <input type="number" name="radius" min="10" max="300" value="<?= (int) $snapshot['radius'] ?>" required></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label>調整原因 <input name="reason" maxlength="500" required></label><button>儲存距離</button>
                    </form>
                </details>
            <?php endif ?>
            <?php if ($task['status'] === 'active' && !$result): ?>
                <?php if ($manager && !$arrival): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
                    <form action="<?= $actionUrl ?>/manual_arrival" method="post">
                        <?= csrf_field() ?><input type="hidden" name="stop_id" value="<?= (int) $stop['id'] ?>">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                        <label>補登原因 <input name="reason" maxlength="500" required></label><button>補登到訪</button>
                    </form>
                <?php endif ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
                <form action="<?= $actionUrl ?>/result" method="post">
                    <?= csrf_field() ?><input type="hidden" name="stop_id" value="<?= (int) $stop['id'] ?>">
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                    <label>配送結果 <select name="result"><?php if ($arrival): ?><option value="delivered">已送達</option><?php endif ?><option value="missed">未配送</option></select></label>
<?php /* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 */ ?>
                    <label>未配送原因 <input name="reason" maxlength="500"></label><button>記錄結果</button>
                </form>
            <?php endif ?>
        </li>
        <?php endforeach ?>
    </ol>
    <?php if ($task['status'] === 'active'): ?>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
        <form action="<?= $actionUrl ?>/complete" method="post"><?= csrf_field() ?><button>結束配送</button></form>
    <?php endif ?>
</section>
</main>
</div>
</body>
</html>
