@extends('layouts.app')
@section('title', 'Pelacakan')
@section('heading', 'Pelacakan Dunia')

@section('content')
<div class="flex flex-wrap items-center gap-4 mb-4 text-xs text-soft">
  <span class="flex items-center gap-2"><span class="live-dot"></span><span id="liveState">Memuat…</span></span>
  <label class="flex items-center gap-2 ml-auto text-sm"><input id="semua" type="checkbox" class="accent-violet-500 w-4 h-4"> Tampilkan yang sudah terkirim</label>
</div>

<div class="grid xl:grid-cols-4 gap-4">
  <div class="card p-2 xl:col-span-3"><div id="map" style="height:70vh;min-height:460px"></div></div>
  <div class="card card-pad flex flex-col" style="max-height:calc(70vh + 1rem)">
    <h2 class="font-bold mb-1">Kargo</h2>
    <p class="text-xs text-soft mb-3">Klik untuk memusatkan peta.</p>
    <input id="cari" class="inp mb-3" placeholder="Cari no. pengiriman…">
    <ul id="list" class="space-y-2 overflow-y-auto pr-1 flex-1"></ul>
  </div>
</div>
<p class="text-xs text-soft mt-3">Ikon kapal = pengiriman laut, ikon pesawat = pengiriman udara (menghadap ke arah tujuan). Lapisan peta (kanan atas): jalan, medan, satelit, mode gelap, jalur pelayaran OpenSeaMap dan radar hujan. Posisi berasal dari event tracking terbaru.</p>
@endsection

@push('scripts')
<script>
const DATA_URL = @json(route('tracking.data'));
const SHOW = @json(url('/shipments')).replace(/\/$/, '') + '/';
const map = L.map('map', { worldCopyJump: true, minZoom: 2 }).setView([5, 100], 3);
const bases = CT.baseLayers();
bases['Peta Jalan (OpenStreetMap)'].addTo(map);
const routes = L.layerGroup().addTo(map), ships = L.layerGroup().addTo(map), planes = L.layerGroup().addTo(map);
const overlays = { 'Rute pengiriman': routes, 'Kapal (jalur laut)': ships, 'Pesawat (jalur udara)': planes, 'Jalur pelayaran (OpenSeaMap)': CT.seaLayer() };
CT.legend().addTo(map);
const ctl = L.control.layers(bases, overlays, { collapsed: true }).addTo(map);
CT.radarLayer().then(l => { if (l) ctl.addOverlay(l, 'Radar hujan (real-time)'); });

let rows = [], markers = {}, first = true;

function popup(s) {
  const w = s.weather ? `<br>${s.weather.icon} ${s.weather.temp ?? '–'}°C · ${CT.esc(s.weather.label)} · angin ${s.weather.wind ?? '–'} km/j` : '<br><span style="opacity:.6">Cuaca belum tersedia</span>';
  return `<b>${CT.esc(s.number)}</b><br>${CT.esc(s.status_label)}${s.delayed ? ' · <span style="color:#fb923c">terlambat ' + s.delay_hours + ' jam</span>' : ''}<br>${CT.esc(s.mode_label)} · ${CT.esc(s.carrier)}<br>Biaya: <b>${CT.esc(s.cost)}</b><br>ETA: ${CT.esc(s.eta)}<br>Posisi: ${CT.esc(s.current.desc || '-')}${s.current.time ? '<br>' + CT.esc(s.current.time) : ''}${w}<br><a href="${SHOW}${s.id}">Lihat detail</a>`;
}

function draw(data) {
  routes.clearLayers(); ships.clearLayers(); planes.clearLayers(); markers = {};
  const all = [];
  data.forEach(s => {
    const mc = CT.modeColor[s.mode] || '#a78bfa';
    const path = s.path.length ? s.path : [[s.origin.lat, s.origin.lng]];
    if (path.length > 1) L.polyline(path, { color: mc, weight: 2.5, opacity: .85 }).addTo(routes);
    if (s.status !== 'DELIVERED') CT.remaining(s.mode, path[path.length - 1], [s.dest.lat, s.dest.lng]).addTo(routes);
    L.circleMarker([s.dest.lat, s.dest.lng], { radius: 4, color: '#fb7185', fillColor: '#fb7185', fillOpacity: 1 }).bindPopup('Tujuan: ' + CT.esc(s.dest.name)).addTo(routes);
    const color = s.delayed ? '#fb923c' : (s.mode === 'air' ? CT.modeColor.air : CT.modeColor.sea);
    // Pesawat menghadap ke arah tujuan; kapal tetap tegak.
    const brg = CT.bearing(s.current.lat, s.current.lng, s.dest.lat, s.dest.lng);
    const m = L.marker([s.current.lat, s.current.lng], { icon: CT.vehicle(s.mode, color, 32, brg), zIndexOffset: 500 }).bindPopup(popup(s)).addTo(s.mode === 'air' ? planes : ships);
    markers[s.id] = m; all.push([s.current.lat, s.current.lng]);
  });
  if (first && all.length) { map.fitBounds(all, { padding: [40, 40], maxZoom: 4 }); first = false; }
}

function renderList() {
  const q = document.getElementById('cari').value.toLowerCase();
  document.getElementById('list').innerHTML = rows.filter(s => s.number.toLowerCase().includes(q)).map(s =>
    `<li><button data-id="${s.id}" class="w-full text-left rounded-xl p-3" style="background:#150d2e;border:1px solid #2e1f57"><p class="text-sm font-bold">${CT.esc(s.number)}</p><p class="text-xs text-soft">${CT.esc(s.origin.name)} → ${CT.esc(s.dest.name)}</p><p class="text-xs mt-1"><span class="inline-flex align-middle mr-1" style="width:18px;height:18px;border-radius:50%;background:${CT.modeColor[s.mode]};align-items:center;justify-content:center">${CT.modeSvg(s.mode, 11, 0)}</span>${CT.esc(s.cost)} · <span class="badge b-violet">${CT.esc(s.status_label)}</span>${s.delayed ? ' <span class="badge b-red">Terlambat</span>' : ''}${s.weather ? ' <span>' + s.weather.icon + ' ' + (s.weather.temp ?? '–') + '°C</span>' : ''}</p></button></li>`).join('')
    || '<li class="text-sm text-soft">Tidak ada kargo.</li>';
}

document.getElementById('list').addEventListener('click', e => {
  const b = e.target.closest('button[data-id]'); if (!b) return;
  const s = rows.find(x => x.id == b.dataset.id), m = markers[b.dataset.id];
  if (s && m) { map.setView([s.current.lat, s.current.lng], 5); m.openPopup(); }
});
document.getElementById('cari').addEventListener('input', renderList);
document.getElementById('semua').addEventListener('change', () => { first = true; load(); });

async function load() {
  try {
    const r = await fetch(DATA_URL + (document.getElementById('semua').checked ? '?semua=1' : ''), { headers: { Accept: 'application/json' } });
    if (!r.ok) throw new Error(r.status);
    const d = await r.json(); rows = d.shipments; draw(rows); renderList();
    document.getElementById('liveState').textContent = `${rows.length} kargo · diperbarui ${d.updated_at} WIB (otomatis tiap 60 detik)`;
  } catch (e) { document.getElementById('liveState').textContent = 'Gagal memuat data. Mencoba lagi…'; }
}
load(); setInterval(load, 60000);
</script>
@endpush
