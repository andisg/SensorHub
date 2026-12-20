(() => {
    'use strict';

    const api = '/api/v1';
    const palette = ['#08734b', '#447eb8', '#bd7733', '#8063b8', '#bf5573', '#4b8c91'];
    const state = { summary: null, locations: [], devices: [], measurements: [], loading: false, charts: {}, detailMeasurements: [], detailTotalCount: 0, detailDevice: null, statusTarget: null, editingDevice: null };
    const byId = (id) => document.getElementById(id);

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[character]);
    }

    async function getJson(path) {
        const response = await fetch(`${api}${path}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    }

    function dateValue(value) {
        if (!value) return null;
        const raw = String(value).trim();
        const normalized = /(?:Z|[+-]\d{2}:\d{2})$/i.test(raw) ? raw : `${raw.replace(' ', 'T')}Z`;
        const date = new Date(normalized);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    function formatDate(value, includeTime = true) {
        const date = value instanceof Date ? value : dateValue(value);
        if (!date) return '—';
        return new Intl.DateTimeFormat('lv-LV', includeTime
            ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
            : { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
    }

    function setRefreshState(kind, label) {
        const element = byId('refreshState');
        element.classList.toggle('is-loading', kind === 'loading');
        element.classList.toggle('is-error', kind === 'error');
        byId('refreshLabel').textContent = label;
    }

    function setStat(id, value) {
        byId(id).textContent = Number(value ?? 0).toLocaleString('lv-LV');
    }

    function renderSummary() {
        const summary = state.summary;
        setStat('statLocations', summary.location_count);
        setStat('statDevices', summary.device_count);
        setStat('statActive', summary.active_device_count);
        setStat('statOffline', summary.offline_device_count);
        setStat('statInactive', summary.inactive_device_count);
        setStat('statMeasurements', summary.measurement_count);
        byId('locationCount').textContent = `${state.locations.length} lokācijas`;
        byId('deviceCount').textContent = `${state.devices.length} ierīces`;
    }

    function latestMeasurementByDevice() {
        const latest = new Map();
        [...state.measurements]
            .sort((a, b) => (dateValue(b.measured_at)?.getTime() ?? 0) - (dateValue(a.measured_at)?.getTime() ?? 0))
            .forEach((measurement) => {
                const id = Number(measurement.device_id);
                if (!latest.has(id)) latest.set(id, measurement);
            });
        return latest;
    }

    function statusClass(status) {
        const value = String(status ?? '').toLowerCase();
        if (value === 'active') return 'status-active';
        if (value === 'offline') return 'status-offline';
        if (value === 'inactive') return 'status-inactive';
        return 'status-unknown';
    }

    function statusLabel(status) {
        const value = String(status ?? '').toLowerCase();
        return ({ active: 'Aktīva', offline: 'Bezsaistē', inactive: 'Neaktīva' })[value] ?? (status || 'Nav norādīts');
    }

    function renderDevices() {
        const search = byId('deviceSearch').value.trim().toLocaleLowerCase('lv');
        const locationId = byId('locationFilter').value;
        const type = byId('typeFilter').value;
        const status = byId('statusFilter').value;
        const devices = state.devices.filter((device) => (!search || `${device.name} ${device.device_identifier}`.toLocaleLowerCase('lv').includes(search))
            && (locationId === 'all' || String(device.location_id) === locationId)
            && (type === 'all' || device.device_type === type)
            && (status === 'all' || String(device.status).toLowerCase() === status));
        const rows = devices.map((device) => {
            const measurement = device.last_measured_at ? { measured_at: device.last_measured_at, temperature: device.last_temperature, humidity: device.last_humidity, co2: device.last_co2, tvoc: device.last_tvoc } : null;
            const latestText = measurement ? [measurement.temperature !== null ? `${escapeHtml(measurement.temperature)} °C` : '', measurement.humidity !== null ? `${escapeHtml(measurement.humidity)} %` : '', measurement.co2 !== null ? `${escapeHtml(measurement.co2)} CO₂` : '', measurement.tvoc !== null ? `${escapeHtml(measurement.tvoc)} TVOC` : '', formatDate(measurement.measured_at)].filter(Boolean).join(' · ') : 'Vēl nav mērījumu';
            return `<tr>
                <td><span class="device-name">${escapeHtml(device.name)}</span><span class="device-id">${escapeHtml(device.device_identifier)}</span></td>
                <td>${escapeHtml(device.device_type || '—')}</td>
                <td>${escapeHtml(device.location_name || 'Nav piešķirta')}</td>
                <td>${latestText}</td>
                <td><span class="status-badge ${statusClass(device.status)}">${escapeHtml(statusLabel(device.status))}</span></td>
                <td><div class="device-actions"><button class="text-action" type="button" data-device-detail="${escapeHtml(device.id)}">Detaļas</button><button class="text-action" type="button" data-device-edit="${escapeHtml(device.id)}">Labot</button><button class="text-action" type="button" data-device-status="${escapeHtml(device.id)}">${device.status === 'active' ? 'Deaktivizēt' : 'Aktivizēt'}</button></div></td>
            </tr>`;
        }).join('');

        byId('devicesTable').innerHTML = rows || '<tr><td colspan="6" class="table-placeholder">Filtram atbilstošu ierīču nav.</td></tr>';
        byId('deviceCount').textContent = `${devices.length} no ${state.devices.length} ierīcēm`;
    }

    function populateDeviceSelects() {
        const locationOptions = state.locations.map((location) => `<option value="${escapeHtml(location.id)}">${escapeHtml(location.name)}</option>`).join('');
        byId('locationFilter').innerHTML = '<option value="all">Visas lokācijas</option>' + locationOptions;
        byId('deviceLocation').innerHTML = '<option value="">Nav piešķirta</option>' + locationOptions;
        const types = [...new Set(state.devices.map((device) => device.device_type).filter(Boolean))].sort();
        byId('typeFilter').innerHTML = '<option value="all">Visi tipi</option>' + types.map((value) => `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`).join('');
    }

    function setDeviceFormError(message) {
        const element = byId('deviceFormError');
        element.textContent = message;
        element.classList.toggle('d-none', !message);
    }

    function openDeviceForm(device = null) {
        state.editingDevice = device;
        byId('deviceForm').reset();
        setDeviceFormError('');
        byId('deviceFormTitle').textContent = device ? 'Labot ierīci' : 'Pievienot ierīci';
        byId('deviceName').value = device?.name ?? '';
        byId('deviceIdentifier').value = device?.device_identifier ?? '';
        byId('deviceIdentifier').readOnly = Boolean(device);
        byId('deviceIdentifierHelp').textContent = device ? 'Identifikatoru pēc izveides mainīt nevar.' : 'Pēc saglabāšanas identifikatoru nevarēs mainīt.';
        byId('deviceType').value = device?.device_type ?? '';
        byId('deviceLocation').value = device?.location_id ? String(device.location_id) : '';
        byId('deviceDescription').value = device?.description ?? '';
        bootstrap.Modal.getOrCreateInstance(byId('deviceFormModal')).show();
    }

    async function saveDevice(event) {
        event.preventDefault();
        if (!byId('deviceForm').reportValidity()) return;
        const editing = state.editingDevice;
        const body = { name: byId('deviceName').value.trim(), device_type: byId('deviceType').value.trim(), location_id: byId('deviceLocation').value || null, description: byId('deviceDescription').value.trim() || null };
        if (!editing) body.device_identifier = byId('deviceIdentifier').value.trim();
        const button = byId('deviceFormSubmit');
        button.disabled = true;
        try {
            const response = await fetch(`${api}/devices${editing ? `/${editing.id}` : ''}`, { method: editing ? 'PATCH' : 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
            const payload = await response.json();
            if (!response.ok) throw new Error(response.status === 409 ? 'Šis identifikators jau tiek izmantots.' : payload.error ?? `HTTP ${response.status}`);
            bootstrap.Modal.getInstance(byId('deviceFormModal')).hide();
            showDeviceMessage(editing ? 'Ierīce saglabāta.' : 'Ierīce pievienota.');
            await refreshDashboard();
        } catch (error) { setDeviceFormError(error.message || 'Saglabāšana neizdevās.'); }
        finally { button.disabled = false; }
    }

    function showDeviceMessage(message) {
        const element = byId('deviceListMessage');
        element.textContent = message;
        element.classList.remove('d-none');
        window.setTimeout(() => element.classList.add('d-none'), 5000);
    }

    function openStatusConfirmation(device) {
        state.statusTarget = device;
        const active = device.status === 'active';
        byId('deviceStatusTitle').textContent = active ? 'Deaktivizēt ierīci?' : 'Aktivizēt ierīci?';
        byId('deviceStatusMessage').textContent = active ? 'Ierīce tiks deaktivizēta. Tās mērījumu vēsture paliks saglabāta.' : 'Ierīce tiks aktivizēta.';
        byId('confirmDeviceStatus').textContent = active ? 'Deaktivizēt' : 'Aktivizēt';
        byId('confirmDeviceStatus').className = `btn ${active ? 'btn-danger' : 'btn-primary'}`;
        bootstrap.Modal.getOrCreateInstance(byId('deviceStatusModal')).show();
    }

    async function changeDeviceStatus() {
        const device = state.statusTarget;
        if (!device) return;
        const button = byId('confirmDeviceStatus');
        button.disabled = true;
        try {
            const response = await fetch(`${api}/devices/${device.id}/status`, { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ status: device.status === 'active' ? 'inactive' : 'active' }) });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.error ?? `HTTP ${response.status}`);
            bootstrap.Modal.getInstance(byId('deviceStatusModal')).hide();
            showDeviceMessage('Ierīces statuss atjaunots; mērījumu vēsture saglabāta.');
            await refreshDashboard();
        } catch (error) { showDeviceMessage(error.message || 'Statusu neizdevās mainīt.'); }
        finally { button.disabled = false; state.statusTarget = null; }
    }

    function renderLocations() {
        const latest = latestMeasurementByDevice();
        const cards = state.locations.map((location) => {
            const devices = state.devices.filter((device) => Number(device.location_id) === Number(location.id));
            const activityDates = devices.map((device) => dateValue(latest.get(Number(device.id))?.measured_at)).filter(Boolean);
            const lastActivity = activityDates.length ? new Date(Math.max(...activityDates.map((date) => date.getTime()))) : null;
            return `<article class="location-card">
                <div class="location-card-top"><h3>${escapeHtml(location.name)}</h3><span class="stat-icon stat-icon-green" aria-hidden="true">⌖</span></div>
                <p>${escapeHtml(location.description || 'Apraksts nav pievienots.')}</p>
                <div class="location-card-meta"><span>${devices.length} ${devices.length === 1 ? 'ierīce' : 'ierīces'}</span><span>Pēdējā aktivitāte: ${lastActivity ? escapeHtml(formatDate(lastActivity)) : 'nav datu'}</span></div>
                <button class="text-action mt-3" type="button" data-location-detail="${escapeHtml(location.id)}">Skatīt lokāciju →</button>
            </article>`;
        }).join('');
        byId('locationsGrid').innerHTML = cards || '<div class="section-loading">Lokācijas nav reģistrētas.</div>';
    }

    function selectedMeasurements() {
        const deviceId = byId('deviceFilter').value;
        const range = byId('periodFilter').value;
        const cutoff = range === 'all' ? null : Date.now() - Number(range);
        return state.measurements.filter((measurement) => {
            const measuredAt = dateValue(measurement.measured_at);
            if (!measuredAt || (deviceId !== 'all' && Number(measurement.device_id) !== Number(deviceId))) return false;
            return cutoff === null || measuredAt.getTime() >= cutoff;
        });
    }

    function makeDatasets(records, field, suffix, yAxis = 'y') {
        const groups = new Map();
        const devices = new Map(state.devices.map((device) => [Number(device.id), device]));
        records.forEach((record) => {
            if (record[field] === null || record[field] === undefined || record[field] === '') return;
            const id = Number(record.device_id);
            if (!groups.has(id)) groups.set(id, []);
            groups.get(id).push({ x: dateValue(record.measured_at).getTime(), y: Number(record[field]) });
        });
        return [...groups.entries()].map(([id, points], index) => {
            points.sort((a, b) => a.x - b.x);
            return {
                label: `${devices.get(id)?.name ?? `Ierīce ${id}`} · ${suffix}`,
                data: points,
                borderColor: palette[index % palette.length],
                backgroundColor: palette[index % palette.length],
                borderWidth: 2,
                pointRadius: points.length > 40 ? 0 : 2.5,
                pointHoverRadius: 4,
                tension: 0.25,
                fill: false,
                yAxisID: yAxis
            };
        });
    }

    function axisTick(value, span) {
        const date = new Date(Number(value));
        if (Number.isNaN(date.getTime())) return '';
        const options = span > 36 * 60 * 60 * 1000
            ? { day: '2-digit', month: 'short' }
            : { hour: '2-digit', minute: '2-digit' };
        return new Intl.DateTimeFormat('lv-LV', options).format(date);
    }

    function drawChart(canvasId, emptyId, datasets, yTitle, secondary = false) {
        const canvas = byId(canvasId);
        const empty = byId(emptyId);
        if (state.charts[canvasId]) {
            state.charts[canvasId].destroy();
            delete state.charts[canvasId];
        }
        if (!datasets.length || typeof window.Chart === 'undefined') {
            canvas.classList.add('d-none');
            empty.classList.remove('d-none');
            if (typeof window.Chart === 'undefined') empty.textContent = 'Grafiku bibliotēka nav pieejama. Pārbaudiet tīkla savienojumu.';
            return;
        }

        canvas.classList.remove('d-none');
        empty.classList.add('d-none');
        const points = datasets.flatMap((dataset) => dataset.data.map((point) => point.x));
        const span = points.length ? Math.max(...points) - Math.min(...points) : 0;
        const textColor = getComputedStyle(document.documentElement).getPropertyValue('--bs-secondary-color').trim() || '#748078';
        const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--hub-border').trim() || '#e5ebe7';
        const scales = {
            x: {
                type: 'linear',
                title: { display: true, text: 'Laiks', color: textColor, font: { size: 10 } },
                ticks: { color: textColor, maxTicksLimit: 7, callback: (value) => axisTick(value, span) },
                grid: { color: gridColor }
            },
            y: {
                title: { display: true, text: yTitle, color: textColor, font: { size: 10 } },
                ticks: { color: textColor },
                grid: { color: gridColor }
            }
        };
        if (secondary) {
            scales.y1 = { position: 'right', title: { display: true, text: secondary, color: textColor, font: { size: 10 } }, ticks: { color: textColor }, grid: { drawOnChartArea: false } };
        }
        state.charts[canvasId] = new Chart(canvas, {
            type: 'line',
            data: { datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'nearest', intersect: false },
                plugins: {
                    legend: { display: datasets.length > 1, position: 'bottom', labels: { color: textColor, usePointStyle: true, boxWidth: 7, boxHeight: 7, padding: 14, font: { size: 10 } } },
                    tooltip: { callbacks: { title: (items) => items.length ? formatDate(new Date(items[0].parsed.x)) : '' } }
                },
                scales
            }
        });
    }

    function renderCharts() {
        const records = selectedMeasurements();
        drawChart('temperatureChart', 'temperatureEmpty', makeDatasets(records, 'temperature', '°C'), 'Temperatūra (°C)');
        drawChart('humidityChart', 'humidityEmpty', makeDatasets(records, 'humidity', '%'), 'Mitrums (%)');
        const air = [
            ...makeDatasets(records, 'co2', 'CO₂ ppm', 'y'),
            ...makeDatasets(records, 'tvoc', 'TVOC ppb', 'y1')
        ];
        drawChart('airChart', 'airEmpty', air, 'CO₂ (ppm)', 'TVOC (ppb)');
    }

    function renderDeviceFilter() {
        const select = byId('deviceFilter');
        const current = select.value;
        select.innerHTML = '<option value="all">Visas ierīces</option>' + state.devices
            .map((device) => `<option value="${escapeHtml(device.id)}">${escapeHtml(device.name)}</option>`).join('');
        if ([...select.options].some((option) => option.value === current)) select.value = current;
    }

    function showDeviceDetail(id) {
        const device = state.devices.find((item) => Number(item.id) === Number(id));
        if (!device) return;
        state.detailDevice = device;
        state.detailMeasurements = [];
        byId('detailHistory').classList.remove('d-none');
        byId('detailHistoryTable').innerHTML = '<tr><td colspan="5" class="table-placeholder">Ielādē mērījumu vēsturi…</td></tr>';
        byId('detailMeasurementCount').textContent = '…';
        byId('detailPeriodFilter').value = 'all';
        const measurement = latestMeasurementByDevice().get(Number(device.id));
        byId('detailModalEyebrow').textContent = 'IERĪCES PĀRSKATS';
        byId('detailModalTitle').textContent = device.name;
        byId('detailModalBody').innerHTML = `<div class="detail-grid">
            <div class="detail-field"><small>Tips</small><strong>${escapeHtml(device.device_type || '—')}</strong></div>
            <div class="detail-field"><small>Statuss</small><strong><span class="status-badge ${statusClass(device.status)}">${escapeHtml(statusLabel(device.status))}</span></strong></div>
            <div class="detail-field"><small>Lokācija</small><strong>${escapeHtml(device.location_name || 'Nav piešķirta')}</strong></div>
            <div class="detail-field"><small>Ierīces API tokens</small><strong>${device.api_token_active ? 'Aktīvs' : 'Nav izveidots'}</strong></div>
            <div class="detail-field"><small>Pēdējā datu saņemšana</small><strong>${device.last_data_received_at ? escapeHtml(formatDate(device.last_data_received_at)) : 'Nav saņemtu datu'}</strong></div>
            <div class="detail-field"><small>Pēdējais mērījums</small><strong>${measurement ? escapeHtml(formatDate(measurement.measured_at)) : 'Nav datu'}</strong></div>
            ${measurement ? `<div class="detail-field"><small>Temperatūra</small><strong>${measurement.temperature === null ? '—' : `${escapeHtml(measurement.temperature)} °C`}</strong></div><div class="detail-field"><small>Mitrums</small><strong>${measurement.humidity === null ? '—' : `${escapeHtml(measurement.humidity)} %`}</strong></div><div class="detail-field"><small>CO₂</small><strong>${measurement.co2 === null ? '—' : `${escapeHtml(measurement.co2)} ppm`}</strong></div><div class="detail-field"><small>TVOC</small><strong>${measurement.tvoc === null ? '—' : `${escapeHtml(measurement.tvoc)} ppb`}</strong></div>` : ''}
            </div><p class="detail-description">${escapeHtml(device.description || 'Apraksts nav pievienots.')}</p>
            <div class="token-cli-note"><strong>Tokenu pārvaldība</strong><span>Pilno tokenu var apskatīt tikai vienu reizi. Tā izveidei vai anulēšanai izmanto servera CLI.</span><code>php bin/device-token.php issue ${escapeHtml(device.device_identifier)}</code><code>php bin/device-token.php revoke ${escapeHtml(device.device_identifier)}</code></div>`;
        bootstrap.Modal.getOrCreateInstance(byId('detailModal')).show();
        loadDeviceHistory(device.id);
    }

    function renderDeviceHistory() {
        const range = byId('detailPeriodFilter').value;
        const cutoff = range === 'all' ? null : Date.now() - Number(range);
        const records = state.detailMeasurements.filter((row) => cutoff === null || (dateValue(row.measured_at)?.getTime() ?? 0) >= cutoff);
        byId('detailMeasurementCount').textContent = range === 'all'
            ? `${Number(state.detailTotalCount).toLocaleString('lv-LV')} ieraksti`
            : `${records.length} periodā · ${Number(state.detailTotalCount).toLocaleString('lv-LV')} kopā`;
        const point = (field, suffix, y = 'y') => records.filter((row) => row[field] !== null && row[field] !== undefined).map((row, index) => ({
            label: suffix, data: records.filter((item) => item[field] !== null && item[field] !== undefined).map((item) => ({ x: dateValue(item.measured_at).getTime(), y: Number(item[field]) })).sort((a, b) => a.x - b.x),
            borderColor: palette[index % palette.length], backgroundColor: palette[index % palette.length], borderWidth: 2, pointRadius: 2, tension: .25, yAxisID: y
        })).slice(0, 1);
        const draw = (canvas, empty, values, title, secondary = false) => drawChart(canvas, empty, values, title, secondary);
        draw('detailTemperatureChart', 'detailTemperatureEmpty', point('temperature', 'Temperatūra'), 'Temperatūra (°C)');
        draw('detailHumidityChart', 'detailHumidityEmpty', point('humidity', 'Mitrums'), 'Mitrums (%)');
        draw('detailAirChart', 'detailAirEmpty', [...point('co2', 'CO₂ ppm'), ...point('tvoc', 'TVOC ppb', 'y1')], 'CO₂ (ppm)', 'TVOC (ppb)');
        byId('detailHistoryTable').innerHTML = records.length ? records.slice(0, 100).map((row) => `<tr><td>${escapeHtml(formatDate(row.measured_at))}</td><td>${row.temperature === null ? '—' : escapeHtml(row.temperature)}</td><td>${row.humidity === null ? '—' : escapeHtml(row.humidity)}</td><td>${row.co2 === null ? '—' : escapeHtml(row.co2)}</td><td>${row.tvoc === null ? '—' : escapeHtml(row.tvoc)}</td></tr>`).join('') : '<tr><td colspan="5" class="table-placeholder">Šajā periodā mērījumu nav.</td></tr>';
    }

    async function loadDeviceHistory(id) {
        try {
            const [deviceResult, result] = await Promise.all([
                getJson(`/devices/${encodeURIComponent(id)}`),
                getJson(`/measurements?device_id=${encodeURIComponent(id)}&limit=1000`)
            ]);
            if (Number(state.detailDevice?.id) !== Number(id)) return;
            state.detailDevice = deviceResult.data;
            state.detailTotalCount = Number(deviceResult.data.measurement_count ?? result.data.length);
            state.detailMeasurements = result.data;
            renderDeviceHistory();
        } catch (_) {
            byId('detailMeasurementCount').textContent = 'Nav pieejams';
            byId('detailHistoryTable').innerHTML = '<tr><td colspan="5" class="table-placeholder">Mērījumu vēsturi pašlaik nevar ielādēt.</td></tr>';
        }
    }

    function showLocationDetail(id) {
        const location = state.locations.find((item) => Number(item.id) === Number(id));
        if (!location) return;
        byId('detailHistory').classList.add('d-none');
        const devices = state.devices.filter((device) => Number(device.location_id) === Number(location.id));
        const latest = latestMeasurementByDevice();
        const activityDates = devices.map((device) => dateValue(latest.get(Number(device.id))?.measured_at)).filter(Boolean);
        const lastActivity = activityDates.length ? new Date(Math.max(...activityDates.map((date) => date.getTime()))) : null;
        byId('detailModalEyebrow').textContent = 'LOKĀCIJAS PĀRSKATS';
        byId('detailModalTitle').textContent = location.name;
        byId('detailModalBody').innerHTML = `<div class="detail-grid">
            <div class="detail-field"><small>Ierīces</small><strong>${devices.length}</strong></div>
            <div class="detail-field"><small>Pēdējā aktivitāte</small><strong>${lastActivity ? escapeHtml(formatDate(lastActivity)) : 'Nav datu'}</strong></div>
            </div><p class="detail-description">${escapeHtml(location.description || 'Apraksts nav pievienots.')}</p>
            <hr><p class="eyebrow mb-2">IERĪCES ŠAJĀ LOKĀCIJĀ</p>${devices.length ? `<ul class="mb-0">${devices.map((device) => `<li>${escapeHtml(device.name)} · ${escapeHtml(statusLabel(device.status))}</li>`).join('')}</ul>` : '<p class="text-secondary mb-0">Ierīces nav piešķirtas.</p>'}`;
        bootstrap.Modal.getOrCreateInstance(byId('detailModal')).show();
    }

    async function refreshDashboard() {
        if (state.loading) return;
        state.loading = true;
        setRefreshState('loading', 'Atjauno datus…');
        byId('refreshButton').disabled = true;
        try {
            const [summary, locations, devices, measurements] = await Promise.all([
                getJson('/dashboard/summary'), getJson('/locations'), getJson('/devices'), getJson('/measurements?limit=1000')
            ]);
            state.summary = summary.data;
            state.locations = locations.data;
            state.devices = devices.data;
            state.measurements = measurements.data;
            populateDeviceSelects();
            renderSummary();
            renderDeviceFilter();
            renderLocations();
            renderDevices();
            renderCharts();
            const now = new Date();
            byId('lastUpdated').textContent = new Intl.DateTimeFormat('lv-LV', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).format(now);
            byId('sidebarSync').textContent = `Pēdējais mērījums: ${formatDate(state.summary.latest_measurement_at)}`;
            byId('dashboardError').classList.add('d-none');
            byId('dashboardWarning').classList.add('d-none');
            setRefreshState('success', 'Savienots');
        } catch (error) {
            if (state.summary) {
                byId('dashboardWarning').textContent = 'Atjaunošana neizdevās. Tiek rādīti pēdējie veiksmīgi ielādētie dati.';
                byId('dashboardWarning').classList.remove('d-none');
            } else {
                byId('dashboardError').textContent = 'Datus pašlaik nevar ielādēt. Pārbaudiet API savienojumu un mēģiniet vēlreiz.';
                byId('dashboardError').classList.remove('d-none');
            }
            setRefreshState('error', 'Savienojums nav pieejams');
        } finally {
            state.loading = false;
            byId('refreshButton').disabled = false;
        }
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        byId('themeToggle').setAttribute('aria-label', theme === 'dark' ? 'Pārslēgt gaišo režīmu' : 'Pārslēgt tumšo režīmu');
        byId('themeToggle').title = theme === 'dark' ? 'Pārslēgt gaišo režīmu' : 'Pārslēgt tumšo režīmu';
        try { localStorage.setItem('sensorhub-theme', theme); } catch (_) { /* Storage may be disabled. */ }
        if (state.summary) renderCharts();
    }

    byId('deviceFilter').addEventListener('change', renderCharts);
    byId('periodFilter').addEventListener('change', renderCharts);
    ['deviceSearch', 'locationFilter', 'typeFilter', 'statusFilter'].forEach((id) => byId(id).addEventListener(id === 'deviceSearch' ? 'input' : 'change', renderDevices));
    byId('addDeviceButton').addEventListener('click', () => openDeviceForm());
    byId('deviceForm').addEventListener('submit', saveDevice);
    byId('confirmDeviceStatus').addEventListener('click', changeDeviceStatus);
    byId('detailPeriodFilter').addEventListener('change', renderDeviceHistory);
    byId('refreshButton').addEventListener('click', refreshDashboard);
    byId('themeToggle').addEventListener('click', () => {
        applyTheme(document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
    });
    document.addEventListener('click', (event) => {
        const deviceButton = event.target.closest('[data-device-detail]');
        const locationButton = event.target.closest('[data-location-detail]');
        const editButton = event.target.closest('[data-device-edit]');
        const statusButton = event.target.closest('[data-device-status]');
        if (deviceButton) showDeviceDetail(deviceButton.dataset.deviceDetail);
        if (locationButton) showLocationDetail(locationButton.dataset.locationDetail);
        if (editButton) openDeviceForm(state.devices.find((device) => Number(device.id) === Number(editButton.dataset.deviceEdit)));
        if (statusButton) openStatusConfirmation(state.devices.find((device) => Number(device.id) === Number(statusButton.dataset.deviceStatus)));
        const navLink = event.target.closest('.sidebar-nav .nav-link');
        if (navLink) {
            document.querySelectorAll('.sidebar-nav .nav-link').forEach((link) => link.classList.toggle('active', link === navLink));
            if (window.innerWidth < 992) bootstrap.Offcanvas.getInstance(byId('appSidebar'))?.hide();
        }
    });

    try { applyTheme(localStorage.getItem('sensorhub-theme') === 'dark' ? 'dark' : 'light'); } catch (_) { applyTheme('light'); }
    refreshDashboard();
    window.setInterval(() => { if (!document.hidden) refreshDashboard(); }, 30000);
})();
