<!doctype html>
<html lang="lv" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f7f5">
    <title>SensorHub — vadības panelis</title>
    <link href="/assets/css/bootstrap.min.css?v=5.3.3" rel="stylesheet">
    <link href="/assets/css/app.css?v=dashboard-1" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="sidebarTitle">
        <div class="offcanvas-header sidebar-brand">
            <a class="brand-lockup" href="#overview" aria-label="SensorHub sākums">
                <span class="brand-mark" aria-hidden="true">S</span>
                <span><strong id="sidebarTitle">SensorHub</strong><small>IoT monitorings</small></span>
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Aizvērt izvēlni"></button>
        </div>
        <div class="offcanvas-body sidebar-body">
            <p class="sidebar-label">DARBVIETA</p>
            <nav class="nav flex-column sidebar-nav" aria-label="Galvenā navigācija">
                <a class="nav-link active" href="#overview"><span class="nav-symbol" aria-hidden="true">◫</span>Dashboard</a>
                <a class="nav-link" href="#devices"><span class="nav-symbol" aria-hidden="true">▣</span>Devices</a>
                <a class="nav-link" href="#locations"><span class="nav-symbol" aria-hidden="true">⌖</span>Locations</a>
                <a class="nav-link" href="#measurements"><span class="nav-symbol" aria-hidden="true">⌁</span>Measurements</a>
                <a class="nav-link nav-link-muted" href="#settings"><span class="nav-symbol" aria-hidden="true">⚙</span>Settings <span class="soon-pill">Drīzumā</span></a>
            </nav>
            <div class="sidebar-note mt-auto">
                <span class="live-dot"></span>
                <span><strong>Sistēmas pārskats</strong><small id="sidebarSync">Gaida datus…</small></span>
            </div>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Atvērt navigāciju">☰</button>
                <div class="breadcrumb-label"><span>SensorHub</span><span class="breadcrumb-divider">/</span><strong>Dashboard</strong></div>
            </div>
            <div class="topbar-actions">
                <span class="refresh-state" id="refreshState"><span class="live-dot"></span><span id="refreshLabel">Savienojas…</span></span>
                <button class="btn btn-icon" id="refreshButton" type="button" aria-label="Atjaunot datus" title="Atjaunot datus">↻</button>
                <button class="btn btn-icon theme-toggle" id="themeToggle" type="button" aria-label="Pārslēgt tumšo režīmu" title="Pārslēgt tumšo režīmu">◐</button>
            </div>
        </header>

        <main class="dashboard-content" id="overview">
            <section class="page-heading">
                <div>
                    <p class="eyebrow">SENSORU TĪKLS</p>
                    <h1>Vadības panelis</h1>
                    <p class="heading-subtitle">Reāllaika pārskats par lokācijām, ierīcēm un mērījumiem.</p>
                </div>
                <div class="updated-label">Atjaunots <time id="lastUpdated">—</time></div>
            </section>

            <div class="alert alert-danger d-none" id="dashboardError" role="alert"></div>
            <div class="alert alert-warning d-none" id="dashboardWarning" role="status"></div>

            <section class="stats-grid" aria-label="Kopsavilkums">
                <article class="stat-card"><div class="stat-card-top"><span>Lokācijas</span><span class="stat-icon stat-icon-green" aria-hidden="true">⌖</span></div><strong id="statLocations">—</strong><small>Kopā reģistrētas</small></article>
                <article class="stat-card"><div class="stat-card-top"><span>Ierīces</span><span class="stat-icon stat-icon-blue" aria-hidden="true">▣</span></div><strong id="statDevices">—</strong><small>Kopā reģistrētas</small></article>
                <article class="stat-card"><div class="stat-card-top"><span>Aktīvas ierīces</span><span class="stat-icon stat-icon-green" aria-hidden="true">●</span></div><strong id="statActive">—</strong><small>Ar statusu “active”</small></article>
                <article class="stat-card"><div class="stat-card-top"><span>Bezsaistē</span><span class="stat-icon stat-icon-orange" aria-hidden="true">◌</span></div><strong id="statOffline">—</strong><small>Ar statusu “offline” · neaktīvas: <span id="statInactive">—</span></small></article>
                <article class="stat-card"><div class="stat-card-top"><span>Mērījumi</span><span class="stat-icon stat-icon-purple" aria-hidden="true">⌁</span></div><strong id="statMeasurements">—</strong><small>Kopā datubāzē</small></article>
            </section>

            <section class="content-section" id="measurements">
                <div class="section-heading">
                    <div><p class="eyebrow">VĒSTURISKIE DATI</p><h2>Mērījumu tendences</h2></div>
                    <div class="chart-filters">
                        <label class="visually-hidden" for="deviceFilter">Izvēlēties ierīci</label>
                        <select class="form-select form-select-sm" id="deviceFilter"><option value="all">Visas ierīces</option></select>
                        <label class="visually-hidden" for="periodFilter">Izvēlēties periodu</label>
                        <select class="form-select form-select-sm" id="periodFilter">
                            <option value="all">Viss periods</option>
                            <option value="86400000">24 stundas</option>
                            <option value="604800000">7 dienas</option>
                            <option value="2592000000">30 dienas</option>
                            <option value="7776000000">90 dienas</option>
                        </select>
                    </div>
                </div>
                <div class="charts-grid">
                    <article class="chart-card"><div class="chart-card-heading"><h3>Temperatūra</h3><span>°C</span></div><div class="chart-stage"><canvas id="temperatureChart" aria-label="Temperatūras izmaiņas laikā"></canvas><div class="chart-empty d-none" id="temperatureEmpty">Temperatūras dati šai izvēlei nav pieejami.</div></div></article>
                    <article class="chart-card"><div class="chart-card-heading"><h3>Mitrums</h3><span>%</span></div><div class="chart-stage"><canvas id="humidityChart" aria-label="Mitruma izmaiņas laikā"></canvas><div class="chart-empty d-none" id="humidityEmpty">Mitruma dati šai izvēlei nav pieejami.</div></div></article>
                    <article class="chart-card chart-card-wide"><div class="chart-card-heading"><h3>Gaisa kvalitāte</h3><span>CO₂ ppm · TVOC ppb</span></div><div class="chart-stage"><canvas id="airChart" aria-label="CO2 un TVOC izmaiņas laikā"></canvas><div class="chart-empty d-none" id="airEmpty">CO₂ vai TVOC dati šai izvēlei nav pieejami.</div></div></article>
                </div>
            </section>

            <section class="content-section" id="locations">
                <div class="section-heading"><div><p class="eyebrow">TELPAS UN OBJEKTI</p><h2>Lokācijas</h2></div><span class="section-meta" id="locationCount">—</span></div>
                <div class="locations-grid" id="locationsGrid"><div class="section-loading"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Ielādē lokācijas…</div></div>
            </section>

            <section class="content-section" id="devices">
                <div class="section-heading"><div><p class="eyebrow">IERĪČU REĢISTRS</p><h2>Ierīces</h2></div><span class="section-meta" id="deviceCount">—</span></div>
                <div class="table-card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th scope="col">Ierīce</th><th scope="col">Tips</th><th scope="col">Lokācija</th><th scope="col">Pēdējais mērījums</th><th scope="col">Statuss</th><th scope="col"><span class="visually-hidden">Darbības</span></th></tr></thead>
                            <tbody id="devicesTable"><tr><td colspan="6" class="table-placeholder"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Ielādē ierīces…</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="content-section settings-placeholder" id="settings">
                <div><p class="eyebrow">KONFIGURĀCIJA</p><h2>Settings</h2><p>Šī sadaļa būs pieejama nākamajā izstrādes posmā.</p></div><span class="soon-pill">Drīzumā</span>
            </section>
            <footer class="page-footer">SensorHub <span>·</span> Dati atjaunojas ik pēc 30 sekundēm.</footer>
        </main>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><div><p class="eyebrow mb-1" id="detailModalEyebrow">SENSORHUB</p><h2 class="modal-title fs-5" id="detailModalTitle">Detaļas</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Aizvērt"></button></div>
        <div class="modal-body" id="detailModalBody"></div>
    </div></div>
</div>

<script src="/assets/js/bootstrap.bundle.min.js?v=5.3.3"></script>
<script src="/assets/js/chart.umd.min.js?v=4.4.7"></script>
<script src="/assets/js/app.js?v=dashboard-1"></script>
</body>
</html>
