@props(['active' => ''])
@php
  $active_nav = $active ?: match (true) {
      request()->routeIs('user.dashboard*') => 'dashboard',
      request()->routeIs('user.riwayat*')   => 'riwayat',
      request()->routeIs('user.usulan*')    => 'usulan',
      request()->routeIs('user.profil*')    => 'profil',
      default                               => ''
  };
  $u_nama    = session('nama', 'Pengguna');
  $u_role    = session('role', 'murid');
  $u_initial = strtoupper(substr(trim($u_nama), 0, 1));
@endphp

<!-- ══ NAVBAR USER ══ -->
<nav class="navbar">
  <a href="{{ route('user.dashboard') }}" class="nav-brand">
    <img src="{{ asset('assets/logo.png') }}" alt="Logo">
    <div class="nav-brand-text">
      <strong>Inventaris SARPRAS</strong>
      <span>SMAN 10 Pontianak</span>
    </div>
  </a>

  <!-- Desktop links -->
  <div class="nav-links">
    <a href="{{ route('user.dashboard') }}" class="nav-link {{ $active_nav === 'dashboard' ? 'active' : '' }}">Katalog Barang</a>
    <a href="{{ route('user.riwayat') }}"   class="nav-link {{ $active_nav === 'riwayat' ? 'active' : '' }}">Peminjaman Saya</a>
    <a href="{{ route('user.usulan') }}"    class="nav-link {{ $active_nav === 'usulan' ? 'active' : '' }}">Usulan Barang</a>
    <a href="{{ route('user.profil') }}"    class="nav-link {{ $active_nav === 'profil' ? 'active' : '' }}">Profil</a>
  </div>

  <!-- User info + logout -->
  <div class="nav-user">
    <a href="{{ route('user.profil') }}" class="nav-avatar" title="Profil Saya">{{ $u_initial }}</a>
    <div>
      <div class="nav-user-name">{{ $u_nama }}</div>
      <div class="nav-user-role">{{ ucfirst($u_role) }}</div>
    </div>
    <a href="{{ route('logout') }}" class="nav-logout"><i class="bi bi-box-arrow-right"></i> Keluar</a>
  </div>

  <!-- Hamburger -->
  <button class="nav-hamburger" id="hamburgerBtn" onclick="toggleMobileMenu()" aria-label="Menu">
    <i class="bi bi-list" id="hamburgerIcon"></i>
  </button>

  <!-- Mobile dropdown -->
  <div class="nav-mobile-menu" id="mobileMenu">
    <div class="mobile-user-info" style="display:flex;align-items:center;gap:10px;padding:8px 12px;border-bottom:1px solid rgba(255,255,255,.08);margin-bottom:6px;">
      <div class="mobile-avatar" style="width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;">{{ $u_initial }}</div>
      <div>
        <div style="font-size:13px;font-weight:700;color:white;">{{ $u_nama }}</div>
        <div style="font-size:11px;color:rgba(255,255,255,.5);">{{ ucfirst($u_role) }}</div>
      </div>
    </div>
    <a href="{{ route('user.dashboard') }}" class="nav-link {{ $active_nav === 'dashboard' ? 'active' : '' }}">Katalog Barang</a>
    <a href="{{ route('user.riwayat') }}"   class="nav-link {{ $active_nav === 'riwayat' ? 'active' : '' }}">Peminjaman Saya</a>
    <a href="{{ route('user.usulan') }}"    class="nav-link {{ $active_nav === 'usulan' ? 'active' : '' }}">Usulan Barang</a>
    <a href="{{ route('user.profil') }}"    class="nav-link {{ $active_nav === 'profil' ? 'active' : '' }}">Profil Saya</a>
    <a href="{{ route('logout') }}"         class="nav-link" style="color:#FCA5A5;">Keluar</a>
  </div>
</nav>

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

