<?php
$seo_title = 'Mis Favoritos — TechStore';
require_once 'config/helper.php';
require_once 'views/layout/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
.fav-page { max-width: 1100px; margin: 0 auto; padding: 36px 20px 80px; font-family: 'DM Sans', sans-serif; }

/* ── Header ── */
.fav-header {
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 16px; margin-bottom: 32px;
  animation: fadeUp .4s ease both;
}
.fav-header-left h1 {
  font-size: 30px; font-weight: 900; color: var(--text-main, #0f172a);
  margin: 0 0 4px; display: flex; align-items: center; gap: 10px;
}
.fav-header-left p { font-size: 14px; color: #94a3b8; margin: 0; font-weight: 500; }
.fav-count-badge {
  background: linear-gradient(135deg, #ef4444, #f97316);
  color: #fff; font-size: 12px; font-weight: 800;
  padding: 4px 12px; border-radius: 99px;
  display: inline-flex; align-items: center; gap: 5px;
}
.fav-clear-btn {
  padding: 10px 20px; border-radius: 12px;
  border: 1.5px solid #fee2e2; background: #fff1f2;
  color: #ef4444; font-size: 13px; font-weight: 700;
  cursor: pointer; font-family: 'DM Sans', sans-serif;
  transition: all .2s; display: flex; align-items: center; gap: 6px;
}
.fav-clear-btn:hover { background: #fecaca; border-color: #ef4444; }
.dark-mode .fav-clear-btn { background: rgba(239,68,68,.1); border-color: rgba(239,68,68,.3); }

/* ── Sort/filter bar ── */
.fav-toolbar {
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 24px; flex-wrap: wrap;
  animation: fadeUp .4s .08s ease both;
}
.fav-sort-btn {
  padding: 8px 16px; border-radius: 99px;
  border: 1.5px solid var(--border-color, #e2e8f0);
  background: var(--bg-card, #fff);
  font-size: 12px; font-weight: 700;
  color: #64748b; cursor: pointer;
  font-family: 'DM Sans', sans-serif; transition: all .2s;
}
.fav-sort-btn.active, .fav-sort-btn:hover {
  border-color: #ef4444; color: #ef4444; background: #fff1f2;
}
.dark-mode .fav-sort-btn.active, .dark-mode .fav-sort-btn:hover { background: rgba(239,68,68,.1); }
.fav-search {
  margin-left: auto;
  padding: 8px 16px; border-radius: 99px;
  border: 1.5px solid var(--border-color, #e2e8f0);
  background: var(--bg-card, #fff);
  font-size: 13px; font-family: 'DM Sans', sans-serif;
  color: var(--text-main, #1e293b); outline: none;
  min-width: 200px; transition: border-color .2s;
}
.fav-search:focus { border-color: #ef4444; }
@media(max-width:600px) { .fav-search { min-width: 100%; } }

/* ── Grid ── */
.fav-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 20px;
}
@media(max-width:520px) { .fav-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } }
@media(max-width:340px) { .fav-grid { grid-template-columns: 1fr; } }

/* ── Card ── */
.fav-card {
  background: var(--bg-card, #fff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: 18px; overflow: hidden;
  position: relative; transition: all .25s;
  animation: fadeUp .4s ease both;
  display: flex; flex-direction: column;
}
.fav-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 16px 40px rgba(0,0,0,.1);
  border-color: rgba(239,68,68,.3);
}
.fav-card.removing {
  animation: removeCard .4s ease forwards;
}
@keyframes removeCard {
  to { opacity: 0; transform: scale(.85) translateY(10px); }
}

/* Imagen */
.fav-img-wrap { position: relative; overflow: hidden; background: #f8fafc; }
.fav-img-wrap a { display: block; }
.fav-img-wrap img {
  width: 100%; height: 200px; object-fit: cover;
  transition: transform .4s ease;
  display: block;
}
.fav-card:hover .fav-img-wrap img { transform: scale(1.04); }
@media(max-width:520px) { .fav-img-wrap img { height: 150px; } }

/* Botón quitar favorito */
.fav-heart-btn {
  position: absolute; top: 10px; right: 10px;
  width: 36px; height: 36px; border-radius: 50%;
  background: rgba(255,255,255,.92);
  border: none; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; transition: all .2s;
  box-shadow: 0 2px 8px rgba(0,0,0,.12);
  backdrop-filter: blur(4px);
  z-index: 2;
}
.fav-heart-btn:hover { transform: scale(1.15); background: #fff1f2; }
.dark-mode .fav-heart-btn { background: rgba(15,23,42,.85); }

/* Badges sobre imagen */
.fav-badges { position: absolute; top: 10px; left: 10px; display: flex; flex-direction: column; gap: 5px; z-index: 2; }
.fav-tag {
  font-size: 10px; font-weight: 800; padding: 3px 8px;
  border-radius: 6px; color: #fff; white-space: nowrap;
}
.fav-tag.hot { background: #ef4444; }
.fav-tag.sale { background: #f59e0b; }
.fav-tag.new { background: #0ea5e9; }

/* Info */
.fav-info { padding: 14px 16px 16px; flex: 1; display: flex; flex-direction: column; }
.fav-cat {
  font-size: 10px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .5px; color: #0ea5e9; margin-bottom: 5px;
}
.fav-name {
  font-size: 14px; font-weight: 700;
  color: var(--text-main, #1e293b);
  line-height: 1.4; margin-bottom: 8px;
  display: -webkit-box; -webkit-line-clamp: 2;
  -webkit-box-orient: vertical; overflow: hidden;
}
/* Estrellas */
.fav-stars { display: flex; align-items: center; gap: 3px; margin-bottom: 10px; }
.fav-stars span { font-size: 11px; }
.fav-stars .cnt { font-size: 11px; color: #94a3b8; font-weight: 600; }

/* Precio */
.fav-price-row {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 12px; margin-top: auto;
}
.fav-price { font-size: 20px; font-weight: 900; color: #0ea5e9; }
.fav-price-old { font-size: 12px; color: #94a3b8; text-decoration: line-through; margin-top: 1px; }
.fav-discount {
  background: #fef3c7; color: #92400e;
  font-size: 11px; font-weight: 800;
  padding: 2px 7px; border-radius: 6px;
}

/* Stock */
.fav-stock { font-size: 11px; font-weight: 700; margin-bottom: 10px; }
.fav-stock.ok { color: #10b981; }
.fav-stock.low { color: #f59e0b; }
.fav-stock.out { color: #ef4444; }

/* Botones acción */
.fav-actions { display: flex; gap: 8px; }
.fav-btn-cart {
  flex: 1; padding: 10px;
  background: linear-gradient(135deg, #0ea5e9, #0284c7);
  color: #fff; border: none; border-radius: 10px;
  font-size: 12px; font-weight: 800; cursor: pointer;
  font-family: 'DM Sans', sans-serif; transition: all .2s;
  display: flex; align-items: center; justify-content: center; gap: 5px;
}
.fav-btn-cart:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(14,165,233,.4); }
.fav-btn-cart:disabled { background: #cbd5e1; cursor: not-allowed; transform: none; box-shadow: none; }
.fav-btn-view {
  width: 38px; border-radius: 10px;
  border: 1.5px solid var(--border-color, #e2e8f0);
  background: var(--bg-card, #fff);
  color: #64748b; font-size: 14px; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  transition: all .2s; text-decoration: none; flex-shrink: 0;
}
.fav-btn-view:hover { border-color: #0ea5e9; color: #0ea5e9; }

/* ── Empty state ── */
.fav-empty {
  text-align: center; padding: 80px 20px;
  animation: fadeUp .5s ease both;
}
.fav-empty-icon {
  font-size: 72px; display: block; margin-bottom: 20px;
  animation: heartbeat 1.5s ease-in-out infinite;
}
@keyframes heartbeat {
  0%,100% { transform: scale(1); }
  50% { transform: scale(1.08); }
}
.fav-empty h2 { font-size: 24px; font-weight: 800; color: var(--text-main,#0f172a); margin: 0 0 8px; }
.fav-empty p { font-size: 15px; color: #94a3b8; margin: 0 0 28px; max-width: 320px; margin-left: auto; margin-right: auto; }
.fav-explore-btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 14px 28px; border-radius: 14px;
  background: linear-gradient(135deg, #ef4444, #f97316);
  color: #fff; text-decoration: none;
  font-size: 15px; font-weight: 800;
  font-family: 'DM Sans', sans-serif;
  transition: all .2s; box-shadow: 0 4px 14px rgba(239,68,68,.35);
}
.fav-explore-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(239,68,68,.45); }

/* ── Animación ── */
@keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:translateY(0); } }

/* ── Breadcrumb ── */
.fav-breadcrumb {
  font-size: 13px; color: #94a3b8;
  display: flex; align-items: center; gap: 7px;
  margin-bottom: 20px; animation: fadeUp .3s ease both;
}
.fav-breadcrumb a { color: #0ea5e9; text-decoration: none; font-weight: 600; }
</style>

<div class="container">
<div class="fav-page">

  <!-- Breadcrumb -->
  <div class="fav-breadcrumb">
    <a href="index.php">Inicio</a> › <span>Mis Favoritos</span>
  </div>

  <?php if (empty($productos)): ?>

    <!-- Empty state -->
    <div class="fav-empty">
      <span class="fav-empty-icon">💔</span>
      <h2>Tu lista de deseos está vacía</h2>
      <p>Guarda los productos que te encanten tocando el corazón ❤️ para comprarlos cuando quieras.</p>
      <a href="index.php?c=tienda&a=inicio" class="fav-explore-btn">🛍️ Explorar Catálogo</a>
    </div>

  <?php else: ?>

    <!-- Header -->
    <div class="fav-header">
      <div class="fav-header-left">
        <h1>❤️ Mis Favoritos <span class="fav-count-badge" id="favCount">❤️ <?php echo count($productos); ?></span></h1>
        <p>Productos que guardaste para comprar después</p>
      </div>
      <button class="fav-clear-btn" onclick="confirmarLimpiar()">🗑️ Limpiar lista</button>
    </div>

    <!-- Toolbar -->
    <div class="fav-toolbar">
      <button class="fav-sort-btn active" onclick="filtrar('todos', this)">Todos</button>
      <button class="fav-sort-btn" onclick="filtrar('disponible', this)">✅ Disponibles</button>
      <button class="fav-sort-btn" onclick="filtrar('agotado', this)">🚫 Agotados</button>
      <input type="text" class="fav-search" id="favSearch" placeholder="🔍 Buscar en favoritos..." oninput="buscarFav(this.value)">
    </div>

    <!-- Grid -->
    <div class="fav-grid" id="favGrid">
      <?php foreach ($productos as $i => $p):
        $descuento = 0;
        if (!empty($p['precio_anterior']) && $p['precio_anterior'] > $p['precio'])
          $descuento = round((1 - $p['precio'] / $p['precio_anterior']) * 100);
        $prom = round($p['promedio_estrellas'] ?? 0);
        $total_res = $p['total_resenas'] ?? 0;
        $stock = $p['stock'] ?? 0;
        $delay = $i * 0.04;
      ?>
      <div class="fav-card"
        data-id="<?php echo $p['id']; ?>"
        data-nombre="<?php echo strtolower(e($p['nombre'])); ?>"
        data-stock="<?php echo $stock > 0 ? 'disponible' : 'agotado'; ?>"
        style="animation-delay:<?php echo $delay; ?>s;">

        <!-- Imagen -->
        <div class="fav-img-wrap">
          <!-- Badges -->
          <div class="fav-badges">
            <?php if ($stock > 0 && $stock <= 5): ?>
              <span class="fav-tag hot">🔥 Últimas <?php echo $stock; ?></span>
            <?php endif; ?>
            <?php if ($descuento > 0): ?>
              <span class="fav-tag sale">-<?php echo $descuento; ?>%</span>
            <?php endif; ?>
            <?php if (empty($p['precio_anterior'])): ?>
              <span class="fav-tag new">Nuevo</span>
            <?php endif; ?>
          </div>

          <!-- Botón quitar -->
          <button class="fav-heart-btn" onclick="quitarFavorito(<?php echo $p['id']; ?>, this)" title="Quitar de favoritos">❤️</button>

          <a href="index.php?c=tienda&a=producto&id=<?php echo $p['id']; ?>">
            <img src="<?php echo e($p['imagen']); ?>" alt="<?php echo e($p['nombre']); ?>" loading="lazy">
          </a>
        </div>

        <!-- Info -->
        <div class="fav-info">
          <div class="fav-cat"><?php echo e($p['categoria'] ?? 'General'); ?></div>
          <div class="fav-name"><?php echo e($p['nombre']); ?></div>

          <!-- Estrellas -->
          <div class="fav-stars">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <span><?php echo $s <= $prom ? '⭐' : '☆'; ?></span>
            <?php endfor; ?>
            <span class="cnt">(<?php echo $total_res; ?>)</span>
          </div>

          <!-- Precio -->
          <div class="fav-price-row">
            <div>
              <div class="fav-price">$<?php echo number_format($p['precio'], 2); ?></div>
              <?php if ($descuento > 0): ?>
                <div class="fav-price-old">$<?php echo number_format($p['precio_anterior'], 2); ?></div>
              <?php endif; ?>
            </div>
            <?php if ($descuento > 0): ?>
              <span class="fav-discount">-<?php echo $descuento; ?>% OFF</span>
            <?php endif; ?>
          </div>

          <!-- Stock -->
          <?php if ($stock === 0): ?>
            <div class="fav-stock out">🚫 Agotado</div>
          <?php elseif ($stock <= 5): ?>
            <div class="fav-stock low">⚡ Solo <?php echo $stock; ?> disponibles</div>
          <?php else: ?>
            <div class="fav-stock ok">✅ En stock</div>
          <?php endif; ?>

          <!-- Acciones -->
          <div class="fav-actions">
            <?php if ($stock > 0): ?>
              <button class="fav-btn-cart" onclick="agregarAlCarrito(<?php echo $p['id']; ?>)">🛒 Añadir</button>
            <?php else: ?>
              <button class="fav-btn-cart" disabled>🚫 Agotado</button>
            <?php endif; ?>
            <a href="index.php?c=tienda&a=producto&id=<?php echo $p['id']; ?>" class="fav-btn-view" title="Ver producto">👁️</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Sin resultados del filtro -->
    <div id="favNoResults" style="display:none; text-align:center; padding:50px 20px; color:#94a3b8;">
      <div style="font-size:48px; margin-bottom:12px;">🔍</div>
      <div style="font-size:16px; font-weight:700;">Sin resultados</div>
      <div style="font-size:13px; margin-top:4px;">Intenta con otro término o filtro</div>
    </div>

  <?php endif; ?>

</div><!-- /fav-page -->
</div><!-- /container -->

<script>
let filtroActivo = 'todos';

function filtrar(tipo, btn) {
  filtroActivo = tipo;
  document.querySelectorAll('.fav-sort-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  aplicarFiltros();
}

function buscarFav(q) { aplicarFiltros(q); }

function aplicarFiltros(q = null) {
  if (q === null) q = document.getElementById('favSearch')?.value || '';
  q = q.toLowerCase().trim();
  let visibles = 0;
  document.querySelectorAll('.fav-card').forEach(card => {
    const nombre = card.dataset.nombre || '';
    const stock  = card.dataset.stock || '';
    const matchQ = q === '' || nombre.includes(q);
    const matchF = filtroActivo === 'todos' || stock === filtroActivo;
    if (matchQ && matchF) { card.style.display = ''; visibles++; }
    else card.style.display = 'none';
  });
  const noRes = document.getElementById('favNoResults');
  if (noRes) noRes.style.display = visibles === 0 ? 'block' : 'none';
}

function quitarFavorito(id, btn) {
  const card = btn.closest('.fav-card');
  fetch('index.php?c=tienda&a=toggleFavoritoAjax&id=' + id)
    .then(r => r.json())
    .then(d => {
      if (d.status === 'login') { window.location.href = 'index.php?c=auth&a=login'; return; }
      card.classList.add('removing');
      setTimeout(() => {
        card.remove();
        const restantes = document.querySelectorAll('.fav-card').length;
        const badge = document.getElementById('favCount');
        if (badge) badge.textContent = '❤️ ' + restantes;
        if (restantes === 0) location.reload();
        mostrarToast('Eliminado de favoritos', '🗑️');
      }, 400);
    });
}

function confirmarLimpiar() {
  if (!confirm('¿Seguro que quieres limpiar toda tu lista de favoritos?')) return;
  const cards = [...document.querySelectorAll('.fav-card')];
  let done = 0;
  cards.forEach((card, i) => {
    setTimeout(() => {
      const id = card.dataset.id;
      fetch('index.php?c=tienda&a=toggleFavoritoAjax&id=' + id)
        .then(r => r.json())
        .then(() => {
          card.classList.add('removing');
          setTimeout(() => card.remove(), 400);
          done++;
          if (done === cards.length) setTimeout(() => location.reload(), 600);
        });
    }, i * 80);
  });
}
</script>

<?php require_once 'views/layout/footer.php'; ?>
