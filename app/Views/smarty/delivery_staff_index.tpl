{* 送餐員列表：顯示資料、操作按鈕與共用側邊欄 *}
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="{$cssUrl|escape:'html'}">
    <title>送餐員資料｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    {* 系統側邊導覽 *}
    <aside class="sidebar">
        <h2>案主管理系統</h2>

        <nav aria-label="主要導覽">
            <a href="{$homeUrl|escape:'html'}">首頁</a>

            <details class="sidebar-menu-group">
                <summary>案主管理</summary>
                <div class="sidebar-submenu">
                    <a href="{$clientListUrl|escape:'html'}">案主資料</a>
                </div>
            </details>

            <details class="sidebar-menu-group" open>
                <summary>送餐員管理</summary>
                <div class="sidebar-submenu">
                    <a href="{$staffListUrl|escape:'html'}" aria-current="page">
                        送餐員資料
                    </a>

                    {* 管理員與工作人員才可使用管理功能 *}
                    {if $canManageStaff}
                        <a href="{$deliveryRoutesUrl|escape:'html'}">路線指派</a>
                        <a href="{$routePlannerUrl|escape:'html'}">地圖總覽</a>
                    {/if}
                </div>
            </details>

            <a href="{$trashUrl|escape:'html'}">資源回收桶</a>
        </nav>

        {* 登入者資訊與帳號操作 *}
        <div class="sidebar-footer">
            <details class="sidebar-settings">
                <summary class="sidebar-settings-trigger">個人設定</summary>

                <div class="sidebar-settings-panel">
                    <div class="sidebar-account-info">
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">登入帳號</span>
                            <strong class="sidebar-account-value">
                                {$currentUsername|escape:'html'}
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">顯示名稱</span>
                            <strong class="sidebar-account-value">
                                {$currentDisplayName|escape:'html'}
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">角色</span>
                            <strong class="sidebar-account-value">
                                {$currentRoleLabel|escape:'html'}
                            </strong>
                        </p>
                    </div>

                    <a
                        href="{$changePasswordUrl|escape:'html'}"
                        class="sidebar-settings-link"
                    >
                        更新密碼
                    </a>

                    <form
                        action="{$logoutUrl|escape:'html'}"
                        method="post"
                        class="sidebar-logout-form"
                    >
                        {$logoutCsrfField nofilter}

                        <button type="submit" class="sidebar-logout-button">
                            登出
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </aside>

    {* 頁面主要內容 *}
    <main class="content">
        <nav class="page-breadcrumb" aria-label="麵包屑導覽">
            <a href="{$homeUrl|escape:'html'}">首頁</a>
            <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
            <span>送餐員管理</span>
            <span class="page-breadcrumb-separator" aria-hidden="true">&gt;</span>
            <span aria-current="page">送餐員資料</span>
        </nav>

        <h1>送餐員資料</h1>

        {* 顯示操作結果或欄位驗證錯誤 *}
        {if $successMessage}
            <p class="delivery-message-success">
                {$successMessage|escape:'html'}
            </p>
        {/if}

        {if $errorMessage}
            <p class="delivery-message-error">
                {$errorMessage|escape:'html'}
            </p>
        {/if}

        {if !empty($errors)}
            <div class="delivery-message-error" role="alert">
                <p>請檢查以下欄位：</p>
                <ul>
                    {foreach $errors as $message}
                        <li>{$message|escape:'html'}</li>
                    {/foreach}
                </ul>
            </div>
        {/if}

        <section class="delivery-staff-card" aria-labelledby="staff-list-title">
            <div class="delivery-staff-list-heading">
                <div>
                    <h2 id="staff-list-title">送餐員資料列表</h2>
                    <p class="delivery-staff-description">查看送餐員資料與目前餐線。</p>
                </div>

                {* 新增是主要操作，使用品牌綠按鈕 *}
                {if $canManageStaff}
                    <a href="{$createStaffUrl|escape:'html'}" class="btn btn-primary">
                        新增送餐員
                    </a>
                {/if}
            </div>

            {if !empty($staffList)}
                {* 小螢幕可在表格區域左右滑動 *}
                <div
                    class="delivery-staff-table-wrap"
                    role="region"
                    aria-label="送餐員資料表格"
                    tabindex="0"
                >
                    <table class="delivery-staff-table">
                        <thead>
                            <tr>
                                <th scope="col">編號</th>
                                <th scope="col">APP 帳號</th>
                                <th scope="col">送餐員姓名</th>
                                <th scope="col">性別</th>
                                <th scope="col">年齡</th>
                                <th scope="col">餐線</th>
                                <th scope="col">執行手機</th>
                                <th scope="col">狀態</th>
                                <th scope="col">到職日</th>
                                <th scope="col">操作</th>
                            </tr>
                        </thead>

                        <tbody>
                            {foreach $staffList as $staff}
                                <tr>
                                    <td>{$staff.id|escape:'html'}</td>
                                    <td>{$staff.app_account|default:'未設定'|escape:'html'}</td>
                                    <td>{$staff.staff_name|escape:'html'}</td>
                                    <td>{$staff.gender|default:'未填'|escape:'html'}</td>
                                    <td>{$staff.age|default:'未填'|escape:'html'}</td>
                                    <td>{$staff.route_numbers|default:'未指派'|escape:'html'}</td>
                                    <td>{$staff.phone|default:'未填'|escape:'html'}</td>
                                    <td>
                                        {if $staff.is_active == 1}
                                            <span class="staff-status staff-status-active">啟用</span>
                                        {else}
                                            <span class="staff-status staff-status-inactive">停用</span>
                                        {/if}
                                    </td>
                                    <td>{$staff.hire_date|default:'未填'|escape:'html'}</td>
                                    <td>
                                        <div class="action-buttons">
                                            <a
                                                href="{$staffListUrl|escape:'html'}/{$staff.id|escape:'url'}/detail"
                                                class="btn btn-primary"
                                            >
                                                詳細
                                            </a>

                                            {if $canManageStaff}
                                                <a
                                                    href="{$staffListUrl|escape:'html'}/{$staff.id|escape:'url'}/routes"
                                                    class="btn btn-warning"
                                                >
                                                    路線指派
                                                </a>

                                                <a
                                                    href="{$staffListUrl|escape:'html'}/{$staff.id|escape:'url'}/edit"
                                                    class="btn btn-warning"
                                                >
                                                    修改
                                                </a>

                                                <form
                                                    action="{$staffListUrl|escape:'html'}/delete/{$staff.id|escape:'url'}"
                                                    method="post"
                                                    class="action-form"
                                                    onsubmit="return confirm('確定要永久刪除這位送餐員嗎？')"
                                                >
                                                    {$csrfField nofilter}

                                                    <button type="submit" class="btn btn-danger">
                                                        刪除
                                                    </button>
                                                </form>
                                            {/if}
                                        </div>
                                    </td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {else}
                <p class="delivery-staff-empty">目前還沒有送餐員資料。</p>
            {/if}
        </section>
    </main>
</div>
</body>
</html>