<?php

namespace App\Services;

use App\Models\DeliveryStaffModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use RuntimeException;
use Throwable;

class DeliveryOperations
{
    public const MEALS = ['lunch' => '午餐', 'dinner' => '晚餐'];
    public const STALE_SECONDS = 60;
    public const MAX_ACCURACY = 50;

    public function __construct(private BaseConnection $db, private int $actor)
    {
    }

    public function saveAnchor(int $clientId, array $data): void
    {
        [$lat, $lng] = $this->coordinates($data);
        $radius = ($data['radius'] ?? '') === '' ? null : $this->radius($data['radius']);
        $this->transaction(function () use ($clientId, $lat, $lng, $radius) {
            $client = $this->db->table('clients')->where(['id' => $clientId, 'd_date' => null])->get()->getRowArray();
            if (!$client || trim((string) $client['ct_addr']) === '') {
                throw new DomainException('請先儲存有效的案主服務地址。');
            }
            $table = $this->db->table('care_anchors');
            $before = $table->where('client_id', $clientId)->get()->getRowArray();
            $after = [
                'client_id' => $clientId, 'address' => $client['ct_addr'],
                'latitude' => $lat, 'longitude' => $lng, 'radius' => $radius,
            ];
            $table->upsert($after);
            $this->event('anchor', null, ['before' => $before, 'after' => $after]);
        });
    }

    public function saveRadius(mixed $value): void
    {
        $radius = $this->radius($value);
        $this->transaction(function () use ($radius) {
            $before = $this->defaultRadius();
            $this->db->table('care_settings')->where('setting', 'radius')->update(['value' => $radius]);
            $this->event('radius', null, ['before' => $before, 'after' => $radius]);
        });
    }

    public function publish(int $routeId, array $data): int
    {
        [$lat, $lng] = $this->coordinates($data);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('請輸入 1 至 100 字的餐線名稱。');
        }

        $start = [$lat, $lng];
        $end = null;
        if (($data['end_latitude'] ?? '') !== '' || ($data['end_longitude'] ?? '') !== '') {
            $end = $this->coordinates([
                'latitude' => $data['end_latitude'] ?? null,
                'longitude' => $data['end_longitude'] ?? null,
            ]);
        }

        return $this->transaction(function () use ($routeId, $name, $start, $end) {
            $route = $this->db->table('delivery_routes')->where('id', $routeId)->get()->getRowArray();
            if (!$route) {
                throw new DomainException('找不到餐線。');
            }
            $stops = $this->db->table('clients c')
                ->select('c.id AS client_id, c.ct_name AS name, c.ct_addr AS address, a.address AS confirmed_address, a.latitude, a.longitude, a.radius')
                ->join('care_anchors a', 'a.client_id = c.id', 'left')
                ->where(['c.route_no' => $route['route_no'], 'c.d_date' => null])
                ->orderBy('c.delivery_order', 'ASC')->orderBy('c.id', 'ASC')->get()->getResultArray();
            if ($stops === []) {
                throw new DomainException('餐線須包含至少一個有效停靠點。');
            }
            foreach ($stops as &$stop) {
                if ($stop['latitude'] === null || $stop['confirmed_address'] !== $stop['address']) {
                    throw new DomainException('發布前請確認各站目前地址的錨點。');
                }
                unset($stop['confirmed_address']);
            }
            unset($stop);
            $points = [$start];
            foreach ($stops as $stop) {
                $points[] = [(float) $stop['latitude'], (float) $stop['longitude']];
            }
            if ($end !== null) {
                $points[] = $end;
            }
            $road = RoadRouting::plan($points);
            $this->db->table('care_route_versions')->insert([
                'route_id' => $routeId, 'created_at' => time(),
                'snapshot' => $this->json(['name' => $name, 'start' => $start, 'end' => $end, 'stops' => $stops, 'road' => $road]),
            ]);
            $versionId = (int) $this->db->insertID();
            $this->event('publish', null, ['version_id' => $versionId, 'route_id' => $routeId]);
            return $versionId;
        });
    }

    public function assign(int $versionId, int $staffId, string $date, string $meal): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Taipei'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date || !isset(self::MEALS[$meal])) {
            throw new DomainException('請選擇有效的服務日期與餐別。');
        }

        $this->transaction(function () use ($versionId, $staffId, $date, $meal) {
            $version = $this->db->table('care_route_versions')->where('id', $versionId)->get()->getRowArray();
            if (!$version) {
                throw new DomainException('請選擇已發布餐線。');
            }
            $staff = $this->activeStaff($staffId);
            $slot = ['service_date' => $date, 'meal' => $meal, 'reserved' => 1];
            if ($this->db->table('care_tasks')->where($slot)->groupStart()
                ->where('route_id', $version['route_id'])->orWhere('staff_id', $staffId)->groupEnd()->countAllResults()) {
                throw new DomainException('該餐線或送餐員在同日同餐別已有任務。');
            }
            $this->db->table('care_tasks')->insert($slot + [
                'route_id' => $version['route_id'], 'version_id' => $versionId, 'staff_id' => $staffId,
                'staff_name' => $staff['staff_name'], 'status' => 'pending',
            ]);
            $task = (int) $this->db->insertID();
            $snapshot = json_decode($version['snapshot'], true, flags: JSON_THROW_ON_ERROR);
            $default = $this->defaultRadius();
            foreach ($snapshot['stops'] as $index => $stop) {
                $current = $this->db->table('clients c')->select('c.ct_addr, a.address AS confirmed_address, a.latitude, a.longitude, a.radius')
                    ->join('care_anchors a', 'a.client_id = c.id', 'left')
                    ->where(['c.id' => $stop['client_id'], 'c.d_date' => null])->get()->getRowArray();
                if (!$current || $current['ct_addr'] !== $stop['address'] || $current['ct_addr'] !== $current['confirmed_address']
                    || (float) $current['latitude'] !== (float) $stop['latitude'] || (float) $current['longitude'] !== (float) $stop['longitude']) {
                    throw new DomainException('案主地址或錨點已變更，請重新發布餐線。');
                }
                $stop['radius'] = (int) ($current['radius'] ?? $default);
                $this->db->table('care_stops')->insert([
                    'task_id' => $task, 'sequence' => $index + 1, 'client_id' => $stop['client_id'], 'snapshot' => $this->json($stop),
                ]);
            }
            $this->event('assign', $task, ['staff_id' => $staffId, 'version_id' => $versionId]);
        });
    }

    public function operate(int $id, ?int $courier, string $action, array $data): array
    {
        return $this->transaction(function () use ($id, $courier, $action, $data) {
            $task = $this->task($id, $courier);
            $tasks = $this->db->table('care_tasks');
            $tasks->where(['id' => $id, 'revision' => $task['revision']])
                ->update(['revision' => (int) $task['revision'] + 1]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('任務已更新，請重試。');
            }

            $status = $task['status'];
            if ($courier !== null && !$this->db->table('delivery_staff')
                ->where(['id' => $courier, 'user_id' => $this->actor, 'is_active' => 1, 'deleted_at' => null])->countAllResults()) {
                throw new DomainException('送餐帳號已停用。');
            }
            $reason = trim((string) ($data['reason'] ?? ''));
            if (mb_strlen($reason) > 500) {
                throw new DomainException('原因最多可輸入 500 字。');
            }
            $changes = [];
            $audit = [];
            switch ($action) {
                case 'start':
                    if ($courier === null || $status !== 'pending') {
                        throw new DomainException('目前無法開始配送。');
                    }
                    $changes['status'] = 'active';
                    break;
                case 'cancel':
                case 'reassign':
                    if ($courier !== null || !in_array($status, ['pending', 'active'], true) || $reason === '') {
                        throw new DomainException('此操作需由調度人員填寫原因，且任務尚未結束。');
                    }
                    if ($action === 'cancel') {
                        $changes = ['status' => 'cancelled', 'reserved' => null];
                        break;
                    }
                    $staff = $this->activeStaff((int) ($data['staff_id'] ?? 0));
                    if ($this->db->table('care_tasks')->where([
                        'staff_id' => $staff['id'], 'service_date' => $task['service_date'], 'meal' => $task['meal'], 'reserved' => 1,
                    ])->where('id !=', $id)->countAllResults()) {
                        throw new DomainException('此送餐員在同日同餐別已有任務。');
                    }
                    $changes = ['staff_id' => $staff['id'], 'staff_name' => $staff['staff_name'], 'position' => null];
                    break;
                case 'position':
                    if ($courier === null || $status !== 'active') {
                        throw new DomainException('只有配送中的送餐員可回傳定位。');
                    }
                    return $this->recordPosition($task, $data);
                case 'result':
                case 'manual_arrival':
                    if ($status !== 'active' || ($action === 'manual_arrival' && ($courier !== null || $reason === ''))) {
                        throw new DomainException('此停靠點目前無法更新。');
                    }
                    $this->updateStop($id, (int) ($data['stop_id'] ?? 0), $action, $reason, $data);
                    break;
                case 'stop_radius':
                    if ($courier !== null || !in_array($status, ['pending', 'active'], true) || $reason === '') {
                        throw new DomainException('只有尚未結束的任務可調整距離，且須填寫原因。');
                    }
                    $audit = $this->changeStopRadius($id, (int) ($data['stop_id'] ?? 0), $data['radius'] ?? null);
                    break;
                case 'complete':
                    if ($status !== 'active' || $this->db->table('care_stops')->where(['task_id' => $id, 'result' => null])->countAllResults()) {
                        throw new DomainException('結案前須完成每站的配送結果。');
                    }
                    $changes['status'] = 'completed';
                    break;
                default:
                    throw new DomainException('無效的任務操作。');
            }
            if ($changes !== []) {
                $tasks->where('id', $id)->update($changes);
            }
            $this->event($action, $id, ['reason' => $reason, 'before_status' => $status, 'before_staff' => $task['staff_id'], 'changes' => $changes,
                'stop_id' => isset($data['stop_id']) ? (int) $data['stop_id'] : null, 'result' => $data['result'] ?? null] + $audit);
            return ['message' => '已儲存。'];
        });
    }

    private function recordPosition(array $task, array $data): array
    {
        [$lat, $lng] = $this->coordinates($data);
        $accuracy = filter_var($data['accuracy'] ?? null, FILTER_VALIDATE_FLOAT);
        $sampled = filter_var($data['sampled_at'] ?? null, FILTER_VALIDATE_INT);
        $now = time();
        $last = $task['position'] ? json_decode($task['position'], true) : null;
        if ($accuracy === false || !is_finite($accuracy) || $accuracy <= 0 || $accuracy > self::MAX_ACCURACY) {
            throw new DomainException('定位精度不足，請移至開闊處重試。');
        }
        if ($sampled === false || $sampled < ($now - self::STALE_SECONDS) * 1000 || $sampled > ($now + 5) * 1000
            || ($last && $sampled <= $last['sampled_at'])) {
            throw new DomainException('定位已逾時或已收到較新的資料。');
        }

        $id = (int) $task['id'];
        $position = [
            'latitude' => $lat, 'longitude' => $lng, 'accuracy' => $accuracy,
            'sampled_at' => $sampled, 'received_at' => $now, 'staff_id' => (int) $task['staff_id'],
        ];
        $this->db->table('care_positions')->insert([
            'task_id' => $id, 'staff_id' => $task['staff_id'], 'sampled_at' => $sampled, 'position' => $this->json($position),
        ]);
        $this->db->table('care_tasks')->where('id', $id)->update(['position' => $this->json($position)]);
        $stop = $this->db->table('care_stops')->where(['task_id' => $id, 'arrival' => null, 'result' => null])
            ->orderBy('sequence', 'ASC')->get(1)->getRowArray();
        if (!$stop) {
            return ['message' => '定位已更新。'];
        }
        $anchor = json_decode($stop['snapshot'], true, flags: JSON_THROW_ON_ERROR);
        $distance = self::distance($lat, $lng, (float) $anchor['latitude'], (float) $anchor['longitude']);
        if ($distance > $anchor['radius']) {
            return ['message' => '定位已更新。第 ' . $stop['sequence'] . ' 站尚未進入打卡範圍。'];
        }
        $this->db->table('care_stops')->where('id', $stop['id'])->update([
            'arrival' => $this->json($position + ['source' => 'gps', 'radius' => $anchor['radius'], 'distance' => $distance]),
        ]);
        return ['message' => '第 ' . $stop['sequence'] . ' 站已自動到訪打卡。', 'checked_in' => true, 'stop_id' => (int) $stop['id']];
    }

    private function updateStop(int $taskId, int $stopId, string $action, string $reason, array $data): void
    {
        $where = ['task_id' => $taskId, 'id' => $stopId];
        $stop = $this->db->table('care_stops')->where($where)->get()->getRowArray();
        if (!$stop || $stop['result'] !== null) {
            throw new DomainException('找不到可更新的停靠點。');
        }
        if ($action === 'manual_arrival') {
            if ($stop['arrival'] !== null) {
                throw new DomainException('此站已有到訪紀錄。');
            }
            $changes = ['arrival' => $this->json(['source' => 'manual', 'reason' => $reason, 'actor_id' => $this->actor, 'received_at' => time()])];
        } else {
            $result = $data['result'] ?? null;
            if (!in_array($result, ['delivered', 'missed'], true)
                || ($result === 'delivered' && $stop['arrival'] === null)
                || ($result === 'missed' && $reason === '')) {
                throw new DomainException('送達須先完成到訪打卡，未配送須填寫原因。');
            }
            $changes = ['result' => $this->json(['status' => $result, 'reason' => $reason, 'actor_id' => $this->actor, 'recorded_at' => time()])];
        }
        $this->db->table('care_stops')->where($where)->update($changes);
    }

    private function changeStopRadius(int $taskId, int $stopId, mixed $value): array
    {
        $radius = $this->radius($value);
        $where = ['task_id' => $taskId, 'id' => $stopId, 'arrival' => null, 'result' => null];
        $table = $this->db->table('care_stops');
        $stop = $table->where($where)->get()->getRowArray();
        if (!$stop) {
            throw new DomainException('只能調整此任務尚未到訪且尚無配送結果的站點。');
        }
        $snapshot = json_decode($stop['snapshot'], true, flags: JSON_THROW_ON_ERROR);
        $before = $snapshot['radius'];
        $snapshot['radius'] = $radius;
        $table->where($where)->update(['snapshot' => $this->json($snapshot)]);
        return ['before_radius' => $before, 'after_radius' => $radius];
    }

    public function collision(mixed $value, ?int $taskId): void
    {
        $level = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($level === false) {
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

    public function reviewCollision(int $id, string $note): void
    {
        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 500) {
            throw new DomainException('請填寫 1 至 500 字的處理說明。');
        }
        $this->transaction(function () use ($id, $note) {
            $table = $this->db->table('care_events');
            $where = ['id' => $id, 'kind' => 'collision_test'];
            $report = $table->where($where)->get()->getRowArray();
            if (!$report) {
                throw new DomainException('找不到測試回報。');
            }
            $details = json_decode($report['details'], true, flags: JSON_THROW_ON_ERROR);
            if ($details['status'] !== 'received') {
                throw new DomainException('這筆回報已處理。');
            }
            $details['status'] = 'reviewed';
            $details['review'] = ['actor_id' => $this->actor, 'time' => time(), 'note' => $note];
            $table->where($where)->where('details', $report['details'])->update(['details' => $this->json($details)]);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('這筆回報已處理。');
            }
            $this->event('collision_review', $report['task_id'] === null ? null : (int) $report['task_id'], [
                'report_id' => $id, 'before' => 'received', 'after' => 'reviewed', 'note' => $note,
            ]);
        });
    }

    public function task(int $id, ?int $courier): array
    {
        $query = $this->db->table('care_tasks')->where('id', $id);
        if ($courier !== null) {
            $query->where('staff_id', $courier);
        }
        $task = $query->get()->getRowArray();
        if (!$task) {
            throw new DomainException('找不到可操作的任務。');
        }
        return $task;
    }

    public function defaultRadius(): int
    {
        return (int) $this->db->table('care_settings')->where('setting', 'radius')->get()->getRow()->value;
    }

    private function activeStaff(int $id): array
    {
        $staff = (new DeliveryStaffModel($this->db))->activeCouriers()->where('s.id', $id)->get()->getRowArray();
        if (!$staff) {
            throw new DomainException('請選擇已綁定有效帳號的啟用送餐員。');
        }
        return $staff;
    }

    private function radius(mixed $value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 10, 'max_range' => 300]]);
        if ($value === false) {
            throw new DomainException('距離須為 10 至 300 公尺的整數。');
        }
        return $value;
    }

    private function coordinates(array $data): array
    {
        $lat = filter_var($data['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($data['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lng === false || !is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
            throw new DomainException('請輸入有效的經緯度。');
        }
        return [$lat, $lng];
    }

    public static function distance(float $lat, float $lng, float $anchorLat, float $anchorLng): float
    {
        $a = sin(deg2rad($anchorLat - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($anchorLat)) * sin(deg2rad($anchorLng - $lng) / 2) ** 2;
        return 6371000 * 2 * asin(sqrt(min(1, max(0, $a))));
    }

    private function event(string $kind, ?int $task, array $details): void
    {
        $this->db->table('care_events')->insert([
            'actor_id' => $this->actor, 'task_id' => $task, 'kind' => $kind,
            'details' => $this->json($details), 'created_at' => time(),
        ]);
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function transaction(callable $operation): mixed
    {
        $this->db->transException(true)->transBegin();
        try {
            $result = $operation();
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('配送交易未完成。');
            }
            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
}
