@extends('layouts.app')
@section('title', $s->shipment_number)
@section('heading', $s->shipment_number)

@section('content')
@php $staff = auth()->user()->isStaff(); $sev = $s->severity(); @endphp
<div class="flex flex-wrap items-center gap-3 mb-5">
  @include('partials.badge', ['status' => $s->status, 'delayed' => $s->isDelayed()])
  @if ($sev)<span class="text-sm text-amber-300">{{ app(\App\Services\EtaService::class)->explain($s) }}</span>@endif
  <div class="ml-auto flex gap-2">@if ($staff && !in_array($s->status, ['DELIVERED', 'CANCELLED']))<a href="{{ route('shipments.edit', $s) }}" class="btn-ghost">Ubah data</a>@endif<a href="{{ route('shipments.index') }}" class="btn-ghost">Kembali ke daftar</a></div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
  <div class="card card-pad lg:col-span-2">
    <h2 class="font-bold mb-3">Peta Rute</h2>
    <div id="map" class="h-96"></div>
    <p class="text-xs text-soft mt-2">Ganti lapisan peta di pojok kanan atas untuk melihat sungai, hutan, medan, atau satelit.</p>
  </div>

  <div class="space-y-4">
    <div class="card card-pad">
      <h2 class="font-bold mb-3">Informasi</h2>
      <dl class="text-sm space-y-2">
        @foreach ([['Pelanggan', $s->customer->name], ['Carrier', $s->carrier->name], ['Asal', $s->origin->name.', '.$s->origin->country], ['Tujuan', $s->destination->name.', '.$s->destination->country], ['Kargo', $s->cargo_type], ['Moda', $s->modeLabel().($s->isAir() ? ' (pesawat)' : ' (kapal)')], ['Berat / Volume', number_format($s->weight_kg, 0, ',', '.').' kg / '.$s->volume_cbm.' m³'], ['Biaya pengiriman', \App\Support\Fmt::idr($s->freight_cost_idr ?? 0)]] as [$k, $v])
          <div class="flex justify-between gap-3"><dt class="text-soft">{{ $k }}</dt><dd class="font-semibold text-right">{{ $v }}</dd></div>
        @endforeach
        <div class="flex justify-between gap-3"><dt class="text-soft">Berangkat</dt><dd class="font-semibold text-right">@wib($s->expected_departure)</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-soft">Tiba (rencana)</dt><dd class="font-semibold text-right">@wib($s->expected_arrival)</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-soft">ETA terkini</dt><dd class="font-semibold text-right">@wib($s->estimated_arrival)</dd></div>
        @if ($s->delivered_at)<div class="flex justify-between gap-3"><dt class="text-soft">Diterima</dt><dd class="font-semibold text-right">@wib($s->delivered_at)</dd></div>@endif
      </dl>
    </div>
    <div class="card card-pad">
      <h2 class="font-bold mb-3">Cuaca di Posisi Terakhir</h2>
      @if ($weather)
        <div class="flex items-center gap-3"><div class="text-4xl">{{ $weather['icon'] }}</div>
          <div><p class="font-bold text-lg">{{ $weather['temp'] }}°C · {{ $weather['label'] }}</p><p class="text-xs text-soft">Angin {{ $weather['wind'] }} km/j · Lembap {{ $weather['humidity'] }}%</p><p class="text-xs text-soft">{{ $weatherPlace }}</p></div></div>
        <p class="text-[11px] text-soft/70 mt-3">Informasi cuaca bersifat pendukung, bukan bukti prediksi keterlambatan.</p>
      @else
        <p class="text-sm text-soft">Data cuaca belum bisa dimuat. Layanan cuaca mungkin sedang tidak dapat dijangkau.</p>
      @endif
    </div>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-4 mt-4">
  <div class="card card-pad lg:col-span-2">
    <h2 class="font-bold mb-4">Linimasa Perjalanan</h2>
    <ol class="relative border-l border-line ml-2 space-y-5">
      @foreach ($s->events->reverse() as $e)
        <li class="ml-5">
          <span class="absolute -left-[7px] mt-1.5 w-3.5 h-3.5 rounded-full border-2 border-base" style="background:{{ $e->is_exception ? '#fb7185' : ($e->event_type === 'DELIVERED' ? '#34d399' : '#a78bfa') }}"></span>
          <p class="text-sm font-bold {{ $e->is_exception ? 'text-rose-300' : '' }}">{{ $e->label() }}@if($e->location) <span class="text-soft font-medium">· {{ $e->location->name }}</span>@endif</p>
          <p class="text-xs text-soft">@wib($e->occurred_at)@if($e->creator) · oleh {{ $e->creator->name }}@endif</p>
          @if ($e->description)<p class="text-sm mt-1">{{ $e->description }}</p>@endif
        </li>
      @endforeach
    </ol>
  </div>

  <div class="space-y-4">
    @if ($staff)
    <div class="card card-pad">
      <h2 class="font-bold mb-3">Tambah Event Tracking</h2>
      @php $nexts = $s->nextStatuses(); $active = !in_array($s->status, ['DELIVERED', 'CANCELLED']); @endphp
      @if (!$nexts && !$active)
        <p class="text-sm text-soft">Pengiriman sudah berstatus akhir, tidak ada event baru yang bisa ditambahkan.</p>
      @else
      <form method="POST" action="{{ route('shipments.tracking', $s) }}" class="space-y-3">@csrf
        <div><label class="lbl" for="event_type">Jenis event</label>
          <select id="event_type" name="event_type" class="inp">
            @foreach ($nexts as $n)<option value="{{ $n }}">Ubah status → {{ config('cargotrace.statuses')[$n] }}</option>@endforeach
            @if ($active)<option value="LOCATION_UPDATE">Perbarui lokasi saja</option>@endif
          </select></div>
        <div><label class="lbl" for="occurred_at">Waktu kejadian (WIB)</label><input id="occurred_at" type="datetime-local" name="occurred_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="inp" required></div>
        <div><label class="lbl" for="location_id">Lokasi (pelabuhan)</label>
          <select id="location_id" name="location_id" class="inp"><option value="">— koordinat manual —</option>@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="lbl" for="latitude">Lintang</label><input id="latitude" name="latitude" type="number" step="any" class="inp" placeholder="-6.1"></div>
          <div><label class="lbl" for="longitude">Bujur</label><input id="longitude" name="longitude" type="number" step="any" class="inp" placeholder="106.8"></div>
        </div>
        <div><label class="lbl" for="estimated_arrival">ETA baru (opsional, WIB)</label><input id="estimated_arrival" type="datetime-local" name="estimated_arrival" class="inp"></div>
        <div><label class="lbl" for="description">Keterangan</label><textarea id="description" name="description" rows="2" class="inp"></textarea></div>
        <button class="btn w-full justify-center">Simpan Event</button>
      </form>
      @endif
    </div>
    @endif

    <div class="card card-pad">
      <h2 class="font-bold mb-3">Exception</h2>
      @forelse ($s->exceptions as $ex)
        <div class="rounded-xl p-3 mb-2" style="background:#150d2e;border:1px solid #2e1f57">
          <div class="flex items-center justify-between gap-2"><p class="text-sm font-bold">{{ $ex->typeLabel() }}</p>
            <span class="badge {{ $ex->status === 'RESOLVED' ? 'b-green' : ($ex->status === 'OPEN' ? 'b-red' : 'b-amber') }}">{{ $ex->statusLabel() }}</span></div>
          <p class="text-xs text-soft">Tingkat {{ $ex->severityLabel() }} · terdeteksi @wib($ex->detected_at)@if($ex->resolved_at) · selesai @wib($ex->resolved_at)@endif</p>
          @if ($ex->description)<p class="text-sm mt-1">{{ $ex->description }}</p>@endif
          @if ($staff && $ex->status !== 'RESOLVED')
            <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="flex gap-2 mt-2">@csrf @method('PATCH')
              @if ($ex->status === 'OPEN')<button name="status" value="INVESTIGATING" class="btn-ghost !py-1">Selidiki</button>@endif
              <button name="status" value="RESOLVED" class="btn-ghost !py-1">Tandai selesai</button>
            </form>
          @endif
        </div>
      @empty
        <p class="text-sm text-soft">Tidak ada exception untuk pengiriman ini.</p>
      @endforelse

      @if ($staff)
      <form method="POST" action="{{ route('shipments.exceptions', $s) }}" class="space-y-2 mt-4 pt-4 border-t border-line">@csrf
        <p class="text-xs font-bold text-soft">Catat exception baru</p>
        <select name="type" class="inp">@foreach (config('cargotrace.exception_types') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
        <select name="severity" class="inp">@foreach (config('cargotrace.severities') as $k => $v)<option value="{{ $k }}">Tingkat {{ $v }}</option>@endforeach</select>
        <textarea name="description" rows="2" class="inp" placeholder="Keterangan singkat"></textarea>
        <button class="btn w-full justify-center">Catat Exception</button>
      </form>
      @endif
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const M = @json($mapData);
const map = L.map('map', { worldCopyJump: true }).setView([M.origin.lat, M.origin.lng], 3);
const bases = CT.baseLayers();
bases['Peta Jalan (OpenStreetMap)'].addTo(map);
L.control.layers(bases, { 'Jalur pelayaran (OpenSeaMap)': CT.seaLayer() }, { collapsed: true }).addTo(map);
CT.legend().addTo(map);
const MC = CT.modeColor[M.mode] || '#a78bfa';

const pts = M.points.map(p => [p.lat, p.lng]);
const line = pts.length ? pts : [[M.origin.lat, M.origin.lng]];
if (line.length > 1) L.polyline(line, { color: MC, weight: 3 }).addTo(map);
const lastPt = line[line.length - 1];
if (!M.done) CT.remaining(M.mode, lastPt, [M.dest.lat, M.dest.lng]).addTo(map);

L.marker([M.origin.lat, M.origin.lng], { icon: CT.dot('#34d399', 16) }).bindPopup('<b>Asal</b><br>' + CT.esc(M.origin.name)).addTo(map);
L.marker([M.dest.lat, M.dest.lng], { icon: CT.dot('#fb7185', 16) }).bindPopup('<b>Tujuan</b><br>' + CT.esc(M.dest.name)).addTo(map);
M.points.forEach((p, i) => {
  const last = i === M.points.length - 1;
  const icon = (last && !M.done) ? CT.vehicle(M.mode, MC, 34, CT.bearing(p.lat, p.lng, M.dest.lat, M.dest.lng)) : CT.dot(p.ex ? '#fb7185' : (last ? '#e879f9' : '#7c5cd6'), last ? 16 : 9);
  L.marker([p.lat, p.lng], { icon: icon, zIndexOffset: last ? 500 : 0 })
    .bindPopup('<b>' + CT.esc(p.label) + '</b><br>' + CT.esc(p.time)).addTo(map);
});
const all = line.concat([[M.dest.lat, M.dest.lng]]);
map.fitBounds(all, { padding: [30, 30], maxZoom: 5 });
</script>
@endpush
