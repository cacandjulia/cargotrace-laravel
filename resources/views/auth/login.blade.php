<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — CargoTrace</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%238b5cf6'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<style>
  body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#0a0618;color:#f3effe}
  .orb{position:absolute;border-radius:50%;filter:blur(70px);opacity:.55}
  .glass{background:rgba(26,16,56,.72);border:1px solid #3b2a73;backdrop-filter:blur(18px);border-radius:24px;box-shadow:0 30px 80px -20px #6d28d9aa}
  .inp{width:100%;background:#120a28;border:1px solid #33236b;border-radius:14px;padding:.8rem 1rem;color:#fff;outline:none;font-size:.95rem}
  .inp:focus{border-color:#a78bfa;box-shadow:0 0 0 3px #8b5cf633}
  .btn{width:100%;padding:.85rem;border-radius:14px;font-weight:700;color:#fff;background:linear-gradient(135deg,#8b5cf6,#c026d3);transition:filter .15s,transform .15s}
  .btn:hover{filter:brightness(1.12)}.btn:active{transform:scale(.99)}
  .route{stroke-dasharray:6 10;animation:flow 3s linear infinite}
  @keyframes flow{to{stroke-dashoffset:-64}}
  @media (prefers-reduced-motion:reduce){.route{animation:none}}
  :focus-visible{outline:2px solid #a78bfa;outline-offset:2px}
</style>
</head>
<body class="min-h-screen relative">
  <!-- Lingkaran cahaya dipotong di wadah tetap sendiri, supaya halaman tetap bisa digulir -->
  <div class="fixed inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
    <div class="orb" style="width:520px;height:520px;background:#6d28d9;top:-160px;left:-120px"></div>
    <div class="orb" style="width:440px;height:440px;background:#c026d3;bottom:-160px;right:-100px;opacity:.4"></div>
  </div>

  <div class="relative min-h-screen grid lg:grid-cols-2">
    <section class="hidden lg:flex flex-col justify-between p-14">
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-2xl grid place-items-center" style="background:linear-gradient(135deg,#8b5cf6,#c026d3)">
          <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l2 4h14l2-4zM5 17v-6l7-3 7 3v6M12 8V3"/></svg>
        </div>
        <span class="text-2xl font-extrabold tracking-tight">CargoTrace</span>
      </div>

      <div>
        <p class="text-sm font-semibold text-violet-300 mb-4">Web Programming 2 · UAS</p>
        <h1 class="text-5xl font-extrabold leading-[1.1] tracking-tight">Pantau kargo<br>seluruh dunia<br>dalam satu layar.</h1>
        <p class="mt-5 text-violet-200/80 max-w-md">Global Shipment Visibility &amp; Tracking Platform: status, rute, cuaca, kurs, dan ongkir antar negara, diperbarui langsung.</p>

        <svg viewBox="0 0 460 150" class="mt-10 w-full max-w-md" fill="none" aria-hidden="true">
          <path class="route" d="M30 110 C 110 20, 190 150, 260 70 S 400 40, 430 30" stroke="#a78bfa" stroke-width="2.5" stroke-linecap="round"/>
          <circle cx="30" cy="110" r="8" fill="#8b5cf6"/><circle cx="30" cy="110" r="16" fill="#8b5cf6" opacity=".25"/>
          <circle cx="260" cy="70" r="6" fill="#e879f9"/>
          <circle cx="430" cy="30" r="8" fill="#34d399"/><circle cx="430" cy="30" r="16" fill="#34d399" opacity=".25"/>
        </svg>
      </div>

      <p class="text-sm text-violet-200/70">Build it. Test it. Explain it.</p>
    </section>

    <section class="flex items-center justify-center p-6">
      <div class="glass w-full max-w-md p-8 sm:p-10">
        <div class="lg:hidden flex items-center gap-3 mb-6">
          <div class="w-10 h-10 rounded-xl grid place-items-center" style="background:linear-gradient(135deg,#8b5cf6,#c026d3)"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l2 4h14l2-4zM5 17v-6l7-3 7 3v6M12 8V3"/></svg></div>
          <span class="text-xl font-extrabold">CargoTrace</span>
        </div>
        <h2 class="text-2xl font-extrabold">Selamat datang kembali</h2>
        <p class="text-sm text-violet-200/70 mt-1 mb-7">Masuk untuk melihat pengiriman dan dashboard.</p>

        @if ($errors->any())
          <div class="mb-5 px-4 py-3 rounded-xl text-sm" style="background:#4c0519;color:#fecdd3;border:1px solid #be123c" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-5" novalidate>
          @csrf
          <div>
            <label for="email" class="block text-sm font-semibold mb-1.5 text-violet-100">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="inp" placeholder="nama@email.com" autocomplete="username" autofocus required>
          </div>
          <div>
            <label for="password" class="block text-sm font-semibold mb-1.5 text-violet-100">Kata sandi</label>
            <div class="relative">
              <input id="password" type="password" name="password" class="inp pr-20" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
              <button type="button" id="tgl" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-violet-300 hover:text-white">Tampilkan</button>
            </div>
          </div>
          <label class="flex items-center gap-2 text-sm text-violet-200/80 select-none">
            <input type="checkbox" name="remember" class="accent-violet-500 w-4 h-4"> Ingat saya di perangkat ini
          </label>
          <button type="submit" class="btn">Masuk</button>
        </form>


        @if (config('cargotrace.demo.enabled'))
          <div class="mt-6 rounded-2xl p-4" style="background:#120a28;border:1px dashed #4c3a8f">
            <p class="text-xs font-bold text-violet-200 mb-1">Akun demo (data sintetis)</p>
            <p class="text-[11px] text-violet-200/60 mb-3">Klik salah satu untuk mengisi form otomatis.</p>
            <div class="space-y-2">
              @foreach (config('cargotrace.demo.accounts') as $a)
                <button type="button" class="demo-acc w-full text-left rounded-xl px-3 py-2 hover:bg-white/5" style="border:1px solid #33236b" data-email="{{ $a['email'] }}" data-password="{{ $a['password'] }}">
                  <span class="block text-xs font-bold text-violet-100">{{ $a['role'] }}</span>
                  <span class="block text-[11px] text-violet-200/70">{{ $a['email'] }} · kata sandi: <code>{{ $a['password'] }}</code></span>
                </button>
              @endforeach
            </div>
          </div>
        @endif

        <p class="mt-6 text-center text-sm text-violet-200/80">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-violet-300 hover:text-white underline">Daftar sebagai pelanggan</a></p>
        <p class="mt-6 text-center text-xs text-violet-200/60">Dibuat oleh <span class="font-bold text-violet-100">Caca Nurul Dwi Julia</span></p>
      </div>
    </section>
  </div>

<script>
document.getElementById('tgl').addEventListener('click', function () {
  const i = document.getElementById('password'); const show = i.type === 'password';
  i.type = show ? 'text' : 'password'; this.textContent = show ? 'Sembunyikan' : 'Tampilkan';
});
document.querySelectorAll('.demo-acc').forEach(b => b.addEventListener('click', () => {
  document.getElementById('email').value = b.dataset.email;
  document.getElementById('password').value = b.dataset.password;
  document.getElementById('password').focus();
}));
</script>
</body>
</html>
