<script>
window.CT = window.CT || {};
CT.baseLayers = function () {
  const mk = (url, attr, opt) => L.tileLayer(url, Object.assign({ attribution: attr, maxZoom: 18 }, opt || {}));
  return {
    'Peta Jalan (OpenStreetMap)': mk('https://tile.openstreetmap.org/{z}/{x}/{y}.png', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
    'Medan: sungai, hutan, gunung (OpenTopoMap)': mk('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', 'Peta &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA), data &copy; OpenStreetMap', { maxZoom: 17, subdomains: 'abc' }),
    'Satelit (Esri)': mk('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'Tiles &copy; Esri — Maxar, Earthstar Geographics'),
    'Mode Gelap (CARTO)': mk('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', '&copy; OpenStreetMap &copy; <a href="https://carto.com/attributions">CARTO</a>', { subdomains: 'abcd' }),
  };
};
CT.seaLayer = function () {
  return L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', { attribution: 'Peta laut &copy; <a href="https://www.openseamap.org">OpenSeaMap</a> contributors', maxZoom: 18 });
};
// Radar hujan real-time (RainViewer). Gagal = diabaikan tanpa mengganggu peta.
CT.radarLayer = async function () {
  try {
    const r = await fetch('https://api.rainviewer.com/public/weather-maps.json');
    const j = await r.json();
    const last = j.radar.past[j.radar.past.length - 1];
    return L.tileLayer(j.host + last.path + '/256/{z}/{x}/{y}/2/1_1.png', { opacity: 0.6, attribution: 'Radar &copy; <a href="https://www.rainviewer.com">RainViewer</a>' });
  } catch (e) { return null; }
};
CT.dot = function (color, size) {
  size = size || 14;
  return L.divIcon({ className: '', iconSize: [size, size], iconAnchor: [size / 2, size / 2], popupAnchor: [0, -size / 2],
    html: '<div style="width:' + size + 'px;height:' + size + 'px;border-radius:50%;background:' + color + ';border:2px solid #fff;box-shadow:0 0 0 4px ' + color + '55"></div>' });
};
// ---- Moda: laut = kapal, udara = pesawat ----
CT.modeColor = { sea: '#a78bfa', air: '#38bdf8' };
CT.modeLabel = { sea: 'Laut', air: 'Udara' };
CT.svg = {
  // kapal (badan, kabin, cerobong) dan pesawat (hidung menghadap atas = 0°)
  sea: '<path d="M2 15h20l-3 6H5z"/><path d="M6 9h12v5H6z"/><path d="M10 3h4v5h-4z"/>',
  air: '<path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/>'
};
CT.modeSvg = function (mode, size, rot) {
  return '<svg viewBox="0 0 24 24" width="' + size + '" height="' + size + '" fill="#fff" style="transform:rotate(' + (rot || 0) + 'deg);display:block">' + (CT.svg[mode] || CT.svg.sea) + '</svg>';
};
// Arah (derajat, 0 = utara) dari titik A ke B.
CT.bearing = function (la1, ln1, la2, ln2) {
  const r = Math.PI / 180, y = Math.sin((ln2 - ln1) * r) * Math.cos(la2 * r);
  const x = Math.cos(la1 * r) * Math.sin(la2 * r) - Math.sin(la1 * r) * Math.cos(la2 * r) * Math.cos((ln2 - ln1) * r);
  return (Math.atan2(y, x) / r + 360) % 360;
};
// Penanda kendaraan: lingkaran berwarna dengan ikon kapal / pesawat di dalamnya.
CT.vehicle = function (mode, color, size, bearing) {
  size = size || 32;
  const inner = Math.round(size * 0.58);
  const rot = mode === 'air' ? (bearing || 0) : 0;
  return L.divIcon({ className: '', iconSize: [size, size], iconAnchor: [size / 2, size / 2], popupAnchor: [0, -size / 2],
    html: '<div style="width:' + size + 'px;height:' + size + 'px;border-radius:50%;background:' + color + ';border:2px solid #fff;box-shadow:0 2px 8px #0008;display:grid;place-items:center">' + CT.modeSvg(mode, inner, rot) + '</div>' });
};
// Busur great-circle untuk rute udara (lintasan pesawat melengkung di peta datar).
CT.arc = function (a, b, n) {
  n = n || 48;
  const r = Math.PI / 180, d2 = 180 / Math.PI;
  const p1 = a[0] * r, l1 = a[1] * r, p2 = b[0] * r, l2 = b[1] * r;
  const dd = 2 * Math.asin(Math.sqrt(Math.sin((p2 - p1) / 2) ** 2 + Math.cos(p1) * Math.cos(p2) * Math.sin((l2 - l1) / 2) ** 2));
  if (!dd) return [a, b];
  const out = []; let prev = a[1];
  for (let i = 0; i <= n; i++) {
    const f = i / n, A = Math.sin((1 - f) * dd) / Math.sin(dd), B = Math.sin(f * dd) / Math.sin(dd);
    const x = A * Math.cos(p1) * Math.cos(l1) + B * Math.cos(p2) * Math.cos(l2);
    const y = A * Math.cos(p1) * Math.sin(l1) + B * Math.cos(p2) * Math.sin(l2);
    const z = A * Math.sin(p1) + B * Math.sin(p2);
    let lng = Math.atan2(y, x) * d2;
    while (lng - prev > 180) lng -= 360;   // jaga garis tetap menyambung di batas 180°
    while (lng - prev < -180) lng += 360;
    prev = lng; out.push([Math.atan2(z, Math.sqrt(x * x + y * y)) * d2, lng]);
  }
  return out;
};
// Garis dari titik terakhir ke tujuan: laut = lurus putus-putus, udara = busur putus-putus.
CT.remaining = function (mode, from, to) {
  const pts = mode === 'air' ? CT.arc(from, to) : [from, to];
  return L.polyline(pts, { color: CT.modeColor[mode] || '#a78bfa', weight: mode === 'air' ? 2 : 1.6, dashArray: mode === 'air' ? '2 7' : '5 8', opacity: .7 });
};
CT.legend = function () {
  const c = L.control({ position: 'bottomleft' });
  c.onAdd = function () {
    const d = L.DomUtil.create('div', 'leaflet-control-layers');
    d.style.cssText = 'padding:.45rem .7rem;font-size:12px;line-height:1.9';
    ['sea', 'air'].forEach(m => {
      d.insertAdjacentHTML('beforeend', '<div style="display:flex;align-items:center;gap:.5rem"><span style="width:22px;height:22px;border-radius:50%;background:' + CT.modeColor[m] + ';border:2px solid #fff;display:grid;place-items:center">' + CT.modeSvg(m, 12, 0) + '</span>' + (m === 'sea' ? 'Kapal (jalur laut)' : 'Pesawat (jalur udara)') + '</div>');
    });
    return d;
  };
  return c;
};
CT.statusColor = { CREATED: '#94a3b8', BOOKED: '#60a5fa', PICKED_UP: '#22d3ee', IN_TRANSIT: '#a78bfa', DELIVERED: '#34d399' };
CT.esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
</script>
