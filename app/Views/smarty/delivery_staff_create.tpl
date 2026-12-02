{* 新增送餐員：基本資料與登入帳號建立表單 *}
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {* 連結本頁需要使用的樣式資源。 *}
    <link rel="stylesheet" href="{$cssUrl|escape:'html'}">
    <title>新增送餐員｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    {* 系統側邊導覽 *}
    {$sidebarHtml nofilter}

    {* 頁面主要內容 *}
    <main class="content">
        {$breadcrumbHtml nofilter}

        <h1>新增送餐員</h1>

        {* 顯示一般錯誤訊息 *}
        {if $errorMessage}
            <p class="delivery-message-error" role="alert">
                {$errorMessage|escape:'html'}
            </p>
        {/if}

        {* 顯示欄位驗證錯誤 *}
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
        <section class="delivery-staff-card" aria-labelledby="create-staff-title">
            <h2 id="create-staff-title">送餐員資料</h2>

            {* 此表單將控制項交給指定端點，提交方式由 method 決定。 *}
            <form
                action="{$staffListUrl|escape:'html'}"
                method="post"
                class="client-detail-form"
            >
                {$csrfField nofilter}

                <div class="client-detail-form-grid">
                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="staff_name">送餐員姓名</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="text"
                            id="staff_name"
                            name="staff_name"
                            value="{$oldStaffName|escape:'html'}"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="username">APP 帳號</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{$oldUsername|escape:'html'}"
                            pattern="A[0-9]{2}-[0-9]{3}"
                            maxlength="7"
                            placeholder="例如：A10-111"
                            title="帳號格式範例：A10-111"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="password">初始密碼</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            required
                        >
                        <small>密碼至少需要 8 個字元。</small>
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="gender">性別</label>
                        {* 下拉選單顯示可選值，提交選項的 value。 *}
                        <select id="gender" name="gender">
                            <option value="">請選擇</option>
                            <option value="男" {if $oldGender == '男'}selected{/if}>男</option>
                            <option value="女" {if $oldGender == '女'}selected{/if}>女</option>
                            <option value="其他" {if $oldGender == '其他'}selected{/if}>其他</option>
                        </select>
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="age">年齡</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="number"
                            id="age"
                            name="age"
                            value="{$oldAge|escape:'html'}"
                            min="0"
                            max="120"
                            inputmode="numeric"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="phone">執行手機</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{$oldPhone|escape:'html'}"
                            maxlength="30"
                            autocomplete="tel"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="address">地址</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="text"
                            id="address"
                            name="address"
                            value="{$oldAddress|escape:'html'}"
                            maxlength="255"
                            autocomplete="street-address"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                        <label for="hire_date">到職日</label>
                        {* 輸入欄位使用 name 作為提交的鍵名。 *}
                        <input
                            type="date"
                            id="hire_date"
                            name="hire_date"
                            value="{$oldHireDate|escape:'html'}"
                        >
                    </div>
                </div>

                <div class="client-detail-form-actions">
                    {* 按鈕提供可用鍵盤操作的動作。 *}
                    <button type="submit" class="btn btn-primary">
                        儲存送餐員
                    </button>

                    <a
                        href="{$staffListUrl|escape:'html'}"
                        class="btn btn-secondary"
                    >
                        取消
                    </a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>