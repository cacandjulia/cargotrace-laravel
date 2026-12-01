@extends('layouts.app')
@section('title', 'Ongkir & Kurs')
@section('heading', 'Ongkir & Kurs')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
  <form id="frm" class="card card-pad space-y-3 self-start">
    <h2 class="font-bold">Kalkulator Ongkir Antar Negara</h2>
    <div><label class="lbl" for="asal">Negara asal</label>
      <select id="asal" class="inp">@foreach ($countries as $c => $d)<option value="{{ $c }}" @selected($c === 'ID')>{{ $d['name'] }}</option>@endforeach</select></div>
    <div><label class="lbl" for="tujuan">Negara tujuan</label>
      <select id="tujuan" class="inp">@foreach ($countries as $c => $d)<option value="{{ $c }}" @selected($c === 'SG')>{{ $d['name'] }}</option>@endforeach</select></div>
    <div><label class="lbl" for="berat">Berat (kg)</label><input id="berat" type="number" min="0.1" step="0.1" value="10" class="inp" required></div>
    <div><label class="lbl">Dimensi (cm, opsional)</label>
      <div class="grid grid-cols-3 gap-2"><input id="p" type="number" min="1" placeholder="P" class="inp"><input id="l" type="number" min="1" placeholder="L" class="inp"><input id="t" type="number" min="1" placeholder="T" class="inp"></div></div>
    <button class="btn w-full justify-center">Hitung Ongkir</button>
    <p class="text-[11px] text-soft/80">Tarif adalah estimasi simulasi berdasarkan jarak dan berat (bukan tarif resmi kurir). Kurs memakai data real-time.</p>
  </form>

  <div class="lg:col-span-2 space-y-4">
    <div class="card card-pad">
      <h2 class="font-bold mb-3">Hasil Estimasi</h2>
      <div id="hasil" class="text-sm text-soft">Isi formulir lalu tekan “Hitung Ongkir”.</div>
    </div>
    <div class="card card-pad">
      <h2 class="font-bold">Konverter Mata Uang</h2>
      <p id="fxMeta" class="text-xs text-soft mb-3">Memuat kurs…</p>
      <div class="flex flex-wrap gap-2 items-center">
        <input id="amt" type="number" min="0" step="any" value="100" class="inp !w-32">
        <select id="cur" class="inp !w-44"></select>
        <span class="text-soft">=</span>
        <span id="conv" class="text-lg font-extrabold">–</span>
      </div>
      <div id="fxList" class="grid sm:grid-cols-2 gap-x-6 mt-4"></div>
    </div>
  </div>
</div>

<div class="card card-pad mt-4">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
    <div><h2 class="font-bold text-lg">Ongkir ke Semua Negara</h2><p id="tblMeta" class="text-xs text-soft">Urut dari yang terdekat</p></div>
    <input id="cari" class="inp !w-56" placeholder="Cari negara…">
  </div>
  <div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Negara</th><th>Jarak</th><th>Laut</th><th>Udara</th><th>Ekspres</th></tr></thead>
    <tbody id="tbl"><tr><td colspan="5" class="text-soft">Memuat…</td></tr></tbody>
  </table></div>
</div>
@endsection

@push('scripts')
<script>
const U = { kurs: @json(route('live.kurs')), ongkir: @json(route('live.ongkir')), semua: @json(route('live.ongkir.all')) };
const idr = n => n == null ? 'kurs belum tersedia' : 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
const $ = id => document.getElementById(id);
let table = [], fxItems = [];

async function getJson(url) { const r = await fetch(url, { headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(r.status); return r.json(); }

async function loadFx() {
  try {
    const d = await getJson(U.kurs);
    if (!d.ok) throw new Error('kosong');
    fxItems = d.items;
    $('fxMeta').textContent = 'Kurs real-time terhadap Rupiah' + (d.stale ? ' · data tersimpan (layanan sedang gangguan)' : '') + (d.updated ? ' · pembaruan sumber: ' + d.updated : '');
    $('cur').innerHTML = fxItems.map(k => `<option value="${k.code}">${k.code} — ${CT.esc(k.name)}</option>`).join('');
    $('fxList').innerHTML = fxItems.map(k => `<div class="flex items-center gap-3 py-1.5 border-b border-line/60"><img src="https://flagcdn.com/w40/${k.cc}.png" alt="" class="w-6 h-4 rounded-sm object-cover"><span class="font-semibold w-10">${k.code}</span><span class="flex-1 text-xs text-soft truncate">${CT.esc(k.name)}</span><span class="font-bold">${idr(k.idr)}</span></div>`).join('');
    conv();
  } catch (e) { $('fxMeta').textContent = 'Kurs belum tersedia. Layanan nilai tukar tidak dapat dijangkau.'; }
}
function conv() {
  const k = fxItems.find(x => x.code === $('cur').value);
  $('conv').textContent = k ? idr(Math.round(parseFloat($('amt').value || 0) * k.idr)) : '–';
}
$('amt').addEventListener('input', conv); $('cur').addEventListener('change', conv);

$('frm').addEventListener('submit', async e => {
  e.preventDefault();
  const q = new URLSearchParams({ asal: $('asal').value, tujuan: $('tujuan').value, berat: $('berat').value });
  ['p', 'l', 't'].forEach(k => { if ($(k).value) q.set(k, $(k).value); });
  $('hasil').textContent = 'Menghitung…';
  try {
    const d = await getJson(U.ongkir + '?' + q);
    $('hasil').innerHTML = `<p class="text-sm mb-3"><b>${CT.esc(d.from)}</b> → <b>${CT.esc(d.to)}</b> · jarak ± ${new Intl.NumberFormat('id-ID').format(d.km)} km · berat dikenakan ${d.chargeable_kg} kg</p>
      <div class="grid sm:grid-cols-3 gap-3">${d.services.map(s => `<div class="rounded-2xl p-4" style="background:#150d2e;border:1px solid #2e1f57"><p class="text-xs text-soft">${CT.esc(s.label)}</p><p class="text-xl font-extrabold mt-1">${idr(s.idr)}</p><p class="text-xs text-soft mt-1">${s.local != null ? new Intl.NumberFormat('id-ID').format(s.local) + ' ' + s.local_cur + ' · ' : ''}US$ ${s.usd}</p><p class="text-xs mt-2">Estimasi ${s.days} hari</p></div>`).join('')}</div>`;
  } catch (err) { $('hasil').textContent = 'Gagal menghitung. Periksa isian lalu coba lagi.'; }
});

function drawTable() {
  const q = $('cari').value.toLowerCase();
  $('tbl').innerHTML = table.filter(r => r.name.toLowerCase().includes(q)).map(r =>
    `<tr><td><span class="inline-flex items-center gap-2"><img src="https://flagcdn.com/w40/${r.cc}.png" alt="" class="w-6 h-4 rounded-sm object-cover">${CT.esc(r.name)}</span></td><td>${new Intl.NumberFormat('id-ID').format(r.km)} km</td><td>${idr(r.laut)} <span class="text-xs text-soft">· ${r.laut_days} hr</span></td><td>${idr(r.udara)} <span class="text-xs text-soft">· ${r.udara_days} hr</span></td><td>${idr(r.ekspres)} <span class="text-xs text-soft">· ${r.ekspres_days} hr</span></td></tr>`).join('') || '<tr><td colspan="5" class="text-soft">Negara tidak ditemukan.</td></tr>';
}
async function loadTable() {
  try {
    const d = await getJson(U.semua + '?asal=' + $('asal').value + '&berat=' + ($('berat').value || 10));
    table = d.rows; drawTable();
    $('tblMeta').textContent = `Dari ${$('asal').selectedOptions[0].text}, berat ${$('berat').value || 10} kg · urut dari yang terdekat`;
  } catch (e) { $('tbl').innerHTML = '<tr><td colspan="5" class="text-soft">Gagal memuat tabel.</td></tr>'; }
}
$('cari').addEventListener('input', drawTable);
$('asal').addEventListener('change', loadTable); $('berat').addEventListener('change', loadTable);
loadFx(); loadTable(); setInterval(loadFx, 300000);
</script>
@endpush
