<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// 宣告 AuthFilter 類別，將此元件的設定與操作集中在同一處。
class AuthFilter implements FilterInterface
{
    // 在 Controller 執行前檢查登入狀態
    public function before(RequestInterface $request, $arguments = null)
    {
        // 沒有登入標記就導回登入頁
        if (session()->get('isLoggedIn') !== true) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->to(site_url('login'))
                ->with('error', '請先登入');
        }

        // 每次從資料庫確認帳號仍存在，避免沿用失效的登入狀態。
        $db = db_connect();
        // 追加查詢條件，縮小符合的記錄範圍。
        $user = $db->table('users')->where('id', (int) session()->get('user_id'))->get()->getRowArray();
        if ($user === null) {
            session()->destroy();
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()->to(site_url('login'));
        }

        // 送餐帳號還必須綁定啟用且未移除的送餐員。
        if ($user['role'] === 'courier') {
            // 追加查詢條件，縮小符合的記錄範圍。
            $courier = $db->table('delivery_staff')->where(['user_id' => $user['id'], 'is_active' => 1, 'deleted_at' => null])->get()->getRowArray();
            if ($courier === null) {
                session()->destroy();
                // 結束目前處理，將瀏覽器導向下一個頁面。
                return redirect()->to(site_url('login'));
            }
            session()->set('courier_id', (int) $courier['id']);
        }
        session()->set('role', $user['role']);

        // 有登入標記時，讓請求繼續執行
        return null;
    }

    // 這個 Filter 不需要修改 Controller 執行後的回應
    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        // 不做額外處理
    }
}