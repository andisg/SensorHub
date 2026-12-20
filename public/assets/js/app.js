(() => {
    'use strict';

    const api = '/api/v1';
    const palette = ['#08734b', '#447eb8', '#bd7733', '#8063b8', '#bf5573', '#4b8c91'];
    const state = { summary: null, locations: [], devices: [], measurements: [], loading: false, charts: {} };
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
        const date = new Date(String(value).replace(' ', 'T'));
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
        const latest = latestMeasurementByDevice();
        const rows = state.devices.map((device) => {
            const measurement = latest.get(Number(device.id));
            return `<tr>
                <td><span class="device-name">${escapeHtml(device.name)}</span><span class="device-id">ID ${escapeHtml(device.id)}</span></td>
                <td>${escapeHtml(device.device_type || '—')}</td>
                <td>${escapeHtml(device.location_name || 'Nav piešķirta')}</td>
                <td>${measurement ? escapeHtml(formatDate(measurement.measured_at)) : 'Vēl nav mērījumu'}</td>
                <td><span class="status-badge ${statusClass(device.status)}">${escapeHtml(statusLabel(device.status))}</span></td>
                <td><button class="text-action" type="button" data-device-detail="${escapeHtml(device.id)}">Detaļas</button></td>
            </tr>`;
        }).join('');

        byId('devicesTable').innerHTML = rows || '<tr><td colspan="6" class="table-placeholder">Ierīces nav reģistrētas.</td></tr>';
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
        const measurement = latestMeasurementByDevice().get(Number(device.id));
        byId('detailModalEyebrow').textContent = 'IERĪCES PĀRSKATS';
        byId('detailModalTitle').textContent = device.name;
        byId('detailModalBody').innerHTML = `<div class="detail-grid">
            <div class="detail-field"><small>Tips</small><strong>${escapeHtml(device.device_type || '—')}</strong></div>
            <div class="detail-field"><small>Statuss</small><strong><span class="status-badge ${statusClass(device.status)}">${escapeHtml(statusLabel(device.status))}</span></strong></div>
            <div class="detail-field"><small>Lokācija</small><strong>${escapeHtml(device.location_name || 'Nav piešķirta')}</strong></div>
            <div class="detail-field"><small>Pēdējais mērījums</small><strong>${measurement ? escapeHtml(formatDate(measurement.measured_at)) : 'Nav datu'}</strong></div>
            ${measurement ? `<div class="detail-field"><small>Temperatūra</small><strong>${measurement.temperature === null ? '—' : `${escapeHtml(measurement.temperature)} °C`}</strong></div><div class="detail-field"><small>Mitrums</small><strong>${measurement.humidity === null ? '—' : `${escapeHtml(measurement.humidity)} %`}</strong></div><div class="detail-field"><small>CO₂</small><strong>${measurement.co2 === null ? '—' : `${escapeHtml(measurement.co2)} ppm`}</strong></div><div class="detail-field"><small>TVOC</small><strong>${measurement.tvoc === null ? '—' : `${escapeHtml(measurement.tvoc)} ppb`}</strong></div>` : ''}
            </div><p class="detail-description">${escapeHtml(device.description || 'Apraksts nav pievienots.')}</p>`;
        bootstrap.Modal.getOrCreateInstance(byId('detailModal')).show();
    }

    function showLocationDetail(id) {
        const location = state.locations.find((item) => Number(item.id) === Number(id));
        if (!location) return;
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
    byId('refreshButton').addEventListener('click', refreshDashboard);
    byId('themeToggle').addEventListener('click', () => {
        applyTheme(document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
    });
    document.addEventListener('click', (event) => {
        const deviceButton = event.target.closest('[data-device-detail]');
        const locationButton = event.target.closest('[data-location-detail]');
        if (deviceButton) showDeviceDetail(deviceButton.dataset.deviceDetail);
        if (locationButton) showLocationDetail(locationButton.dataset.locationDetail);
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
