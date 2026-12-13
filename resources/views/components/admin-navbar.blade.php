@props(['active' => '', 'pendingCount' => 0, 'pmMenunggu' => 0, 'aduanMenunggu' => 0])
@php
  $active_nav = $active ?: match (true) {
      request()->routeIs('admin.dashboard')        => 'dashboard',
      request()->routeIs('admin.ruangan*')         => 'ruangan',
      request()->routeIs('admin.barang*')          => 'barang',
      request()->routeIs('admin.stok_habis_pakai*')=> 'stok_habis_pakai',
      request()->routeIs('admin.pengguna*')        => 'pengguna',
      request()->routeIs('admin.peminjaman*')      => 'peminjaman',
      request()->routeIs('admin.pengembalian*')    => 'pengembalian',
      request()->routeIs('admin.pengaduan*')       => 'pengaduan',
      default                                      => ''
  };
  $pending_count  = $pendingCount ?: \App\Models\Pengguna::where('status', 'pending')->count();
  $pm_menunggu    = $pmMenunggu ?: \App\Models\Peminjaman::where('status', 'menunggu')->count();
  $aduan_menunggu = $aduanMenunggu ?: \App\Models\Pengaduan::where('status', 'menunggu')->count();
@endphp

<!-- ══ NAVBAR ADMIN ══ -->
<nav class="navbar">
  <a href="{{ route('admin.dashboard') }}" class="nav-brand">
    <img src="{{ asset('assets/logo.png') }}" alt="Logo">
    <div class="nav-brand-text">
      <strong>Inventaris SARPRAS</strong>
      <span>SMAN 10 Pontianak</span>
    </div>
  </a>

  <!-- Desktop Menu -->
  <div class="nav-links">
    <a href="{{ route('admin.dashboard') }}"        class="nav-link {{ $active_nav === 'dashboard' ? 'active' : '' }}">Dashboard</a>
    <a href="{{ route('admin.ruangan') }}"          class="nav-link {{ $active_nav === 'ruangan' ? 'active' : '' }}">Prasarana</a>
    <a href="{{ route('admin.barang') }}"           class="nav-link {{ $active_nav === 'barang' ? 'active' : '' }}">Sarana</a>
    <a href="{{ route('admin.stok_habis_pakai') }}" class="nav-link {{ $active_nav === 'stok_habis_pakai' ? 'active' : '' }}">Stok Habis Pakai</a>
    <a href="{{ route('admin.pengguna') }}"         class="nav-link {{ $active_nav === 'pengguna' ? 'active' : '' }}">
      Pengguna
      @if (!empty($pending_count))<span class="nav-badge">{{ $pending_count }}</span>@endif
    </a>
    <a href="{{ route('admin.peminjaman') }}"       class="nav-link {{ $active_nav === 'peminjaman' ? 'active' : '' }}">
      Peminjaman
      @if (!empty($pm_menunggu))<span class="nav-badge">{{ $pm_menunggu }}</span>@endif
    </a>
    <a href="{{ route('admin.pengembalian') }}"     class="nav-link {{ $active_nav === 'pengembalian' ? 'active' : '' }}">Pengembalian</a>
    <a href="{{ route('admin.pengaduan') }}"        class="nav-link {{ $active_nav === 'pengaduan' ? 'active' : '' }}">
      Pengaduan
      @if (!empty($aduan_menunggu))<span class="nav-badge">{{ $aduan_menunggu }}</span>@endif
    </a>
    <a href="{{ route('logout') }}"                 class="nav-link logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </div>

  <!-- Hamburger Toggle -->
  <button class="nav-hamburger" id="hamburgerBtn" onclick="toggleMobileMenu()" aria-label="Menu">
    <i class="bi bi-list" id="hamburgerIcon"></i>
  </button>
</nav>

<!-- Mobile Menu -->
<div class="nav-mobile-menu" id="mobileMenu">
  <a href="{{ route('admin.dashboard') }}"        class="nav-link {{ $active_nav === 'dashboard' ? 'active' : '' }}">Dashboard</a>
  <a href="{{ route('admin.ruangan') }}"          class="nav-link {{ $active_nav === 'ruangan' ? 'active' : '' }}">Prasarana</a>
  <a href="{{ route('admin.barang') }}"           class="nav-link {{ $active_nav === 'barang' ? 'active' : '' }}">Sarana</a>
  <a href="{{ route('admin.stok_habis_pakai') }}" class="nav-link {{ $active_nav === 'stok_habis_pakai' ? 'active' : '' }}">Stok Habis Pakai</a>
  <a href="{{ route('admin.pengguna') }}"         class="nav-link {{ $active_nav === 'pengguna' ? 'active' : '' }}">
    Pengguna
    @if (!empty($pending_count))<span class="nav-badge">{{ $pending_count }}</span>@endif
  </a>
  <a href="{{ route('admin.peminjaman') }}"       class="nav-link {{ $active_nav === 'peminjaman' ? 'active' : '' }}">
    Peminjaman
    @if (!empty($pm_menunggu))<span class="nav-badge">{{ $pm_menunggu }}</span>@endif
  </a>
  <a href="{{ route('admin.pengembalian') }}"     class="nav-link {{ $active_nav === 'pengembalian' ? 'active' : '' }}">Pengembalian</a>
  <a href="{{ route('admin.pengaduan') }}"        class="nav-link {{ $active_nav === 'pengaduan' ? 'active' : '' }}">
    Pengaduan
    @if (!empty($aduan_menunggu))<span class="nav-badge">{{ $aduan_menunggu }}</span>@endif
  </a>
  <a href="{{ route('logout') }}"                 class="nav-link logout">Logout</a>
</div>

<script>
  if (typeof toggleMobileMenu !== 'function') {
    function toggleMobileMenu() {
      const menu = document.getElementById('mobileMenu');
      if (menu) {
        menu.classList.toggle('open');
      }
    }
  }
</script>

