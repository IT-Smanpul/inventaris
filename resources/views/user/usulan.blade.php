<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Usulan Pengadaan Barang — Inventaris SARPRAS</title>
  <meta name="description" content="Ajukan usulan kebutuhan barang sarana prasarana baru untuk SMAN 10 Pontianak">
  <link rel="icon" href="/assets/logo.png">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --blue:        #4A90C4;
      --blue-dark:   #2B6FA8;
      --blue-deep:   #1B3F6E;
      --green:       #3D9B4A;
      --green-light: #DCFCE7;
      --yellow:      #F5C518;
      --amber:       #D97706;
      --amber-light: #FFFBEB;
      --red:         #DC2626;
      --red-light:   #FEF2F2;
      --bg:          #F0F7FF;
      --card:        #FFFFFF;
      --border:      #D0E4F5;
      --text:        #1B2D45;
      --muted:       #6B7C93;
      --shadow:      0 2px 14px rgba(27,63,110,.09);
      --shadow-lg:   0 8px 32px rgba(27,63,110,.14);
    }

    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ── NAVBAR ── */
    .navbar {
      position: sticky; top: 0; z-index: 100;
      background: var(--blue-deep);
      display: flex; align-items: center;
      padding: 0 28px; height: 62px;
      box-shadow: 0 2px 12px rgba(27,63,110,.25);
    }
    .nav-brand {
      display: flex; align-items: center; gap: 11px;
      text-decoration: none; flex-shrink: 0; margin-right: 36px;
    }
    .nav-brand img { width: 38px; height: 38px; object-fit: contain; }
    .nav-brand-text strong {
      display: block; font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 13px; font-weight: 800; color: white; line-height: 1.2;
    }
    .nav-brand-text span { font-size: 10px; color: rgba(255,255,255,.5); }
    .nav-links { display: flex; align-items: center; gap: 2px; flex: 1; }
    .nav-link {
      padding: 8px 14px; border-radius: 8px;
      color: rgba(255,255,255,.65); text-decoration: none;
      font-size: 13.5px; font-weight: 500; transition: all .2s; white-space: nowrap;
    }
    .nav-link:hover { color: white; background: rgba(255,255,255,.1); }
    .nav-link.active {
      color: white; font-weight: 700;
      border-bottom: 2px solid var(--yellow);
      border-radius: 0; padding-bottom: 6px;
    }
    .nav-user {
      display: flex; align-items: center; gap: 10px;
      margin-left: auto; color: white;
    }
    .nav-avatar {
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--blue); color: white;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-weight: 800; font-size: 13px;
      display: flex; align-items: center; justify-content: center;
      text-decoration: none;
    }
    .nav-user-name { font-size: 13px; font-weight: 700; line-height: 1.2; }
    .nav-user-role { font-size: 10px; color: rgba(255,255,255,.5); }
    .nav-logout {
      color: rgba(255,255,255,.5); font-size: 12.5px; font-weight: 600;
      text-decoration: none; padding: 6px 10px; border-radius: 6px;
      transition: all .2s; display: flex; align-items: center; gap: 5px;
    }
    .nav-logout:hover { color: #FCA5A5; background: rgba(239,68,68,.15); }
    .nav-hamburger {
      display: none; margin-left: auto;
      background: none; border: none; cursor: pointer;
      color: white; font-size: 22px; padding: 6px; border-radius: 8px;
    }
    .nav-mobile-menu {
      display: none; position: fixed; top: 62px; left: 0; right: 0;
      background: var(--blue-deep); box-shadow: 0 8px 24px rgba(27,63,110,.3);
      z-index: 99; flex-direction: column; padding: 10px 16px 20px;
      border-top: 1px solid rgba(255,255,255,.1);
    }
    .nav-mobile-menu.open { display: flex; }
    .nav-mobile-menu .nav-link {
      padding: 13px 14px; border-radius: 10px; font-size: 14px;
      border-bottom: 1px solid rgba(255,255,255,.06);
    }

    /* ── PAGE LAYOUT ── */
    .page-wrapper {
      max-width: 1000px; margin: 0 auto;
      padding: 30px 20px 60px; flex: 1; width: 100%;
    }

    /* ── HERO BANNER ── */
    .hero-banner {
      background: linear-gradient(135deg, var(--blue-deep) 0%, var(--blue-dark) 100%);
      border-radius: 16px; padding: 28px 32px; color: white;
      margin-bottom: 22px; box-shadow: var(--shadow);
      position: relative; overflow: hidden;
    }
    .hero-banner::after {
      content: '\F431'; font-family: 'bootstrap-icons';
      position: absolute; right: 24px; bottom: -15px;
      font-size: 110px; opacity: .08; pointer-events: none;
    }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(255,255,255,.15); backdrop-filter: blur(4px);
      padding: 4px 12px; border-radius: 20px; font-size: 11.5px;
      font-weight: 700; color: #FFF; margin-bottom: 10px;
    }
    .hero-title {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 24px; font-weight: 800; line-height: 1.25; margin-bottom: 6px;
    }
    .hero-desc {
      font-size: 13px; color: rgba(255,255,255,.8); max-width: 650px; line-height: 1.5;
    }

    /* ── STATS ROW ── */
    .stats-row {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 12px; margin-bottom: 22px;
    }
    .stat-card {
      background: var(--card); border: 1.5px solid var(--border);
      border-radius: 12px; padding: 14px 16px;
      display: flex; align-items: center; gap: 12px; transition: all .2s;
    }
    .stat-card:hover { transform: translateY(-1px); box-shadow: var(--shadow); }
    .stat-icon {
      width: 40px; height: 40px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 18px; flex-shrink: 0;
    }
    .stat-val {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 20px; font-weight: 900; line-height: 1.1;
    }
    .stat-lbl { font-size: 11.5px; color: var(--muted); margin-top: 2px; }

    /* ── TABS NAV ── */
    .tabs-nav {
      display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 1.5px solid var(--border);
      padding-bottom: 2px;
    }
    .tab-btn {
      padding: 10px 18px; border-radius: 10px 10px 0 0; font-size: 13.5px;
      font-weight: 700; text-decoration: none; color: var(--muted);
      display: inline-flex; align-items: center; gap: 7px; transition: all .2s;
      border: 1.5px solid transparent; border-bottom: none;
    }
    .tab-btn:hover { color: var(--blue-dark); background: rgba(74,144,196,.08); }
    .tab-btn.active {
      color: var(--blue-deep); background: var(--card);
      border-color: var(--border); margin-bottom: -2px;
      border-bottom: 2px solid var(--card);
    }
    .tab-badge {
      font-size: 11px; padding: 2px 7px; border-radius: 20px;
      background: #EFF6FF; color: var(--blue-dark); font-weight: 800;
    }

    /* ── CARD ── */
    .card {
      background: var(--card); border: 1.5px solid var(--border);
      border-radius: 16px; box-shadow: var(--shadow); overflow: hidden;
    }
    .card-header {
      padding: 18px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .card-title {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 16px; font-weight: 800; color: var(--text);
      display: flex; align-items: center; gap: 8px;
    }
    .card-body { padding: 26px 28px; }

    /* ── FORM CONTROLS ── */
    .form-group { margin-bottom: 20px; }
    .form-label {
      display: block; font-size: 13px; font-weight: 700; color: var(--text);
      margin-bottom: 6px;
    }
    .form-label .req { color: var(--red); margin-left: 2px; }
    .form-hint { font-size: 11.5px; color: var(--muted); margin-top: 4px; line-height: 1.4; }
    .form-control {
      width: 100%; padding: 11px 14px; border: 1.5px solid var(--border);
      border-radius: 10px; font-size: 13.5px; font-family: 'DM Sans', sans-serif;
      color: var(--text); background: #FAFDFE; outline: none; transition: all .2s;
    }
    .form-control:focus {
      border-color: var(--blue); background: #FFFFFF;
      box-shadow: 0 0 0 3px rgba(74,144,196,.15);
    }
    textarea.form-control { resize: vertical; min-height: 100px; line-height: 1.5; }

    /* ── URGENSI SELECTOR CARDS ── */
    .urgensi-grid {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;
    }
    .urgensi-option { position: relative; }
    .urgensi-option input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
    .urgensi-card {
      border: 1.5px solid var(--border); border-radius: 11px;
      padding: 12px 14px; cursor: pointer; transition: all .2s;
      background: #FAFDFE; display: flex; flex-direction: column; gap: 4px;
      height: 100%;
    }
    .urgensi-card:hover { border-color: var(--blue); background: #FFF; }
    .urgensi-badge {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: 12px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .urgensi-desc { font-size: 11px; color: var(--muted); line-height: 1.35; }

    /* Urgensi Checked States */
    .urgensi-option input:checked + .urgensi-card.urgensi-rendah {
      border-color: var(--green); background: #F0FDF4; box-shadow: 0 0 0 2px rgba(61,155,74,.2);
    }
    .urgensi-option input:checked + .urgensi-card.urgensi-sedang {
      border-color: var(--amber); background: #FFFBEB; box-shadow: 0 0 0 2px rgba(217,119,6,.2);
    }
    .urgensi-option input:checked + .urgensi-card.urgensi-tinggi {
      border-color: var(--red); background: #FEF2F2; box-shadow: 0 0 0 2px rgba(220,38,38,.2);
    }

    /* ── BUTTON SUBMIT ── */
    .btn-submit {
      width: 100%; padding: 13px 20px;
      background: linear-gradient(135deg, var(--blue-dark) 0%, var(--blue-deep) 100%);
      color: #FFFFFF; border: none; border-radius: 11px;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 14px; font-weight: 800; cursor: pointer;
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      box-shadow: 0 4px 16px rgba(27,63,110,.25); transition: all .2s;
    }
    .btn-submit:hover {
      background: linear-gradient(135deg, #225a88 0%, #132f53 100%);
      transform: translateY(-1px); box-shadow: 0 6px 20px rgba(27,63,110,.35);
    }

    /* ── FLASH MESSAGES ── */
    .alert {
      padding: 13px 18px; border-radius: 11px; font-size: 13px;
      margin-bottom: 20px; display: flex; align-items: flex-start; gap: 10px;
      line-height: 1.5;
    }
    .alert-success { background: #F0FDF4; border: 1.5px solid #BBF7D0; color: #166534; }
    .alert-danger  { background: #FEF2F2; border: 1.5px solid #FECACA; color: #991B1B; }

    /* ── RIWAYAT ITEM ── */
    .usulan-item {
      padding: 20px 24px; border-bottom: 1px solid var(--border);
      transition: background .15s;
    }
    .usulan-item:last-child { border-bottom: none; }
    .usulan-item:hover { background: #FAFDFE; }
    .usulan-item-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 12px; margin-bottom: 8px; flex-wrap: wrap;
    }
    .usulan-nama {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 15.5px; font-weight: 800; color: var(--text);
      display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    }
    .badge-qty {
      font-size: 11px; font-weight: 700; background: #EEF2FF;
      color: #4F46E5; padding: 2px 8px; border-radius: 6px;
    }
    .badge-status {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 800;
      white-space: nowrap;
    }
    .status-menunggu  { background: #FFFBEB; color: #D97706; border: 1px solid #FDE68A; }
    .status-disetujui { background: #F0FDF4; color: #16A34A; border: 1px solid #BBF7D0; }
    .status-ditolak   { background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; }

    .badge-urgensi {
      display: inline-flex; align-items: center; gap: 4px;
      font-size: 10.5px; font-weight: 800; padding: 2px 8px; border-radius: 6px;
    }
    .urg-rendah { background: #DCFCE7; color: #166534; }
    .urg-sedang { background: #FEF3C7; color: #92400E; }
    .urg-tinggi { background: #FEE2E2; color: #991B1B; }

    .usulan-meta {
      font-size: 12px; color: var(--muted); margin-bottom: 10px;
      display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
    }
    .usulan-desc {
      font-size: 13px; color: #334155; line-height: 1.6;
      margin-bottom: 12px; word-break: break-word;
    }
    .usulan-link-box {
      margin-bottom: 12px;
    }
    .btn-link-produk {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 12px; font-weight: 700; color: var(--blue-dark);
      background: #EFF6FF; border: 1px solid #BFDBFE;
      padding: 5px 12px; border-radius: 7px; text-decoration: none;
      transition: all .15s;
    }
    .btn-link-produk:hover {
      background: var(--blue-dark); color: #FFF;
    }
    .catatan-admin-box {
      background: #F8FAFD; border-left: 3.5px solid var(--blue);
      border-radius: 0 8px 8px 0; padding: 10px 14px; font-size: 12.5px;
      margin-top: 10px; line-height: 1.45;
    }
    .catatan-admin-title {
      font-weight: 800; color: var(--blue-deep); margin-bottom: 3px;
      font-size: 11.5px; display: flex; align-items: center; gap: 5px;
    }

    .btn-batal {
      background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;
      padding: 4px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 700;
      cursor: pointer; display: inline-flex; align-items: center; gap: 4px;
      transition: all .15s;
    }
    .btn-batal:hover { background: #DC2626; color: #FFF; }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
      .navbar { padding: 0 16px; }
      .nav-links, .nav-user { display: none; }
      .nav-hamburger { display: block; }
      .page-wrapper { padding: 20px 14px 40px; }
      .hero-banner { padding: 22px 18px; }
      .hero-title { font-size: 20px; }
      .stats-row { grid-template-columns: repeat(2, 1fr); gap: 8px; }
      .card-body { padding: 18px 16px; }
      .urgensi-grid { grid-template-columns: 1fr; }
      .usulan-item { padding: 16px; }
    }
  </style>
</head>
<body>

<!-- ══ NAVBAR ══ -->
<x-user-navbar />

<!-- ══ PAGE CONTENT ══ -->
<div class="page-wrapper">

  <!-- ── HERO BANNER ── -->
  <div class="hero-banner">
    <div class="hero-badge">
      <i class="bi bi-lightbulb-fill"></i> Aspirasi Pengadaan Sarana & Prasarana
    </div>
    <h1 class="hero-title">Usulan Kebutuhan Barang</h1>
    <p class="hero-desc">
      Punya kebutuhan alat atau sarana untuk menunjang kegiatan belajar, praktikum, atau operasional sekolah? Ajukan usulan pengadaan barang baru di sini agar dapat ditinjau oleh tim Sarpras.
    </p>
  </div>

  <!-- ── STATS ROW ── -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="stat-icon" style="background:#EEF2FF;color:#4F46E5;"><i class="bi bi-folder2-open"></i></div>
      <div>
        <div class="stat-val"><?= number_format($st_total) ?></div>
        <div class="stat-lbl">Total Usulan Saya</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFFBEB;color:#D97706;"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-val" style="color:#D97706;"><?= number_format($st_menunggu) ?></div>
        <div class="stat-lbl">Menunggu Review</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#F0FDF4;color:#16A34A;"><i class="bi bi-check-circle-fill"></i></div>
      <div>
        <div class="stat-val" style="color:#16A34A;"><?= number_format($st_setuju) ?></div>
        <div class="stat-lbl">Disetujui</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#FEF2F2;color:#DC2626;"><i class="bi bi-x-circle-fill"></i></div>
      <div>
        <div class="stat-val" style="color:#DC2626;"><?= number_format($st_tolak) ?></div>
        <div class="stat-lbl">Ditolak</div>
      </div>
    </div>
  </div>

  <!-- ── TABS NAV ── -->
  <div class="tabs-nav">
    <a href="usulan.php?tab=form" class="tab-btn <?= $tab_aktif !== 'riwayat' ? 'active' : '' ?>">
      <i class="bi bi-pencil-square"></i> Buat Usulan Baru
    </a>
    <a href="usulan.php?tab=riwayat" class="tab-btn <?= $tab_aktif === 'riwayat' ? 'active' : '' ?>">
      <i class="bi bi-clock-history"></i> Riwayat Usulan Saya
      <?php if ($st_total > 0): ?>
        <span class="tab-badge"><?= $st_total ?></span>
      <?php endif; ?>
    </a>
  </div>

  <!-- ── FLASH ALERTS ── -->
  <?php if (!empty($msg_success)): ?>
  <div class="alert alert-success" id="sukses">
    <i class="bi bi-check-circle-fill" style="font-size:18px;flex-shrink:0;"></i>
    <div><?= $msg_success ?></div>
  </div>
  <?php endif; ?>

  <?php if (!empty($msg_error)): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:18px;flex-shrink:0;"></i>
    <div><?= $msg_error ?></div>
  </div>
  <?php endif; ?>

  <?php if ($tab_aktif !== 'riwayat'): ?>
  <!-- ══════════════════════════════════════════
       TAB 1: FORM USULAN BARANG
  ══════════════════════════════════════════ -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="bi bi-box-seam" style="color:var(--blue);"></i>
        Formulir Pengajuan Usulan Barang Baru
      </div>
      <span style="font-size:12px;color:var(--muted);"><span style="color:var(--red);">*</span> Wajib diisi</span>
    </div>

    <div class="card-body">
      <form action="usulan.php" method="POST" id="formUsulan" onsubmit="return validateUsulanForm()"><?= csrf_field() ?>
        <input type="hidden" name="ajukan_usulan" value="1">

        <!-- 1. Nama Barang & Jumlah -->
        <div style="display:grid;grid-template-columns:1fr 140px;gap:14px;">
          <div class="form-group">
            <label class="form-label" for="namaBarang">
              Nama Barang yang Diusulkan <span class="req">*</span>
            </label>
            <input type="text" name="nama_barang" id="namaBarang" class="form-control" required
                   placeholder="Contoh: Kabel HDMI 10 Meter, Proyektor Tambahan, Spidol Whiteboard...">
            <div class="form-hint">Tuliskan nama barang atau peralatan secara spesifik.</div>
          </div>

          <div class="form-group">
            <label class="form-label" for="jumlahBarang">
              Jumlah Unit <span class="req">*</span>
            </label>
            <input type="number" name="jumlah" id="jumlahBarang" class="form-control" min="1" value="1" required>
            <div class="form-hint">Perkiraan unit.</div>
          </div>
        </div>

        <!-- 2. Tingkat Urgensi -->
        <div class="form-group">
          <label class="form-label">
            Tingkat Urgensi Pengadaan <span class="req">*</span>
          </label>
          <div class="urgensi-grid">
            <label class="urgensi-option">
              <input type="radio" name="urgensi" value="rendah">
              <div class="urgensi-card urgensi-rendah">
                <div class="urgensi-badge" style="color:var(--green);">
                  <i class="bi bi-circle-fill" style="font-size:8px;"></i> Rendah
                </div>
                <div class="urgensi-desc">Kebutuhan jangka panjang / persediaan pelengkap di masa mendatang.</div>
              </div>
            </label>

            <label class="urgensi-option">
              <input type="radio" name="urgensi" value="sedang" checked>
              <div class="urgensi-card urgensi-sedang">
                <div class="urgensi-badge" style="color:var(--amber);">
                  <i class="bi bi-circle-fill" style="font-size:8px;"></i> Sedang
                </div>
                <div class="urgensi-desc">Dibutuhkan untuk kelancaran kegiatan rutin dalam waktu dekat.</div>
              </div>
            </label>

            <label class="urgensi-option">
              <input type="radio" name="urgensi" value="tinggi">
              <div class="urgensi-card urgensi-tinggi">
                <div class="urgensi-badge" style="color:var(--red);">
                  <i class="bi bi-circle-fill" style="font-size:8px;"></i> Tinggi
                </div>
                <div class="urgensi-desc">Sangat mendesak / kegiatan KBM terhambat tanpa barang ini.</div>
              </div>
            </label>
          </div>
        </div>

        <!-- 3. Deskripsi Usulan Penggunaan -->
        <div class="form-group">
          <label class="form-label" for="deskripsiUsulan">
            Deskripsi Usulan & Rencana Penggunaan <span class="req">*</span>
          </label>
          <textarea name="deskripsi" id="deskripsiUsulan" class="form-control" rows="4" required
                    placeholder="Jelaskan untuk kegiatan apa barang ini akan dipakai, di mana lokasinya, siapa penggunanya, dan mengapa barang ini penting untuk segera diadakan..."></textarea>
          <div class="form-hint">Semakin jelas dan rinci deskripsinya, semakin cepat tim Sarpras dapat menyetujui usulan Anda.</div>
        </div>

        <!-- 4. Link Pembelian Barang (Opsional) -->
        <div class="form-group">
          <label class="form-label" for="linkPembelian">
            Link Pembelian Barang <span style="font-size:11px;font-weight:500;color:var(--muted);">(Opsional)</span>
          </label>
          <div style="position:relative;">
            <input type="url" name="link_pembelian" id="linkPembelian" class="form-control" style="padding-left:38px;"
                   placeholder="https://tokopedia.com/... atau https://shopee.co.id/... atau e-katalog">
            <i class="bi bi-link-45deg" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:18px;color:var(--muted);pointer-events:none;"></i>
          </div>
          <div class="form-hint">Sertakan link toko online atau referensi harga agar mempermudah estimasi anggaran pengadaan oleh pihak sekolah.</div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-submit" id="btnSubmitUsulan">
          <i class="bi bi-send-fill"></i> Kirim Usulan Barang
        </button>
      </form>
    </div>
  </div>

  <?php else: ?>
  <!-- ══════════════════════════════════════════
       TAB 2: RIWAYAT USULAN SAYA
  ══════════════════════════════════════════ -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="bi bi-card-checklist" style="color:var(--blue);"></i>
        Riwayat Usulan Pengadaan Saya
      </div>
      <a href="usulan.php?tab=form" class="tab-btn active" style="font-size:12px;padding:6px 12px;border-radius:8px;">
        <i class="bi bi-plus-lg"></i> Tambah Usulan
      </a>
    </div>

    <div>
      <?php if (empty($riwayat_usulan)): ?>
      <div style="padding:60px 20px;text-align:center;color:var(--muted);">
        <i class="bi bi-inbox" style="font-size:46px;color:#CBD5E1;display:block;margin-bottom:10px;"></i>
        <div style="font-weight:700;font-size:15px;color:var(--text);margin-bottom:4px;">Belum Ada Usulan Barang</div>
        <div style="font-size:13px;max-width:400px;margin:0 auto 16px;">
          Anda belum pernah mengajukan usulan pengadaan barang. Klik tombol di bawah untuk membuat usulan pertama Anda.
        </div>
        <a href="usulan.php?tab=form" class="btn-submit" style="width:auto;padding:10px 20px;display:inline-flex;">
          <i class="bi bi-plus-lg"></i> Buat Usulan Sekarang
        </a>
      </div>
      <?php else: ?>
        <?php foreach ($riwayat_usulan as $item):
          // Urgensi badge
          $urg_class = 'urg-sedang';
          $urg_text  = 'Urgensi Sedang';
          if ($item['urgensi'] === 'rendah') {
              $urg_class = 'urg-rendah'; $urg_text = 'Urgensi Rendah';
          } elseif ($item['urgensi'] === 'tinggi') {
              $urg_class = 'urg-tinggi'; $urg_text = 'Urgensi Tinggi';
          }

          // Status badge
          $status_class = 'status-menunggu';
          $status_text  = 'Menunggu Review';
          $status_icon  = 'bi-hourglass-split';
          if ($item['status'] === 'disetujui') {
              $status_class = 'status-disetujui';
              $status_text  = 'Disetujui Sarpras';
              $status_icon  = 'bi-check-circle-fill';
          } elseif ($item['status'] === 'ditolak') {
              $status_class = 'status-ditolak';
              $status_text  = 'Ditolak';
              $status_icon  = 'bi-x-circle-fill';
          }
        ?>
        <div class="usulan-item">
          <div class="usulan-item-header">
            <div class="usulan-nama">
              <span><?= htmlspecialchars($item['nama_barang']) ?></span>
              <span class="badge-qty"><?= (int)$item['jumlah'] ?> unit</span>
              <span class="badge-urgensi <?= $urg_class ?>"><?= $urg_text ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="badge-status <?= $status_class ?>">
                <i class="bi <?= $status_icon ?>"></i> <?= $status_text ?>
              </span>
              <?php if ($item['status'] === 'menunggu'): ?>
              <form action="usulan.php" method="POST" onsubmit="return confirm('Yakin ingin membatalkan usulan ini?')"><?= csrf_field() ?>
                <input type="hidden" name="batalkan_usulan" value="1">
                <input type="hidden" name="id_usulan" value="<?= $item['id_usulan'] ?>">
                <button type="submit" class="btn-batal" title="Batalkan usulan ini">
                  <i class="bi bi-trash"></i> Batal
                </button>
              </form>
              <?php endif; ?>
            </div>
          </div>

          <div class="usulan-meta">
            <span><i class="bi bi-calendar3"></i> Diajukan: <?= date('d M Y, H:i', strtotime($item['tanggal_usulan'])) ?> WIB</span>
          </div>

          <div class="usulan-desc">
            <?= nl2br(htmlspecialchars($item['deskripsi'])) ?>
          </div>

          <?php if (!empty($item['link_pembelian'])): ?>
          <div class="usulan-link-box">
            <a href="<?= htmlspecialchars($item['link_pembelian']) ?>" target="_blank" rel="noopener noreferrer" class="btn-link-produk">
              <i class="bi bi-box-arrow-up-right"></i> Buka Link Pembelian / Referensi Produk
            </a>
          </div>
          <?php endif; ?>

          <?php if (!empty($item['catatan_admin'])): ?>
          <div class="catatan-admin-box">
            <div class="catatan-admin-title">
              <i class="bi bi-chat-left-quote-fill"></i> Catatan Tim SARPRAS:
            </div>
            <div><?= nl2br(htmlspecialchars($item['catatan_admin'])) ?></div>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

</div>

<script>
  function validateUsulanForm() {
    const nama = document.getElementById('namaBarang').value.trim();
    const desc = document.getElementById('deskripsiUsulan').value.trim();

    if (!nama) {
      alert('Nama barang yang diusulkan wajib diisi.');
      document.getElementById('namaBarang').focus();
      return false;
    }
    if (!desc) {
      alert('Deskripsi usulan penggunaan barang wajib diisi.');
      document.getElementById('deskripsiUsulan').focus();
      return false;
    }

    const btn = document.getElementById('btnSubmitUsulan');
    btn.style.pointerEvents = 'none';
    btn.style.opacity = '0.75';
    btn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Mengirimkan Usulan...';
    return true;
  }
</script>

</body>
</html>
