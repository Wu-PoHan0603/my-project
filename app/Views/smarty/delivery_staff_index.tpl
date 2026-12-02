{* 送餐員列表：顯示資料、操作按鈕與共用側邊欄 *}
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {* 連結本頁需要使用的樣式資源。 *}
    <link rel="stylesheet" href="{$cssUrl|escape:'html'}">
    <title>送餐員資料｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    {* 系統側邊導覽 *}
    {$sidebarHtml nofilter}

    {* 頁面主要內容 *}
    <main class="content">
        {$breadcrumbHtml nofilter}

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
                    {* 遍歷控制器傳來的 errors，每筆使用同一個模板區塊。 *}
                    {foreach $errors as $message}
                        <li>{$message|escape:'html'}</li>
                    {/foreach}
                </ul>
            </div>
        {/if}

        {* 用區段整理同一主題的內容，與相鄰的操作區分開。 *}
        <section class="delivery-staff-card" aria-labelledby="staff-list-title">
            <div class="delivery-staff-list-heading">
                <div>
                    <h2 id="staff-list-title">送餐員資料列表</h2>
                    <p class="delivery-staff-description">查看送餐員資料與目前餐線。</p>
                </div>

                {if $canManageStaff}
                    <div class="page-actions">
                        <a href="{$deliveryRoutesUrl}" class="btn btn-secondary">路線指派</a>
                        <a href="{$createStaffUrl}" class="btn btn-primary">新增送餐員</a>
                    </div>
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
                    {* 使用表格呈現可按欄位對照的資料。 *}
                    <table class="delivery-staff-table">
                        {* 表頭定義各欄位名稱，供視覺及輔助工具識別。 *}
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

                        {* 表身放置查詢結果或空資料提示。 *}
                        <tbody>
                            {* 遍歷控制器傳來的 staffList，每筆使用同一個模板區塊。 *}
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

                                                {* 此表單將控制項交給指定端點，提交方式由 method 決定。 *}
                                                <form
                                                    action="{$staffListUrl|escape:'html'}/delete/{$staff.id|escape:'url'}"
                                                    method="post"
                                                    class="action-form"
                                                    onsubmit="return confirm('確定要將這位送餐員移至資源回收桶嗎？')"
                                                >
                                                    {$csrfField nofilter}

                                                    {* 按鈕提供可用鍵盤操作的動作。 *}
                                                    <button type="submit" class="btn btn-danger">
                                                        移至回收桶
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