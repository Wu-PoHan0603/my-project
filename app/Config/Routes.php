<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */


// 執行組好的查詢。
$routes->get('/', 'Home::index', ['filter' => 'auth']);


// 執行組好的查詢。
$routes->get('clients', 'ClientController::index', ['filter' => 'role:admin,staff,viewer']);


// 地址預覽使用 POST，並限制可維護案主資料的角色。
$routes->post('clients/geocode', 'ClientController::geocode', ['filter' => 'role:admin,staff']);
// 執行組好的查詢。
$routes->get('clients/create', 'ClientController::create', ['filter' => 'role:admin,staff']); 


// 執行組好的查詢。
$routes->get('clients/edit/(:num)','ClientController::edit/$1', ['filter' => 'role:admin,staff']);


// 統一回收桶入口，還原及永久刪除另有寫入權限。
$routes->get('trash', 'TrashController::index', ['filter' => 'role:admin,staff,viewer']);
$routes->addRedirect('clients/trash', 'trash');
// 同一控制器處理兩類資料，路由只接受這兩種固定類型。
foreach (['clients', 'delivery_staff'] as $trashType) {
    // 整理 $manageTrash使用的欄位與值。
    $manageTrash = ['filter' => 'role:admin,staff'];
    // 執行組好的查詢。
    $routes->get('trash/' . $trashType . '/(:num)/confirm', 'TrashController::confirm/' . $trashType . '/$1', $manageTrash);
    $routes->post('trash/' . $trashType . '/(:num)/restore', 'TrashController::restore/' . $trashType . '/$1', $manageTrash);
    $routes->post('trash/' . $trashType . '/(:num)/purge', 'TrashController::purge/' . $trashType . '/$1', $manageTrash);
}


// 執行組好的查詢。
$routes->get('login', 'AuthController::login');


// 執行組好的查詢。
$routes->get(
    'change-password',
    'AuthController::changePassword',
    ['filter' => 'auth']
);

// 登入後才能讀取案主詳細資料
// (:num) 代表網址中的案主編號
// $1 會將該編號傳給 details() 方法
$routes->get(
    'clients/(:num)/details',
    'ClientController::details/$1',
    ['filter' => 'role:admin,staff,viewer']
);

// 登入後才能讀取案主照片
// (:num) 是案主編號，$1 會傳給 photoPreview()
$routes->get(
    'clients/(:num)/photo-preview',
    'ClientController::photoPreview/$1',
    ['filter' => 'role:admin,staff,viewer']
);

// 顯示指定案主的附件；網址中的兩個數字依序是案主編號與附件編號
$routes->get(
    'clients/(:num)/attachments/(:num)', // 附件預覽網址
    'ClientController::viewAttachment/$1/$2',
    ['filter' => 'role:admin,staff,viewer'] // 限制已登入的使用者才能查看
);

// 開啟 Smarty 測試頁
$routes->get('smarty-demo', 'SmartyDemoController::index');

// 登入後才可以看到送餐員列表
$routes->get(
    'delivery_staff',
    'DeliveryStaffController::index',
    ['filter' => 'role:admin,staff,viewer']
);

// 新增送餐員
$routes->get(
    'delivery_staff/create',
    'DeliveryStaffController::create',
    ['filter' => ['auth', 'role:admin,staff']]
);

// GET 用來查看指定送餐員的詳細資料
// (:num) 接收網址中的送餐員編號
// $1 將編號傳給 DeliveryStaffController::detail()
// auth 過濾器要求使用者先登入
$routes->get(
    'delivery_staff/(:num)/detail',
    'DeliveryStaffController::detail/$1',
    ['filter' => 'role:admin,staff,viewer']
);

// GET 用來開啟指定送餐員的修改表單
$routes->get(
    'delivery_staff/(:num)/edit',
    'DeliveryStaffController::edit/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 查看指定送餐員負責的路線
$routes->get(
    'delivery_staff/(:num)/routes',
    'DeliveryRouteController::staffRoutes/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 顯示路線指派頁
$routes->get(
    'delivery-routes',
    'DeliveryRouteController::index',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 顯示案主 Excel 匯入頁；限已登入的管理員或工作人員使用
$routes->get(
    'clients/import',
    'ClientController::import',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 匯出現有案主資料為 Excel；限已登入的管理員或工作人員使用
$routes->get(
    'clients/export',
    'ClientController::export',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 查看指定路線中的案主
$routes->get(
    'delivery-routes/(:num)/clients',
    'DeliveryRouteController::routeClients/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 執行組好的查詢。
$routes->get(
    'route-planner',
    'DeliveryRouteController::planner',
    ['filter' => ['auth', 'role:admin,staff']]
);


// 提供地圖總覽即時切換所需的餐線與案主資料
$routes->post('delivery-routes/(:num)/rename', 'DeliveryRouteController::rename/$1', ['filter' => 'role:admin,staff']);

// 執行組好的查詢。
$routes->get(
    'route-planner/data',
    'DeliveryRouteController::plannerData',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 配送任務開放給指定管理角色與送餐員，任務本身仍會檢查歸屬。
$routes->group('operations', ['filter' => 'role:admin,staff,courier'], static function (RouteCollection $routes) {
    // 執行組好的查詢。
    $routes->get('', 'DeliveryOperationsController::index');
    // 執行組好的查詢。
    $routes->get('(:num)', 'DeliveryOperationsController::detail/$1');
    foreach (['start', 'position', 'result', 'manual_arrival', 'reassign', 'cancel', 'complete'] as $action) {
        $routes->post('(:num)/' . $action, 'DeliveryOperationsController::operate/$1/' . $action);
    }
});
$routes->post('operations/collision/(:num)/review', 'DeliveryOperationsController::reviewCollision/$1', ['filter' => 'role:admin']);
$routes->post('operations/(:num)/stop_radius', 'DeliveryOperationsController::operate/$1/stop_radius', ['filter' => 'role:admin']);
// 執行組好的查詢。
$routes->get('operations/map', 'DeliveryOperationsController::map', ['filter' => 'role:admin,staff']);
// 案主基本座標與即時配送位置分開讀取，便於地圖分圖層顯示。
$routes->get('operations/map/clients', 'DeliveryOperationsController::clientLocations', ['filter' => 'role:admin,staff']);
// 執行組好的查詢。
$routes->get('operations/live', 'DeliveryOperationsController::live', ['filter' => 'role:admin,staff']);
foreach (['anchor', 'publish', 'assign', 'radius', 'collision'] as $action) {
    $roles = in_array($action, ['radius', 'collision'], true) ? 'role:admin' : 'role:admin,staff';
    $routes->post('operations/setup/' . $action, 'DeliveryOperationsController::configure/' . $action, ['filter' => $roles]);
}

// POST 操作：會新增、修改或刪除資料的請求

// 新增案主
// 使用 POST 傳送表單；案主網址已有 auth Filter，這裡限制只有管理員和工作人員能新增
$routes->post(
    'clients',
    'ClientController::store',
    ['filter' => 'role:admin,staff']
);

// 修改指定案主
// (:num) 代表網址中的案主編號，$1 會將編號傳給 update()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能修改
$routes->post(
    'clients/update/(:num)',
    'ClientController::update/$1',
    ['filter' => 'role:admin,staff']
);

// 刪除指定案主
// 刪除會改變資料狀態，因此使用 POST
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能刪除
$routes->post(
    'clients/delete/(:num)',
    'ClientController::delete/$1',
    ['filter' => 'role:admin,staff']
);

// 還原資源回收桶中的案主
// (:num) 代表案主編號，$1 會傳給 restore()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能還原
$routes->post(
    'clients/restore/(:num)',
    'TrashController::restore/clients/$1',
    ['filter' => 'role:admin,staff']
);

// 永久刪除指定案主
// (:num) 代表案主編號，$1 會傳給 forceDelete()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能永久刪除
$routes->post(
    'clients/force-delete/(:num)',
    'TrashController::purge/clients/$1',
    ['filter' => 'role:admin,staff']
);

// 接收登入表單
// 登入前尚未有使用者角色，因此不套用 auth 或 role Filter
$routes->post(
    'login',
    'AuthController::attemptLogin'
);

// 登出目前登入者
// 登出會清除 Session，因此要求使用者先登入
$routes->post(
    'logout',
    'AuthController::logout',
    ['filter' => 'auth']
);

// 更新目前登入者的密碼
// 所有已登入角色都可以修改自己的密碼
$routes->post(
    'change-password',
    'AuthController::updatePassword',
    ['filter' => 'auth']
);

// 修改指定案主的詳細資料
// (:num) 代表案主編號，$1 會傳給 updateDetails()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能修改
$routes->post(
    'clients/(:num)/details',
    'ClientController::updateDetails/$1',
    ['filter' => 'role:admin,staff']
);

// 上傳指定案主的附件
// (:num) 代表案主編號，$1 會傳給 uploadAttachment()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能上傳
$routes->post(
    'clients/(:num)/attachments',
    'ClientController::uploadAttachment/$1',
    ['filter' => 'role:admin,staff']
);

// 刪除指定案主的附件
// 第一個 (:num) 是案主編號，第二個 (:num) 是附件編號
// $1、$2 會依序傳給 deleteAttachment()
// 案主網址已有 auth Filter，這裡限制只有管理員和工作人員能刪除附件
$routes->post(
    'clients/(:num)/attachments/(:num)/delete',
    'ClientController::deleteAttachment/$1/$2',
    ['filter' => 'role:admin,staff']
);

// 新增送餐員
// 要求使用者已登入，且角色是管理員或工作人員
$routes->post(
    'delivery_staff',
    'DeliveryStaffController::store',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 修改指定送餐員
// (:num) 代表送餐員編號，$1 會傳給 update()
$routes->post(
    'delivery_staff/update/(:num)',
    'DeliveryStaffController::update/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 刪除指定送餐員
// (:num) 代表送餐員編號，$1 會傳給 delete()
$routes->post(
    'delivery_staff/delete/(:num)',
    'DeliveryStaffController::delete/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 儲存指定路線的送餐員指派
// (:num) 代表路線資料編號，$1 會傳給 assign()
$routes->post(
    'delivery-routes/assign/(:num)',
    'DeliveryRouteController::assign/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 儲存指定送餐員負責的路線
$routes->post(
    'delivery_staff/(:num)/routes',
    'DeliveryRouteController::saveStaffRoutes/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);


// 儲存指定路線的案主送餐順序
$routes->post(
    'delivery-routes/(:num)/clients/order',
    'DeliveryRouteController::saveClientOrder/$1',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 接收 Excel 檔案並產生資料預覽；限已登入的管理員或工作人員使用
$routes->post(
    'clients/import/preview',
    'ClientController::previewImport',
    ['filter' => ['auth', 'role:admin,staff']]
);

// 使用者確認預覽資料後，才更新案主資料
$routes->post(
    'clients/import/confirm',
    'ClientController::confirmImport',
    ['filter' => ['auth', 'role:admin,staff']]
);