{* 案主 Excel 匯入頁：由 Smarty 負責產生 HTML *}
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {* 載入專案共用 CSS *}
    <link rel="stylesheet" href="{$cssUrl}">

    <title>匯入案主 Excel</title>
</head>

<body>
    {* 整頁容器：排列左側導覽欄與主要內容 *}
    <div class="layout">

        {* 左側系統導覽欄 *}
        {$sidebarHtml nofilter}

        {* 右側主要內容 *}
        <main class="content">

        {* 顯示目前頁面的導覽路徑 *}
        {$breadcrumbHtml nofilter}

            {* 頁面標題 *}
            <h1>匯入案主 Excel</h1>

            {* 顯示匯入錯誤訊息 *}
            {if $errorMessage}
                <p class="message-error">
                    {$errorMessage}
                </p>
            {/if}

            {* Excel 匯入表單區塊 *}
            <section class="delivery-staff-card">
                <h2>選擇匯入檔案</h2>

                {* 使用 multipart/form-data 才能上傳檔案 *}
                <form
                    action="{$importPreviewUrl}"
                    method="post"
                    enctype="multipart/form-data"
                    class="delivery-staff-form"
                >
                    {* 輸出 CI4 產生的 CSRF 欄位 *}
                    {$csrfField nofilter}

                    <div class="delivery-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="excel_file">Excel 檔案</label>

                        {* 限制選擇 Excel 格式檔案 *}
                        <input
                            type="file"
                            id="excel_file"
                            name="excel_file"
                            accept=".xlsx,.xls"
                            required
                        >

                        <small>
                            請選擇包含案主資料的 .xlsx 或 .xls 檔案。
                        </small>
                    </div>

                    {* 送出後檢查欄位並顯示資料預覽 *}
                    <button type="submit" class="btn btn-primary">
                        上傳並預覽
                    </button>

                    {* 返回案主資料列表 *}
                    <a href="{$clientListUrl}" class="btn btn-secondary">
                        取消
                    </a>
                </form>
            </section>
        </main>
    </div>
</body>
</html>