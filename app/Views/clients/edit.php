<?php /**@var array $client*/ 
// 縣市下拉選單的選項
$cityOptions = [
    '臺北市', '新北市', '桃園市', '臺中市', '臺南市', '高雄市',
    '基隆市', '新竹市', '嘉義市',
    '新竹縣', '苗栗縣', '彰化縣', '南投縣', '雲林縣',
    '嘉義縣', '屏東縣', '宜蘭縣', '花蓮縣', '臺東縣',
    '澎湖縣', '金門縣', '連江縣',
];
?>
<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <title>修改案主</title>

    <!-- 載入 public/css/style.css -->
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>


<body>

    <!-- 整體左右版面 -->
    <div class="layout">
        <!-- 左側選單 -->
        <aside class="sidebar">
            <h2>案主管理系統</h2>

            <nav>
                <!-- 前往系統首頁 -->
                <a href="<?= base_url('/') ?>">首頁</a>

                <!-- 案主管理選單預設展開 -->
                <details class="sidebar-menu-group" open>
                    <summary>案主管理</summary>

                    <div class="sidebar-submenu">
                        <!-- 前往案主列表 -->
                        <a href="<?= base_url('clients') ?>">案主資料</a>
                    </div>
                </details>

                <!-- 送餐員管理選單 -->
                <details class="sidebar-menu-group">
                    <summary>送餐員管理</summary>

                    <div class="sidebar-submenu">
                        <a href="<?= base_url('delivery_staff') ?>">送餐員資料</a>
                    </div>
                </details>

                <!-- 前往資源回收桶 -->
                <a href="<?= base_url('clients/trash') ?>">資源回收桶</a>
            </nav>
            <?php
            // 取得登入帳號；Session 沒有帳號時顯示提示文字
            $currentUsername = session()->get('username') ?? '未取得帳號';

            // 取得顯示名稱；沒有設定時使用登入帳號
            $currentDisplayName = session()->get('display_name')
                ?: $currentUsername;

            // 將角色代碼換成中文名稱
            $roleLabels = [
                'admin'  => '系統管理員',
                'staff'  => '工作人員',
                'viewer' => '唯讀使用者',
            ];

            // 取得目前角色；未知角色顯示預設文字
            $currentRole = session()->get('role') ?? '';
            $currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';
            ?>

            <!-- 側欄左下角只顯示「個人設定」入口 -->
            <div class="sidebar-footer">

                <!-- details/summary 可點開或收合設定內容，不需要另外寫 JavaScript -->
                <details class="sidebar-settings">

                    <!-- 收合時只會看到這個標題 -->
                    <summary class="sidebar-settings-trigger">
                        個人設定
                    </summary>

                    <!-- 點開後才顯示的設定內容 -->
                    <div class="sidebar-settings-panel">

                        <!-- 顯示登入者資訊 -->
                        <div class="sidebar-account-info">

                            <p class="sidebar-account-row">
                                <span class="sidebar-account-label">登入帳號</span>
                                <strong class="sidebar-account-value">
                                    <?= esc($currentUsername) ?>
                                </strong>
                            </p>

                            <p class="sidebar-account-row">
                                <span class="sidebar-account-label">顯示名稱</span>
                                <strong class="sidebar-account-value">
                                    <?= esc($currentDisplayName) ?>
                                </strong>
                            </p>

                            <p class="sidebar-account-row">
                                <span class="sidebar-account-label">角色</span>
                                <strong class="sidebar-account-value">
                                    <?= esc($currentRoleLabel) ?>
                                </strong>
                            </p>
                        </div>

                        <!-- 前往目前已完成的更新密碼頁面 -->
                        <a
                            href="<?= base_url('change-password') ?>"
                            class="sidebar-settings-link"
                        >
                            更新密碼
                        </a>

                        <!-- 登出會改變登入狀態，所以使用 POST 表單 -->
                        <form
                            action="<?= base_url('logout') ?>"
                            method="post"
                            class="sidebar-logout-form"
                        >
                            <!-- 產生 CSRF Token，供 CSRF Filter 驗證 -->
                            <?= csrf_field() ?>

                            <!-- 送出登出請求 -->
                            <button type="submit" class="sidebar-logout-button">
                                登出
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </aside>

        <!-- 右側主要內容 -->
        <main class="content">
            <h1>修改案主</h1>

            <?php if (session()->has('errors')): ?>
                <!-- 逐條顯示Controller傳回的驗證錯誤 -->
                <ul class="message-error">
                    <?php foreach (session('error') as $error):?>
                    <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <!-- 目前先建立表單畫面
            下一階段才會設定 action 與更新 Route -->
            <form action="<?= base_url('clients/update/' . $client['id']) ?>" method="post">

                <!--
                    產生 CSRF Token
                    CSRF Filter 會檢查表單是否來自自己的網站
                -->
                <?= csrf_field() ?>

                <!-- 顯示目前修改的案主編號 -->
                <p>
                    案主編號：
                    <?= esc($client['id']) ?>
                </p>

                <div>
                    <label for="ct_name">案主姓名</label>

                    <!--
                    value 放入資料庫原本的案主姓名
                    esc() 避免資料造成 XSS
                    -->
                    <input type="text" name="ct_name" id="ct_name" value="<?= esc(old('ct_name', $client['ct_name'])) ?>">
                </div>
                <br>

                <div>
                    <label for="city">縣市</label>

                    <select id="city" name="city" required>
                        <option value="">請選擇縣市</option>

                        <?php foreach ($cityOptions as $cityOption): ?>
                            <option
                                value="<?= esc($cityOption, 'attr') ?>"
                                <?= old('city', $client['city'] ?? '') === $cityOption
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= esc($cityOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <br>

                <div>
                    <label for="ct_addr">案主地址</label>

                    <!-- 顯示資料庫原本的案主地址 -->
                    <input type="text" id="ct_addr" name="ct_addr" value="<?= esc(old('ct_addr', $client['ct_addr'])) ?>">
                </div>
                <br>

                <div>
                    <label for="route_no">路線編號</label>

                    <!-- 顯示資料庫原本的案主路線編號 -->
                    <input type="number" id="route_no" name="route_no" value="<?= esc(old('route_no', $client['route_no'])) ?>">
                </div>
                <br>

                <!--
                    type="submit" 會送出目前所在的表單
                    btn-primary 是藍色按鈕樣式 (style.css)
                -->
                <button type="submit" class="btn btn-primary">儲存修改</button>

                <!-- 返回列表只是前往其他頁面
                所以繼續使用 a，再套用按鈕樣式 -->
                <a class="btn btn-warning" href="<?= base_url('clients') ?>">返回列表</a>

            </form>
        </main>

    </div>
</body>
</html>