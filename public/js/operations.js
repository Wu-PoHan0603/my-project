'use strict';

// 建立 Leaflet 地圖及共用圖磚，讓三種地圖沿用相同的初始視角。
const mapAt = element => {
    // 取得或初始化地圖物件。
    const map = L.map(element).setView([23.6978, 120.9605], 8);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);
    return map;
};

const anchor = document.querySelector('[data-anchor]');
if (anchor && window.L) {
    // 取得或初始化地圖物件。
    const map = mapAt(anchor);
    // 取得或初始化目前作用的表單。
    const form = anchor.closest('form');
    // 取得或初始化緯度欄位。
    const latitude = form.elements.latitude;
    // 取得或初始化經度欄位。
    const longitude = form.elements.longitude;
    // 取得或初始化地圖標記。
    const marker = L.marker([0, 0]);
    // 座標欄位完整且有效才顯示錨點預覽。
    const update = () => {
        if (!latitude.value || !longitude.value || !latitude.validity.valid || !longitude.validity.valid) {
            marker.remove();
            return;
        }
        marker.setLatLng([Number(latitude.value), Number(longitude.value)]).addTo(map);
    };
    update();
    if (map.hasLayer(marker)) map.setView(marker.getLatLng(), 16);
    // 在 input 事件發生時執行下列回呼。
    latitude.addEventListener('input', update);
    // 在 input 事件發生時執行下列回呼。
    longitude.addEventListener('input', update);
    // 地圖點選的經緯度回填表單，等使用者按下確認才儲存。
    map.on('click', ({latlng}) => {
        latitude.value = latlng.lat.toFixed(7);
        longitude.value = latlng.lng.toFixed(7);
        update();
    });
}

const live = document.querySelector('[data-live]');
if (live) {
    const list = document.querySelector('[data-live-list]');
    // 取得或初始化地圖物件。
    const map = window.L ? mapAt(live) : null;
    // 取得或初始化配送路線圖層。
    const layer = map ? L.layerGroup().addTo(map) : null;
    // 案主點與配送中的線及位置使用不同圖層，各自更新。
    const clientLayer = map ? L.layerGroup().addTo(map) : null;
    const clientCount = document.querySelector('[data-client-count]');
    // 取得或初始化餐線篩選選單。
    const routeFilter = document.querySelector('[data-client-route]');
    let clientLocations = [];
    let locationsJson = null;
    let centered = false;
    // 先套用目前餐線篩選，再用案主姓名與地址建立可點選標記。
    const showClients = () => {
        // 取得或初始化篩選的餐線。
        const route = routeFilter?.value ?? '';
        // 取得或初始化案主站點資料。
        const locations = route ? clientLocations.filter(client => String(client.route_no) === route) : clientLocations;
        if (clientCount) clientCount.textContent = '案主站點 ' + locations.length + ' 筆';
        // 條件符合時提早結束，避免後續操作使用不完整的狀態。
        if (!clientLayer) return [];
        clientLayer.clearLayers();
        return locations.map(client => {
            // 取得或初始化緯經度陣列。
            const point = [Number(client.latitude), Number(client.longitude)];
            // 取得或初始化地圖彈窗。
            const popup = document.createElement('div');
            const name = document.createElement('strong');
            // 取得或初始化案主地址欄位。
            const address = document.createElement('div');
            // 用純文字填入地圖提示，避免將案主資料當作 HTML。
            name.textContent = client.name;
            address.textContent = client.address;
            // 把建立好的元素加入目前介面。
            popup.append(name, address);
            L.circleMarker(point, {radius: 7, color: '#146b66', fillOpacity: .75}).bindPopup(popup).addTo(clientLayer);
            return point;
        });
    };
    routeFilter?.addEventListener('change', () => {
        // 取得或初始化要顯示的座標清單。
        const points = showClients();
        if (points.length) map.fitBounds(points, {padding: [25, 25], maxZoom: 16});
    });
    const refresh = async () => {
        // 此操作可能因網路或資料格式失敗，由例外分支接手。
        try {
            // 同時查詢配送狀態及案主座標，讓兩批資料可一起更新。
            const [response, locations] = await Promise.all([
                fetch(live.dataset.live, {cache: 'no-store'}),
                live.dataset.clientLocations ? fetch(live.dataset.clientLocations, {cache: 'no-store'}).then(r => {
                    if (!r.ok) throw new Error();
                    return r.json();
                }).catch(() => null) : Promise.resolve([]),
            ]);
            if (!response.ok) throw new Error();
            const tasks = await response.json();
            // 用新內容取代現有子元素，避免重複顯示舊資料。
            list.replaceChildren();
            layer?.clearLayers();
            // 取得或初始化要顯示的座標清單。
            let points = [];
            if (locations) {
                const updated = JSON.stringify(locations);
                // 只有案主資料改變才重畫標記，保留正在閱讀的彈窗。
                if (locationsJson !== updated) {
                    locationsJson = updated;
                    clientLocations = locations;
                    if (routeFilter) {
                        // 取得或初始化目前選取值。
                        const selected = routeFilter.value;
                        // 使用數字編號去重，選單文字則顯示字母和行政區。
                        const routes = new Map();
                        // 依序處理清單元素，讓每個項目用相同方式更新。
                        for (const client of locations) {
                            if (Number(client.route_no) > 0) {
                                routes.set(String(client.route_no), '餐線 ' + (client.route_name || client.route_no) +
                                    (client.service_area ? ' · ' + client.service_area : ''));
                            }
                        }
                        const options = [...routes.entries()].sort((a, b) => a[1].localeCompare(b[1], 'zh-TW', {numeric: true}));
                        // 用新內容取代現有子元素，避免重複顯示舊資料。
                        routeFilter.replaceChildren(new Option('全部餐線', ''), ...options.map(([number, label]) => new Option(label, number)));
                        if (routes.has(selected)) routeFilter.value = selected;
                    }
                    points = showClients();
                } else if (clientCount && !centered) {
                    points = showClients();
                }
            } else if (clientCount) {
                clientCount.textContent = '無法更新案主站點，稍後將重試。';
            }
            // 依序處理清單元素，讓每個項目用相同方式更新。
            for (const task of tasks) {
                // 取得或初始化手機的目前位置。
                const position = task.position;
                const row = document.createElement('li');
                const time = position ? new Date(position.sampled_at).toLocaleString('zh-TW', {timeZone: 'Asia/Taipei'}) : '';
                row.textContent = task.route.name + ' · ' + task.staff_name + ' · ' +
                    (position ? (task.stale ? '定位逾時 ' : '最後定位 ') + time : '尚無定位');
                // 把建立好的元素加入目前介面。
                list.append(row);
                if (!layer) continue;
                const line = [task.route.start];
                // 依序處理清單元素，讓每個項目用相同方式更新。
                for (const stop of task.stops) {
                    // 取得或初始化緯經度陣列。
                    const point = [Number(stop.latitude), Number(stop.longitude)];
                    line.push(point);
                    L.circleMarker(point, {radius: 6, color: stop.arrived ? '#146b66' : '#102c3c'})
                        .bindTooltip('第 ' + stop.sequence + ' 站 · ' + (stop.result === 'delivered' ? '已送達' :
                            stop.result === 'missed' ? '未配送' : stop.arrived ? '已到訪' : '待到訪')).addTo(layer);
                }
                if (task.route.end) line.push(task.route.end);
                // 有道路形狀就畫實線，舊版或無服務時以站序畫虛線。
                const road = task.route.road?.line;
                L.polyline(road ?? line, {color: '#146b66', dashArray: road ? null : '6 6'})
                    .bindTooltip(road ? '規劃道路路線' : '依站序連線').addTo(layer);
                // 依序處理清單元素，讓每個項目用相同方式更新。
                for (const point of road ?? line) points.push(point);
                if (position) {
                    // 取得或初始化緯經度陣列。
                    const point = [position.latitude, position.longitude];
                    L.circleMarker(point, {color: task.stale ? '#59666a' : '#b26a18', radius: 9}).addTo(layer);
                    points.push(point);
                }
            }
            if (!tasks.length) list.textContent = '目前沒有配送中的任務。';
            if (!centered && points.length) {
                // 調整視野，讓目前座標清單都能落在可見範圍內。
                map.fitBounds(road ?? points, {padding: [20, 20], maxZoom: 16});
                centered = true;
            }
        } catch {
            list.textContent = '無法更新即時地圖，稍後將自動重試。';
        } finally {
            // 本輪請求完成後再安排更新，避免網路較慢時疊加查詢。
            window.setTimeout(refresh, 10000);
        }
    };
    refresh();
}

// 任務詳細頁讀取該任務保存的路線，不重新向規劃服務查詢。
const taskMap = document.querySelector('[data-task-route]');
if (taskMap && window.L) {
    const {points, road, end} = JSON.parse(taskMap.dataset.taskRoute);
    // 取得或初始化地圖物件。
    const map = mapAt(taskMap);
    L.polyline(road ?? points, {color: '#146b66', dashArray: road ? null : '6 6'}).addTo(map);
    points.forEach((point, index) => {
        L.circleMarker(point, {radius: 6, color: '#102c3c'})
            .bindTooltip(index === 0 ? '餐線起點' : end && index === points.length - 1 ? '餐線終點' : '第 ' + index + ' 站').addTo(map);
    });
    // 調整視野，讓目前座標清單都能落在可見範圍內。
    map.fitBounds(road ?? points, {padding: [20, 20], maxZoom: 16});
}

const tracking = document.querySelector('[data-tracking]');
if (tracking) {
    const start = tracking.querySelector('[data-locate]');
    // 送餐員可手動結束目前頁面的定位監聽。
    const stop = tracking.querySelector('[data-stop]');
    // 取得或初始化操作提示。
    const message = tracking.querySelector('[data-position-message]');
    // 保存瀏覽器給的定位監聽編號，停止與離頁時可清除。
    let watch = null;
    let sending = false;
    let lastSent = 0;
    const end = () => {
        if (watch !== null) navigator.geolocation.clearWatch(watch);
        watch = null;
        start.disabled = false;
        stop.disabled = true;
    };
    const send = async position => {
        // 限制同時只送一筆定位，並保留最短發送間隔。
        if (watch === null || sending || Date.now() - lastSent < 3000) return;
        sending = true;
        lastSent = Date.now();
        // 此操作可能因網路或資料格式失敗，由例外分支接手。
        try {
            // 取得或初始化伺服器回應。
            const response = await fetch(tracking.dataset.tracking, {
                method: 'POST',
                body: new URLSearchParams({
                    [tracking.dataset.csrfName]: tracking.dataset.csrf,
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                    sampled_at: Math.trunc(position.timestamp),
                }),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            if (response.redirected || !response.headers.get('Content-Type')?.includes('application/json')) {
                end();
                message.textContent = '定位工作階段已失效，請重新整理。';
                return;
            }
            const data = await response.json();
            // 定位請求也會換防偽權杖，讓同頁其他操作可繼續送出。
            if (data.csrf) {
                tracking.dataset.csrf = data.csrf;
                // 依序處理清單元素，讓每個項目用相同方式更新。
                for (const field of document.querySelectorAll('input[type="hidden"]')) {
                    if (field.name === tracking.dataset.csrfName) field.value = data.csrf;
                }
            }
            // 伺服器確認打卡後立即更新站點，並開放回報已送達。
            if (data.checked_in) {
                const row = document.querySelector('[data-stop-id="' + Number(data.stop_id) + '"]');
                const arrival = row?.querySelector('[data-arrival]');
                if (arrival) arrival.textContent = '已到訪（GPS）';
                const result = row?.querySelector('select[name="result"]');
                if (result && !result.querySelector('option[value="delivered"]')) {
                    // 把建立好的元素加入目前介面。
                    result.prepend(new Option('已送達', 'delivered'));
                    result.value = 'delivered';
                }
            }
            if (watch !== null) message.textContent = data.message;
        } catch {
            if (watch !== null) message.textContent = '無法送出定位，請確認網路連線。';
        } finally {
            sending = false;
        }
    };
    // 在 click 事件發生時執行下列回呼。
    start.addEventListener('click', () => {
        if (!navigator.geolocation) {
            message.textContent = '此裝置目前無法提供定位。請確認瀏覽器及安全連線。';
            return;
        }
        start.disabled = true;
        stop.disabled = false;
        message.textContent = '正在取得位置…';
        watch = navigator.geolocation.watchPosition(send, error => {
            if (error.code === 1) end();
            message.textContent = error.code === 1 ? '定位權限遭拒。' : '暫時無法取得位置。';
        }, {enableHighAccuracy: true, maximumAge: 0, timeout: 15000});
    });
    // 在 click 事件發生時執行下列回呼。
    stop.addEventListener('click', () => {
        end();
        message.textContent = '已停止定位。';
    });
    // 離開頁面時清除定位監聽，避免保留無用的監聽。
    window.addEventListener('pagehide', end);
}
