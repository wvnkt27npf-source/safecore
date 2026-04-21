<?php
global $db, $auth, $lang;
$pageTitle = 'Analytics Dashboard';

ob_start();
?>

<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="mb-1"><i class="fas fa-chart-line me-2"></i>Analytics Dashboard</h4>
      <p class="text-muted mb-0">Website traffic and user behavior insights</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <select id="dateRange" class="form-select form-select-sm" style="width:auto;">
        <option value="7">Last 7 Days</option>
        <option value="30" selected>Last 30 Days</option>
        <option value="90">Last 90 Days</option>
        <option value="365">Last Year</option>
        <option value="custom">Custom Range</option>
      </select>
      <div id="customDateWrap" class="d-none d-flex gap-2">
        <input type="date" id="dateFrom" class="form-control form-control-sm">
        <input type="date" id="dateTo" class="form-control form-control-sm">
        <button class="btn btn-sm btn-primary" onclick="loadAll()">Apply</button>
      </div>
      <button class="btn btn-sm btn-outline-secondary" onclick="loadAll()" title="Refresh">
        <i class="fas fa-sync-alt"></i>
      </button>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-muted mb-1 small">Page Views</p>
              <h3 class="mb-0" id="statViews">-</h3>
            </div>
            <div class="rounded-circle bg-primary bg-opacity-10 p-2">
              <i class="fas fa-eye text-primary fs-5"></i>
            </div>
          </div>
          <small id="statViewsChange" class="text-muted"></small>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-muted mb-1 small">Unique Visitors</p>
              <h3 class="mb-0" id="statVisitors">-</h3>
            </div>
            <div class="rounded-circle bg-success bg-opacity-10 p-2">
              <i class="fas fa-users text-success fs-5"></i>
            </div>
          </div>
          <small id="statVisitorsChange" class="text-muted"></small>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-muted mb-1 small">Pages / Session</p>
              <h3 class="mb-0" id="statPPS">-</h3>
            </div>
            <div class="rounded-circle bg-info bg-opacity-10 p-2">
              <i class="fas fa-layer-group text-info fs-5"></i>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-muted mb-1 small">Active Users Now</p>
              <h3 class="mb-0" id="statActive">-</h3>
            </div>
            <div class="rounded-circle bg-warning bg-opacity-10 p-2">
              <i class="fas fa-bolt text-warning fs-5"></i>
            </div>
          </div>
          <small class="text-muted">Real-time</small>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-chart-area me-2"></i>Traffic Overview</h6>
          <button class="btn btn-sm btn-outline-secondary" onclick="exportReport('page_views')"><i class="fas fa-download me-1"></i>Export</button>
        </div>
        <div class="card-body">
          <canvas id="trafficChart" height="300"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card shadow-sm h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-globe me-2"></i>Traffic Sources</h6>
          <button class="btn btn-sm btn-outline-secondary" onclick="exportReport('traffic_sources')"><i class="fas fa-download me-1"></i>Export</button>
        </div>
        <div class="card-body d-flex flex-column">
          <canvas id="sourcesChart" height="200"></canvas>
          <div id="sourcesList" class="mt-3 small"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header">
          <h6 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>Devices</h6>
        </div>
        <div class="card-body">
          <canvas id="devicesChart" height="200"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header">
          <h6 class="mb-0"><i class="fab fa-chrome me-2"></i>Browsers</h6>
        </div>
        <div class="card-body">
          <canvas id="browsersChart" height="200"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-header">
          <h6 class="mb-0"><i class="fas fa-desktop me-2"></i>Operating Systems</h6>
        </div>
        <div class="card-body">
          <canvas id="osChart" height="200"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-fire me-2"></i>Popular Pages</h6>
          <button class="btn btn-sm btn-outline-secondary" onclick="exportReport('popular_pages')"><i class="fas fa-download me-1"></i>Export</button>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Page URL</th>
                  <th class="text-end">Views</th>
                  <th class="text-end">%</th>
                </tr>
              </thead>
              <tbody id="pagesTable">
                <tr><td colspan="4" class="text-center py-3 text-muted">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-header">
          <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Recent Activity</h6>
        </div>
        <div class="card-body p-0" style="max-height:400px;overflow-y:auto;">
          <div id="eventsList" class="list-group list-group-flush">
            <div class="list-group-item text-center py-3 text-muted">Loading...</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-funnel-dollar me-2"></i>Conversion Funnel</h6>
          <button class="btn btn-sm btn-outline-secondary" onclick="exportReport('funnel')"><i class="fas fa-download me-1"></i>Export</button>
        </div>
        <div class="card-body">
          <div id="funnelContainer"></div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="fas fa-rupee-sign me-2"></i>Revenue Trends</h6>
          <button class="btn btn-sm btn-outline-secondary" onclick="exportReport('revenue')"><i class="fas fa-download me-1"></i>Export</button>
        </div>
        <div class="card-body">
          <canvas id="revenueChart" height="250"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const charts = {};
  const colors = ['#4e73df','#1cc88a','#36b9cc','#f6c23e','#e74a3b','#858796','#5a5c69','#2e59d9','#17a673','#2c9faf'];

  function getDateRange() {
    const sel = document.getElementById('dateRange').value;
    if (sel === 'custom') {
      return {
        from: document.getElementById('dateFrom').value,
        to: document.getElementById('dateTo').value
      };
    }
    const days = parseInt(sel);
    const to = new Date();
    const from = new Date();
    from.setDate(from.getDate() - days);
    return {
      from: from.toISOString().split('T')[0],
      to: to.toISOString().split('T')[0]
    };
  }

  function apiGet(action, extra) {
    const range = getDateRange();
    let url = '/api/analytics?action=' + action + '&from=' + range.from + '&to=' + range.to;
    if (extra) url += '&' + extra;
    return SafeCore.ajaxRequest(url, {method:'GET'});
  }

  function fmtNum(n) {
    if (n >= 1000000) return (n/1000000).toFixed(1) + 'M';
    if (n >= 1000) return (n/1000).toFixed(1) + 'K';
    return n.toString();
  }

  function changeHtml(val) {
    if (val > 0) return '<span class="text-success"><i class="fas fa-arrow-up"></i> +' + val + '%</span> vs prev';
    if (val < 0) return '<span class="text-danger"><i class="fas fa-arrow-down"></i> ' + val + '%</span> vs prev';
    return '<span class="text-muted">No change</span>';
  }

  function loadOverview() {
    apiGet('overview').then(r => {
      if (!r.success) return;
      const d = r.data;
      document.getElementById('statViews').textContent = fmtNum(d.total_views);
      document.getElementById('statVisitors').textContent = fmtNum(d.unique_visitors);
      document.getElementById('statPPS').textContent = d.pages_per_session;
      document.getElementById('statViewsChange').innerHTML = changeHtml(d.views_change);
      document.getElementById('statVisitorsChange').innerHTML = changeHtml(d.visitors_change);
    });
    apiGet('active_users').then(r => {
      if (r.success) document.getElementById('statActive').textContent = r.data.count;
    });
  }

  function destroyChart(id) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
  }

  function loadTrafficChart() {
    apiGet('traffic_chart').then(r => {
      if (!r.success) return;
      destroyChart('traffic');
      const ctx = document.getElementById('trafficChart').getContext('2d');
      charts.traffic = new Chart(ctx, {
        type: 'line',
        data: {
          labels: r.data.map(d => d.date),
          datasets: [{
            label: 'Page Views',
            data: r.data.map(d => d.views),
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78,115,223,0.1)',
            fill: true,
            tension: 0.3,
            pointRadius: r.data.length > 60 ? 0 : 3
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
            x: { ticks: { maxTicksLimit: 15, maxRotation: 45 } }
          }
        }
      });
    });
  }

  function loadSources() {
    apiGet('sources').then(r => {
      if (!r.success) return;
      const s = r.data.summary;
      destroyChart('sources');
      const ctx = document.getElementById('sourcesChart').getContext('2d');
      const labels = Object.keys(s).map(k => k.charAt(0).toUpperCase() + k.slice(1));
      const data = Object.values(s);
      charts.sources = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{ data: data, backgroundColor: colors.slice(0, labels.length) }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
      });
      let html = '';
      const domains = r.data.domains;
      const topDomains = Object.entries(domains).slice(0, 5);
      if (topDomains.length) {
        html += '<p class="fw-semibold mb-1">Top Referrers:</p>';
        topDomains.forEach(([d, c]) => { html += '<div class="d-flex justify-content-between"><span>' + d + '</span><span class="fw-bold">' + c + '</span></div>'; });
      }
      document.getElementById('sourcesList').innerHTML = html;
    });
  }

  function loadDevices() {
    apiGet('devices').then(r => {
      if (!r.success) return;
      const d = r.data;
      destroyChart('devices'); destroyChart('browsers'); destroyChart('os');

      charts.devices = new Chart(document.getElementById('devicesChart').getContext('2d'), {
        type: 'doughnut',
        data: { labels: Object.keys(d.devices), datasets: [{ data: Object.values(d.devices), backgroundColor: ['#4e73df','#1cc88a','#f6c23e'] }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
      });

      charts.browsers = new Chart(document.getElementById('browsersChart').getContext('2d'), {
        type: 'bar',
        data: { labels: Object.keys(d.browsers), datasets: [{ label: 'Users', data: Object.values(d.browsers), backgroundColor: '#36b9cc' }] },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });

      charts.os = new Chart(document.getElementById('osChart').getContext('2d'), {
        type: 'bar',
        data: { labels: Object.keys(d.os), datasets: [{ label: 'Users', data: Object.values(d.os), backgroundColor: '#f6c23e' }] },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    });
  }

  function loadPages() {
    apiGet('pages', 'limit=20').then(r => {
      if (!r.success) return;
      const tbody = document.getElementById('pagesTable');
      if (!r.data.length) { tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">No data available</td></tr>'; return; }
      const total = r.data.reduce((s, p) => s + p.views, 0);
      tbody.innerHTML = r.data.map((p, i) => {
        const pct = total > 0 ? ((p.views / total) * 100).toFixed(1) : 0;
        return '<tr><td>' + (i + 1) + '</td><td><code class="small">' + p.page + '</code></td><td class="text-end fw-bold">' + fmtNum(p.views) + '</td><td class="text-end">' +
          '<div class="d-flex align-items-center justify-content-end gap-2"><div class="progress" style="width:60px;height:6px;"><div class="progress-bar" style="width:' + pct + '%"></div></div><span>' + pct + '%</span></div></td></tr>';
      }).join('');
    });
  }

  function loadEvents() {
    apiGet('recent_events', 'limit=20').then(r => {
      if (!r.success) return;
      const list = document.getElementById('eventsList');
      if (!r.data.length) { list.innerHTML = '<div class="list-group-item text-center py-3 text-muted">No events recorded yet</div>'; return; }
      const icons = { login: 'fa-sign-in-alt text-primary', registration: 'fa-user-plus text-success', enrollment: 'fa-graduation-cap text-info', course_start: 'fa-play text-primary', course_complete: 'fa-check-circle text-success', exam_pass: 'fa-trophy text-warning', exam_fail: 'fa-times-circle text-danger', payment: 'fa-rupee-sign text-success', certificate_download: 'fa-award text-purple' };
      list.innerHTML = r.data.map(e => {
        const icon = icons[e.event_type] || 'fa-circle text-muted';
        const time = e.created_at ? new Date(e.created_at).toLocaleString() : '';
        return '<div class="list-group-item d-flex align-items-center gap-2 py-2"><i class="fas ' + icon + '"></i><div class="flex-grow-1"><span class="fw-semibold small">' + (e.event_type || '').replace(/_/g, ' ') + '</span><br><small class="text-muted">' + time + '</small></div></div>';
      }).join('');
    });
  }

  function loadFunnel() {
    apiGet('funnel').then(r => {
      if (!r.success) return;
      const container = document.getElementById('funnelContainer');
      const maxCount = Math.max(...r.data.map(d => d.count), 1);
      container.innerHTML = r.data.map((s, i) => {
        const width = Math.max((s.count / maxCount) * 100, 10);
        const color = colors[i % colors.length];
        return '<div class="mb-3"><div class="d-flex justify-content-between mb-1"><span class="fw-semibold small">' + s.stage + '</span><span class="small">' + s.count + ' (' + s.percent + '%)</span></div>' +
          '<div class="progress" style="height:24px;"><div class="progress-bar" style="width:' + width + '%;background:' + color + '" role="progressbar">' + s.count + '</div></div></div>';
      }).join('');
    });
  }

  function loadRevenue() {
    apiGet('revenue').then(r => {
      if (!r.success) return;
      destroyChart('revenue');
      const ctx = document.getElementById('revenueChart').getContext('2d');
      if (!r.data.length) {
        ctx.canvas.parentElement.innerHTML = '<div class="text-center text-muted py-5">No revenue data for this period</div>';
        return;
      }
      charts.revenue = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: r.data.map(d => d.period),
          datasets: [{ label: 'Revenue', data: r.data.map(d => d.revenue), backgroundColor: '#1cc88a' }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
      });
    });
  }

  window.loadAll = function() {
    loadOverview();
    loadTrafficChart();
    loadSources();
    loadDevices();
    loadPages();
    loadEvents();
    loadFunnel();
    loadRevenue();
  };

  window.exportReport = function(type) {
    const range = getDateRange();
    window.open('/api/analytics?action=export&report=' + type + '&from=' + range.from + '&to=' + range.to, '_blank');
  };

  document.getElementById('dateRange').addEventListener('change', function() {
    document.getElementById('customDateWrap').classList.toggle('d-none', this.value !== 'custom');
    if (this.value !== 'custom') loadAll();
  });

  loadAll();
  setInterval(() => {
    apiGet('active_users').then(r => {
      if (r.success) document.getElementById('statActive').textContent = r.data.count;
    });
  }, 30000);
})();
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
