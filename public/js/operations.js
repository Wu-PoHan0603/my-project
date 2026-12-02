'use strict';

const mapAt = element => {
    const map = L.map(element).setView([23.6978, 120.9605], 8);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);
    return map;
};

const anchor = document.querySelector('[data-anchor]');
if (anchor && window.L) {
    const map = mapAt(anchor);
    const form = anchor.closest('form');
    const latitude = form.elements.latitude;
    const longitude = form.elements.longitude;
    const marker = L.marker([0, 0]);
    const update = () => {
        if (!latitude.value || !longitude.value || !latitude.validity.valid || !longitude.validity.valid) {
            marker.remove();
            return;
        }
        marker.setLatLng([Number(latitude.value), Number(longitude.value)]).addTo(map);
    };
    update();
    if (map.hasLayer(marker)) map.setView(marker.getLatLng(), 16);
    latitude.addEventListener('input', update);
    longitude.addEventListener('input', update);
    map.on('click', ({latlng}) => {
        latitude.value = latlng.lat.toFixed(7);
        longitude.value = latlng.lng.toFixed(7);
        update();
    });
}

const live = document.querySelector('[data-live]');
if (live) {
    const list = document.querySelector('[data-live-list]');
    const map = window.L ? mapAt(live) : null;
    const layer = map ? L.layerGroup().addTo(map) : null;
    let centered = false;
    const refresh = async () => {
        try {
            const response = await fetch(live.dataset.live, {cache: 'no-store'});
            if (!response.ok) throw new Error();
            const tasks = await response.json();
            list.replaceChildren();
            layer?.clearLayers();
            const points = [];
            for (const task of tasks) {
                const position = task.position;
                const row = document.createElement('li');
                const time = position ? new Date(position.sampled_at).toLocaleString('zh-TW', {timeZone: 'Asia/Taipei'}) : '';
                row.textContent = task.route.name + ' · ' + task.staff_name + ' · ' +
                    (position ? (task.stale ? '定位逾時 ' : '最後定位 ') + time : '尚無定位');
                list.append(row);
                if (!layer) continue;
                const line = [task.route.start];
                for (const stop of task.stops) {
                    const point = [Number(stop.latitude), Number(stop.longitude)];
                    line.push(point);
                    L.circleMarker(point, {radius: 6, color: stop.arrived ? '#146b66' : '#102c3c'})
                        .bindTooltip('第 ' + stop.sequence + ' 站 · ' + (stop.result === 'delivered' ? '已送達' :
                            stop.result === 'missed' ? '未配送' : stop.arrived ? '已到訪' : '待到訪')).addTo(layer);
                }
                if (task.route.end) line.push(task.route.end);
                const road = task.route.road?.line;
                L.polyline(road ?? line, {color: '#146b66', dashArray: road ? null : '6 6'})
                    .bindTooltip(road ? '規劃道路路線' : '依站序連線').addTo(layer);
                for (const point of road ?? line) points.push(point);
                if (position) {
                    const point = [position.latitude, position.longitude];
                    L.circleMarker(point, {color: task.stale ? '#59666a' : '#b26a18', radius: 9}).addTo(layer);
                    points.push(point);
                }
            }
            if (!tasks.length) list.textContent = '目前沒有配送中的任務。';
            if (!centered && points.length) {
                map.fitBounds(road ?? points, {padding: [20, 20], maxZoom: 16});
                centered = true;
            }
        } catch {
            list.textContent = '無法更新即時地圖，稍後將自動重試。';
        } finally {
            window.setTimeout(refresh, 10000);
        }
    };
    refresh();
}

const taskMap = document.querySelector('[data-task-route]');
if (taskMap && window.L) {
    const {points, road, end} = JSON.parse(taskMap.dataset.taskRoute);
    const map = mapAt(taskMap);
    L.polyline(road ?? points, {color: '#146b66', dashArray: road ? null : '6 6'}).addTo(map);
    points.forEach((point, index) => {
        L.circleMarker(point, {radius: 6, color: '#102c3c'})
            .bindTooltip(index === 0 ? '餐線起點' : end && index === points.length - 1 ? '餐線終點' : '第 ' + index + ' 站').addTo(map);
    });
    map.fitBounds(road ?? points, {padding: [20, 20], maxZoom: 16});
}

const tracking = document.querySelector('[data-tracking]');
if (tracking) {
    const start = tracking.querySelector('[data-locate]');
    const stop = tracking.querySelector('[data-stop]');
    const message = tracking.querySelector('[data-position-message]');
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
        if (watch === null || sending || Date.now() - lastSent < 3000) return;
        sending = true;
        lastSent = Date.now();
        try {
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
            if (data.csrf) {
                tracking.dataset.csrf = data.csrf;
                for (const field of document.querySelectorAll('input[type="hidden"]')) {
                    if (field.name === tracking.dataset.csrfName) field.value = data.csrf;
                }
            }
            if (data.checked_in) {
                const row = document.querySelector('[data-stop-id="' + Number(data.stop_id) + '"]');
                const arrival = row?.querySelector('[data-arrival]');
                if (arrival) arrival.textContent = '已到訪（GPS）';
                const result = row?.querySelector('select[name="result"]');
                if (result && !result.querySelector('option[value="delivered"]')) {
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
    stop.addEventListener('click', () => {
        end();
        message.textContent = '已停止定位。';
    });
    window.addEventListener('pagehide', end);
}
