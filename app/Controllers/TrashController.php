<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\DeliveryStaffModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class TrashController extends BaseController
{
    public function index()
    {
        return view('trash/index', [
            'clients' => (new ClientModel())->onlyDeleted()->orderBy('d_date', 'DESC')->findAll(),
            'staff' => (new DeliveryStaffModel())->onlyDeleted()->orderBy('deleted_at', 'DESC')->findAll(),
            'canManage' => in_array(session()->get('role'), ['admin', 'staff'], true),
        ]);
    }

    public function confirm(string $type, int $id)
    {
        $record = $this->model($type)->onlyDeleted()->find($id);
        if (!$record) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('trash/confirm', [
            'type' => $type, 'id' => $id, 'name' => $record[$type === 'clients' ? 'ct_name' : 'staff_name'],
            'blocked' => $this->hasHistory($type, $id),
        ]);
    }

    public function restore(string $type, int $id)
    {
        $field = $type === 'clients' ? 'd_date' : 'deleted_at';
        $db = db_connect();
        $db->table($type)->where('id', $id)->where($field . ' !=', null)->update([$field => null]);
        if ($db->affectedRows() !== 1) {
            return $this->back('error', '找不到可還原的資料。');
        }
        log_message('notice', 'Trash restore {type} {id} by {actor}', ['type' => $type, 'id' => $id, 'actor' => session()->get('user_id')]);
        return $this->back('success', '資料已還原。');
    }

    public function purge(string $type, int $id)
    {
        if ($this->request->getPost('confirm') !== 'yes') {
            return $this->back('error', '請先確認永久刪除。');
        }
        if ($this->hasHistory($type, $id)) {
            return $this->back('error', '此資料有配送或錨點紀錄，必須保留封存。');
        }

        $db = db_connect();
        $field = $type === 'clients' ? 'd_date' : 'deleted_at';
        $db->table($type)->where('id', $id)->where($field . ' !=', null)->delete();
        if ($db->affectedRows() !== 1) {
            return $this->back('error', '找不到可永久刪除的資料。');
        }
        log_message('notice', 'Trash purge {type} {id} by {actor}', ['type' => $type, 'id' => $id, 'actor' => session()->get('user_id')]);
        return $this->back('success', '資料已永久刪除。');
    }

    private function hasHistory(string $type, int $id): bool
    {
        $db = db_connect();
        if ($type === 'clients') {
            return $db->table('care_anchors')->where('client_id', $id)->countAllResults() > 0
                || $db->table('care_stops')->where('client_id', $id)->countAllResults() > 0;
        }

        return $db->table('care_tasks')->where('staff_id', $id)->countAllResults() > 0
            || $db->table('care_positions')->where('staff_id', $id)->countAllResults() > 0
            || $db->table('care_events')->where('kind', 'reassign')
                ->where("CAST(JSON_EXTRACT(details, '$.before_staff') AS DECIMAL) =", $id)->countAllResults() > 0;
    }

    private function model(string $type): ClientModel|DeliveryStaffModel
    {
        return $type === 'clients' ? new ClientModel() : new DeliveryStaffModel();
    }

    private function back(string $kind, string $message)
    {
        return redirect()->to(site_url('trash'))->with($kind, $message)->withCookies();
    }
}
