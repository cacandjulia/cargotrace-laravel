<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'CargoTrace') — CargoTrace</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%238b5cf6'/%3E%3Cpath d='M12 38l4 10h32l4-10zM16 38V26l16-7 16 7v12M32 19v-9' stroke='white' stroke-width='4' fill='none' stroke-linejoin='round' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>
tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] },
  colors: { base: '#0d0820', panel: '#130b2b', card: '#1a1038', line: '#2e1f57', soft: '#b4a7dc', ink: '#f3effe', brand: '#8b5cf6', brand2: '#a78bfa', pink: '#e879f9' }
}}};
</script>
<style>
  html,body{background:#0d0820;color:#f3effe}
  body{font-family:'Plus Jakarta Sans',system-ui,sans-serif}
  .card{background:#1a1038;border:1px solid #2e1f57;border-radius:18px}
  .card-pad{padding:1.25rem}
  .badge{display:inline-block;padding:.15rem .6rem;border-radius:999px;font-size:.7rem;font-weight:700;letter-spacing:.02em}
  .b-gray{background:#334155;color:#e2e8f0}.b-blue{background:#1e40af;color:#dbeafe}.b-cyan{background:#0e7490;color:#cffafe}
  .b-violet{background:#6d28d9;color:#ede9fe}.b-green{background:#047857;color:#d1fae5}.b-red{background:#be123c;color:#ffe4e6}
  .b-amber{background:#b45309;color:#fef3c7}
  .btn{display:inline-flex;align-items:center;gap:.5rem;padding:.55rem 1rem;border-radius:12px;font-weight:600;font-size:.875rem;background:linear-gradient(135deg,#8b5cf6,#c026d3);color:#fff;transition:filter .15s}
  .btn:hover{filter:brightness(1.12)}
  .btn-ghost{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem .9rem;border-radius:12px;font-weight:600;font-size:.85rem;border:1px solid #2e1f57;background:#150d2e;color:#d9d0f5}
  .btn-ghost:hover{border-color:#8b5cf6}
  .inp{width:100%;background:#120a28;border:1px solid #2e1f57;border-radius:12px;padding:.55rem .8rem;color:#f3effe;font-size:.875rem;outline:none}
  .inp:focus{border-color:#a78bfa;box-shadow:0 0 0 3px #8b5cf633}
  select.inp option{background:#1a1038}
  .lbl{display:block;font-size:.75rem;font-weight:600;color:#b4a7dc;margin-bottom:.3rem}
  table.tbl{width:100%;font-size:.85rem;border-collapse:collapse}
  .tbl th{ text-align:left;color:#b4a7dc;font-weight:600;padding:.7rem .8rem;background:#150d2e;white-space:nowrap}
  .tbl td{padding:.7rem .8rem;border-top:1px solid #2e1f57;white-space:nowrap}
  .tbl tr:hover td{background:#1f1342}
  .tbl th:first-child{border-top-left-radius:12px}.tbl th:last-child{border-top-right-radius:12px}
  .nav a,.nav-out{display:flex;align-items:center;gap:.75rem;padding:.7rem 1rem;border-radius:14px;color:#b4a7dc;font-weight:600;font-size:.92rem;transition:background .15s,color .15s}
  .nav a:hover,.nav-out:hover{background:#1d1240;color:#fff}
  .nav a.on{background:linear-gradient(135deg,#6d28d9aa,#a21caf88);color:#fff;box-shadow:inset 0 0 0 1px #8b5cf666}
  .leaflet-container{background:#1a1038;font-family:inherit;border-radius:14px;isolation:isolate}
  .leaflet-container img,.leaflet-container .leaflet-tile{max-width:none!important;max-height:none!important}
  .leaflet-container{position:relative;z-index:0;isolation:isolate;cursor:grab}.leaflet-dragging .leaflet-container{cursor:grabbing}
  .leaflet-popup-content-wrapper,.leaflet-popup-tip{background:#1a1038;color:#f3effe;border:1px solid #2e1f57}
  .leaflet-popup-content a{color:#c4b5fd}
  .leaflet-control-layers{background:#1a1038;color:#f3effe;border:1px solid #2e1f57}
  .live-dot{width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 0 0 #34d39988;animation:pulse 2s infinite}
  @keyframes pulse{70%{box-shadow:0 0 0 8px #34d39900}100%{box-shadow:0 0 0 0 #34d39900}}
  ::-webkit-scrollbar{width:8px;height:8px}::-webkit-scrollbar-thumb{background:#33236b;border-radius:8px}
  :focus-visible{outline:2px solid #a78bfa;outline-offset:2px}
  @media (prefers-reduced-motion:reduce){.live-dot{animation:none}}
</style>
@stack('head')
</head>
<body class="min-h-screen">
@php
  $u = auth()->user();
  $notifs = \App\Support\Notifs::for($u);
  $nav = [
    ['dashboard', 'Dashboard', 'home', true],
    ['shipments.index', 'Pengiriman', 'box', true],
    ['tracking', 'Pelacakan', 'pin', true],
    ['exceptions.index', 'Exception', 'alert', true],
    ['carriers.index', 'Carrier', 'truck', $u->isStaff()],
    ['locations.index', 'Lokasi', 'globe', $u->isStaff()],
    ['ongkir', 'Ongkir & Kurs', 'coins', true],
    ['news', 'Berita', 'news', true],
    ['reports', 'Laporan', 'chart', $u->isStaff()],
    ['users.index', 'Pengguna', 'user', $u->isAdmin()],
    ['audit', 'Audit Log', 'clipboard', $u->isAdmin()],
  ];
@endphp

<div id="overlay" class="fixed inset-0 bg-black/60 z-30 hidden lg:hidden" onclick="toggleNav()"></div>
<aside id="side" class="fixed inset-y-0 left-0 z-40 w-64 bg-panel border-r border-line flex flex-col -translate-x-full lg:translate-x-0 transition-transform">
  <div class="flex items-center gap-3 px-5 h-20">
    <div class="w-10 h-10 rounded-xl grid place-items-center text-white" style="background:linear-gradient(135deg,#8b5cf6,#c026d3)">@include('partials.icon', ['n' => 'ship', 'class' => 'w-6 h-6'])</div>
    <span class="text-xl font-extrabold tracking-tight">CargoTrace</span>
  </div>
  <nav class="nav flex-1 px-3 space-y-1 overflow-y-auto">
    @foreach ($nav as [$route, $label, $icon, $show])
      @if ($show)
        <a href="{{ route($route) }}" class="{{ request()->routeIs(explode('.', $route)[0].'*') ? 'on' : '' }}">@include('partials.icon', ['n' => $icon]) {{ $label }}</a>
      @endif
    @endforeach
  </nav>
  <div class="p-3 border-t border-line">
    <form method="POST" action="{{ route('logout') }}" class="nav">@csrf
      <button type="submit" class="nav-out w-full">@include('partials.icon', ['n' => 'logout']) Keluar</button>
    </form>
    <p class="px-4 pt-3 text-[11px] leading-snug text-soft/80">Dibuat oleh<br><span class="text-ink font-semibold">Caca Nurul Dwi Julia</span></p>
  </div>
</aside>

<div class="lg:pl-64">
  <header class="sticky top-0 z-20 h-20 flex items-center gap-3 px-4 lg:px-8 border-b border-line" style="background:rgba(13,8,32,.85);backdrop-filter:blur(10px)">
    <button class="lg:hidden btn-ghost !px-2.5" onclick="toggleNav()" aria-label="Buka menu">@include('partials.icon', ['n' => 'menu'])</button>
    <h1 class="text-xl lg:text-2xl font-extrabold tracking-tight mr-auto">@yield('heading', 'Dashboard')</h1>

    <form action="{{ route('shipments.index') }}" method="GET" class="hidden md:block relative">
      <span class="absolute left-3 top-1/2 -translate-y-1/2 text-soft">@include('partials.icon', ['n' => 'search', 'class' => 'w-4 h-4'])</span>
      <input name="q" class="inp !pl-9 !rounded-full w-64" placeholder="Cari no. pengiriman / pelanggan" value="{{ request('q') }}">
    </form>

    <div class="relative">
      <button id="bellBtn" class="btn-ghost !px-2.5 relative" aria-label="Notifikasi">@include('partials.icon', ['n' => 'bell'])
        @if ($notifs['unread'] > 0) <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-[10px] font-bold grid place-items-center">{{ $notifs['unread'] }}</span> @endif
      </button>
      <div id="bellPanel" class="hidden absolute right-0 mt-2 w-80 card p-2 shadow-2xl">
        <div class="flex items-center justify-between px-3 py-2">
          <p class="text-xs font-bold text-soft">Notifikasi</p>
          @if ($notifs['unread'] > 0)
            <form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="text-xs font-semibold text-brand2 hover:underline">Tandai semua dibaca</button></form>
          @endif
        </div>
        @forelse ($notifs['items'] as $n)
          <a href="{{ route('notifications.open', $n['id']) }}" class="block px-3 py-2 rounded-xl hover:bg-line/50 {{ $n['read'] ? 'opacity-60' : '' }}">
            <p class="text-sm font-semibold {{ $n['tone'] === 'red' ? 'text-rose-300' : 'text-amber-300' }}">{{ $n['title'] }}</p>
            <p class="text-xs text-soft">{{ $n['sub'] }}</p>
          </a>
        @empty
          <p class="px-3 py-4 text-sm text-soft">Tidak ada notifikasi.</p>
        @endforelse
      </div>
    </div>

    <div class="flex items-center gap-3 pl-2">
      <div class="w-10 h-10 rounded-full grid place-items-center font-bold" style="background:linear-gradient(135deg,#8b5cf6,#e879f9)">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</div>
      <div class="hidden sm:block leading-tight"><p class="text-sm font-bold">{{ $u->name }}</p><p class="text-xs text-soft">{{ $u->roleLabel() }}</p></div>
    </div>
  </header>

  <main class="p-4 lg:p-8">
    @if (session('ok')) <div class="mb-5 px-4 py-3 rounded-xl text-sm font-semibold" style="background:#064e3b;color:#a7f3d0;border:1px solid #059669">{{ session('ok') }}</div> @endif
    @if ($errors->any())
      <div class="mb-5 px-4 py-3 rounded-xl text-sm" style="background:#4c0519;color:#fecdd3;border:1px solid #be123c">
        <p class="font-bold mb-1">Ada yang perlu diperbaiki:</p>
        <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
    @endif
    @yield('content')
    <footer class="mt-10 text-center text-xs text-soft/70">CargoTrace · Web Programming 2 · Dibuat oleh Caca Nurul Dwi Julia</footer>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@include('partials.mapbase')
<script>
function toggleNav(){document.getElementById('side').classList.toggle('-translate-x-full');document.getElementById('overlay').classList.toggle('hidden');}
document.getElementById('bellBtn').addEventListener('click',e=>{e.stopPropagation();document.getElementById('bellPanel').classList.toggle('hidden');});
document.addEventListener('click',()=>document.getElementById('bellPanel').classList.add('hidden'));
if (window.Chart) { Chart.defaults.color = '#b4a7dc'; Chart.defaults.borderColor = '#2e1f57'; Chart.defaults.font.family = "'Plus Jakarta Sans',sans-serif"; }
</script>
@stack('scripts')
</body>
</html>
