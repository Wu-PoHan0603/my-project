<?php

namespace App\Services;

use App\Models\DeliveryStaffModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use RuntimeException;
use Throwable;

// 宣告 DeliveryOperations 類別，將此元件的設定與操作集中在同一處。
class DeliveryOperations
{
    public const MEALS = ['lunch' => '午餐', 'dinner' => '晚餐'];
    public const STALE_SECONDS = 60;
    public const MAX_ACCURACY = 50;

    // 建立元件時初始化必要的依賴與設定。
    public function __construct(private BaseConnection $db, private int $actor)
    {
    }

    // 保存案主確認過的到訪位置，並留存調整前後值。
    public function saveAnchor(int $clientId, array $data): void
    {
        [$lat, $lng] = $this->coordinates($data);
        // 單站留白時不存門檻，指派階段才套用當時的預設距離。
        $radius = ($data['radius'] ?? '') === '' ? null : $this->radius($data['radius']);
        $this->transaction(function () use ($clientId, $lat, $lng, $radius) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $client = $this->db->table('clients')->where(['id' => $clientId, 'd_date' => null])->get()->getRowArray();
            if (!$client || trim((string) $client['ct_addr']) === '') {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('請先儲存有效的案主服務地址。');
            }
            $table = $this->db->table('care_anchors');
            // 追加查詢條件，縮小符合的記錄範圍。
            $before = $table->where('client_id', $clientId)->get()->getRowArray();
            // 整理預計保存的新資料使用的欄位與值。
            $after = [
                'client_id' => $clientId, 'address' => $client['ct_addr'],
                'latitude' => $lat, 'longitude' => $lng, 'radius' => $radius,
            ];
            // 以案主唯一鍵新增或更新錨點。
            $table->upsert($after);
            $this->event('anchor', null, ['before' => $before, 'after' => $after]);
        });
    }

    // 更新全域預設距離，已指派任務仍讀取自己的站點快照。
    public function saveRadius(mixed $value): void
    {
        // 取得本步驟後續使用的打卡距離門檻。
        $radius = $this->radius($value);
        $this->transaction(function () use ($radius) {
            // 取得本步驟後續使用的變更前的資料。
            $before = $this->defaultRadius();
            // 追加查詢條件，縮小符合的記錄範圍。
            $this->db->table('care_settings')->where('setting', 'radius')->update(['value' => $radius]);
            $this->event('radius', null, ['before' => $before, 'after' => $radius]);
        });
    }

    // 檢查起終點、同區站點與已確認錨點後建立新的餐線版本。
    public function publish(int $routeId, array $data): int
    {
        [$lat, $lng] = $this->coordinates($data);
        // 透過 trim 統一 $name的型態或寫法。
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('請輸入 1 至 100 字的餐線名稱。');
        }

        // 整理 $start使用的欄位與值。
        $start = [$lat, $lng];
        $end = null;
        if (($data['end_latitude'] ?? '') !== '' || ($data['end_longitude'] ?? '') !== '') {
            $end = $this->coordinates([
                'latitude' => $data['end_latitude'] ?? null,
                'longitude' => $data['end_longitude'] ?? null,
            ]);
        }

        return $this->transaction(function () use ($routeId, $name, $start, $end) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $route = $this->db->table('delivery_routes')->where('id', $routeId)->get()->getRowArray();
            if (!$route) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('找不到餐線。');
            }
            $stops = $this->db->table('clients c')
                // 指定本次查詢需要的欄位。
                ->select('c.id AS client_id, c.ct_name AS name, c.ct_addr AS address, a.address AS confirmed_address, a.latitude, a.longitude, a.radius')
                // 把關聯表的資料接入此次查詢。
                ->join('care_anchors a', 'a.client_id = c.id', 'left')
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where(['c.route_no' => $route['route_no'], 'c.d_date' => null])
                // 指定查詢結果的排序欄位及方向。
                ->orderBy('c.delivery_order', 'ASC')->orderBy('c.id', 'ASC')->get()->getResultArray();
            if ($stops === []) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('餐線須包含至少一個有效停靠點。');
            }
            // 核對站點的確認地址仍等於目前地址，並套用餐線區域限制。
            foreach ($stops as &$stop) {
                if ($stop['latitude'] === null || $stop['confirmed_address'] !== $stop['address']) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new DomainException('發布前請確認各站目前地址的錨點。');
                }
                if ($route['service_area'] !== null && !str_starts_with(AddressGeocoder::normalize($stop['address']), $route['service_area'])) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new DomainException('餐線 ' . $route['route_name'] . ' 只能包含 ' . $route['service_area'] . ' 的案主。');
                }
                unset($stop['confirmed_address']);
            }
            unset($stop);
            // 整理站點座標使用的欄位與值。
            $points = [$start];
            // 依序處理 $stops 中的資料。
            foreach ($stops as $stop) {
                $points[] = [(float) $stop['latitude'], (float) $stop['longitude']];
            }
            if ($end !== null) {
                $points[] = $end;
            }
            // 道路服務未設定時回傳空值，有設定卻規劃失敗時交易會取消。
            $road = RoadRouting::plan($points);
            // 新增符合欄位規則的記錄。
            $this->db->table('care_route_versions')->insert([
                'route_id' => $routeId, 'created_at' => time(),
                'snapshot' => $this->json(['name' => $name, 'start' => $start, 'end' => $end, 'stops' => $stops, 'road' => $road]),
            ]);
            $versionId = (int) $this->db->insertID();
            $this->event('publish', null, ['version_id' => $versionId, 'route_id' => $routeId]);
            return $versionId;
        });
    }

    // 從指定發布版本建立每日配送任務及站點快照。
    public function assign(int $versionId, int $staffId, string $date, string $meal): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Taipei'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date || !isset(self::MEALS[$meal])) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('請選擇有效的服務日期與餐別。');
        }

        $this->transaction(function () use ($versionId, $staffId, $date, $meal) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $version = $this->db->table('care_route_versions')->where('id', $versionId)->get()->getRowArray();
            if (!$version) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('請選擇已發布餐線。');
            }
            // 取得本步驟後續使用的指定送餐員。
            $staff = $this->activeStaff($staffId);
            // 同日同餐別以 reserved 區分有效名額，取消後可以重新指派。
            $slot = ['service_date' => $date, 'meal' => $meal, 'reserved' => 1];
            // 追加查詢條件，縮小符合的記錄範圍。
            if ($this->db->table('care_tasks')->where($slot)->groupStart()
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('route_id', $version['route_id'])->orWhere('staff_id', $staffId)->groupEnd()->countAllResults()) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('該餐線或送餐員在同日同餐別已有任務。');
            }
            // 新增符合欄位規則的記錄。
            $this->db->table('care_tasks')->insert($slot + [
                'route_id' => $version['route_id'], 'version_id' => $versionId, 'staff_id' => $staffId,
                'staff_name' => $staff['staff_name'], 'status' => 'pending',
            ]);
            // 取得本步驟後續使用的配送任務。
            $task = (int) $this->db->insertID();
            // 將 JSON 解析為程式後續需要的 $snapshot。
            $snapshot = json_decode($version['snapshot'], true, flags: JSON_THROW_ON_ERROR);
            // 在建立任務時讀取預設值，讓本次距離門檻不受往後設定影響。
            $default = $this->defaultRadius();
            // 依序處理 $snapshot 中的資料。
            foreach ($snapshot['stops'] as $index => $stop) {
                // 指定本次查詢需要的欄位。
                $current = $this->db->table('clients c')->select('c.ct_addr, a.address AS confirmed_address, a.latitude, a.longitude, a.radius')
                    // 把關聯表的資料接入此次查詢。
                    ->join('care_anchors a', 'a.client_id = c.id', 'left')
                    // 追加查詢條件，縮小符合的記錄範圍。
                    ->where(['c.id' => $stop['client_id'], 'c.d_date' => null])->get()->getRowArray();
                if (!$current || $current['ct_addr'] !== $stop['address'] || $current['ct_addr'] !== $current['confirmed_address']
                    || (float) $current['latitude'] !== (float) $stop['latitude'] || (float) $current['longitude'] !== (float) $stop['longitude']) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new DomainException('案主地址或錨點已變更，請重新發布餐線。');
                }
                // 錨點有覆寫值就用該值，否則使用此次取得的全域預設。
                $stop['radius'] = (int) ($current['radius'] ?? $default);
                // 新增符合欄位規則的記錄。
                $this->db->table('care_stops')->insert([
                    'task_id' => $task, 'sequence' => $index + 1, 'client_id' => $stop['client_id'], 'snapshot' => $this->json($stop),
                ]);
            }
            $this->event('assign', $task, ['staff_id' => $staffId, 'version_id' => $versionId]);
        });
    }

    // 集中處理任務狀態、到訪與配送結果，讓操作共用交易與權限檢查。
    public function operate(int $id, ?int $courier, string $action, array $data): array
    {
        return $this->transaction(function () use ($id, $courier, $action, $data) {
            // 取得本步驟後續使用的配送任務。
            $task = $this->task($id, $courier);
            $tasks = $this->db->table('care_tasks');
            // 用版本條件確保兩個同時送來的操作只能有一個先改這筆任務。
            $tasks->where(['id' => $id, 'revision' => $task['revision']])
                // 更新符合查詢條件的舊記錄。
                ->update(['revision' => (int) $task['revision'] + 1]);
            if ($this->db->affectedRows() !== 1) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('任務已更新，請重試。');
            }

            // 取得本步驟後續使用的目前狀態。
            $status = $task['status'];
            if ($courier !== null && !$this->db->table('delivery_staff')
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where(['id' => $courier, 'user_id' => $this->actor, 'is_active' => 1, 'deleted_at' => null])->countAllResults()) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('送餐帳號已停用。');
            }
            // 透過 trim 統一 $reason的型態或寫法。
            $reason = trim((string) ($data['reason'] ?? ''));
            if (mb_strlen($reason) > 500) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('原因最多可輸入 500 字。');
            }
            // 建立空的 $changes，供後續逐筆填入。
            $changes = [];
            // 建立空的 $audit，供後續逐筆填入。
            $audit = [];
            switch ($action) {
                case 'start':
                    if ($courier === null || $status !== 'pending') {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('目前無法開始配送。');
                    }
                    $changes['status'] = 'active';
                    break;
                case 'cancel':
                case 'reassign':
                    if ($courier !== null || !in_array($status, ['pending', 'active'], true) || $reason === '') {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('此操作需由調度人員填寫原因，且任務尚未結束。');
                    }
                    if ($action === 'cancel') {
                        // 整理 $changes使用的欄位與值。
                        $changes = ['status' => 'cancelled', 'reserved' => null];
                        break;
                    }
                    // 有值時沿用原資料，缺值時才以預設值填入指定送餐員。
                    $staff = $this->activeStaff((int) ($data['staff_id'] ?? 0));
                    // 追加查詢條件，縮小符合的記錄範圍。
                    if ($this->db->table('care_tasks')->where([
                        'staff_id' => $staff['id'], 'service_date' => $task['service_date'], 'meal' => $task['meal'], 'reserved' => 1,
                    // 追加查詢條件，縮小符合的記錄範圍。
                    ])->where('id !=', $id)->countAllResults()) {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('此送餐員在同日同餐別已有任務。');
                    }
                    // 改派時清除舊人的最新位置，避免地圖把它標在新送餐員名下。
                    $changes = ['staff_id' => $staff['id'], 'staff_name' => $staff['staff_name'], 'position' => null];
                    break;
                case 'position':
                    if ($courier === null || $status !== 'active') {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('只有配送中的送餐員可回傳定位。');
                    }
                    return $this->recordPosition($task, $data);
                case 'result':
                case 'manual_arrival':
                    if ($status !== 'active' || ($action === 'manual_arrival' && ($courier !== null || $reason === ''))) {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('此停靠點目前無法更新。');
                    }
                    $this->updateStop($id, (int) ($data['stop_id'] ?? 0), $action, $reason, $data);
                    break;
                case 'stop_radius':
                    if ($courier !== null || !in_array($status, ['pending', 'active'], true) || $reason === '') {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('只有尚未結束的任務可調整距離，且須填寫原因。');
                    }
                    // 有值時沿用原資料，缺值時才以預設值填入 $audit。
                    $audit = $this->changeStopRadius($id, (int) ($data['stop_id'] ?? 0), $data['radius'] ?? null);
                    break;
                case 'complete':
                    // 追加查詢條件，縮小符合的記錄範圍。
                    if ($status !== 'active' || $this->db->table('care_stops')->where(['task_id' => $id, 'result' => null])->countAllResults()) {
                        // 目前條件無法繼續，交由呼叫端處理例外。
                        throw new DomainException('結案前須完成每站的配送結果。');
                    }
                    $changes['status'] = 'completed';
                    break;
                default:
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new DomainException('無效的任務操作。');
            }
            if ($changes !== []) {
                // 追加查詢條件，縮小符合的記錄範圍。
                $tasks->where('id', $id)->update($changes);
            }
            $this->event($action, $id, ['reason' => $reason, 'before_status' => $status, 'before_staff' => $task['staff_id'], 'changes' => $changes,
                'stop_id' => isset($data['stop_id']) ? (int) $data['stop_id'] : null, 'result' => $data['result'] ?? null] + $audit);
            return ['message' => '已儲存。'];
        });
    }

    // 收到手機位置後先驗證資料時效與精度，再檢查下一站。
    private function recordPosition(array $task, array $data): array
    {
        [$lat, $lng] = $this->coordinates($data);
        // 有值時沿用原資料，缺值時才以預設值填入 $accuracy。
        $accuracy = filter_var($data['accuracy'] ?? null, FILTER_VALIDATE_FLOAT);
        // 手機提供毫秒時間戳，伺服器以秒取得現在時間。
        $sampled = filter_var($data['sampled_at'] ?? null, FILTER_VALIDATE_INT);
        $now = time();
        // 將 JSON 解析為程式後續需要的 $last。
        $last = $task['position'] ? json_decode($task['position'], true) : null;
        if ($accuracy === false || !is_finite($accuracy) || $accuracy <= 0 || $accuracy > self::MAX_ACCURACY) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('定位精度不足，請移至開闊處重試。');
        }
        if ($sampled === false || $sampled < ($now - self::STALE_SECONDS) * 1000 || $sampled > ($now + 5) * 1000
            || ($last && $sampled <= $last['sampled_at'])) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('定位已逾時或已收到較新的資料。');
        }

        // 取得本步驟後續使用的記錄識別碼。
        $id = (int) $task['id'];
        // 整理最新定位使用的欄位與值。
        $position = [
            'latitude' => $lat, 'longitude' => $lng, 'accuracy' => $accuracy,
            'sampled_at' => $sampled, 'received_at' => $now, 'staff_id' => (int) $task['staff_id'],
        ];
        // 新增符合欄位規則的記錄。
        $this->db->table('care_positions')->insert([
            'task_id' => $id, 'staff_id' => $task['staff_id'], 'sampled_at' => $sampled, 'position' => $this->json($position),
        ]);
        // 追加查詢條件，縮小符合的記錄範圍。
        $this->db->table('care_tasks')->where('id', $id)->update(['position' => $this->json($position)]);
        // 下一個尚未到訪且尚無配送結果的站點是自動打卡對象。
        $stop = $this->db->table('care_stops')->where(['task_id' => $id, 'arrival' => null, 'result' => null])
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('sequence', 'ASC')->get(1)->getRowArray();
        if (!$stop) {
            return ['message' => '定位已更新。'];
        }
        // 將 JSON 解析為程式後續需要的 $anchor。
        $anchor = json_decode($stop['snapshot'], true, flags: JSON_THROW_ON_ERROR);
        // 用球面距離換算公尺，距離等於門檻時也能打卡。
        $distance = self::distance($lat, $lng, (float) $anchor['latitude'], (float) $anchor['longitude']);
        if ($distance > $anchor['radius']) {
            return ['message' => '定位已更新。第 ' . $stop['sequence'] . ' 站尚未進入打卡範圍。'];
        }
        // 追加查詢條件，縮小符合的記錄範圍。
        $this->db->table('care_stops')->where('id', $stop['id'])->update([
            'arrival' => $this->json($position + ['source' => 'gps', 'radius' => $anchor['radius'], 'distance' => $distance]),
        ]);
        return ['message' => '第 ' . $stop['sequence'] . ' 站已自動到訪打卡。', 'checked_in' => true, 'stop_id' => (int) $stop['id']];
    }

    // 人工到訪與餐點配送結果各自儲存，避免誤把到訪視為送達。
    private function updateStop(int $taskId, int $stopId, string $action, string $reason, array $data): void
    {
        // 整理本次查詢條件使用的欄位與值。
        $where = ['task_id' => $taskId, 'id' => $stopId];
        // 追加查詢條件，縮小符合的記錄範圍。
        $stop = $this->db->table('care_stops')->where($where)->get()->getRowArray();
        if (!$stop || $stop['result'] !== null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('找不到可更新的停靠點。');
        }
        if ($action === 'manual_arrival') {
            if ($stop['arrival'] !== null) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('此站已有到訪紀錄。');
            }
            // 整理 $changes使用的欄位與值。
            $changes = ['arrival' => $this->json(['source' => 'manual', 'reason' => $reason, 'actor_id' => $this->actor, 'received_at' => time()])];
        } else {
            // 有值時沿用原資料，缺值時才以預設值填入執行結果。
            $result = $data['result'] ?? null;
            // 用 in_array 檢查資料是否符合接下來操作需要的條件。
            if (!in_array($result, ['delivered', 'missed'], true)
                || ($result === 'delivered' && $stop['arrival'] === null)
                || ($result === 'missed' && $reason === '')) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('送達須先完成到訪打卡，未配送須填寫原因。');
            }
            // 整理 $changes使用的欄位與值。
            $changes = ['result' => $this->json(['status' => $result, 'reason' => $reason, 'actor_id' => $this->actor, 'recorded_at' => time()])];
        }
        // 追加查詢條件，縮小符合的記錄範圍。
        $this->db->table('care_stops')->where($where)->update($changes);
    }

    // 只有尚無到訪與配送結果的站點可修改本次任務門檻。
    private function changeStopRadius(int $taskId, int $stopId, mixed $value): array
    {
        // 取得本步驟後續使用的打卡距離門檻。
        $radius = $this->radius($value);
        // 整理本次查詢條件使用的欄位與值。
        $where = ['task_id' => $taskId, 'id' => $stopId, 'arrival' => null, 'result' => null];
        $table = $this->db->table('care_stops');
        // 追加查詢條件，縮小符合的記錄範圍。
        $stop = $table->where($where)->get()->getRowArray();
        if (!$stop) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('只能調整此任務尚未到訪且尚無配送結果的站點。');
        }
        // 將 JSON 解析為程式後續需要的 $snapshot。
        $snapshot = json_decode($stop['snapshot'], true, flags: JSON_THROW_ON_ERROR);
        // 取得本步驟後續使用的變更前的資料。
        $before = $snapshot['radius'];
        $snapshot['radius'] = $radius;
        // 追加查詢條件，縮小符合的記錄範圍。
        $table->where($where)->update(['snapshot' => $this->json($snapshot)]);
        return ['before_radius' => $before, 'after_radius' => $radius];
    }

    // 建立純測試事件，不改動配送任務狀態。
    public function collision(mixed $value, ?int $taskId): void
    {
        $level = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($level === false) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('測試強度須為 1 至 5 的整數。');
        }
        if ($taskId !== null) {
            $this->task($taskId, null);
        }
        $now = time();
        $this->event('collision_test', $taskId, [
            'source' => 'simulation', 'intensity' => $level, 'status' => 'received',
            'occurred_at' => $now, 'received_at' => $now,
        ]);
    }

    // 處理說明另外留存，保留回報原始強度。
    public function reviewCollision(int $id, string $note): void
    {
        // 透過 trim 統一 $note的型態或寫法。
        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 500) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('請填寫 1 至 500 字的處理說明。');
        }
        $this->transaction(function () use ($id, $note) {
            $table = $this->db->table('care_events');
            // 整理本次查詢條件使用的欄位與值。
            $where = ['id' => $id, 'kind' => 'collision_test'];
            // 追加查詢條件，縮小符合的記錄範圍。
            $report = $table->where($where)->get()->getRowArray();
            if (!$report) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('找不到測試回報。');
            }
            // 將 JSON 解析為程式後續需要的 $details。
            $details = json_decode($report['details'], true, flags: JSON_THROW_ON_ERROR);
            if ($details['status'] !== 'received') {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('這筆回報已處理。');
            }
            $details['status'] = 'reviewed';
            $details['review'] = ['actor_id' => $this->actor, 'time' => time(), 'note' => $note];
            // 追加查詢條件，縮小符合的記錄範圍。
            $table->where($where)->where('details', $report['details'])->update(['details' => $this->json($details)]);
            if ($this->db->affectedRows() !== 1) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('這筆回報已處理。');
            }
            $this->event('collision_review', $report['task_id'] === null ? null : (int) $report['task_id'], [
                'report_id' => $id, 'before' => 'received', 'after' => 'reviewed', 'note' => $note,
            ]);
        });
    }

    // 定義 task 操作，這裡的參數描述呼叫時要提供的輸入。
    public function task(int $id, ?int $courier): array
    {
        // 追加查詢條件，縮小符合的記錄範圍。
        $query = $this->db->table('care_tasks')->where('id', $id);
        if ($courier !== null) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $query->where('staff_id', $courier);
        }
        // 執行組好的查詢。
        $task = $query->get()->getRowArray();
        if (!$task) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('找不到可操作的任務。');
        }
        return $task;
    }

    // 定義 defaultRadius 操作，這裡的參數描述呼叫時要提供的輸入。
    public function defaultRadius(): int
    {
        // 追加查詢條件，縮小符合的記錄範圍。
        return (int) $this->db->table('care_settings')->where('setting', 'radius')->get()->getRow()->value;
    }

    // 定義 activeStaff 操作，這裡的參數描述呼叫時要提供的輸入。
    private function activeStaff(int $id): array
    {
        // 追加查詢條件，縮小符合的記錄範圍。
        $staff = (new DeliveryStaffModel($this->db))->activeCouriers()->where('s.id', $id)->get()->getRowArray();
        if (!$staff) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('請選擇已綁定有效帳號的啟用送餐員。');
        }
        return $staff;
    }

    // 定義 radius 操作，這裡的參數描述呼叫時要提供的輸入。
    private function radius(mixed $value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 10, 'max_range' => 300]]);
        if ($value === false) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('距離須為 10 至 300 公尺的整數。');
        }
        return $value;
    }

    // 定義 coordinates 操作，這裡的參數描述呼叫時要提供的輸入。
    private function coordinates(array $data): array
    {
        // 有值時沿用原資料，缺值時才以預設值填入 $lat。
        $lat = filter_var($data['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        // 有值時沿用原資料，缺值時才以預設值填入 $lng。
        $lng = filter_var($data['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lng === false || !is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('請輸入有效的經緯度。');
        }
        return [$lat, $lng];
    }

    // 將緯經度差轉為弧度，用球面公式計算兩點間的公尺數。
    public static function distance(float $lat, float $lng, float $anchorLat, float $anchorLng): float
    {
        $a = sin(deg2rad($anchorLat - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($anchorLat)) * sin(deg2rad($anchorLng - $lng) / 2) ** 2;
        return 6371000 * 2 * asin(sqrt(min(1, max(0, $a))));
    }

    // 定義 event 操作，這裡的參數描述呼叫時要提供的輸入。
    private function event(string $kind, ?int $task, array $details): void
    {
        // 新增符合欄位規則的記錄。
        $this->db->table('care_events')->insert([
            'actor_id' => $this->actor, 'task_id' => $task, 'kind' => $kind,
            'details' => $this->json($details), 'created_at' => time(),
        ]);
    }

    // 定義 json 操作，這裡的參數描述呼叫時要提供的輸入。
    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    // 任一寫入失敗就回復整筆作業，避免任務與站點只更新一半。
    private function transaction(callable $operation): mixed
    {
        // 開始資料庫交易，後續寫入一起提交或回復。
        $this->db->transException(true)->transBegin();
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 取得本步驟後續使用的執行結果。
            $result = $operation();
            // 提交交易中已成功執行的寫入。
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new RuntimeException('配送交易未完成。');
            }
            return $result;
        } catch (Throwable $error) {
            // 取消交易中的寫入，保留原本的資料狀態。
            $this->db->transRollback();
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw $error;
        }
    }
}
