<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {* 連結本頁需要使用的樣式資源。 *}
    <link rel="stylesheet" href="{$cssUrl}">
    <title>送餐員路線指派</title>
</head>
<body>
    <div class="layout">
        {$sidebarHtml nofilter}

        {* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 *}
        <main class="content">
            {$breadcrumbHtml nofilter}

            <h1>送餐員路線指派</h1>
            <h2>{$staff.staff_name|escape:'html'} 負責的路線</h2>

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

            {* 用區段整理同一主題的內容，與相鄰的操作區分開。 *}
            <section class="delivery-staff-card">
                {* 此表單將控制項交給指定端點，提交方式由 method 決定。 *}
                <form
                    action="{$staffListUrl}/{$staff.id}/routes"
                    method="post"
                >
                    {$csrfField nofilter}

                    {if !empty($routes)}
                        <div class="delivery-route-list">
                            {* 遍歷控制器傳來的 routes，每筆使用同一個模板區塊。 *}
                            {foreach $routes as $route}
                                <div class="delivery-route-item">
                                    {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                                    <label>
                                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                                        <input
                                            type="checkbox"
                                            name="route_ids[]"
                                            value="{$route.id}"
                                            {if $route.delivery_staff_id == $staff.id}checked{/if}
                                        >
                                        路線 {$route.route_name|default:$route.route_no}
                                    </label>

                                    {if $route.delivery_staff_id == $staff.id}
                                        <a
                                            class="btn btn-primary"
                                            href="{$deliveryRoutesUrl}/{$route.id}/clients"
                                        >
                                            查看案主與排序
                                        </a>
                                    {/if}
                                </div>
                            {/foreach}
                        </div>
                    {else}
                        <p>目前沒有可指派的路線。</p>
                    {/if}

                    <div class="client-detail-form-actions">
                        {* 按鈕提供可用鍵盤操作的動作。 *}
                        <button type="submit" class="btn btn-primary">
                            儲存路線
                        </button>

                        <a href="{$staffListUrl}" class="btn btn-secondary">
                            返回送餐員列表
                        </a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>