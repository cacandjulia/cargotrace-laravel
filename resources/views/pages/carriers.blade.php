@extends('layouts.app')
@section('title', 'Carrier')
@section('heading', 'Carrier')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
  <div class="card card-pad lg:col-span-2">
    <h2 class="font-bold mb-4">Daftar Carrier</h2>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Nama</th><th>Kode</th><th>Kontak</th><th>Pengiriman</th><th>Status</th></tr></thead>
      <tbody>
      @foreach ($carriers as $c)
        <tr><td class="font-semibold">{{ $c->name }}</td><td>{{ $c->code }}</td><td>{{ $c->contact_email ?? '—' }}</td><td>{{ $c->shipments_count }}</td>
          <td><span class="badge {{ $c->active ? 'b-green' : 'b-gray' }}">{{ $c->active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
      @endforeach
      </tbody>
    </table></div>
  </div>

  @if (auth()->user()->isAdmin())
  <form method="POST" action="{{ route('carriers.store') }}" class="card card-pad space-y-3 self-start">@csrf
    <h2 class="font-bold">Tambah Carrier</h2>
    <div><label class="lbl" for="name">Nama</label><input id="name" name="name" class="inp" value="{{ old('name') }}" required></div>
    <div><label class="lbl" for="code">Kode (huruf/angka)</label><input id="code" name="code" class="inp" maxlength="10" value="{{ old('code') }}" required></div>
    <div><label class="lbl" for="contact_email">Email kontak</label><input id="contact_email" type="email" name="contact_email" class="inp" value="{{ old('contact_email') }}"></div>
    <button class="btn w-full justify-center">Simpan</button>
  </form>
  @endif
</div>
@endsection
