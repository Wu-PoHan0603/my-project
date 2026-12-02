'use strict';

// 從表單欄位讀取後端查詢網址，不在瀏覽器寫死部署路徑。
const address = document.querySelector('[data-geocode-url]');
if (address?.form) {
    // 取得或初始化目前作用的表單。
    const form = address.form;
    // 取得或初始化縣市欄位。
    const city = form.elements.namedItem('city');
    // 取得或初始化緯度欄位。
    const latitude = form.elements.namedItem('latitude');
    // 取得或初始化經度欄位。
    const longitude = form.elements.namedItem('longitude');
    // 取得或初始化狀態提示。
    const status = form.querySelector('[data-geocode-status]');
    const tokenName = address.dataset.geocodeToken;
    // 記住尚未完成的請求，避免送出表單時使用過期的防偽權杖。
    let pending = null;

    const lookup = () => {
        const text = address.value.trim();
        // 新增與編輯頁用選單值，詳情頁則讀取資料屬性中的縣市。
        const selectedCity = city?.value ?? address.dataset.geocodeCity ?? '';
        if (latitude) latitude.value = '';
        if (longitude) longitude.value = '';
        if (text === '') {
            status.textContent = '';
            return;
        }
        status.textContent = '正在查詢經緯度…';
        // 讓地址查詢排隊，前一筆回應更新權杖後才送下一筆。
        const previous = pending ?? Promise.resolve();
        const current = previous.then(async () => {
            // 條件符合時提早結束，避免後續操作使用不完整的狀態。
            if (address.value.trim() !== text || (city?.value ?? address.dataset.geocodeCity ?? '') !== selectedCity) return;
            // 此操作可能因網路或資料格式失敗，由例外分支接手。
            try {
                // 取得或初始化防偽權杖。
                const token = form.elements.namedItem(tokenName);
                // 使用 POST 送地址，讓門牌不出現在網址列。
                const response = await fetch(address.dataset.geocodeUrl, {
                    method: 'POST',
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    body: new URLSearchParams({address: text, city: selectedCity, [tokenName]: token.value}),
                });
                if (!response.ok) throw new Error();
                // 同頁其他表單也需要最新權杖，收到回應後一併更新。
                const {point, csrf} = await response.json();
                // 依序處理清單元素，讓每個項目用相同方式更新。
                for (const field of document.querySelectorAll('input[type="hidden"]')) {
                    if (field.name === tokenName) field.value = csrf;
                }
                // 條件符合時提早結束，避免後續操作使用不完整的狀態。
                if (address.value.trim() !== text || (city?.value ?? address.dataset.geocodeCity ?? '') !== selectedCity) return;
                // 地址無唯一座標時提供修正提示，避免填入不確定的位置。
                if (point.latitude === undefined || point.longitude === undefined) {
                    status.textContent = '尚未找到此門牌的經緯度。請確認地址，或於詳細資料補填。';
                    return;
                }
                if (latitude) latitude.value = point.latitude;
                if (longitude) longitude.value = point.longitude;
                status.textContent = '緯度 ' + point.latitude + '，經度 ' + point.longitude;
            } catch {
                status.textContent = '無法預覽經緯度，儲存時會再嘗試查詢。';
            }
        });
        pending = current;
        current.finally(() => {
            if (pending === current) pending = null;
        });
    };

    // 在 change 事件發生時執行下列回呼。
    address.addEventListener('change', lookup);
    city?.addEventListener('change', lookup);
    // 在 submit 事件發生時執行下列回呼。
    form.addEventListener('submit', async event => {
        // 條件符合時提早結束，避免後續操作使用不完整的狀態。
        if (!pending) return;
        event.preventDefault();
        // 等最後一次地址查詢結束，再用原本按下的按鈕送表單。
        while (pending) await pending;
        form.requestSubmit(event.submitter ?? undefined);
    });
}
