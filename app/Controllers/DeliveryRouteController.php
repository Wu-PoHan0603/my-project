<?php

namespace App\Controllers;

use App\Libraries\SmartyEngine;
use App\Models\DeliveryRouteModel;
use App\Models\DeliveryStaffModel;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Models\ClientModel;

// 處理路線列表及送餐員指派
class DeliveryRouteController extends Controller
{
    // 顯示所有路線及可指派的啟用中送餐員
    // 字母是顯示名稱，更新時保留數字路線編號與既有關聯。
    public function rename(int $id)
    {
        // 去除前後空白並接受小寫輸入，後端統一保存大寫。
        $name = strtoupper(trim((string) $this->request->getPost('route_name')));
        // 建立 DeliveryRouteModel，作為後續操作的資料表模型。
        $model = new DeliveryRouteModel();
        // 將本次產生的 Cookie 帶到跳轉回應。
        $target = redirect()->to(site_url('delivery-routes'))->withCookies();
        if (!preg_match('/^[A-Z]$/D', $name) || !$model->find($id)) {
            return $target->with('error', '請選擇有效餐線，並輸入 A 至 Z 的單一字母。');
        }
        // 先檢查其他餐線，提供容易理解的重複名稱提示。
        if ($model->where('route_name', $name)->where('id !=', $id)->first()) {
            return $target->with('error', '此餐線名稱已使用。');
        }
        // 更新符合查詢條件的舊記錄。
        if (!$model->update($id, ['route_name' => $name])) {
            return $target->with('error', '餐線名稱儲存失敗。');
        }
        return $target->with('success', '餐線名稱已更新。');
    }

    // 整理頁面所需的資料，交由模板呈現。
    public function index()
    {
        // 建立路線與送餐員 Model
        $routeModel = new DeliveryRouteModel();
        // 建立 DeliveryStaffModel，作為後續操作的 $staffModel。
        $staffModel = new DeliveryStaffModel();

        // 查詢路線，以及目前被指派的送餐員姓名
        $routes = $routeModel
            // 指定本次查詢需要的欄位。
            ->select(
                'delivery_routes.id,
                 delivery_routes.route_no,
                 delivery_routes.route_name,
                 delivery_routes.service_area,
                 delivery_routes.delivery_staff_id,
                 delivery_staff.staff_name'
            )
            // 把關聯表的資料接入此次查詢。
            ->join(
                'delivery_staff',
                'delivery_staff.id = delivery_routes.delivery_staff_id AND delivery_staff.deleted_at IS NULL',
                'left'
            )
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('delivery_routes.route_no', 'ASC')
            ->findAll();

        // 只讓啟用中的送餐員出現在指派選單
        $staffList = $staffModel
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('is_active', 1)
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('staff_name', 'ASC')
            ->findAll();

        // 建立 Smarty 元件
        $smarty = new SmartyEngine();

        // 傳入側邊欄及頁面導覽網址
        $this->assignCommonData($smarty);

        // 傳入路線與送餐員資料
        $smarty->assign('routes', $routes);
        $smarty->assign('staffList', $staffList);

        // 傳入指派操作權限
        $currentRole = session()->get('role') ?? '';
        $canManageRoutes = in_array(
            $currentRole,
            ['admin', 'staff'],
            true
        );
        $smarty->assign('canManageRoutes', $canManageRoutes);

        // 傳入操作結果訊息
        $smarty->assign(
            'successMessage',
            session()->getFlashdata('success') ?? ''
        );
        $smarty->assign(
            'errorMessage',
            session()->getFlashdata('error') ?? ''
        );

        // 傳入指派表單需要的 CSRF 欄位
        $smarty->assign('csrfField', csrf_field());

        // 執行 Smarty 模板並取得 HTML
        $html = $smarty->fetch('delivery_routes_index.tpl');

        // 回傳 UTF-8 HTML 頁面
        return $this->response
            ->setContentType('text/html', 'UTF-8')
            ->setBody($html);
    }

    // 顯示獨立的地圖路線規劃選擇頁
    public function planner()
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();

        // 取得案主資料中已填寫的縣市
        $cityRows = $db->table('clients')
            // 指定本次查詢需要的欄位。
            ->select('city')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('city !=', '')
            // 將具有相同欄位值的查詢記錄分組。
            ->groupBy('city')
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('city', 'ASC')
            // 執行組好的查詢。
            ->get()
            // 將查詢結果轉成陣列清單。
            ->getResultArray();

        $cities = array_column($cityRows, 'city');

        // 讀取使用者選擇的縣市
        $selectedCity = trim(
            (string) $this->request->getGet('city')
        );

        // 縣市必須存在於案主資料中
        if (! in_array($selectedCity, $cities, true)) {
            $selectedCity = '';
        }

        // 建立空的 $plannerRoutes，供後續逐筆填入。
        $plannerRoutes = [];

        // 有選擇縣市時，查詢該縣市有案主的餐線
        if ($selectedCity !== '') {
            $plannerRoutes = $db->table('delivery_routes')
                // 指定本次查詢需要的欄位。
                ->select(
                    'delivery_routes.id,
                    delivery_routes.route_no, delivery_routes.route_name, delivery_routes.service_area'
                )
                // 把關聯表的資料接入此次查詢。
                ->join(
                    'clients',
                    'clients.route_no = delivery_routes.route_no',
                    'inner'
                )
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('clients.city', $selectedCity)
                // 將具有相同欄位值的查詢記錄分組。
                ->groupBy([
                    'delivery_routes.id',
                    'delivery_routes.route_no', 'delivery_routes.route_name', 'delivery_routes.service_area',
                ])
                // 指定查詢結果的排序欄位及方向。
                ->orderBy('delivery_routes.route_no', 'ASC')
                // 執行組好的查詢。
                ->get()
                // 將查詢結果轉成陣列清單。
                ->getResultArray();
        }

        // 建立 SmartyEngine，作為後續操作的Smarty 模板引擎。
        $smarty = new SmartyEngine();
        $this->assignCommonData($smarty);

        $smarty->assign('routePlannerUrl', base_url('route-planner'));
        $smarty->assign('liveMapUrl', site_url('operations/map'));
        $smarty->assign('cities', $cities);
        $smarty->assign('selectedCity', $selectedCity);
        $smarty->assign('plannerRoutes', $plannerRoutes);

        // 下一步會建立這個 Smarty 頁面
        $html = $smarty->fetch('delivery_route_planner.tpl');

        return $this->response
            ->setContentType('text/html', 'UTF-8')
            ->setBody($html);
    }

    // 提供地圖總覽切換縣市、餐線時所需的資料
    public function plannerData()
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();

        // 透過 trim 統一 $city的型態或寫法。
        $city = trim((string) $this->request->getGet('city'));
        // 自網址查詢參數取得 $routeId。
        $routeId = (int) $this->request->getGet('route_id');

        // 預設回傳空餐線與空案主清單
        $routes = [];
        // 建立空的案主清單，供後續逐筆填入。
        $clients = [];

        // 尚未選擇縣市時，回傳空資料
        if ($city === '') {
            // 用 JSON 回傳結果，供瀏覽器解析。
            return $this->response->setJSON([
                'routes'  => $routes,
                'clients' => $clients,
            ]);
        }

        // 確認縣市確實有案主資料
        $cityExists = $db->table('clients')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('city', $city)
            ->countAllResults() > 0;

        if (! $cityExists) {
            return $this->response
                // 以 HTTP 狀態碼告訴呼叫端本次結果。
                ->setStatusCode(400)
                // 用 JSON 回傳結果，供瀏覽器解析。
                ->setJSON([
                    'message' => '找不到這個縣市的案主資料。',
                ]);
        }

        // 取得該縣市有案主的餐線
        $routes = $db->table('delivery_routes')
            // 指定本次查詢需要的欄位。
            ->select('delivery_routes.id, delivery_routes.route_no, delivery_routes.route_name, delivery_routes.service_area')
            // 把關聯表的資料接入此次查詢。
            ->join(
                'clients',
                'clients.route_no = delivery_routes.route_no',
                'inner'
            )
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('clients.city', $city)
            // 將具有相同欄位值的查詢記錄分組。
            ->groupBy([
                'delivery_routes.id',
                'delivery_routes.route_no', 'delivery_routes.route_name', 'delivery_routes.service_area',
            ])
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('delivery_routes.route_no', 'ASC')
            // 執行組好的查詢。
            ->get()
            // 將查詢結果轉成陣列清單。
            ->getResultArray();

        // 只有選擇餐線後才查詢案主和座標
        if ($routeId > 0) {
            // 只允許選在目前縣市清單中的餐線，避免 URL 參數跨到其他縣市。
            $selectedRoute = null;

            // 確認餐線屬於目前選擇的縣市
            foreach ($routes as $route) {
                if ((int) $route['id'] === $routeId) {
                    $selectedRoute = $route;
                    break;
                }
            }

            if ($selectedRoute === null) {
                return $this->response
                    // 以 HTTP 狀態碼告訴呼叫端本次結果。
                    ->setStatusCode(400)
                    // 用 JSON 回傳結果，供瀏覽器解析。
                    ->setJSON([
                        'message' => '這條餐線不屬於目前選擇的縣市。',
                    ]);
            }

            // 查詢該縣市、該餐線的案主及地圖座標
            $clients = (new ClientModel())
                // 指定本次查詢需要的欄位。
                ->select(
                    'clients.id,
                    clients.ct_name,
                    clients.ct_addr,
                    clients.delivery_order'
                )
                // 把關聯表的資料接入此次查詢。
                ->join(
                    'client_profiles',
                    'client_profiles.client_id = clients.id',
                    'left'
                )
                // 指定本次查詢需要的欄位。
                ->select('COALESCE(clients.latitude, client_profiles.latitude) AS latitude, COALESCE(clients.longitude, client_profiles.longitude) AS longitude', false)
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('clients.city', $city)
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('clients.route_no', $selectedRoute['route_no'])
                // 指定查詢結果的排序欄位及方向。
                ->orderBy('clients.delivery_order', 'ASC')
                // 指定查詢結果的排序欄位及方向。
                ->orderBy('clients.id', 'ASC')
                ->findAll();

            // 整理成地圖 JavaScript 使用的欄位
            $clients = array_map(
                static function (array $client): array {
                    return [
                        'id'        => (int) $client['id'],
                        'name'      => $client['ct_name'],
                        'address'   => $client['ct_addr'],
                        'order'     => (int) ($client['delivery_order'] ?? 0),
                        'latitude'  => is_numeric($client['latitude'] ?? null)
                            ? (float) $client['latitude']
                            : null,
                        'longitude' => is_numeric($client['longitude'] ?? null)
                            ? (float) $client['longitude']
                            : null,
                    ];
                },
                $clients
            );
        }

        // 用 JSON 回傳結果，供瀏覽器解析。
        return $this->response->setJSON([
            'routes'  => $routes,
            'clients' => $clients,
        ]);
    }

    // 顯示指定送餐員目前的路線，以及可指派的路線
    public function staffRoutes(int $staffId)
    {
        // 建立 DeliveryStaffModel，作為後續操作的 $staffModel。
        $staffModel = new DeliveryStaffModel();
        // 取得本步驟後續使用的指定送餐員。
        $staff = $staffModel->find($staffId);

        if ($staff === null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound('找不到指定送餐員');
        }

        // 只查詢尚未指派，或目前已指派給這位送餐員的路線
        $routeList = db_connect()
            ->table('delivery_routes')
            // 指定本次查詢需要的欄位。
            ->select('id, route_no, route_name, service_area, delivery_staff_id')
            ->groupStart()
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('delivery_staff_id', null)
                ->orWhere('delivery_staff_id', $staffId)
            ->groupEnd()
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('route_no', 'ASC')
            // 執行組好的查詢。
            ->get()
            // 將查詢結果轉成陣列清單。
            ->getResultArray();

        // 整理目前已指派給這位送餐員的路線 ID
        $selectedRouteIds = [];

        // 依序處理 $routeList 中的資料。
        foreach ($routeList as $route) {
            if ((int) ($route['delivery_staff_id'] ?? 0) === $staffId) {
                $selectedRouteIds[] = (int) $route['id'];
            }
        }

        // 建立 SmartyEngine，作為後續操作的Smarty 模板引擎。
        $smarty = new SmartyEngine();
        $this->assignCommonData($smarty);

        $smarty->assign('staff', $staff);
        $smarty->assign('routes', $routeList);
        $smarty->assign('selectedRouteIds', $selectedRouteIds);
        $smarty->assign(
            'successMessage',
            session()->getFlashdata('success') ?? ''
        );
        $smarty->assign(
            'errorMessage',
            session()->getFlashdata('error') ?? ''
        );
        $smarty->assign('csrfField', csrf_field());

        $html = $smarty->fetch('delivery_staff_routes.tpl');

        return $this->response
            ->setContentType('text/html', 'UTF-8')
            ->setBody($html);
    }

    // 儲存指定送餐員負責的路線
    public function saveStaffRoutes(int $staffId)
    {
        // 確認送餐員存在
        $staffModel = new DeliveryStaffModel();
        // 取得本步驟後續使用的指定送餐員。
        $staff = $staffModel->find($staffId);

        if ($staff === null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound('找不到指定送餐員');
        }

        // 沒有勾選路線時，表單不會送 route_ids
        $routeIds = $this->request->getPost('route_ids') ?? [];

        // 用 is_array 檢查資料是否符合接下來操作需要的條件。
        if (! is_array($routeIds)) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to('/delivery_staff/' . $staffId . '/routes')
                ->with('error', '路線資料格式不正確。');
        }

        // 只允許選擇尚未指派，或目前屬於這位送餐員的路線
        $availableRoutes = db_connect()
            ->table('delivery_routes')
            // 指定本次查詢需要的欄位。
            ->select('id')
            ->groupStart()
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('delivery_staff_id', null)
                ->orWhere('delivery_staff_id', $staffId)
            ->groupEnd()
            // 執行組好的查詢。
            ->get()
            // 將查詢結果轉成陣列清單。
            ->getResultArray();

        $availableIds = array_map(
            'intval',
            array_column($availableRoutes, 'id')
        );

        // 依序處理 $routeIds 中的資料。
        foreach ($routeIds as $routeId) {
            if (
                ! ctype_digit((string) $routeId)
                || ! in_array((int) $routeId, $availableIds, true)
            ) {
                // 結束目前處理，將瀏覽器導向下一個頁面。
                return redirect()
                    ->to('/delivery_staff/' . $staffId . '/routes')
                    ->with('error', '所選路線無法指派，請重新選擇。');
            }
        }

        $routeIds = array_values(array_unique(array_map('intval', $routeIds)));

        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 開始資料庫交易，後續寫入一起提交或回復。
        $db->transBegin();

        // 先解除這位送餐員原本的路線
        $db->table('delivery_routes')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('delivery_staff_id', $staffId)
            // 更新符合查詢條件的舊記錄。
            ->update(['delivery_staff_id' => null]);

        // 再指派表單中勾選的路線
        if (! empty($routeIds)) {
            $db->table('delivery_routes')
                // 只保留識別值在指定清單中的記錄。
                ->whereIn('id', $routeIds)
                // 更新符合查詢條件的舊記錄。
                ->update(['delivery_staff_id' => $staffId]);
        }

        if ($db->transStatus() === false) {
            // 取消交易中的寫入，保留原本的資料狀態。
            $db->transRollback();

            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to('/delivery_staff/' . $staffId . '/routes')
                ->with('error', '路線儲存失敗，請稍後再試。');
        }

        // 提交交易中已成功執行的寫入。
        $db->transCommit();

        // 結束目前處理，將瀏覽器導向下一個頁面。
        return redirect()
            ->to('/delivery_staff/' . $staffId . '/routes')
            ->with('success', '送餐員負責路線已更新。');
    }

    // 顯示指定路線的案主列表
    public function routeClients(int $routeId)
    {
        // 建立 DeliveryRouteModel，作為後續操作的 $routeModel。
        $routeModel = new DeliveryRouteModel();
        // 取得本步驟後續使用的餐線資料。
        $route = $routeModel->find($routeId);
        // 透過 trim 統一 $city的型態或寫法。
        $city = trim((string) $this->request->getGet('city'));

        if ($route === null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound('找不到指定路線');
        }

        // 經緯度儲存在 client_profiles，因此查詢時要連接明細表
        $clientModel = new ClientModel();

        $clientQuery = $clientModel
            // 指定本次查詢需要的欄位。
            ->select(
                'clients.*'
            )
            // 把關聯表的資料接入此次查詢。
            ->join(
                'client_profiles',
                'client_profiles.client_id = clients.id',
                'left'
            )
            // 指定本次查詢需要的欄位。
            ->select('COALESCE(clients.latitude, client_profiles.latitude) AS profile_latitude, COALESCE(clients.longitude, client_profiles.longitude) AS profile_longitude', false)
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('clients.route_no', $route['route_no']);

        // 有選縣市時，只查該縣市的案主
        if ($city !== '') {
            // 追加查詢條件，縮小符合的記錄範圍。
            $clientQuery->where('clients.city', $city);
        }

        // 取得本步驟後續使用的案主清單。
        $clients = $clientQuery
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('clients.delivery_order', 'ASC')
            // 指定查詢結果的排序欄位及方向。
            ->orderBy('clients.id', 'ASC')
            ->findAll();

        // 整理已有經緯度的案主，交給地圖顯示
        $mapClients = array_values(array_map(
            static function (array $client): array {
                return [
                    'id'        => (int) $client['id'],
                    'name'      => $client['ct_name'],
                    'address'   => $client['ct_addr'],
                    'latitude'  => (float) $client['profile_latitude'],
                    'longitude' => (float) $client['profile_longitude'],
                    'order'     => (int) ($client['delivery_order'] ?? 0),
                ];
            },
            array_filter(
                $clients,
                static fn (array $client): bool =>
                    is_numeric($client['profile_latitude'] ?? null)
                    && is_numeric($client['profile_longitude'] ?? null)
            )
        ));

        // 避免案主資料被當成 HTML 或 JavaScript 程式碼
        $mapClientsJson = json_encode(
            $mapClients,
            JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG
            | JSON_HEX_APOS
            | JSON_HEX_AMP
            | JSON_HEX_QUOT
        );

        // 先建立 Smarty，再傳入頁面資料
        $smarty = new SmartyEngine();
        $this->assignCommonData($smarty);

        $smarty->assign('route', $route);
        $smarty->assign('clients', $clients);
        $smarty->assign('mapClientsJson', $mapClientsJson ?: '[]');
        $routeOrderUrl = base_url(
            'delivery-routes/' . $routeId . '/clients/order'
        );

        if ($city !== '') {
            $routeOrderUrl .= '?city=' . rawurlencode($city);
        }

        $smarty->assign('routeOrderUrl', $routeOrderUrl);
        $smarty->assign('selectedCity', $city);
        $smarty->assign('csrfField', csrf_field());
        $smarty->assign(
            'successMessage',
            session()->getFlashdata('success') ?? ''
        );
        $smarty->assign(
            'errorMessage',
            session()->getFlashdata('error') ?? ''
        );

        $html = $smarty->fetch('delivery_route_clients.tpl');

        return $this->response
            ->setContentType('text/html', 'UTF-8')
            ->setBody($html);
    }

    // 儲存拖曳後的案主送餐順序
    public function saveClientOrder(int $routeId)
    {
        // 建立 DeliveryRouteModel，作為後續操作的 $routeModel。
        $routeModel = new DeliveryRouteModel();
        // 取得本步驟後續使用的餐線資料。
        $route = $routeModel->find($routeId);

        // 透過 trim 統一 $city的型態或寫法。
        $city = trim((string) $this->request->getPost('city'));

        $returnUrl = '/delivery-routes/' . $routeId . '/clients';

        if ($city !== '') {
            $returnUrl .= '?city=' . rawurlencode($city);
        }

        if ($route === null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound('找不到指定路線');
        }

        // 表單中的 client_ids[] 順序就是拖曳後的順序
        $clientIds = $this->request->getPost('client_ids');

        // 用 is_array 檢查資料是否符合接下來操作需要的條件。
        if (! is_array($clientIds)) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to($returnUrl)
                ->with('error', '案主順序資料格式不正確。');
        }

        // 確認每個案主編號都是正整數
        foreach ($clientIds as $clientId) {
            if (! ctype_digit((string) $clientId)) {
                // 結束目前處理，將瀏覽器導向下一個頁面。
                return redirect()
                    ->to($returnUrl)
                    ->with('error', '案主編號資料不正確。');
            }
        }

        $clientIds = array_map('intval', $clientIds);

        // 不允許重複的案主編號
        if (count($clientIds) !== count(array_unique($clientIds))) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to($returnUrl)
                ->with('error', '案主排序資料有重複項目。');
        }

        // 取得目前屬於這條路線的案主編號
        $clientModel = new ClientModel();

        $expectedQuery = $clientModel
            // 指定本次查詢需要的欄位。
            ->select('id')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('route_no', $route['route_no']);

        if ($city !== '') {
            // 追加查詢條件，縮小符合的記錄範圍。
            $expectedQuery->where('city', $city);
        }

        $expectedIds = $expectedQuery->findColumn('id');
        // 有值時沿用原資料，缺值時才以預設值填入 $expectedIds。
        $expectedIds = array_map('intval', $expectedIds ?? []);

        // 確認送來的案主清單與這條路線目前的案主完全相同
        $submittedIds = $clientIds;
        sort($expectedIds);
        sort($submittedIds);

        if ($expectedIds !== $submittedIds) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to($returnUrl)
                ->with('error', '案主清單已變更，請重新整理頁面後再排序。');
        }

        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 開始資料庫交易，後續寫入一起提交或回復。
        $db->transBegin();

        // 依表單中的順序，從 1 開始寫入送餐順序
        foreach ($clientIds as $index => $clientId) {
            // 更新符合查詢條件的舊記錄。
            if (! $clientModel->update($clientId, [
                'delivery_order' => $index + 1,
            ])) {
                // 取消交易中的寫入，保留原本的資料狀態。
                $db->transRollback();

                // 結束目前處理，將瀏覽器導向下一個頁面。
                return redirect()
                    ->to($returnUrl)
                    ->with('error', '送餐順序儲存失敗。');
            }
        }

        if ($db->transStatus() === false) {
            // 取消交易中的寫入，保留原本的資料狀態。
            $db->transRollback();

            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to($returnUrl)
                ->with('error', '送餐順序儲存失敗。');
        }

        // 提交交易中已成功執行的寫入。
        $db->transCommit();

        // 結束目前處理，將瀏覽器導向下一個頁面。
        return redirect()
            ->to($returnUrl)
            ->with('success', '送餐順序已儲存。');
    }

    // 儲存單一路線的送餐員指派
    public function assign(int $id)
    {
        // 建立路線 Model，確認指定路線存在
        $routeModel = new DeliveryRouteModel();
        // 取得本步驟後續使用的餐線資料。
        $route = $routeModel->find($id);

        // 找不到路線時顯示 404
        if ($route === null) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound('找不到指定路線');
        }

        // 取得表單送來的送餐員編號
        $staffId = trim(
            (string) $this->request->getPost('delivery_staff_id')
        );

        // 空白代表取消指派；有值時必須是正整數
        $validationData = [
            'delivery_staff_id' => $staffId,
        ];
        // 整理欄位驗證規則使用的欄位與值。
        $rules = [
            'delivery_staff_id' => 'permit_empty|is_natural_no_zero',
        ];

        // 格式錯誤時回到路線指派頁
        if (! $this->validateData($validationData, $rules)) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to('/delivery-routes')
                ->with('error', '送餐員資料格式不正確。');
        }

        // 預設為 null，表示取消目前指派
        $staffIdToSave = null;

        // 有選擇送餐員時，確認該送餐員存在且啟用
        if ($staffId !== '') {
            // 建立 DeliveryStaffModel，作為後續操作的 $staffModel。
            $staffModel = new DeliveryStaffModel();

            // 取得本步驟後續使用的指定送餐員。
            $staff = $staffModel
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where('is_active', 1)
                ->find((int) $staffId);

            // 送餐員不存在或已停用時不更新
            if ($staff === null) {
                // 結束目前處理，將瀏覽器導向下一個頁面。
                return redirect()
                    ->to('/delivery-routes')
                    ->with('error', '找不到啟用中的送餐員，請重新選擇。');
            }

            $staffIdToSave = (int) $staffId;
        }

        // 更新路線的送餐員指派
        $updated = $routeModel->update($id, [
            'delivery_staff_id' => $staffIdToSave,
        ]);

        // 更新失敗時返回頁面並顯示錯誤
        if (! $updated) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to('/delivery-routes')
                ->with('error', '路線指派儲存失敗。');
        }

        // 更新成功後返回路線指派頁
        return redirect()
            ->to('/delivery-routes')
            ->with('success', '路線指派已更新。');
    }

    // 將共用網址及登入者資訊交給 Smarty 模板
    private function assignCommonData(SmartyEngine $smarty): void
    {
        // 傳入共用 CSS 網址
        $smarty->assign('cssUrl', base_url('css/style.css'));

        // 傳入側邊欄與麵包屑會使用的網址
        $smarty->assign('homeUrl', base_url('/'));
        $smarty->assign('clientListUrl', base_url('clients'));
        $smarty->assign('clientImportUrl', base_url('clients/import'));
        $smarty->assign('staffListUrl', base_url('delivery_staff'));
        $smarty->assign('deliveryRoutesUrl', base_url('delivery-routes'));
        $smarty->assign('trashUrl', base_url('clients/trash'));
        $smarty->assign('changePasswordUrl', base_url('change-password'));
        $smarty->assign('logoutUrl', base_url('logout'));

        // 取得登入帳號
        $currentUsername = session()->get('username') ?? '未取得帳號';

        // 取得顯示名稱；未設定時使用登入帳號
        $currentDisplayName = session()->get('display_name')
            ?: $currentUsername;

        // 將角色代碼轉成中文名稱
        $roleLabels = [
            'admin'  => '系統管理員',
            'staff'  => '工作人員',
            'viewer' => '唯讀使用者',
        ];

        // 執行組好的查詢。
        $currentRole = session()->get('role') ?? '';
        // 有值時沿用原資料，缺值時才以預設值填入 $currentRoleLabel。
        $currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';

        // 傳入側欄顯示的登入者資訊
        $smarty->assign('currentUsername', $currentUsername);
        $smarty->assign('currentDisplayName', $currentDisplayName);
        $smarty->assign('currentRoleLabel', $currentRoleLabel);

        // 傳入登出表單需要的 CSRF 欄位
        $smarty->assign('logoutCsrfField', csrf_field());
    }
}