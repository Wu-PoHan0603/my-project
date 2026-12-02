<?php

namespace App\Controllers;

use App\Models\UserModel;

// 宣告 AuthController 類別，將此元件的設定與操作集中在同一處。
class AuthController extends BaseController
{
    // 顯示登入頁
    public function login()
    {
        // 已登入就直接回案主列表，不再顯示登入表單
        if (session()->get('isLoggedIn') === true) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()->to(site_url('/'));
        }

        // 未登入才顯示登入頁
        return view('auth/login');
    }

    // 接收並驗證登入表單
    public function attemptLogin()
    {
        // 取得使用者輸入的帳號與密碼
        // 清理帳號兩側空白，密碼保留輸入的每個字元。
        $username = trim((string) $this->request->getPost('username'));
        // 自送出的表單取得 $password。
        $password = (string) $this->request->getPost('password');

        // 同時限制來源 IP 與帳號的嘗試頻率，降低反覆猜密碼的機會。
        $throttle = service('throttler');
        // 節流鍵採雜湊，避免把原始 IP 或帳號直接當成快取鍵。
        $ipKey = hash('sha256', $this->request->getIPAddress());
        // 帳號節流統一使用小寫，避免只切換大小寫就重新計數。
        $accountKey = hash('sha256', mb_strtolower($username));
        if (!$throttle->check('login-ip-' . $ipKey, 30, 60)
            || !$throttle->check('login-account-' . $accountKey . '-' . $ipKey, 5, 60)) {
            log_message('notice', 'Login throttled {account}', ['account' => $accountKey]);
            // 以 HTTP 狀態碼告訴呼叫端本次結果。
            return $this->response->setStatusCode(429)->setBody('登入嘗試過於頻繁，請稍後再試。');
        }

        // 用帳號查詢 users 資料表
        $userModel = new UserModel();
        // 取得本步驟後續使用的登入帳號資料。
        $user = $userModel
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where('username', $username)
            ->first();

        // 對送餐角色另外確認綁定的送餐員仍啟用且尚未軟刪除。
        $active = $user && ($user['role'] !== 'courier' || db_connect()->table('delivery_staff')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where(['user_id' => $user['id'], 'is_active' => 1, 'deleted_at' => null])->countAllResults() > 0);
        // 帳號不存在，或密碼和雜湊不相符，就拒絕登入
        if (
            !$active
            || ! password_verify($password, $user['password_hash'])
        ) {
            log_message('notice', 'Login rejected {account}', ['account' => $accountKey]);
            // 失敗後返回登入頁並帶回 Cookie，只保留帳號供重填。
            return redirect()->to(site_url('login'))->withCookies()
                ->with('login_username', $username)
                ->with('error', '帳號或密碼錯誤');
        }

        log_message('notice', 'Login accepted for user {id}', ['id' => $user['id']]);

        // 登入成功後更新 Session ID，降低 Session 固定攻擊的風險
        session()->regenerate(true);
        session()->set([
            'user_id'  => $user['id'],
            'username' => $user['username'],
            'isLoggedIn' => true,

            // 新增：側欄要顯示的名稱；名稱空白時使用帳號名稱
            'display_name' => $user['display_name'] ?: $user['username'],

            // 新增：從 users 資料表讀取角色代碼
            'role' => $user['role'],
        ]);

        // 成功後回到案主資料列表
        return redirect()->to(site_url('/'))->withCookies();
    }

    // 清除登入 Session，然後回到登入頁
    public function logout()
    {
        session()->destroy();

        // 結束目前處理，將瀏覽器導向下一個頁面。
        return redirect()
            // 將本次產生的 Cookie 帶到跳轉回應。
            ->to(site_url('login'))->withCookies();
    }

    // 顯示修改密碼表單
    public function changePassword()
    {
        // 以指定模板呈現這次操作所需的頁面資料。
        return view('auth/change_password');
    }

    // 接收表單並更新密碼
    public function updatePassword()
    {
        // 取得表單資料
        // 密碼不要 trim，因為空白可能是密碼的一部分
        $data = [
            'current_password' => (string) $this->request->getPost('current_password'),
            'new_password'     => (string) $this->request->getPost('new_password'),
            'confirm_password' => (string) $this->request->getPost('confirm_password'),
        ];

        // 設定伺服器端驗證規則
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        // 設定中文錯誤訊息
        $messages = [
            'current_password' => [
                'required' => '請輸入目前密碼。',
            ],
            'new_password' => [
                'required'   => '請輸入新密碼。',
                'min_length' => '新密碼至少需要 8 個字元。',
            ],
            'confirm_password' => [
                'required' => '請再次輸入新密碼。',
                'matches'  => '兩次輸入的新密碼不一致。',
            ],
        ];

        // 驗證失敗就返回表單並顯示錯誤
        // 不保留密碼欄位內容，避免密碼被重新填回網頁
        if (! $this->validateData($data, $rules, $messages)) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->back()
                ->with('errors', $this->validator->getErrors());
        }

        // 建立 UserModel，作為後續操作的 $userModel。
        $userModel = new UserModel();

        // 檢查 Session 是否有使用者編號
        $userId = session()->get('user_id');

        // 用 empty 檢查資料是否符合接下來操作需要的條件。
        if (empty($userId)) {
            // Session 資料不完整時，清除登入狀態並回登入頁
            session()->destroy();

            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()->to('/login');
        }

        // 依照目前登入者的 id 查詢 users 資料表
        $user = $userModel->find((int) $userId);

        if ($user === null) {
            // 找不到這個使用者時，清除登入狀態
            session()->destroy();

            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()->to('/login');
        }

        // 用表單輸入的目前密碼，比對資料庫裡的密碼雜湊
        if (! password_verify($data['current_password'], $user['password_hash'])) {
            // 結束目前處理，將瀏覽器導向下一個頁面。
            return redirect()
                ->back()
                ->with('error', '目前密碼不正確。');
        }

        // 將新密碼轉成雜湊字串，不直接儲存明文密碼
        // 資料庫只保存新密碼的雜湊值。
        $newPasswordHash = password_hash(
            $data['new_password'],
            PASSWORD_DEFAULT
        );

        // 只更新目前登入使用者的 password_hash 欄位
        $userModel->update((int) $userId, [
            'password_hash' => $newPasswordHash,
        ]);

        // 密碼更新後重新產生 Session ID
        session()->regenerate(true);

        // 回案主列表並顯示成功訊息
        return redirect()
            ->to(site_url('/'))
            // 將本次產生的 Cookie 帶到跳轉回應。
            ->with('success', '密碼修改成功。')->withCookies();
    }
}