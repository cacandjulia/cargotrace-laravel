@extends('layouts.app')
@section('title', 'Pengiriman Baru')
@section('heading', 'Pengiriman Baru')

@section('content')
<form method="POST" action="{{ route('shipments.store') }}" class="card card-pad max-w-3xl grid sm:grid-cols-2 gap-4">
  @csrf
  <div><label class="lbl" for="customer_id">Pelanggan</label>
    <select id="customer_id" name="customer_id" class="inp" required><option value="">Pilih pelanggan</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div><label class="lbl" for="carrier_id">Carrier</label>
    <select id="carrier_id" name="carrier_id" class="inp" required><option value="">Pilih carrier</option>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div class="sm:col-span-2"><label class="lbl" for="transport_mode">Moda pengiriman</label>
    <select id="transport_mode" name="transport_mode" class="inp" required>
      <option value="sea" @selected(old('transport_mode', 'sea') === 'sea')>Laut (kapal) — asal/tujuan pelabuhan</option>
      <option value="air" @selected(old('transport_mode') === 'air')>Udara (pesawat) — asal/tujuan bandara</option>
    </select>
    @error('transport_mode')<p class="text-xs text-rose-300 mt-1">{{ $message }}</p>@enderror</div>
  <div><label class="lbl" for="origin_id">Asal</label>
    <select id="origin_id" name="origin_id" class="inp" required><option value="">Pilih lokasi asal</option>@foreach ($locations as $l)<option value="{{ $l->id }}" data-type="{{ $l->type }}" @selected(old('origin_id') == $l->id)>{{ $l->name }} — {{ $l->country }}</option>@endforeach</select></div>
  <div><label class="lbl" for="destination_id">Tujuan</label>
    <select id="destination_id" name="destination_id" class="inp" required><option value="">Pilih lokasi tujuan</option>@foreach ($locations as $l)<option value="{{ $l->id }}" data-type="{{ $l->type }}" @selected(old('destination_id') == $l->id)>{{ $l->name }} — {{ $l->country }}</option>@endforeach</select></div>
  <div class="sm:col-span-2"><label class="lbl" for="cargo_type">Jenis kargo</label><input id="cargo_type" name="cargo_type" value="{{ old('cargo_type') }}" class="inp" placeholder="Contoh: Elektronik" required></div>
  <div><label class="lbl" for="weight_kg">Berat (kg)</label><input id="weight_kg" type="number" step="0.01" min="0.01" name="weight_kg" value="{{ old('weight_kg') }}" class="inp" required></div>
  <div><label class="lbl" for="volume_cbm">Volume (m³)</label><input id="volume_cbm" type="number" step="0.01" min="0" name="volume_cbm" value="{{ old('volume_cbm') }}" class="inp"></div>
  <div><label class="lbl" for="expected_departure">Rencana berangkat (WIB)</label><input id="expected_departure" type="datetime-local" name="expected_departure" value="{{ old('expected_departure') }}" class="inp" required></div>
  <div><label class="lbl" for="expected_arrival">Rencana tiba (WIB)</label><input id="expected_arrival" type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival') }}" class="inp" required></div>
  <div class="sm:col-span-2"><label class="lbl" for="freight_cost_idr">Biaya pengiriman (Rp) — opsional</label>
    <input id="freight_cost_idr" type="number" step="1" min="0" name="freight_cost_idr" value="{{ old('freight_cost_idr') }}" class="inp" placeholder="Kosongkan untuk estimasi otomatis (jarak + berat + moda)">
    <p class="text-[11px] text-soft mt-1">Bila dikosongkan, biaya dihitung otomatis dengan tarif simulasi dan kurs terkini.</p></div>
  <div class="sm:col-span-2"><label class="lbl" for="item">Barang (opsional)</label>
    <input id="item" name="items[0][description]" value="{{ old('items.0.description') }}" class="inp" placeholder="Deskripsi barang"></div>
  <div><label class="lbl" for="qty">Jumlah</label><input id="qty" type="number" min="1" name="items[0][quantity]" value="{{ old('items.0.quantity', 1) }}" class="inp"></div>
  <div class="sm:col-span-2 flex gap-2 pt-2">
    <button class="btn">Simpan Pengiriman</button>
    <a href="{{ route('shipments.index') }}" class="btn-ghost">Batal</a>
  </div>
</form>
@endsection

@push('scripts')
<script>
// Daftar asal/tujuan mengikuti moda: laut = pelabuhan, udara = bandara (gudang boleh keduanya).
(function () {
  const mode = document.getElementById('transport_mode');
  const sels = ['origin_id', 'destination_id'].map(id => document.getElementById(id));
  function apply() {
    const bad = mode.value === 'air' ? 'port' : 'airport';
    sels.forEach(sel => {
      Array.from(sel.options).forEach(o => { if (o.value) { const hide = o.dataset.type === bad; o.hidden = hide; o.disabled = hide; } });
      const cur = sel.options[sel.selectedIndex];
      if (cur && cur.disabled) sel.value = '';
    });
  }
  mode.addEventListener('change', apply); apply();
})();
</script>
@endpush
