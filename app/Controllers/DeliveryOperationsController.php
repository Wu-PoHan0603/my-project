<?php

namespace App\Controllers;

use App\Models\DeliveryStaffModel;
use App\Services\DeliveryOperations;
use CodeIgniter\Database\Exceptions\DatabaseException;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

class DeliveryOperationsController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $courier = $this->courier();
        $role = session()->get('role');
        $admin = $role === 'admin';
        $manager = $courier === null;
        $tasks = $db->table('care_tasks')->orderBy('id', 'DESC');
        if (!$manager) {
            $tasks->where('staff_id', $courier);
        }
        $requestedPanel = $this->request->getGet('view');
        $versions = [];
        if ($manager && $requestedPanel === 'assign') {
            foreach ($db->table('care_route_versions')->orderBy('id', 'DESC')->get(100)->getResultArray() as $version) {
                $version['name'] = json_decode($version['snapshot'], true)['name'];
                $versions[] = $version;
            }
        }
        $clientId = (int) $this->request->getGet('client');
        $client = $manager && $clientId ? $db->table('clients c')
            ->select('c.id, c.ct_name, c.ct_addr, a.address AS confirmed_address, a.radius')
            ->select('COALESCE(a.latitude, p.latitude) AS latitude, COALESCE(a.longitude, p.longitude) AS longitude', false)
            ->join('care_anchors a', 'a.client_id = c.id', 'left')
            ->join('client_profiles p', 'p.client_id = c.id', 'left')
            ->where(['c.id' => $clientId, 'c.d_date' => null])->get()->getRowArray() : null;
        $events = $db->table('care_events')->where('kind', 'collision_test')->orderBy('id', 'DESC');
        $intensity = $this->request->getGet('intensity');
        $eventTaskId = (int) $this->request->getGet('test_task');
        if ($eventTaskId > 0) {
            $events->where('task_id', $eventTaskId);
        }
        $date = (string) $this->request->getGet('test_date');
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Taipei'));
        if ($day && $day->format('Y-m-d') === $date) {
            $events->where('created_at >=', $day->getTimestamp())->where('created_at <', $day->modify('+1 day')->getTimestamp());
        }
        $level = filter_var($intensity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($level !== false) {
            $events->where("CAST(JSON_EXTRACT(details, '$.intensity') AS DECIMAL) =", $level);
        }
        $eventStatus = (string) $this->request->getGet('test_status');
        if (in_array($eventStatus, ['received', 'reviewed'], true)) {
            $events->where("REPLACE(JSON_EXTRACT(details, '$.status'), '\"', '') =", $eventStatus);
        }
        $panel = match (true) {
            $client !== null => 'anchor',
            $manager && in_array($requestedPanel, ['assign', 'publish', 'collision'], true) => $requestedPanel,
            $admin && $requestedPanel === 'radius' => 'radius',
            default => 'tasks',
        };
        $titles = ['tasks' => '配送任務', 'anchor' => '案主錨點', 'assign' => '指派送餐', 'publish' => '發布餐線',
            'collision' => '碰撞測試回報', 'radius' => '打卡距離設定'];
        return view('operations/index', [
            'title' => $titles[$panel], 'panel' => $panel, 'manager' => $manager, 'admin' => $admin, 'client' => $client, 'versions' => $versions,
            'tasks' => $panel === 'tasks' || ($panel === 'collision' && $admin) ? $tasks->get(100)->getResultArray() : [],
            'routes' => $panel === 'publish' ? $db->table('delivery_routes')->orderBy('route_no')->get()->getResultArray() : [],
            'staff' => $panel === 'assign' ? (new DeliveryStaffModel($db))->activeCouriers()->orderBy('s.staff_name')->get()->getResultArray() : [],
            'radius' => in_array($panel, ['radius', 'anchor'], true) ? $this->service()->defaultRadius() : null,
            'events' => $panel === 'collision' ? $events->get(100)->getResultArray() : [],
            'eventFilters' => ['date' => $date, 'task' => $eventTaskId ?: '', 'level' => $level === false ? '' : $level, 'status' => $eventStatus],
        ]);
    }

    public function detail(int $id)
    {
        $db = db_connect();
        $courier = $this->courier();
        try {
            $task = $this->service()->task($id, $courier);
        } catch (DomainException) {
            return $this->response->setStatusCode(404)->setBody('找不到任務。');
        }
        $version = $db->table('care_route_versions')->where('id', $task['version_id'])->get()->getRowArray();
        $stops = $db->table('care_stops')->where('task_id', $id)->orderBy('sequence')->get()->getResultArray();
        return view('operations/detail', [
            'title' => '任務 #' . $id, 'task' => $task, 'route' => json_decode($version['snapshot'], true),
            'stops' => $stops, 'manager' => $courier === null, 'admin' => session()->get('role') === 'admin',
            'staff' => $courier === null ? (new DeliveryStaffModel($db))->activeCouriers()->orderBy('s.staff_name')->get()->getResultArray() : [],
        ]);
    }

    public function map()
    {
        return view('operations/map', ['title' => '即時地圖']);
    }

    public function live()
    {
        $db = db_connect();
        $rows = $db->table('care_tasks t')
            ->select('t.id, t.staff_name, t.position, v.snapshot')
            ->join('care_route_versions v', 'v.id = t.version_id')
            ->where('t.status', 'active')->orderBy('t.id')->get()->getResultArray();
        $stopsByTask = [];
        if ($rows !== []) {
            $stops = $db->table('care_stops')->select('task_id, sequence, snapshot, arrival, result')
                ->whereIn('task_id', array_column($rows, 'id'))->orderBy('task_id')->orderBy('sequence')->get()->getResultArray();
            foreach ($stops as $stop) {
                $anchor = json_decode($stop['snapshot'], true);
                $stopsByTask[$stop['task_id']][] = [
                    'sequence' => $stop['sequence'], 'latitude' => $anchor['latitude'], 'longitude' => $anchor['longitude'],
                    'arrived' => $stop['arrival'] !== null, 'result' => $stop['result'] ? json_decode($stop['result'], true)['status'] : null,
                ];
            }
        }
        $staleBefore = time() - DeliveryOperations::STALE_SECONDS;
        foreach ($rows as &$row) {
            $row['position'] = $row['position'] ? json_decode($row['position'], true) : null;
            $row['stale'] = $row['position'] !== null && $row['position']['received_at'] < $staleBefore;
            $route = json_decode($row['snapshot'], true);
            $row['route'] = ['name' => $route['name'], 'start' => $route['start'], 'end' => $route['end'] ?? null, 'road' => $route['road'] ?? null];
            $row['stops'] = $stopsByTask[$row['id']] ?? [];
            unset($row['snapshot']);
        }
        unset($row);
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($rows);
    }

    public function configure(string $action)
    {
        $data = $this->request->getPost();
        $service = $this->service();
        $target = site_url('operations');
        $target .= $action === 'anchor' ? '?client=' . (int) ($data['client_id'] ?? 0) : '?view=' . $action;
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
            $redirect = redirect()->to($target)->with('error', $error->getMessage())->withCookies();
            return $action === 'publish' ? $redirect->with('route_draft', array_intersect_key($data, array_flip([
                'route_id', 'name', 'latitude', 'longitude', 'end_latitude', 'end_longitude',
            ]))) : $redirect;
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062) {
                throw $error;
            }
            return redirect()->to($target)->with('error', '指派已被其他請求建立，請重新查閱。')->withCookies();
        }
        return redirect()->to($action === 'assign' ? site_url('operations') : $target)->with('success', '已儲存。')->withCookies();
    }

    public function reviewCollision(int $id)
    {
        $target = redirect()->to(site_url('operations') . '?view=collision')->withCookies();
        try {
            $this->service()->reviewCollision($id, (string) $this->request->getPost('note'));
        } catch (DomainException $error) {
            return $target->with('error', $error->getMessage());
        }
        return $target->with('success', '測試回報已標記為已處理。');
    }

    public function operate(int $id, string $action)
    {
        $courier = $this->courier();
        $target = site_url('operations/' . $id);
        $status = 200;
        try {
            $this->service()->task($id, $courier);
        } catch (DomainException) {
            return $this->response->setStatusCode(404)->setBody('找不到任務。');
        }
        try {
            $result = $this->service()->operate($id, $courier, $action, $this->request->getPost());
        } catch (DomainException $error) {
            $result = ['message' => $error->getMessage()];
            $status = 422;
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062) {
                throw $error;
            }
            $result = ['message' => '指派已與其他任務衝突，請重新查閱。'];
            $status = 409;
        }
        if ($action === 'position') {
            return $this->response->setStatusCode($status)->setJSON($result + ['csrf' => csrf_hash()]);
        }
        return redirect()->to($target)->with($status === 200 ? 'success' : 'error', $result['message'])->withCookies();
    }

    private function courier(): ?int
    {
        return session()->get('role') === 'courier' ? (int) session()->get('courier_id') : null;
    }

    private function service(): DeliveryOperations
    {
        return new DeliveryOperations(db_connect(), (int) session()->get('user_id'));
    }
}
