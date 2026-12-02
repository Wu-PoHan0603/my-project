<?php

namespace App\Controllers;

use App\Models\DeliveryStaffModel;
use App\Services\DeliveryOperations;
use CodeIgniter\Database\Exceptions\DatabaseException;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

// 宣告 DeliveryOperationsController 類別，將此元件的設定與操作集中在同一處。
class DeliveryOperationsController extends BaseController
{
    // 依角色與操作頁載入所需資料，送餐員只查自己的任務。
    public function index()
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        $courier = $this->courier();
        // 執行組好的查詢。
        $role = session()->get('role');
        $admin = $role === 'admin';
        $manager = $courier === null;
        // 指定本次查詢需要的欄位。
        $tasks = $db->table('care_tasks t')->select('t.*, r.route_name, r.route_no')
            // 把關聯表的資料接入此次查詢。
            ->join('delivery_routes r', 'r.id = t.route_id', 'left')->orderBy('t.id', 'DESC');
        if (!$manager) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $tasks->where('t.staff_id', $courier);
        }
        // 操作面板名稱來自網址，後續會按角色限制可開啟的面板。
        $requestedPanel = $this->request->getGet('view');
        // 建立空的 $versions，供後續逐筆填入。
        $versions = [];
        if ($manager && $requestedPanel === 'assign') {
            // 指定查詢結果的排序欄位及方向。
            foreach ($db->table('care_route_versions')->orderBy('id', 'DESC')->get(100)->getResultArray() as $version) {
                $version['name'] = json_decode($version['snapshot'], true)['name'];
                $versions[] = $version;
            }
        }
        // 自網址查詢參數取得 $clientId。
        $clientId = (int) $this->request->getGet('client');
        // 取得本步驟後續使用的指定案主。
        $client = $manager && $clientId ? $db->table('clients c')
            // 指定本次查詢需要的欄位。
            ->select('c.id, c.ct_name, c.ct_addr, a.address AS confirmed_address, a.radius')
            // 指定本次查詢需要的欄位。
            ->select('COALESCE(CASE WHEN a.address = c.ct_addr THEN a.latitude END, c.latitude, p.latitude) AS latitude, COALESCE(CASE WHEN a.address = c.ct_addr THEN a.longitude END, c.longitude, p.longitude) AS longitude', false)
            // 把關聯表的資料接入此次查詢。
            ->join('care_anchors a', 'a.client_id = c.id', 'left')
            // 把關聯表的資料接入此次查詢。
            ->join('client_profiles p', 'p.client_id = c.id', 'left')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where(['c.id' => $clientId, 'c.d_date' => null])->get()->getRowArray() : null;
        // 追加查詢條件，縮小符合的記錄範圍。
        $events = $db->table('care_events')->where('kind', 'collision_test')->orderBy('id', 'DESC');
        // 自網址查詢參數取得 $intensity。
        $intensity = $this->request->getGet('intensity');
        // 自網址查詢參數取得 $eventTaskId。
        $eventTaskId = (int) $this->request->getGet('test_task');
        if ($eventTaskId > 0) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $events->where('task_id', $eventTaskId);
        }
        // 自網址查詢參數取得 $date。
        $date = (string) $this->request->getGet('test_date');
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Taipei'));
        if ($day && $day->format('Y-m-d') === $date) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $events->where('created_at >=', $day->getTimestamp())->where('created_at <', $day->modify('+1 day')->getTimestamp());
        }
        $level = filter_var($intensity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($level !== false) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $events->where("CAST(JSON_EXTRACT(details, '$.intensity') AS DECIMAL) =", $level);
        }
        // 自網址查詢參數取得 $eventStatus。
        $eventStatus = (string) $this->request->getGet('test_status');
        // 用 in_array 檢查資料是否符合接下來操作需要的條件。
        if (in_array($eventStatus, ['received', 'reviewed'], true)) {
            // 追加查詢條件，縮小符合的記錄範圍。
            $events->where("REPLACE(JSON_EXTRACT(details, '$.status'), '\"', '') =", $eventStatus);
        }
        // 原有案主錨點入口優先，否則只接受角色允許的配送子頁。
        $panel = match (true) {
            $client !== null => 'anchor',
            $manager && in_array($requestedPanel, ['assign', 'publish', 'collision'], true) => $requestedPanel,
            $admin && $requestedPanel === 'radius' => 'radius',
            default => 'tasks',
        };
        // 整理 $titles使用的欄位與值。
        $titles = ['tasks' => '配送任務', 'anchor' => '案主錨點', 'assign' => '指派送餐', 'publish' => '發布餐線',
            'collision' => '碰撞測試回報', 'radius' => '打卡距離設定'];
        // 以指定模板呈現這次操作所需的頁面資料。
        return view('operations/index', [
            'title' => $titles[$panel], 'panel' => $panel, 'manager' => $manager, 'admin' => $admin, 'client' => $client, 'versions' => $versions,
            // 執行組好的查詢。
            'tasks' => $panel === 'tasks' || ($panel === 'collision' && $admin) ? $tasks->get(100)->getResultArray() : [],
            // 指定查詢結果的排序欄位及方向。
            'routes' => $panel === 'publish' ? $db->table('delivery_routes')->orderBy('route_no')->get()->getResultArray() : [],
            // 指定查詢結果的排序欄位及方向。
            'staff' => $panel === 'assign' ? (new DeliveryStaffModel($db))->activeCouriers()->orderBy('s.staff_name')->get()->getResultArray() : [],
            'radius' => in_array($panel, ['radius', 'anchor'], true) ? $this->service()->defaultRadius() : null,
            // 執行組好的查詢。
            'events' => $panel === 'collision' ? $events->get(100)->getResultArray() : [],
            'eventFilters' => ['date' => $date, 'task' => $eventTaskId ?: '', 'level' => $level === false ? '' : $level, 'status' => $eventStatus],
        ]);
    }

    // 載入任務快照與站序，未取得該任務時回傳 404。
    public function detail(int $id)
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        $courier = $this->courier();
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 取得本步驟後續使用的配送任務。
            $task = $this->service()->task($id, $courier);
        } catch (DomainException) {
            // 以 HTTP 狀態碼告訴呼叫端本次結果。
            return $this->response->setStatusCode(404)->setBody('找不到任務。');
        }
        // 追加查詢條件，縮小符合的記錄範圍。
        $version = $db->table('care_route_versions')->where('id', $task['version_id'])->get()->getRowArray();
        // 追加查詢條件，縮小符合的記錄範圍。
        $stops = $db->table('care_stops')->where('task_id', $id)->orderBy('sequence')->get()->getResultArray();
        // 以指定模板呈現這次操作所需的頁面資料。
        return view('operations/detail', [
            'title' => '任務 #' . $id, 'task' => $task, 'route' => json_decode($version['snapshot'], true),
            // 執行組好的查詢。
            'stops' => $stops, 'manager' => $courier === null, 'admin' => session()->get('role') === 'admin',
            // 指定查詢結果的排序欄位及方向。
            'staff' => $courier === null ? (new DeliveryStaffModel($db))->activeCouriers()->orderBy('s.staff_name')->get()->getResultArray() : [],
        ]);
    }

    // 定義 map 操作，這裡的參數描述呼叫時要提供的輸入。
    public function map()
    {
        // 以指定模板呈現這次操作所需的頁面資料。
        return view('operations/map', ['title' => '即時地圖']);
    }

    // 供即時地圖繪製案主點，只返回有效且未移除的站點。
    public function clientLocations()
    {
        // 指定本次查詢需要的欄位。
        $rows = db_connect()->table('clients c')->select('c.id, c.ct_name AS name, c.ct_addr AS address, c.route_no, r.route_name, r.service_area')
            // 把關聯表的資料接入此次查詢。
            ->join('delivery_routes r', 'r.route_no = c.route_no', 'left')
            // 指定本次查詢需要的欄位。
            ->select('CASE WHEN a.id IS NOT NULL THEN a.latitude WHEN c.latitude IS NOT NULL AND c.longitude IS NOT NULL THEN c.latitude ELSE p.latitude END AS latitude, CASE WHEN a.id IS NOT NULL THEN a.longitude WHEN c.latitude IS NOT NULL AND c.longitude IS NOT NULL THEN c.longitude ELSE p.longitude END AS longitude', false)
            // 把關聯表的資料接入此次查詢。
            ->join('care_anchors a', 'a.client_id = c.id AND a.address = c.ct_addr', 'left')
            // 把關聯表的資料接入此次查詢。
            ->join('client_profiles p', 'p.client_id = c.id', 'left')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('c.d_date', null)->orderBy('c.id')->get()->getResultArray();
        // 過濾缺少有效座標的記錄，並重排索引以回傳 JSON 陣列。
        $points = array_values(array_filter($rows, static fn (array $row): bool =>
            is_numeric($row['latitude']) && is_numeric($row['longitude'])
            && abs((float) $row['latitude']) <= 90 && abs((float) $row['longitude']) <= 180));
        // 用 JSON 回傳結果，供瀏覽器解析。
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($points);
    }

    // 獨立讀取配送中任務，避免把案主基本位置當成即時定位。
    public function live()
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 取得本步驟後續使用的查詢資料列。
        $rows = $db->table('care_tasks t')
            // 指定本次查詢需要的欄位。
            ->select('t.id, t.staff_name, t.position, v.snapshot')
            // 把關聯表的資料接入此次查詢。
            ->join('care_route_versions v', 'v.id = t.version_id')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('t.status', 'active')->orderBy('t.id')->get()->getResultArray();
        // 以單次站點查詢收齊各任務站序，再依任務編號分組。
        $stopsByTask = [];
        if ($rows !== []) {
            // 指定本次查詢需要的欄位。
            $stops = $db->table('care_stops')->select('task_id, sequence, snapshot, arrival, result')
                // 只保留識別值在指定清單中的記錄。
                ->whereIn('task_id', array_column($rows, 'id'))->orderBy('task_id')->orderBy('sequence')->get()->getResultArray();
            // 依序處理 $stops 中的資料。
            foreach ($stops as $stop) {
                // 將 JSON 解析為程式後續需要的 $anchor。
                $anchor = json_decode($stop['snapshot'], true);
                $stopsByTask[$stop['task_id']][] = [
                    'sequence' => $stop['sequence'], 'latitude' => $anchor['latitude'], 'longitude' => $anchor['longitude'],
                    'arrived' => $stop['arrival'] !== null, 'result' => $stop['result'] ? json_decode($stop['result'], true)['status'] : null,
                ];
            }
        }
        // 用共同時間門檻辨識位置是否逾時，便於地圖一致顯示。
        $staleBefore = time() - DeliveryOperations::STALE_SECONDS;
        // 依序處理查詢資料列。
        foreach ($rows as &$row) {
            $row['position'] = $row['position'] ? json_decode($row['position'], true) : null;
            $row['stale'] = $row['position'] !== null && $row['position']['received_at'] < $staleBefore;
            // 將 JSON 解析為程式後續需要的餐線資料。
            $route = json_decode($row['snapshot'], true);
            $row['route'] = ['name' => $route['name'], 'start' => $route['start'], 'end' => $route['end'] ?? null, 'road' => $route['road'] ?? null];
            $row['stops'] = $stopsByTask[$row['id']] ?? [];
            unset($row['snapshot']);
        }
        unset($row);
        // 用 JSON 回傳結果，供瀏覽器解析。
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($rows);
    }

    // 由路由限制操作種類與角色，Controller 再交給配送服務處理。
    public function configure(string $action)
    {
        // 自送出的表單取得本次要處理的欄位資料。
        $data = $this->request->getPost();
        $service = $this->service();
        $target = site_url('operations');
        $target .= $action === 'anchor' ? '?client=' . (int) ($data['client_id'] ?? 0) : '?view=' . $action;
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            match ($action) {
                'anchor' => $service->saveAnchor((int) ($data['client_id'] ?? 0), $data),
                'publish' => $service->publish((int) ($data['route_id'] ?? 0), $data),
                'assign' => $service->assign((int) ($data['version_id'] ?? 0), (int) ($data['staff_id'] ?? 0), (string) ($data['service_date'] ?? ''), (string) ($data['meal'] ?? '')),
                'radius' => $service->saveRadius($data['radius'] ?? null),
                'collision' => $service->collision($data['intensity'] ?? null, empty($data['task_id']) ? null : (int) $data['task_id']),
                default => throw new DomainException('無效的操作。'),
            };
        } catch (DomainException $error) {
            // 將本次產生的 Cookie 帶到跳轉回應。
            $redirect = redirect()->to($target)->with('error', $error->getMessage())->withCookies();
            return $action === 'publish' ? $redirect->with('route_draft', array_intersect_key($data, array_flip([
                'route_id', 'name', 'latitude', 'longitude', 'end_latitude', 'end_longitude',
            ]))) : $redirect;
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw $error;
            }
            // 將本次產生的 Cookie 帶到跳轉回應。
            return redirect()->to($target)->with('error', '指派已被其他請求建立，請重新查閱。')->withCookies();
        }
        // 將本次產生的 Cookie 帶到跳轉回應。
        return redirect()->to($action === 'assign' ? site_url('operations') : $target)->with('success', '已儲存。')->withCookies();
    }

    // 定義 reviewCollision 操作，這裡的參數描述呼叫時要提供的輸入。
    public function reviewCollision(int $id)
    {
        // 將本次產生的 Cookie 帶到跳轉回應。
        $target = redirect()->to(site_url('operations') . '?view=collision')->withCookies();
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            $this->service()->reviewCollision($id, (string) $this->request->getPost('note'));
        } catch (DomainException $error) {
            return $target->with('error', $error->getMessage());
        }
        return $target->with('success', '測試回報已標記為已處理。');
    }

    // 確認任務可被目前角色操作，再分別回傳定位 JSON 或表單跳轉。
    public function operate(int $id, string $action)
    {
        $courier = $this->courier();
        $target = site_url('operations/' . $id);
        // 取得本步驟後續使用的目前狀態。
        $status = 200;
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            $this->service()->task($id, $courier);
        } catch (DomainException) {
            // 以 HTTP 狀態碼告訴呼叫端本次結果。
            return $this->response->setStatusCode(404)->setBody('找不到任務。');
        }
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 自送出的表單取得執行結果。
            $result = $this->service()->operate($id, $courier, $action, $this->request->getPost());
        } catch (DomainException $error) {
            // 整理執行結果使用的欄位與值。
            $result = ['message' => $error->getMessage()];
            // 取得本步驟後續使用的目前狀態。
            $status = 422;
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw $error;
            }
            // 整理執行結果使用的欄位與值。
            $result = ['message' => '指派已與其他任務衝突，請重新查閱。'];
            // 取得本步驟後續使用的目前狀態。
            $status = 409;
        }
        if ($action === 'position') {
            // 用 JSON 回傳結果，供瀏覽器解析。
            return $this->response->setStatusCode($status)->setJSON($result + ['csrf' => csrf_hash()]);
        }
        // 將本次產生的 Cookie 帶到跳轉回應。
        return redirect()->to($target)->with($status === 200 ? 'success' : 'error', $result['message'])->withCookies();
    }

    // 定義 courier 操作，這裡的參數描述呼叫時要提供的輸入。
    private function courier(): ?int
    {
        // 執行組好的查詢。
        return session()->get('role') === 'courier' ? (int) session()->get('courier_id') : null;
    }

    // 定義 service 操作，這裡的參數描述呼叫時要提供的輸入。
    private function service(): DeliveryOperations
    {
        // 執行組好的查詢。
        return new DeliveryOperations(db_connect(), (int) session()->get('user_id'));
    }
}
