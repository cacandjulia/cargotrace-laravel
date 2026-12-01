@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
<div class="flex items-center gap-2 mb-5 text-xs text-soft">
  <span class="live-dot"></span><span id="liveState">Memuat data langsung…</span>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
  <div class="card card-pad"><p class="text-xs text-soft">Jumlah Transaksi</p><p id="st-tx" class="text-2xl font-extrabold">–</p><p class="text-[11px] text-soft mt-1">pengiriman tercatat</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Total Nilai Transaksi</p><p id="st-cost" class="text-2xl font-extrabold">–</p><p class="text-[11px] text-soft mt-1">tidak termasuk yang dibatalkan</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Rata-rata Biaya / Pengiriman</p><p id="st-avg" class="text-2xl font-extrabold">–</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Laut / Udara</p><p class="text-2xl font-extrabold"><span id="st-sea">–</span> <span class="text-soft text-lg">/</span> <span id="st-air">–</span></p><p class="text-[11px] text-soft mt-1">kapal / pesawat</p></div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
  @foreach ([['total','Total Pengiriman','box','#8b5cf6'],['in_transit','Dalam Perjalanan','truck','#38bdf8'],['delivered','Terkirim','check','#34d399'],['delayed','Terlambat','clock','#fb923c'],['open_exceptions','Exception Terbuka','alert','#fb7185']] as [$k,$l,$i,$c])
  <div class="card card-pad flex items-center gap-4">
    <div class="w-12 h-12 rounded-full grid place-items-center shrink-0" style="background:{{ $c }}26;color:{{ $c }}">@include('partials.icon', ['n' => $i, 'class' => 'w-6 h-6'])</div>
    <div><p class="text-xs text-soft">{{ $l }}</p><p id="st-{{ $k }}" class="text-2xl font-extrabold">–</p></div>
  </div>
  @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-4 mt-4">
  <div class="card card-pad">
    <h2 class="font-bold">Pengiriman Berdasarkan Status</h2>
    <p class="text-xs text-soft mb-3">Ringkasan jumlah pengiriman per status</p>
    <div class="h-56"><canvas id="chStatus"></canvas></div>
  </div>
  <div class="card card-pad">
    <h2 class="font-bold">Tingkat Keterlambatan per Carrier</h2>
    <p class="text-xs text-soft mb-3">Persentase pengiriman terlambat</p>
    <div class="flex items-center gap-4">
      <div class="relative w-40 h-40 shrink-0">
        <canvas id="chCarrier"></canvas>
        <div class="absolute inset-0 grid place-items-center text-center pointer-events-none">
          <div><p id="avgRate" class="text-xl font-extrabold">–</p><p class="text-[10px] text-soft leading-tight">Rata-rata<br>keterlambatan</p></div>
        </div>
      </div>
      <ul id="carrierLegend" class="text-sm space-y-2 flex-1"></ul>
    </div>
  </div>
  <div class="card card-pad">
    <div class="flex items-start justify-between">
      <div><h2 class="font-bold">Peta Pengiriman</h2><p class="text-xs text-soft mb-3">Kapal (laut) dan pesawat (udara) yang sedang bergerak</p></div>
      <a href="{{ route('tracking') }}" class="text-xs font-semibold text-brand2 hover:underline">Peta penuh</a>
    </div>
    <div id="miniMap" class="h-56"></div>
  </div>
</div>

<div class="grid lg:grid-cols-2 gap-4 mt-4">
  <div class="card card-pad">
    <h2 class="font-bold">Cuaca di Posisi Kargo</h2>
    <p class="text-xs text-soft mb-3">Data langsung dari Open-Meteo</p>
    <div id="wxList" class="grid sm:grid-cols-2 gap-3"><p class="text-sm text-soft">Memuat cuaca…</p></div>
  </div>
  <div class="card card-pad">
    <div class="flex items-start justify-between">
      <div><h2 class="font-bold">Kurs Mata Uang</h2><p id="fxMeta" class="text-xs text-soft mb-3">Nilai tukar terhadap Rupiah (IDR)</p></div>
      <a href="{{ route('ongkir') }}" class="text-xs font-semibold text-brand2 hover:underline">Ongkir & konverter</a>
    </div>
    <div id="fxList" class="grid sm:grid-cols-2 gap-x-6 gap-y-2"><p class="text-sm text-soft">Memuat kurs…</p></div>
  </div>
</div>

<div class="card card-pad mt-4">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div><h2 class="font-bold">Berita Logistik & Pelayaran Dunia</h2>
    <p class="text-xs text-soft mb-3">Cakupan internasional dari Google News (7 hari terakhir). Klik untuk membaca di situs sumber.</p></div>
    <form action="{{ route('news') }}" method="GET" class="flex gap-2"><input name="q" class="inp !w-48" placeholder="Cari berita…"><button class="btn-ghost">Cari</button></form>
  </div>
  <div id="newsList" class="grid md:grid-cols-2 gap-3"><p class="text-sm text-soft">Memuat berita…</p></div>
</div>

<div class="card card-pad mt-4">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div><h2 class="font-bold text-lg">Pengiriman Terbaru</h2><p class="text-xs text-soft">Ikhtisar pengiriman terkini</p></div>
    <div class="flex gap-2">
      <a href="{{ route('shipments.index') }}" class="btn-ghost">@include('partials.icon', ['n' => 'filter', 'class' => 'w-4 h-4']) Filter</a>
      <a href="{{ route('shipments.export') }}" class="btn-ghost">@include('partials.icon', ['n' => 'download', 'class' => 'w-4 h-4']) Ekspor CSV</a>
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="tbl">
      <thead><tr><th>No. Pengiriman</th><th>Pelanggan</th><th>Carrier</th><th>Asal</th><th>Tujuan</th><th>Biaya</th><th>ETA</th><th>Status</th></tr></thead>
      <tbody id="recent"><tr><td colspan="8" class="text-soft">Memuat…</td></tr></tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
const DATA_URL = @json(route('dashboard.data'));
const SHOW = @json(url('/shipments')).replace(/\/$/, '') + '/';
const STAT = { CREATED:['Dibuat','b-gray'], BOOKED:['Dipesan','b-blue'], PICKED_UP:['Diambil','b-cyan'], IN_TRANSIT:['Dalam Perjalanan','b-violet'], DELIVERED:['Terkirim','b-green'], CANCELLED:['Dibatalkan','b-gray'] };
const fmt = n => new Intl.NumberFormat('id-ID').format(n);
const COLORS = ['#38bdf8', '#a78bfa', '#e879f9', '#fb923c', '#34d399', '#f472b6'];
let chStatus, chCarrier, map, markerLayer, mapFitted = false;

function initCharts() {
  chStatus = new Chart(document.getElementById('chStatus'), {
    type: 'bar',
    data: { labels: [], datasets: [{ data: [], borderRadius: 8, backgroundColor: ['#38bdf8', '#34d399', '#fb923c', '#fb7185'] }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
  });
  chCarrier = new Chart(document.getElementById('chCarrier'), {
    type: 'doughnut',
    data: { labels: [], datasets: [{ data: [], backgroundColor: COLORS, borderWidth: 0 }] },
    options: { cutout: '68%', plugins: { legend: { display: false } } }
  });
  map = L.map('miniMap', { zoomControl: false, attributionControl: true, worldCopyJump: true }).setView([5, 105], 2);
  CT.baseLayers()['Peta Jalan (OpenStreetMap)'].addTo(map);
  markerLayer = L.layerGroup().addTo(map);
  CT.legend().addTo(map);
}

function render(d) {
  const s = d.stats;
  const rp = n => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
  document.getElementById('st-tx').textContent = fmt(s.total);
  document.getElementById('st-cost').textContent = rp(s.total_cost);
  document.getElementById('st-avg').textContent = rp(s.avg_cost);
  document.getElementById('st-sea').textContent = fmt(s.sea_count);
  document.getElementById('st-air').textContent = fmt(s.air_count);
  ['total', 'in_transit', 'delivered', 'delayed', 'open_exceptions'].forEach(k => document.getElementById('st-' + k).textContent = fmt(s[k]));

  chStatus.data.labels = d.status_chart.labels;
  chStatus.data.datasets[0].data = d.status_chart.values;
  chStatus.update();

  const late = s.carriers.map(c => c.late);
  const any = late.some(v => v > 0);
  chCarrier.data.labels = s.carriers.map(c => c.name);
  chCarrier.data.datasets[0].data = any ? late : late.map(() => 1);
  chCarrier.update();
  document.getElementById('avgRate').textContent = s.delay_rate.toString().replace('.', ',') + '%';
  document.getElementById('carrierLegend').innerHTML = s.carriers.map((c, i) =>
    `<li class="flex items-center gap-2"><span class="w-3 h-3 rounded-sm" style="background:${COLORS[i % COLORS.length]}"></span><span class="flex-1 truncate">${CT.esc(c.name)}</span><span class="text-soft">${String(c.rate).replace('.', ',')}%</span></li>`).join('') || '<li class="text-soft">Belum ada data</li>';

  document.getElementById('recent').innerHTML = d.recent.map(r => {
    const st = STAT[r.status] || [r.status, 'b-gray'];
    return `<tr><td><a class="text-brand2 font-semibold hover:underline" href="${SHOW}${r.id}">${CT.esc(r.number)}</a></td><td>${CT.esc(r.customer)}</td><td>${CT.esc(r.carrier)}</td><td>${CT.esc(r.origin)}</td><td>${CT.esc(r.destination)}</td><td>${CT.esc(r.cost)}</td><td>${CT.esc(r.eta)}</td><td><span class="badge ${st[1]}">${st[0]}</span>${r.delayed ? ' <span class="badge b-red">Terlambat</span>' : ''}</td></tr>`;
  }).join('') || '<tr><td colspan="8" class="text-soft">Belum ada pengiriman.</td></tr>';

  markerLayer.clearLayers();
  const pts = [];
  d.markers.forEach(m => {
    const brg = CT.bearing(m.lat, m.lng, m.dlat, m.dlng);
    L.marker([m.lat, m.lng], { icon: CT.vehicle(m.mode, m.delayed ? '#fb923c' : (CT.modeColor[m.mode] || '#a78bfa'), 24, brg) })
      .bindPopup(`<b>${CT.esc(m.number)}</b><br>${m.mode === 'air' ? 'Pesawat (udara)' : 'Kapal (laut)'}<br><a href="${SHOW}${m.id}">Lihat detail</a>`).addTo(markerLayer);
    pts.push([m.lat, m.lng]);
  });
  if (pts.length && !mapFitted) { map.fitBounds(pts, { padding: [20, 20], maxZoom: 4 }); mapFitted = true; }

  document.getElementById('wxList').innerHTML = d.weather.length ? d.weather.map(w =>
    `<div class="rounded-2xl p-3 flex items-center gap-3" style="background:#150d2e;border:1px solid #2e1f57"><div class="text-3xl">${w.icon}</div><div class="min-w-0"><p class="text-xs text-soft truncate">${CT.esc(w.number)}</p><p class="font-bold">${w.temp ?? '–'}°C · ${CT.esc(w.label)}</p><p class="text-xs text-soft">Angin ${w.wind ?? '–'} km/j · Lembap ${w.humidity ?? '–'}%</p></div></div>`).join('')
    : '<p class="text-sm text-soft">Cuaca belum tersedia (tidak ada kargo berlayar atau layanan cuaca tidak dapat dijangkau).</p>';

  const fx = d.kurs;
  document.getElementById('fxList').innerHTML = fx.ok && fx.items.length ? fx.items.map(k =>
    `<div class="flex items-center gap-3 py-1.5 border-b border-line/60"><img src="https://flagcdn.com/w40/${k.cc}.png" alt="" class="w-6 h-4 rounded-sm object-cover"><span class="font-semibold w-10">${k.code}</span><span class="flex-1 text-xs text-soft truncate">${CT.esc(k.name)}</span><span class="font-bold">Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: k.idr < 100 ? 2 : 0 }).format(k.idr)}</span></div>`).join('')
    : '<p class="text-sm text-soft">Kurs belum tersedia. Layanan nilai tukar tidak dapat dijangkau.</p>';
  document.getElementById('fxMeta').textContent = fx.ok ? ('Terhadap Rupiah (IDR)' + (fx.stale ? ' · data tersimpan (layanan sedang gangguan)' : '')) : 'Nilai tukar terhadap Rupiah (IDR)';

  document.getElementById('newsList').innerHTML = (d.news && d.news.length) ? d.news.map(n =>
    `<a href="${CT.esc(n.url)}" target="_blank" rel="noopener noreferrer" class="block rounded-2xl p-3 hover:border-brand" style="background:#150d2e;border:1px solid #2e1f57"><p class="text-sm font-semibold leading-snug">${CT.esc(n.title)}</p><p class="text-xs text-soft mt-1">${CT.esc(n.source)}${n.when ? ' · ' + CT.esc(n.when) : ''}</p></a>`).join('')
    : '<p class="text-sm text-soft">Berita belum tersedia. Layanan berita tidak dapat dijangkau.</p>';

  document.getElementById('liveState').textContent = 'Data langsung · diperbarui ' + d.updated_at + ' WIB (otomatis tiap 30 detik)';
}

async function load() {
  try {
    const r = await fetch(DATA_URL, { headers: { Accept: 'application/json' } });
    if (!r.ok) throw new Error(r.status);
    render(await r.json());
  } catch (e) {
    document.getElementById('liveState').textContent = 'Gagal memuat data. Mencoba lagi dalam 30 detik…';
  }
}
initCharts(); load(); setInterval(load, 30000);
</script>
@endpush
