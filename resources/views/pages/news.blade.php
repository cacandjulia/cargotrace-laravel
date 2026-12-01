@extends('layouts.app')
@section('title', 'Berita')
@section('heading', 'Berita Logistik Dunia')

@section('content')
<form method="GET" action="{{ route('news') }}" class="card card-pad grid sm:grid-cols-4 gap-3 items-end">
  <div class="sm:col-span-2"><label class="lbl" for="q">Cari berita</label>
    <input id="q" name="q" value="{{ $q }}" class="inp" placeholder="Contoh: Red Sea shipping, Port of Rotterdam, air cargo rates"></div>
  <div><label class="lbl" for="region">Edisi negara</label>
    <select id="region" name="region" class="inp">@foreach ($regions as $k => $r)<option value="{{ $k }}" @selected($region === $k)>{{ $r[0] }}</option>@endforeach</select></div>
  <div class="flex gap-2"><button class="btn">@include('partials.icon', ['n' => 'search', 'class' => 'w-4 h-4']) Cari</button><a href="{{ route('news') }}" class="btn-ghost">Atur ulang</a></div>
</form>

<div class="card card-pad mt-4">
  <p class="text-xs text-soft mb-3">
    @if ($q !== '') Hasil untuk “{{ $q }}” @else Topik: pengiriman, kargo, pelabuhan, dan rantai pasok global @endif
    · edisi {{ $regions[$region][0] }} · sumber Google News. Klik untuk membaca di situs sumber.
  </p>
  <div class="grid md:grid-cols-2 gap-3">
    @forelse ($items as $n)
      <a href="{{ $n['url'] }}" target="_blank" rel="noopener noreferrer" class="block rounded-2xl p-3 hover:border-brand" style="background:#150d2e;border:1px solid #2e1f57">
        <p class="text-sm font-semibold leading-snug">{{ $n['title'] }}</p>
        <p class="text-xs text-soft mt-1">{{ $n['source'] }}@if ($n['when']) · {{ $n['when'] }}@endif</p>
      </a>
    @empty
      <p class="text-sm text-soft md:col-span-2">{{ $q !== '' ? 'Tidak ada berita yang cocok. Coba kata kunci lain atau edisi negara berbeda.' : 'Berita belum tersedia. Layanan berita tidak dapat dijangkau.' }}</p>
    @endforelse
  </div>
</div>
@endsection
