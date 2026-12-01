@extends('layouts.app')
@section('title', 'Lokasi')
@section('heading', 'Lokasi')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
  <div class="card card-pad lg:col-span-2">
    <h2 class="font-bold mb-4">Daftar Lokasi ({{ $locations->count() }})</h2>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Nama</th><th>Kota</th><th>Negara</th><th>Jenis</th><th>Koordinat</th></tr></thead>
      <tbody>
      @foreach ($locations as $l)
        <tr><td class="font-semibold">{{ $l->name }}</td><td>{{ $l->city }}</td><td>{{ $l->country }} ({{ $l->country_code }})</td>
          <td>{{ ['port' => 'Pelabuhan', 'airport' => 'Bandara', 'warehouse' => 'Gudang'][$l->type] ?? $l->type }}</td>
          <td class="text-xs text-soft">{{ $l->latitude }}, {{ $l->longitude }}</td></tr>
      @endforeach
      </tbody>
    </table></div>
  </div>

  @if (auth()->user()->isAdmin())
  <form method="POST" action="{{ route('locations.store') }}" class="card card-pad space-y-3 self-start">@csrf
    <h2 class="font-bold">Tambah Lokasi</h2>
    <div><label class="lbl" for="name">Nama</label><input id="name" name="name" class="inp" value="{{ old('name') }}" placeholder="Pelabuhan Busan" required></div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="lbl" for="city">Kota</label><input id="city" name="city" class="inp" value="{{ old('city') }}" required></div>
      <div><label class="lbl" for="country_code">Kode negara</label><input id="country_code" name="country_code" maxlength="2" class="inp" value="{{ old('country_code') }}" placeholder="KR" required></div>
    </div>
    <div><label class="lbl" for="country">Negara</label><input id="country" name="country" class="inp" value="{{ old('country') }}" required></div>
    <div><label class="lbl" for="type">Jenis</label><select id="type" name="type" class="inp"><option value="port">Pelabuhan</option><option value="airport">Bandara</option><option value="warehouse">Gudang</option></select></div>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="lbl" for="latitude">Lintang</label><input id="latitude" name="latitude" type="number" step="any" class="inp" value="{{ old('latitude') }}" required></div>
      <div><label class="lbl" for="longitude">Bujur</label><input id="longitude" name="longitude" type="number" step="any" class="inp" value="{{ old('longitude') }}" required></div>
    </div>
    <button class="btn w-full justify-center">Simpan</button>
  </form>
  @endif
</div>
@endsection
