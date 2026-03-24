<?php $seo_title = 'Catálogo - TechStore';
require_once 'config/helper.php'; ?>
<?php
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();

// Rango de precios para el filtro
$precios = array_column($productos ?? [], 'precio');
$precio_min_global = !empty($precios) ? (int)floor(min($precios)) : 0;
$precio_max_global = !empty($precios) ? (int)ceil(max($precios))  : 9999;
$precio_min_sel    = isset($_GET['pmin']) ? (int)$_GET['pmin'] : $precio_min_global;
$precio_max_sel    = isset($_GET['pmax']) ? (int)$_GET['pmax'] : $precio_max_global;
$total_productos   = count($productos ?? []);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title><?php echo $seo_title ?? 'TechStore Pro'; ?></title>
  <link rel="stylesheet" href="assets/css/estilos.css">
  <style>
    figure.zoom {
      background-position: 50% 50%;
      background-repeat: no-repeat;
      position: relative;
      width: 100%;
      overflow: hidden;
      cursor: crosshair;
      border-radius: 16px;
      margin: 0;
      border: 1px solid var(--border-color);
      background-size: 200%
    }

    figure.zoom img {
      transition: opacity .3s;
      display: block;
      width: 100%;
      height: 450px;
      object-fit: cover
    }

    figure.zoom:hover img {
      opacity: 0
    }

    /* ── Hero banner mejorado ─────────────────────────────────────── */
    .hero-banner {
      position: relative;
      overflow: hidden
    }

    .hero-banner::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 80px;
      background: linear-gradient(to bottom, transparent, var(--bg-body));
      pointer-events: none
    }

    .hero-cta-row {
      display: flex;
      gap: 14px;
      flex-wrap: wrap;
      margin-top: 22px
    }

    .hero-btn-primary {
      background: #0ea5e9;
      color: #fff;
      padding: 14px 30px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 16px;
      text-decoration: none;
      transition: transform .2s, box-shadow .2s;
      display: inline-block
    }

    .hero-btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(14, 165, 233, .45)
    }

    .hero-btn-secondary {
      background: rgba(255, 255, 255, .12);
      color: #fff;
      padding: 14px 26px;
      border-radius: 12px;
      font-weight: 600;
      font-size: 15px;
      text-decoration: none;
      border: 1px solid rgba(255, 255, 255, .25);
      transition: background .2s;
      display: inline-block;
      backdrop-filter: blur(4px)
    }

    .hero-btn-secondary:hover {
      background: rgba(255, 255, 255, .22)
    }

    /* ── Contador de resultados ───────────────────────────────────── */
    .resultados-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 18px;
      flex-wrap: wrap;
      gap: 10px
    }

    .resultados-count {
      font-size: 14px;
      color: var(--text-muted)
    }

    .resultados-count b {
      color: var(--text-main)
    }

    /* ── Filtro de precio ─────────────────────────────────────────── */
    .filtro-precio-wrap {
      margin-top: 6px
    }

    .precio-range-labels {
      display: flex;
      justify-content: space-between;
      font-size: 13px;
      color: var(--text-muted);
      margin-bottom: 8px
    }

    .precio-range-labels b {
      color: var(--text-main)
    }

    .range-track {
      position: relative;
      height: 6px;
      background: var(--border-color);
      border-radius: 99px;
      margin: 10px 0 18px
    }

    .range-fill {
      position: absolute;
      height: 100%;
      background: #0ea5e9;
      border-radius: 99px
    }

    .range-input {
      position: absolute;
      width: 100%;
      height: 6px;
      top: 0;
      left: 0;
      opacity: 0;
      cursor: pointer;
      margin: 0
    }

    .thumb-min,
    .thumb-max {
      position: absolute;
      top: 50%;
      transform: translate(-50%, -50%);
      width: 18px;
      height: 18px;
      background: #0ea5e9;
      border: 2px solid #fff;
      border-radius: 50%;
      pointer-events: none;
      box-shadow: 0 2px 6px rgba(0, 0, 0, .3)
    }

    .precio-btns {
      display: flex;
      gap: 8px;
      margin-top: 4px
    }

    .btn-precio-apply {
      background: #0ea5e9;
      color: #fff;
      border: none;
      padding: 8px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      flex: 1
    }

    .btn-precio-reset {
      background: var(--bg-body);
      color: var(--text-muted);
      border: 1px solid var(--border-color);
      padding: 8px 12px;
      border-radius: 8px;
      font-size: 13px;
      cursor: pointer
    }

    /* ── Animación de entrada cards ──────────────────────────────── */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(24px)
      }

      to {
        opacity: 1;
        transform: translateY(0)
      }
    }

    .producto-card {
      animation: fadeInUp .45s ease both
    }

    .producto-card.hidden-price {
      display: none
    }

    /* ── Hover mejorado en cards ─────────────────────────────────── */
    .producto-card {
      transition: transform .25s cubic-bezier(.34, 1.56, .64, 1), box-shadow .25s ease;
      will-change: transform;
    }

    .producto-card:hover {
      transform: translateY(-6px) scale(1.012);
      box-shadow: 0 16px 40px rgba(0, 0, 0, .18);
    }

    .producto-card:hover .btn-comprar:not([disabled]) {
      background: #0284c7;
    }

    /* ── Botón comprar mejorado ──────────────────────────────────── */
    .btn-comprar {
      transition: background .2s, transform .15s
    }

    .btn-comprar:not([disabled]):active {
      transform: scale(.96)
    }

    .btn-comprar.agregado {
      background: #10b981 !important;
      pointer-events: none
    }

    /* ── Stagger delay para animaciones ──────────────────────────── */
    <?php foreach (range(0, 23) as $i): ?>.producto-card:nth-child(<?= $i + 1 ?>) {
      animation-delay: <?= $i * 0.06 ?>s
    }

    <?php endforeach; ?>

    /* ── MEJORAS MÓVIL (solo ≤600px, no toca nada de PC) ── */

    /* Countdown banner */
    .oferta-banner {
      background:linear-gradient(135deg,#0f172a,#1e3a5f,#0c4a6e);
      color:#fff; padding:10px 16px;
      display:flex; align-items:center; justify-content:center;
      gap:10px; font-size:13px; font-weight:600;
      flex-wrap:wrap; overflow:hidden; position:relative;
    }
    .oferta-banner::before {
      content:''; position:absolute; inset:0;
      background:repeating-linear-gradient(-45deg,transparent,transparent 10px,rgba(255,255,255,.02) 10px,rgba(255,255,255,.02) 20px);
    }
    .countdown-wrap { display:flex; align-items:center; gap:5px; position:relative; z-index:1; }
    .cd-box { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2); border-radius:6px; padding:3px 8px; font-size:14px; font-weight:900; min-width:30px; text-align:center; font-family:'Courier New',monospace; }
    .cd-sep { font-size:14px; font-weight:900; opacity:.5; }
    .oferta-cta { background:#0ea5e9; color:#fff; font-size:11px; font-weight:800; padding:4px 12px; border-radius:99px; text-decoration:none; white-space:nowrap; position:relative; z-index:1; transition:all .2s; }
    .oferta-cta:hover { background:#0284c7; }
    .oferta-txt { position:relative; z-index:1; }

    /* Category chips */
    .cat-chips-wrap {
      display:flex; align-items:center; gap:8px;
      overflow-x:auto; padding:0 0 4px;
      scrollbar-width:none; -ms-overflow-style:none;
      margin-bottom:16px;
    }
    .cat-chips-wrap::-webkit-scrollbar { display:none; }
    .cat-chip {
      display:inline-flex; align-items:center;
      padding:7px 15px; border-radius:99px;
      border:1.5px solid var(--border-color,#e2e8f0);
      background:var(--bg-card,#fff);
      font-size:12px; font-weight:700;
      color:var(--text-main,#1e293b);
      cursor:pointer; white-space:nowrap;
      transition:all .2s; font-family:inherit; flex-shrink:0;
    }
    .cat-chip:hover { border-color:#0ea5e9; color:#0ea5e9; }
    .cat-chip.active { background:#0ea5e9; border-color:#0ea5e9; color:#fff; box-shadow:0 4px 10px rgba(14,165,233,.3); }

    /* Toggle grid/lista */
    .view-toggle { display:flex; align-items:center; gap:3px; background:var(--bg-body,#f8fafc); border:1px solid var(--border-color,#e2e8f0); border-radius:10px; padding:3px; }
    .vbtn { width:30px; height:30px; border:none; background:none; border-radius:7px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:14px; transition:all .2s; color:#94a3b8; }
    .vbtn.active { background:var(--bg-card,#fff); color:#0ea5e9; box-shadow:0 1px 4px rgba(0,0,0,.1); }
    .grid-productos.list-view { grid-template-columns:1fr !important; }
    .grid-productos.list-view .producto-card { display:grid; grid-template-columns:150px 1fr; align-items:start; }
    .grid-productos.list-view .producto-card img { height:130px !important; border-radius:12px 0 0 12px; }

    /* Filtros activos */
    .active-filters { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:10px; min-height:24px; }
    .af-label { font-size:12px; color:#94a3b8; font-weight:600; }
    .af-tag { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:99px; background:#eff6ff; border:1px solid #bae6fd; color:#0369a1; font-size:12px; font-weight:700; }
    .af-tag button { background:none; border:none; cursor:pointer; color:#0369a1; font-size:13px; line-height:1; padding:0; }
    .af-tag button:hover { color:#ef4444; }

    /* Skeleton mejorado */
    .skeleton-card { background:var(--bg-card,#fff); border:1px solid var(--border-color,#e2e8f0); border-radius:16px; overflow:hidden; }
    .skeleton-img { height:200px; background:linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size:200% 100%; animation:shimmer 1.3s infinite; }
    .skeleton-line { height:11px; border-radius:99px; margin-bottom:10px; background:linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size:200% 100%; animation:shimmer 1.3s infinite; }
    .skeleton-btn { height:34px; border-radius:8px; margin-top:12px; background:linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size:200% 100%; animation:shimmer 1.3s .15s infinite; }
    .dark-mode .skeleton-img, .dark-mode .skeleton-line, .dark-mode .skeleton-btn { background:linear-gradient(90deg,#1e293b 25%,#263548 50%,#1e293b 75%); background-size:200% 100%; }
    @keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

    /* Barra resultados nueva */
    .resultados-bar-new { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:10px; }
    .resultados-bar-new .titulo-seccion { margin:0; }

    /* Badges cards */
    .badge-wrap { position:absolute; top:12px; left:12px; display:flex; flex-direction:column; gap:5px; z-index:10; }
    .badge-hot { background:#ef4444; color:#fff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:5px; white-space:nowrap; }
    .badge-sale { background:#f59e0b; color:#fff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:5px; }

    /* Grid normal - igual que estilos.css pero sin cambios */
    .grid-productos { grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)) !important; }
    .grid-productos .producto-card { max-width: none !important; }

    /* ── SOLO MÓVIL ≤600px ── */
    @media(max-width:600px) {
      /* Grid 2 columnas — respeta el layout existente */
      #gridProductos { grid-template-columns:repeat(2,1fr) !important; gap:10px !important; }
      #gridProductos .producto-card img { height:130px !important; }
      #gridProductos .producto-card h3 { font-size:12px !important; }
      #gridProductos .btn-comprar { font-size:11px !important; padding:8px 4px !important; }
      /* Ocultar contador de cantidad en móvil — muy angosto */
      #gridProductos .producto-card > div[style*="border-radius:8px"] { display:none !important; }
      #gridProductos .btn-comprar { width:100% !important; margin:0 !important; flex:unset !important; }
      /* Lista view en móvil: columna única */
      .grid-productos.list-view .producto-card { grid-template-columns:1fr !important; }
      .grid-productos.list-view .producto-card img { height:160px !important; border-radius:12px 12px 0 0 !important; }
      /* Banner compacto */
      .oferta-banner { font-size:11px !important; padding:8px 12px !important; }
      .cd-box { font-size:12px !important; padding:2px 6px !important; min-width:26px !important; }
    }

    /* Ocultar sidebar en móvil ≤768px, mostrar solo los chips */
    @media(max-width:768px) {
      .sidebar-filtros { display:none !important; }
      .layout-tienda { display:block !important; }
      .contenido-principal { width:100% !important; }
    }

    @media(max-width:360px) {
      #gridProductos { grid-template-columns:1fr !important; }
    }

    /* Drawer filtros móvil */
    .mob-filter-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:99998; backdrop-filter:blur(3px); }
    .mob-filter-overlay.open { display:block; }
    .mob-filter-drawer { position:fixed; bottom:0; left:0; right:0; background:var(--bg-card,#fff); border-radius:22px 22px 0 0; z-index:99999; padding:0 0 30px; transform:translateY(100%); transition:transform .35s cubic-bezier(.32,.72,0,1); box-shadow:0 -8px 40px rgba(0,0,0,.15); max-height:80vh; overflow-y:auto; }
    .mob-filter-drawer.open { transform:translateY(0); }
    .mob-filter-handle { width:36px; height:4px; background:#e2e8f0; border-radius:99px; margin:14px auto 18px; }
    .mob-filter-title { font-size:16px; font-weight:800; color:var(--text-main,#0f172a); padding:0 20px 14px; border-bottom:1px solid var(--border-color,#f1f5f9); margin-bottom:16px; }
    .mob-filter-section { padding:0 20px; margin-bottom:18px; }
    .mob-filter-label { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; display:block; margin-bottom:8px; }
    .mob-filter-select { width:100%; padding:12px 16px; border:1.5px solid var(--border-color,#e2e8f0); border-radius:12px; font-size:14px; font-family:inherit; background:var(--bg-body,#f8fafc); color:var(--text-main,#1e293b); outline:none; }
    .mob-filter-apply { display:block; margin:0 20px; width:calc(100% - 40px); padding:14px; background:#0ea5e9; color:#fff; border:none; border-radius:14px; font-size:15px; font-weight:800; cursor:pointer; font-family:inherit; }
    /* Botón filtros — solo visible en móvil */
    .btn-filtros-mob { display:none !important; }
    @media(max-width:768px) { .btn-filtros-mob { display:inline-flex !important; } }

  </style>
  <script>
    if (localStorage.getItem('dark-mode') === 'true') {
      document.documentElement.classList.add('dark-mode')
    }

    function toggleDarkMode() {
      let h = document.documentElement;
      h.classList.toggle('dark-mode');
      localStorage.setItem('dark-mode', h.classList.contains('dark-mode'));
      document.getElementById('theme-icon').innerText = h.classList.contains('dark-mode') ? '☀️' : '🌙'
    }
  </script>
</head>

<body>

  <?php if (($_SESSION['rol'] ?? '') === 'admin' && $conf_nav['modo_mantenimiento'] == 1): ?>
    <div style="background:#ef4444;color:white;text-align:center;padding:10px;font-weight:bold;z-index:9999;position:relative;">
      ⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla)
      <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff;text-decoration:underline;margin-left:10px;">Desactivar</a>
    </div>
  <?php endif; ?>

  <!-- NAVBAR -->
  <nav class="navbar">
    <a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
    <div class="mobile-menu-toggle" onclick="document.querySelector('.navbar .menu').classList.toggle('open')">☰</div>
    <div class="search-container">
      <form action="index.php" method="GET" class="search-form">
        <input type="hidden" name="c" value="tienda"><input type="hidden" name="a" value="inicio">
        <input type="text" name="q" id="searchInput" placeholder="¿Qué buscas?" autocomplete="off" value="<?php echo e($_GET['q'] ?? ''); ?>">
        <span class="search-icon">🔍</span>
      </form>
      <div id="ajaxResults"></div>
    </div>
    <div class="menu">
      <div class="user-dropdown">
        <button class="btn-user" style="color:#cbd5e1;font-weight:500;">Catálogo <span>▼</span></button>
        <div class="dropdown-content">
          <a href="index.php">Todas las ofertas</a>
          <?php foreach ($cats_nav as $cn): ?>
            <a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <button onclick="toggleDarkMode()" style="background:none;border:none;font-size:20px;cursor:pointer;" id="theme-icon">
        <script>
          document.write(localStorage.getItem('dark-mode') === 'true' ? '☀️' : '🌙');
        </script>
      </button>
      <?php if (!isset($_SESSION['usuario'])): ?>
        <a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
      <?php else: ?>
        <?php if ($_SESSION['rol'] === 'admin'): ?>
          <a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9;font-weight:bold;">⚙️ Admin</a>
        <?php endif; ?>
        <div class="user-dropdown">
          <button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
          <div class="dropdown-content">
            <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
            <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
            <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
            <a href="index.php?c=auth&a=salir" style="color:#ef4444!important;">🚪 Cerrar Sesión</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <!-- BANNER OFERTA -->
  <div class="oferta-banner">
    <span class="oferta-txt">🔥 <strong>Oferta del día</strong> — Envío gratis en toda tu compra</span>
    <div class="countdown-wrap">⏰ <span class="cd-box" id="cd-h">00</span><span class="cd-sep">:</span><span class="cd-box" id="cd-m">00</span><span class="cd-sep">:</span><span class="cd-box" id="cd-s">00</span></div>
    <a href="#catalogo" class="oferta-cta">Ver ofertas →</a>
  </div>

  <!-- CONTENIDO -->
  <div class="container">

    <!-- Hero banner con CTA -->
    <div class="hero-banner" <?php if (!empty($conf['hero_imagen'])) echo "style=\"background:linear-gradient(135deg,rgba(15,23,42,0.85) 0%,rgba(30,41,59,0.9) 100%),url('" . $conf['hero_imagen'] . "') center/cover;\""; ?>>
      <h1><?php echo e($conf['hero_titulo'] ?? 'Bienvenido a TechStore'); ?></h1>
      <p><?php echo nl2br(e($conf['hero_subtitulo'] ?? 'Los mejores productos al mejor precio')); ?></p>
      <div class="hero-cta-row">
        <a href="#catalogo" class="hero-btn-primary">🛍️ Ver Catálogo</a>
        <?php if (!isset($_SESSION['usuario'])): ?>
          <a href="index.php?c=auth&a=registro" class="hero-btn-secondary">✨ Crear cuenta gratis</a>
        <?php else: ?>
          <a href="index.php?c=tienda&a=misPedidos" class="hero-btn-secondary">📦 Mis Pedidos</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="layout-tienda" id="catalogo">

      <!-- SIDEBAR FILTROS -->
      <aside class="sidebar-filtros">
        <h3>Filtros de Búsqueda</h3>
        <form action="index.php" method="GET" id="formFiltros">
          <input type="hidden" name="c" value="tienda">
          <input type="hidden" name="a" value="inicio">
          <?php if (isset($_GET['q'])): ?>
            <input type="hidden" name="q" value="<?php echo e($_GET['q']); ?>">
          <?php endif; ?>

          <!-- Categoría -->
          <div class="filtro-grupo">
            <label>📌 Categoría</label>
            <div class="select-wrapper">
              <select name="cat" id="selectCat" onchange="filtrarAjax()">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $c): ?>
                  <option value="<?php echo $c['id']; ?>" <?php if (isset($_GET['cat']) && $_GET['cat'] == $c['id']) echo 'selected'; ?>>
                    <?php echo e($c['nombre']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Ordenar -->
          <div class="filtro-grupo">
            <label>↕️ Ordenar Por</label>
            <div class="select-wrapper">
              <select name="orden" id="selectOrden" onchange="filtrarAjax()">
                <option value="reciente" <?php if (($_GET['orden'] ?? '') === 'reciente')    echo 'selected'; ?>>Más Recientes</option>
                <option value="precio_asc" <?php if (($_GET['orden'] ?? '') === 'precio_asc')  echo 'selected'; ?>>Menor a Mayor Precio</option>
                <option value="precio_desc" <?php if (($_GET['orden'] ?? '') === 'precio_desc') echo 'selected'; ?>>Mayor a Menor Precio</option>
              </select>
            </div>
          </div>

          <!-- Filtro de precio con rango doble -->
          <div class="filtro-grupo">
            <label>💰 Rango de Precio</label>
            <div class="filtro-precio-wrap">
              <div class="precio-range-labels">
                <span>$<b id="labelMin"><?php echo $precio_min_sel; ?></b></span>
                <span>$<b id="labelMax"><?php echo $precio_max_sel; ?></b></span>
              </div>
              <div class="range-track" id="rangeTrack">
                <div class="range-fill" id="rangeFill"></div>
                <div class="thumb-min" id="thumbMin"></div>
                <div class="thumb-max" id="thumbMax"></div>
                <input type="range" class="range-input" id="rangeMin"
                  min="<?php echo $precio_min_global; ?>"
                  max="<?php echo $precio_max_global; ?>"
                  value="<?php echo $precio_min_sel; ?>"
                  oninput="actualizarRango()">
                <input type="range" class="range-input" id="rangeMax"
                  min="<?php echo $precio_min_global; ?>"
                  max="<?php echo $precio_max_global; ?>"
                  value="<?php echo $precio_max_sel; ?>"
                  oninput="actualizarRango()">
              </div>
              <input type="hidden" name="pmin" id="inputPmin" value="<?php echo $precio_min_sel; ?>">
              <input type="hidden" name="pmax" id="inputPmax" value="<?php echo $precio_max_sel; ?>">
              <div class="precio-btns">
                <button type="submit" class="btn-precio-apply">Aplicar</button>
                <button type="button" class="btn-precio-reset" onclick="resetPrecio()">✕</button>
              </div>
            </div>
          </div>

        </form>
      </aside>

      <!-- CONTENIDO PRINCIPAL -->
      <main class="contenido-principal">

        <!-- Category chips (scroll horizontal) -->
        <div class="cat-chips-wrap">
          <button class="cat-chip <?php echo (!isset($_GET['cat'])||$_GET['cat']==0)?'active':''; ?>" onclick="seleccionarChip(0,this)">✨ Todos</button>
          <?php foreach($categorias as $c): ?>
          <button class="cat-chip <?php echo (isset($_GET['cat'])&&$_GET['cat']==$c['id'])?'active':''; ?>" onclick="seleccionarChip(<?php echo $c['id'];?>,this)"><?php echo e($c['nombre']);?></button>
          <?php endforeach; ?>
          <button class="cat-chip btn-filtros-mob" style="background:#0f172a;border-color:#0f172a;color:#fff;" onclick="abrirFiltrosMobile()">⚙️ Filtros</button>
        </div>

        <!-- Filtros activos -->
        <div class="active-filters" id="activeFilters"></div>

        <!-- Barra resultados -->
        <div class="resultados-bar-new">
          <h2 class="titulo-seccion" style="margin:0;">Descubre lo Nuevo</h2>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <span class="resultados-count" id="contadorResultados">
              <b id="numResultados"><?php echo $total_productos; ?></b> producto<?php echo $total_productos!==1?'s':''; ?> encontrado<?php echo $total_productos!==1?'s':''; ?>
            </span>
            <div class="view-toggle">
              <button class="vbtn active" id="btnGrid" onclick="setView('grid')" title="Cuadrícula">⊞</button>
              <button class="vbtn" id="btnList" onclick="setView('list')" title="Lista">☰</button>
            </div>
          </div>
        </div>

        <?php if (empty($productos)): ?>
          <div class="empty-state">
            <span class="icon">🔍</span>
            <h3>No hay productos</h3>
            <p>Intenta buscando otra categoría o término.</p>
          </div>
        <?php endif; ?>

        <div class="grid-productos" id="gridProductos">
          <?php foreach ($productos as $p):
            // Calcular % descuento
            $descuento = 0;
            if (!empty($p['precio_anterior']) && $p['precio_anterior'] > $p['precio']) {
              $descuento = round((1 - $p['precio'] / $p['precio_anterior']) * 100);
            }
          ?>
            <div class="producto-card"
              data-precio="<?php echo $p['precio']; ?>"
              data-nombre="<?php echo strtolower(e($p['nombre'])); ?>">

              <div class="badge-wrap">
                <?php if ($p['stock'] > 0 && $p['stock'] <= 5): ?><span class="badge-hot">🔥 Últimos <?php echo $p['stock']; ?></span><?php endif; ?>
                <?php if ($descuento > 0): ?><span class="badge-sale">-<?php echo $descuento; ?>%</span><?php endif; ?>
              </div>

              <!-- Wishlist -->
              <div class="wishlist-heart" onclick="toggleFav(<?php echo $p['id']; ?>, this)" title="Favoritos"
                style="color:<?php echo (!empty($p['es_favorito'])) ? '#ef4444' : '#cbd5e1'; ?>;">
                <?php echo (!empty($p['es_favorito'])) ? '❤️' : '🤍'; ?>
              </div>

              <a href="index.php?c=tienda&a=producto&id=<?php echo $p['id']; ?>" style="text-decoration:none;color:inherit;display:block;">
                <img src="<?php echo e($p['imagen']); ?>" alt="<?php echo e($p['nombre']); ?>" loading="lazy">
                <div class="producto-info">
                  <span class="badge-cat"><?php echo e($p['categoria'] ?? 'General'); ?></span>
                  <h3><?php echo e($p['nombre']); ?></h3>
              </a>

              <!-- Estrellas -->
              <div class="estrellas">
                <?php $prom = round($p['promedio_estrellas'] ?? 0);
                for ($i = 1; $i <= 5; $i++) echo ($i <= $prom) ? '⭐' : '<span style="color:#cbd5e1;">★</span>'; ?>
                <small style="color:var(--text-muted);">(<?php echo $p['total_resenas'] ?? 0; ?>)</small>
              </div>

              <!-- Precio -->
              <div class="precio">
                <div>
                  <?php if ($descuento > 0): ?>
                    <del style="color:var(--text-muted);font-size:14px;margin-right:5px;">$<?php echo number_format($p['precio_anterior'], 2); ?></del>
                  <?php endif; ?>
                  <span style="font-size:20px;font-weight:900;color:#0ea5e9;">$<?php echo number_format($p['precio'], 2); ?></span>
                </div>
                <small style="color:var(--text-muted);font-size:12px;">
                  <?php if ($p['stock'] > 0): ?>
                    <span style="color:#10b981;">● En stock</span>
                  <?php else: ?>
                    <span style="color:#ef4444;">● Agotado</span>
                  <?php endif; ?>
                </small>
              </div>

              <!-- Cantidad + Botón -->
              <?php if ($p['stock'] > 0): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                  <div style="display:flex;align-items:center;border:1px solid var(--border-color);border-radius:8px;overflow:hidden;background:var(--bg-body);">
                    <button onclick="cambiarCantidad(<?php echo $p['id']; ?>,-1)" style="background:none;border:none;width:32px;height:32px;font-size:18px;cursor:pointer;color:var(--text-main);line-height:1;">−</button>
                    <span id="qty-<?php echo $p['id']; ?>" style="min-width:28px;text-align:center;font-weight:700;font-size:15px;color:var(--text-main);">1</span>
                    <button onclick="cambiarCantidad(<?php echo $p['id']; ?>,1,<?php echo $p['stock']; ?>)" style="background:none;border:none;width:32px;height:32px;font-size:18px;cursor:pointer;color:var(--text-main);line-height:1;">+</button>
                  </div>
                  <button class="btn-comprar" id="btn-<?php echo $p['id']; ?>" onclick="agregarAlCarrito(<?php echo $p['id']; ?>)" style="flex:1;margin:0;">
                    🛒 Añadir al Carrito
                  </button>
                </div>
              <?php else: ?>
                <button class="btn-comprar" style="background:#94a3b8;cursor:not-allowed;" disabled>🚫 Agotado</button>
              <?php endif; ?>

            </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Sin resultados del filtro de precio -->
    <div id="sinResultadosPrecio" style="display:none;" class="empty-state">
      <span class="icon">💸</span>
      <h3>Sin productos en ese rango</h3>
      <p>Intenta ampliar el rango de precio.</p>
    </div>

    </main>
  </div><!-- /layout-tienda -->
  </div><!-- /container -->

  <!-- FOOTER -->
  <footer class="footer">
    <div class="footer-grid">
      <div>
        <h4>TechStore</h4>
        <p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p>
      </div>
      <div>
        <h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a>
      </div>
      <div>
        <h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a>
      </div>
      <div>
        <h4>Contacto Seguro</h4>
        <p>📧 soporte@techstore.com</p>
        <p>📍 San Salvador, El Salvador</p>
        <p>🛡️ Sitio verificado.</p>
      </div>
    </div>
    <div class="footer-bottom">&copy; <?php echo date('Y'); ?> TechStore. Todos los derechos reservados.</div>
  </footer>

  <!-- FLOTANTES -->
  <a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank" title="Contactar Soporte">💬</a>
  <button onclick="abrirSideCart()" class="cart-floating" style="border:none;cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito'] ?? []); ?></div></button>
  <div id="custom-popup" class="modal-overlay">
    <div class="modal-contenido">
      <h3 id="popup-titulo"></h3>
      <div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button>
    </div>
  </div>
  <div id="toast-container"></div>
  <div id="cart-overlay-bg" class="cart-overlay-bg" onclick="cerrarSideCart()"></div>
  <div id="side-cart-menu" class="side-cart-menu">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border-color);padding-bottom:15px;margin-bottom:15px;">
      <h2 style="color:var(--text-main);font-size:22px;">Mi Carrito 🛒</h2>
      <button onclick="cerrarSideCart()" style="background:none;border:none;font-size:24px;cursor:pointer;color:var(--text-muted);">✖</button>
    </div>
    <div id="side-cart-items" style="flex:1;overflow-y:auto;padding-right:10px;"></div>
    <div id="side-cart-footer" style="display:none;border-top:1px solid var(--border-color);padding-top:20px;margin-top:15px;">
      <div style="display:flex;justify-content:space-between;margin-bottom:15px;font-size:20px;font-weight:bold;color:var(--text-main);"><span>Total:</span><span id="side-cart-total">$0.00</span></div>
      <p style="text-align:center;color:#10b981;font-weight:bold;font-size:13px;margin-bottom:10px;">¡Envío Gratis Incluido! 🚚</p>
      <a href="index.php?c=tienda&a=checkout" class="btn-submit" style="text-align:center;text-decoration:none;display:block;padding:15px;">Proceder al Checkout 🔒</a>
    </div>
  </div>

  <script>
    // ── Rango de precio dual ──────────────────────────────────────────────────
    function actualizarRango() {
      let min = parseInt(document.getElementById('rangeMin').value);
      let max = parseInt(document.getElementById('rangeMax').value);
      let minG = parseInt(document.getElementById('rangeMin').min);
      let maxG = parseInt(document.getElementById('rangeMax').max);
      if (min > max) {
        let t = min;
        min = max;
        max = t;
      }
      document.getElementById('labelMin').textContent = min;
      document.getElementById('labelMax').textContent = max;
      document.getElementById('inputPmin').value = min;
      document.getElementById('inputPmax').value = max;
      let pct1 = ((min - minG) / (maxG - minG)) * 100;
      let pct2 = ((max - minG) / (maxG - minG)) * 100;
      document.getElementById('rangeFill').style.left = pct1 + '%';
      document.getElementById('rangeFill').style.width = (pct2 - pct1) + '%';
      document.getElementById('thumbMin').style.left = pct1 + '%';
      document.getElementById('thumbMax').style.left = pct2 + '%';
      filtrarPorPrecioLocal(min, max);
    }

    function resetPrecio() {
      let minG = parseInt(document.getElementById('rangeMin').min);
      let maxG = parseInt(document.getElementById('rangeMax').max);
      document.getElementById('rangeMin').value = minG;
      document.getElementById('rangeMax').value = maxG;
      actualizarRango();
    }

    // Filtro de precio en tiempo real (sin reload)
    function filtrarPorPrecioLocal(min, max) {
      let cards = document.querySelectorAll('#gridProductos .producto-card');
      let visible = 0;
      cards.forEach(card => {
        let precio = parseFloat(card.dataset.precio);
        let ok = precio >= min && precio <= max;
        card.classList.toggle('hidden-price', !ok);
        if (ok) visible++;
      });
      document.getElementById('numResultados').textContent = visible;
      document.getElementById('sinResultadosPrecio').style.display = visible === 0 ? 'block' : 'none';
    }

    // Inicializar rango al cargar
    document.addEventListener('DOMContentLoaded', () => {
      actualizarRango();
    });

    // ── Contador de cantidad ──────────────────────────────────────────────────
    function cambiarCantidad(id, delta, maxStock = 99) {
      let span = document.getElementById('qty-' + id);
      let val = parseInt(span.textContent) + delta;
      if (val < 1) val = 1;
      if (val > maxStock) val = maxStock;
      span.textContent = val;
    }

    // ── Agregar al carrito con cantidad y feedback visual ─────────────────────
    function agregarAlCarrito(id) {
      let btn = document.getElementById('btn-' + id);
      if (!btn || btn.classList.contains('agregado')) return;
      let qty = parseInt(document.getElementById('qty-' + id)?.textContent || '1');
      let original = btn.innerHTML;
      btn.innerHTML = '⏳ Agregando...';
      btn.style.opacity = '0.7';

      fetch('index.php?c=tienda&a=agregar&id=' + id + '&qty=' + qty, {
          method: 'POST'
        })
        .then(r => r.json())
        .then(d => {
          btn.innerHTML = '✅ ¡Agregado!';
          btn.classList.add('agregado');
          actualizarSideCart();
          mostrarToast(qty > 1 ? qty + ' unidades añadidas al carrito' : 'Producto añadido al carrito', '🛒');
          // Resetear cantidad a 1 después de agregar
          let qtySpan = document.getElementById('qty-' + id);
          if (qtySpan) qtySpan.textContent = '1';
          setTimeout(() => {
            btn.innerHTML = original;
            btn.classList.remove('agregado');
            btn.style.opacity = '1';
          }, 2000);
        }).catch(() => {
          btn.innerHTML = original;
          btn.style.opacity = '1';
        });
    }

    // ── Wishlist ──────────────────────────────────────────────────────────────
    function toggleFav(id, btn) {
      fetch('index.php?c=tienda&a=toggleFavoritoAjax&id=' + id).then(r => r.json()).then(d => {
        if (d.status === 'login') {
          window.location.href = 'index.php?c=auth&a=login'
        } else if (d.status === 'agregado') {
          btn.innerText = '❤️';
          btn.style.color = '#ef4444';
          mostrarToast('Guardado en favoritos', '❤️')
        } else {
          btn.innerText = '🤍';
          btn.style.color = '#cbd5e1';
          mostrarToast('Eliminado de favoritos', '💔')
        }
      });
    }

    // ── Search AJAX ───────────────────────────────────────────────────────────
    document.getElementById('searchInput')?.addEventListener('input', function(e) {
      let q = e.target.value,
        resBox = document.getElementById('ajaxResults');
      if (q.length < 2) {
        resBox.style.display = 'none';
        return
      }
      fetch('index.php?c=tienda&a=buscarAjax&q=' + q).then(r => r.json()).then(data => {
        if (data.length > 0) {
          let html = '';
          data.forEach(p => {
            html += `<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`
          });
          resBox.innerHTML = html;
          resBox.style.display = 'block'
        } else {
          resBox.style.display = 'none'
        }
      });
    });
    document.addEventListener('click', e => {
      if (e.target.id !== 'searchInput') {
        let r = document.getElementById('ajaxResults');
        if (r) r.style.display = 'none'
      }
    });

    // ── Toast ─────────────────────────────────────────────────────────────────
    function mostrarToast(m, i = '✅') {
      let c = document.getElementById('toast-container'),
        t = document.createElement('div');
      t.className = 'toast';
      t.innerHTML = `<span style="font-size:20px;">${i}</span> <span>${m}</span>`;
      c.appendChild(t);
      setTimeout(() => t.classList.add('show'), 10);
      setTimeout(() => {
        t.classList.remove('show');
        setTimeout(() => t.remove(), 300)
      }, 3000)
    }

    // ── Side cart ─────────────────────────────────────────────────────────────
    function abrirSideCart() {
      document.getElementById('side-cart-menu').classList.add('open');
      document.getElementById('cart-overlay-bg').classList.add('open');
      actualizarSideCart()
    }

    function cerrarSideCart() {
      document.getElementById('side-cart-menu').classList.remove('open');
      document.getElementById('cart-overlay-bg').classList.remove('open')
    }

    function actualizarSideCart() {
      fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r => r.json()).then(d => {
        document.getElementById('side-cart-items').innerHTML = d.html;
        document.getElementById('side-cart-total').innerText = '$' + d.total;
        document.getElementById('cart-count').innerText = d.count;
        document.getElementById('side-cart-footer').style.display = d.count > 0 ? 'block' : 'none'
      })
    }

    function removerCarrito(k) {
      fetch('index.php?c=tienda&a=removerCarritoAjax&k=' + k).then(r => r.json()).then(() => {
        actualizarSideCart();
        mostrarToast('Producto removido', '🗑️')
      })
    }

    // ── Filtro AJAX (categoría + orden sin recargar) ──────────────────────────
    function filtrarAjax() {
      let cat   = document.getElementById('selectCat').value;
      let orden = document.getElementById('selectOrden').value;
      let q     = document.getElementById('searchInput')?.value || '';
      let grid  = document.getElementById('gridProductos');
      let contador = document.getElementById('numResultados');

      // Skeleton loader premium
      let skeletons = '';
      for(let i=0; i<8; i++) {
        skeletons += `<div class="skeleton-card"><div class="skeleton-img"></div><div style="padding:14px;"><div class="skeleton-line" style="width:40%;height:9px;"></div><div class="skeleton-line" style="width:85%;height:13px;"></div><div class="skeleton-line" style="width:55%;height:13px;"></div><div class="skeleton-line" style="width:45%;height:17px;margin-top:4px;"></div><div class="skeleton-btn"></div></div></div>`;
      }
      grid.innerHTML = skeletons;
      grid.style.pointerEvents = 'none';

      let url = 'index.php?c=tienda&a=filtrarAjax&cat=' + cat + '&orden=' + orden + '&q=' + encodeURIComponent(q);

      fetch(url)
        .then(r => r.json())
        .then(d => {
          grid.innerHTML = d.html;
          grid.style.pointerEvents = '';

          // Actualizar contador
          contador.textContent = d.total;

          // Actualizar URL sin recargar (para que el back funcione bien)
          let params = new URLSearchParams(window.location.search);
          params.set('cat', cat);
          params.set('orden', orden);
          if(q) params.set('q', q); else params.delete('q');
          history.replaceState(null, '', '?' + params.toString());

          // Actualizar rango de precios con los nuevos productos
          let minInput = document.getElementById('rangeMin');
          let maxInput = document.getElementById('rangeMax');
          if(minInput && maxInput) {
            minInput.min = d.precio_min_global;
            minInput.max = d.precio_max_global;
            minInput.value = d.precio_min_global;
            maxInput.min = d.precio_min_global;
            maxInput.max = d.precio_max_global;
            maxInput.value = d.precio_max_global;
            actualizarRango();
          }

          // Sin resultados
          document.getElementById('sinResultadosPrecio').style.display = d.total === 0 ? 'block' : 'none';
        })
        .catch(() => {
          grid.style.opacity = '1';
          grid.style.pointerEvents = '';
          mostrarToast('Error al cargar productos', '❌');
        });
    }

    // ── Countdown ────────────────────────────────────────────────────────────
    (function(){
      const fin = new Date(); fin.setHours(23,59,59,0);
      function tick(){
        const d=Math.max(0,fin-new Date());
        const p=n=>String(Math.floor(n)).padStart(2,'0');
        const hEl=document.getElementById('cd-h'),mEl=document.getElementById('cd-m'),sEl=document.getElementById('cd-s');
        if(hEl) hEl.textContent=p(d/3600000);
        if(mEl) mEl.textContent=p((d%3600000)/60000);
        if(sEl) sEl.textContent=p((d%60000)/1000);
      }
      tick(); setInterval(tick,1000);
    })();

    // ── Toggle vista ─────────────────────────────────────────────────────────
    function setView(tipo){
      const g=document.getElementById('gridProductos');
      if(!g) return;
      const bg=document.getElementById('btnGrid'),bl=document.getElementById('btnList');
      if(tipo==='list'){ g.classList.add('list-view'); bl?.classList.add('active'); bg?.classList.remove('active'); }
      else { g.classList.remove('list-view'); bg?.classList.add('active'); bl?.classList.remove('active'); }
      localStorage.setItem('ts_view',tipo);
    }
    document.addEventListener('DOMContentLoaded',()=>{ if(localStorage.getItem('ts_view')==='list') setView('list'); });

    // ── Category chips ────────────────────────────────────────────────────────
    function seleccionarChip(catId, el){
      document.querySelectorAll('.cat-chip').forEach(c=>c.classList.remove('active'));
      el.classList.add('active');
      const sel=document.getElementById('selectCat');
      if(sel){ sel.value=catId; filtrarAjax(); }
      actualizarFiltrosActivos();
    }

    // ── Filtros activos ───────────────────────────────────────────────────────
    function actualizarFiltrosActivos(){
      const wrap=document.getElementById('activeFilters'); if(!wrap) return;
      wrap.innerHTML='';
      const cat=document.getElementById('selectCat');
      const orden=document.getElementById('selectOrden');
      const pmin=document.getElementById('inputPmin');
      const pmax=document.getElementById('inputPmax');
      const rMin=document.getElementById('rangeMin');
      const rMax=document.getElementById('rangeMax');
      let hay=false;
      if(cat&&cat.value!='0'){ hay=true; wrap.innerHTML+=`<span class="af-tag">📌 ${cat.options[cat.selectedIndex].text} <button onclick="quitarFiltro('cat')">×</button></span>`; }
      if(orden&&orden.value!=='reciente'){ hay=true; wrap.innerHTML+=`<span class="af-tag">↕️ ${orden.options[orden.selectedIndex].text} <button onclick="quitarFiltro('orden')">×</button></span>`; }
      if(pmin&&rMin&&pmin.value!=rMin.min){ hay=true; wrap.innerHTML+=`<span class="af-tag">💰 Desde $${pmin.value} <button onclick="quitarFiltro('pmin')">×</button></span>`; }
      if(pmax&&rMax&&pmax.value!=rMax.max){ hay=true; wrap.innerHTML+=`<span class="af-tag">💰 Hasta $${pmax.value} <button onclick="quitarFiltro('pmax')">×</button></span>`; }
      if(hay) wrap.insertAdjacentHTML('afterbegin','<span class="af-label">Activos:</span>');
    }
    function quitarFiltro(tipo){
      if(tipo==='cat'){ const s=document.getElementById('selectCat'); if(s) s.value='0'; document.querySelectorAll('.cat-chip').forEach((c,i)=>c.classList.toggle('active',i===0)); }
      if(tipo==='orden'){ const s=document.getElementById('selectOrden'); if(s) s.value='reciente'; }
      if(tipo==='pmin'||tipo==='pmax') resetPrecio();
      filtrarAjax(); actualizarFiltrosActivos();
    }
    document.addEventListener('DOMContentLoaded',()=>{
      actualizarFiltrosActivos();
      ['selectCat','selectOrden'].forEach(id=>{ const el=document.getElementById(id); if(el) el.addEventListener('change',actualizarFiltrosActivos); });
    });

    // ── Drawer filtros móvil ──────────────────────────────────────────────────
    function abrirFiltrosMobile(){ document.getElementById('mobFilterDrawer')?.classList.add('open'); document.getElementById('mobFilterOverlay')?.classList.add('open'); }
    function cerrarFiltrosMobile(){ document.getElementById('mobFilterDrawer')?.classList.remove('open'); document.getElementById('mobFilterOverlay')?.classList.remove('open'); }
    function aplicarFiltrosMobile(){
      const cat=document.getElementById('mobCatSelect')?.value;
      const orden=document.getElementById('mobOrdenSelect')?.value;
      const sC=document.getElementById('selectCat'); const sO=document.getElementById('selectOrden');
      if(sC&&cat) sC.value=cat;
      if(sO&&orden) sO.value=orden;
      document.querySelectorAll('.cat-chip').forEach(c=>{ const m=c.getAttribute('onclick')?.match(/\d+/)?.[0]||'0'; c.classList.toggle('active',m===cat); });
      cerrarFiltrosMobile(); filtrarAjax(); actualizarFiltrosActivos();
    }

    // ── Scroll memory ─────────────────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', () => {
      let s = sessionStorage.getItem('scrollpos_' + window.location.href);
      if (s) window.scrollTo(0, s)
    });
    window.addEventListener('beforeunload', () => {
      sessionStorage.setItem('scrollpos_' + window.location.href, window.scrollY)
    });
  </script>
  <!-- Drawer filtros móvil -->
  <div class="mob-filter-overlay" id="mobFilterOverlay" onclick="cerrarFiltrosMobile()"></div>
  <div class="mob-filter-drawer" id="mobFilterDrawer">
    <div class="mob-filter-handle"></div>
    <div class="mob-filter-title">⚙️ Filtros y Orden</div>
    <div class="mob-filter-section">
      <span class="mob-filter-label">📌 Categoría</span>
      <select class="mob-filter-select" id="mobCatSelect">
        <option value="0">Todas las categorías</option>
        <?php foreach($categorias as $c): ?>
          <option value="<?php echo $c['id'];?>" <?php if(isset($_GET['cat'])&&$_GET['cat']==$c['id']) echo 'selected';?>><?php echo e($c['nombre']);?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mob-filter-section">
      <span class="mob-filter-label">↕️ Ordenar</span>
      <select class="mob-filter-select" id="mobOrdenSelect">
        <option value="reciente" <?php if(($_GET['orden']??'')==='reciente') echo 'selected';?>>Más Recientes</option>
        <option value="precio_asc" <?php if(($_GET['orden']??'')==='precio_asc') echo 'selected';?>>Menor a Mayor</option>
        <option value="precio_desc" <?php if(($_GET['orden']??'')==='precio_desc') echo 'selected';?>>Mayor a Menor</option>
      </select>
    </div>
    <button class="mob-filter-apply" onclick="aplicarFiltrosMobile()">✓ Aplicar Filtros</button>
  </div>

  <?php require_once 'views/partials/chatbot_widget.php'; ?>
  <script src="assets/js/app.js?v=1.0.1"></script>

</body>

</html>