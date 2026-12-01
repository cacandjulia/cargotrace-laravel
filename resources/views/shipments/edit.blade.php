@extends('layouts.app')
@section('title', 'Ubah '.$s->shipment_number)
@section('heading', 'Ubah '.$s->shipment_number)

@section('content')
<form method="POST" action="{{ route('shipments.update', $s) }}" class="card card-pad max-w-3xl grid sm:grid-cols-2 gap-4">
  @csrf @method('PUT')
  <p class="sm:col-span-2 text-sm text-soft">Pelanggan, asal, tujuan, dan status tidak bisa diubah di sini. Status diubah lewat event tracking.</p>
  <div><label class="lbl" for="carrier_id">Carrier</label>
    <select id="carrier_id" name="carrier_id" class="inp" required>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $s->carrier_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div><label class="lbl" for="cargo_type">Jenis kargo</label><input id="cargo_type" name="cargo_type" value="{{ old('cargo_type', $s->cargo_type) }}" class="inp" required></div>
  <div><label class="lbl" for="weight_kg">Berat (kg)</label><input id="weight_kg" type="number" step="0.01" min="0.01" name="weight_kg" value="{{ old('weight_kg', $s->weight_kg) }}" class="inp" required></div>
  <div><label class="lbl" for="volume_cbm">Volume (m³)</label><input id="volume_cbm" type="number" step="0.01" min="0" name="volume_cbm" value="{{ old('volume_cbm', $s->volume_cbm) }}" class="inp"></div>
  <div><label class="lbl" for="expected_departure">Rencana berangkat (WIB)</label><input id="expected_departure" type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $s->expected_departure->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" class="inp" required></div>
  <div><label class="lbl" for="expected_arrival">Rencana tiba (WIB)</label><input id="expected_arrival" type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $s->expected_arrival->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" class="inp" required></div>
  <div class="sm:col-span-2"><label class="lbl" for="freight_cost_idr">Biaya pengiriman (Rp)</label>
    <input id="freight_cost_idr" type="number" step="1" min="0" name="freight_cost_idr" value="{{ old('freight_cost_idr', $s->freight_cost_idr) }}" class="inp" placeholder="Kosongkan untuk dihitung ulang otomatis">
    <p class="text-[11px] text-soft mt-1">Moda: {{ $s->modeLabel() }}. Kosongkan kolom ini agar biaya dihitung ulang dari berat/volume terbaru.</p></div>
  <div class="sm:col-span-2 flex gap-2 pt-2">
    <button class="btn">Simpan Perubahan</button>
    <a href="{{ route('shipments.show', $s) }}" class="btn-ghost">Batal</a>
  </div>
</form>
@endsection
