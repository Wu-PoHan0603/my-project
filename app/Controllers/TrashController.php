<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\DeliveryStaffModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// 宣告 TrashController 類別，將此元件的設定與操作集中在同一處。
class TrashController extends BaseController
{
    // 同一頁分別查詢案主與送餐員的軟刪除資料。
    public function index()
    {
        // 以指定模板呈現這次操作所需的頁面資料。
        return view('trash/index', [
            // 指定查詢結果的排序欄位及方向。
            'clients' => (new ClientModel())->onlyDeleted()->orderBy('d_date', 'DESC')->findAll(),
            // 指定查詢結果的排序欄位及方向。
            'staff' => (new DeliveryStaffModel())->onlyDeleted()->orderBy('deleted_at', 'DESC')->findAll(),
            // 執行組好的查詢。
            'canManage' => in_array(session()->get('role'), ['admin', 'staff'], true),
        ]);
    }

    // 確認頁只查已移除的資料，保有歷史紀錄時顯示保留原因。
    public function confirm(string $type, int $id)
    {
        $record = $this->model($type)->onlyDeleted()->find($id);
        if (!$record) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw PageNotFoundException::forPageNotFound();
        }

        // 以指定模板呈現這次操作所需的頁面資料。
        return view('trash/confirm', [
            'type' => $type, 'id' => $id, 'name' => $record[$type === 'clients' ? 'ct_name' : 'staff_name'],
            'blocked' => $this->hasHistory($type, $id),
        ]);
    }

    // 以資料仍在回收桶為更新條件，還原時無須修改其餘欄位。
    public function restore(string $type, int $id)
    {
        $field = $type === 'clients' ? 'd_date' : 'deleted_at';
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 追加查詢條件，縮小符合的記錄範圍。
        $db->table($type)->where('id', $id)->where($field . ' !=', null)->update([$field => null]);
        if ($db->affectedRows() !== 1) {
            return $this->back('error', '找不到可還原的資料。');
        }
        // 執行組好的查詢。
        log_message('notice', 'Trash restore {type} {id} by {actor}', ['type' => $type, 'id' => $id, 'actor' => session()->get('user_id')]);
        return $this->back('success', '資料已還原。');
    }

    // 明確確認後才嘗試永久刪除，並再次檢查歷史資料。
    public function purge(string $type, int $id)
    {
        if ($this->request->getPost('confirm') !== 'yes') {
            return $this->back('error', '請先確認永久刪除。');
        }
        if ($this->hasHistory($type, $id)) {
            return $this->back('error', '此資料有配送或錨點紀錄，必須保留封存。');
        }

        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        $field = $type === 'clients' ? 'd_date' : 'deleted_at';
        // 追加查詢條件，縮小符合的記錄範圍。
        $db->table($type)->where('id', $id)->where($field . ' !=', null)->delete();
        if ($db->affectedRows() !== 1) {
            return $this->back('error', '找不到可永久刪除的資料。');
        }
        // 執行組好的查詢。
        log_message('notice', 'Trash purge {type} {id} by {actor}', ['type' => $type, 'id' => $id, 'actor' => session()->get('user_id')]);
        return $this->back('success', '資料已永久刪除。');
    }

    // 保留仍被錨點、配送任務、定位或改派紀錄引用的資料。
    private function hasHistory(string $type, int $id): bool
    {
        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        if ($type === 'clients') {
            // 追加查詢條件，縮小符合的記錄範圍。
            return $db->table('care_anchors')->where('client_id', $id)->countAllResults() > 0
                // 追加查詢條件，縮小符合的記錄範圍。
                || $db->table('care_stops')->where('client_id', $id)->countAllResults() > 0;
        }

        // 追加查詢條件，縮小符合的記錄範圍。
        return $db->table('care_tasks')->where('staff_id', $id)->countAllResults() > 0
            // 追加查詢條件，縮小符合的記錄範圍。
            || $db->table('care_positions')->where('staff_id', $id)->countAllResults() > 0
            // 追加查詢條件，縮小符合的記錄範圍。
            || $db->table('care_events')->where('kind', 'reassign')
                // 追加查詢條件，縮小符合的記錄範圍。
                ->where("CAST(JSON_EXTRACT(details, '$.before_staff') AS DECIMAL) =", $id)->countAllResults() > 0;
    }

    // 定義 model 操作，這裡的參數描述呼叫時要提供的輸入。
    private function model(string $type): ClientModel|DeliveryStaffModel
    {
        return $type === 'clients' ? new ClientModel() : new DeliveryStaffModel();
    }

    // 定義 back 操作，這裡的參數描述呼叫時要提供的輸入。
    private function back(string $kind, string $message)
    {
        // 將本次產生的 Cookie 帶到跳轉回應。
        return redirect()->to(site_url('trash'))->with($kind, $message)->withCookies();
    }
}
