<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {* 連結本頁需要使用的樣式資源。 *}
    <link rel="stylesheet" href="{$cssUrl}">

    {* Leaflet 地圖樣式 *}
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <title>地圖總覽</title>
</head>
<body>
    <div class="layout">
        {$sidebarHtml nofilter}

        {* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 *}
        <main class="content">
            {$breadcrumbHtml nofilter}

            <h1>餐線規劃地圖</h1>
            <div class="page-actions"><a href="{$liveMapUrl}" class="btn btn-secondary">返回即時地圖</a></div>

            {* 用區段整理同一主題的內容，與相鄰的操作區分開。 *}
            <section class="delivery-staff-card">
                <h2>選擇縣市與餐線</h2>

                <div class="delivery-form-field">
                    {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                    <label for="planner-city">縣市</label>
                    {* 下拉選單顯示可選值，提交選項的 value。 *}
                    <select id="planner-city">
                        <option value="">請選擇縣市</option>

                        {* 遍歷控制器傳來的 cities，每筆使用同一個模板區塊。 *}
                        {foreach $cities as $city}
                            <option
                                value="{$city|escape:'html'}"
                                {if $selectedCity == $city}selected{/if}
                            >
                                {$city|escape:'html'}
                            </option>
                        {/foreach}
                    </select>
                </div>

                <div class="delivery-form-field">
                    {* 為欄位提供可閱讀的名稱，點選標籤可操作關聯欄位。 *}
                    <label for="planner-route">餐線</label>
                    {* 下拉選單顯示可選值，提交選項的 value。 *}
                    <select id="planner-route" disabled>
                        <option value="">請先選擇縣市</option>

                        {* 遍歷控制器傳來的 plannerRoutes，每筆使用同一個模板區塊。 *}
                        {foreach $plannerRoutes as $route}
                            <option value="{$route.id}">
                                餐線 {$route.route_name|default:$route.route_no}{if $route.service_area} · {$route.service_area}{/if}
                            </option>
                        {/foreach}
                    </select>
                </div>

                <p id="planner-status" aria-live="polite">
                    選擇縣市和餐線後，地圖會顯示案主位置與送餐順序。
                </p>
            </section>

            {* 地圖顯示區 *}
            <div
                id="client-map"
                class="delivery-route-map"
                role="region"
                aria-label="案主位置與送餐順序地圖"
                data-endpoint="{$routePlannerUrl|escape:'html'}/data"
            ></div>

            {* 用區段整理同一主題的內容，與相鄰的操作區分開。 *}
            <section class="delivery-staff-card">
                <h2>送餐順序</h2>
                <ol id="planner-client-list">
                    <li>請先選擇縣市與餐線。</li>
                </ol>
            </section>
        </main>
    </div>

    {* Leaflet 地圖程式庫 *}
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    {* 切換縣市或餐線時，即時更新地圖和送餐順序 *}
    {literal}
    {* 由這裡載入或執行本頁需要的瀏覽器程式。 *}
    <script>
        const citySelect = document.getElementById('planner-city');
        const routeSelect = document.getElementById('planner-route');
        const mapElement = document.getElementById('client-map');
        const statusElement = document.getElementById('planner-status');
        const clientList = document.getElementById('planner-client-list');
        const dataEndpoint = mapElement.dataset.endpoint;

        const map = L.map('client-map').setView([23.6978, 120.9605], 8);

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution: '&copy; OpenStreetMap contributors'
            }
        ).addTo(map);

        // 標記和路線都放在這個圖層，切換餐線時可以一起清除
        const routeLayer = L.layerGroup().addTo(map);

        // 各縣市的地圖中心座標與初始縮放層級
        const cityMapView = {
            '臺北市': [25.0375, 121.5637, 12],
            '新北市': [25.0169, 121.4628, 10],
            '桃園市': [24.9937, 121.3010, 11],
            '臺中市': [24.1477, 120.6736, 11],
            '臺南市': [22.9999, 120.2269, 11],
            '高雄市': [22.6273, 120.3014, 10],
            '基隆市': [25.1283, 121.7419, 12],
            '新竹市': [24.8047, 120.9714, 12],
            '嘉義市': [23.4801, 120.4491, 12],
            '新竹縣': [24.8387, 121.0177, 10],
            '苗栗縣': [24.5602, 120.8214, 10],
            '彰化縣': [24.0717, 120.5429, 11],
            '南投縣': [23.9609, 120.9719, 10],
            '雲林縣': [23.7092, 120.4313, 10],
            '嘉義縣': [23.4518, 120.2555, 10],
            '屏東縣': [22.5519, 120.5487, 10],
            '宜蘭縣': [24.7021, 121.7378, 10],
            '花蓮縣': [23.9872, 121.6016, 10],
            '臺東縣': [22.7554, 121.1504, 10],
            '澎湖縣': [23.5711, 119.5793, 11],
            '金門縣': [24.4493, 118.3767, 11],
            '連江縣': [26.1605, 119.9517, 11]
        };

        // 將地圖移到所選縣市
        function focusSelectedCity() {
            const view = cityMapView[citySelect.value];

            if (view) {
                map.setView(
                    [view[0], view[1]],
                    view[2],
                    { animate: true }
                );
            }
        }

        function clearRoute() {
            routeLayer.clearLayers();
            clientList.replaceChildren();
        }

        function addClientList(clients) {
            clientList.replaceChildren();

            if (clients.length === 0) {
                const item = document.createElement('li');
                item.textContent = '這條餐線目前沒有案主資料。';
                clientList.appendChild(item);
                return;
            }

            clients.forEach((client) => {
                const item = document.createElement('li');
                item.textContent =
                    client.order + '. ' + client.name + '｜' + client.address;
                clientList.appendChild(item);
            });
        }

        function drawClients(clients) {
            clearRoute();
            addClientList(clients);

            const clientsWithCoordinates = clients.filter((client) =>
                client.latitude !== null
                && client.longitude !== null
                && Number.isFinite(Number(client.latitude))
                && Number.isFinite(Number(client.longitude))
            );

            if (clientsWithCoordinates.length === 0) {
                statusElement.textContent =
                    '案主資料已載入，但目前沒有可用座標，因此無法放置錨點或連線。';
                return;
            }

            const routePoints = [];

            clientsWithCoordinates.forEach((client, index) => {
                const point = [
                    Number(client.latitude),
                    Number(client.longitude)
                ];

                const markerNumber = Number(client.order) > 0
                    ? Number(client.order)
                    : index + 1;

                routePoints.push(point);

                const markerIcon = L.divIcon({
                    className: 'client-map-marker',
                    html: '<span>' + markerNumber + '</span>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                });

                const marker = L.marker(point, {
                    icon: markerIcon
                }).addTo(routeLayer);

                const popup = document.createElement('div');
                popup.textContent =
                    markerNumber + '. ' + client.name + '｜' + client.address;

                marker.bindPopup(popup);
            });

            // 依照送餐順序連接座標；這是直線示意，不是道路導航
            if (routePoints.length >= 2) {
                L.polyline(routePoints, {
                    color: '#1976d2',
                    weight: 4,
                    opacity: 0.8
                }).addTo(routeLayer);
            }

            if (routePoints.length > 1) {
                map.fitBounds(routePoints, {
                    padding: [30, 30]
                });
            } else {
                map.setView(routePoints[0], 15);
            }

            statusElement.textContent =
                '已載入 ' + clients.length + ' 位案主，其中 '
                + clientsWithCoordinates.length + ' 位有座標。';
        }

        async function loadRouteData() {
            const city = citySelect.value;
            const routeId = routeSelect.value;

            clearRoute();

            if (!city) {
                routeSelect.innerHTML =
                    '<option value="">請先選擇縣市</option>';
                routeSelect.disabled = true;
                statusElement.textContent = '請先選擇縣市。';
                return;
            }

            const params = new URLSearchParams({ city });

            if (routeId) {
                params.set('route_id', routeId);
            }

            statusElement.textContent = '正在載入資料……';

            try {
                const response = await fetch(
                    dataEndpoint + '?' + params.toString(),
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || '資料載入失敗。');
                }

                // 更新餐線選項
                const currentRouteId = routeId;
                routeSelect.innerHTML =
                    '<option value="">請選擇餐線</option>';

                data.routes.forEach((route) => {
                    const option = document.createElement('option');
                    option.value = route.id;
                    option.textContent = '餐線 ' + (route.route_name || route.route_no) + (route.service_area ? ' · ' + route.service_area : '');
                    routeSelect.appendChild(option);
                });

                routeSelect.disabled = data.routes.length === 0;

                // 切換縣市後尚未選餐線，只更新餐線選項
                if (!currentRouteId) {
                    statusElement.textContent = data.routes.length > 0
                        ? '請選擇餐線以顯示案主位置。'
                        : '這個縣市目前沒有可用餐線。';
                    return;
                }

                // 保留目前選取的餐線
                routeSelect.value = currentRouteId;

                drawClients(data.clients);
            } catch (error) {
                clearRoute();
                statusElement.textContent = error.message;
            }
        }

        citySelect.addEventListener('change', () => {
            routeSelect.value = '';

            // 先定位到縣市
            focusSelectedCity();

            // 再載入該縣市的餐線選項
            loadRouteData();
        });

        routeSelect.addEventListener('change', () => {
            if (routeSelect.value) {
                loadRouteData();
            } else {
                clearRoute();
                statusElement.textContent = '請選擇餐線。';
            }
        });

        // 初次載入時，若 Controller 已傳入縣市，載入餐線選項
        if (citySelect.value) {
            focusSelectedCity();
            loadRouteData();
        }
    </script>
    {/literal}
</body>
</html>