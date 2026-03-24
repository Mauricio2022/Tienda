<?php 
$seo_title = 'Mis Pedidos — TechStore';
require_once 'config/helper.php';
require_once 'views/layout/header.php'; 
?>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ── Wrap ── */
.mp-wrap { max-width: 860px; margin: 0 auto; padding: 36px 20px 80px; font-family: 'DM Sans', sans-serif; min-height: 60vh; }

/* ── Breadcrumb ── */
.mp-breadcrumb { font-size:13px; color:#94a3b8; display:flex; align-items:center; gap:7px; margin-bottom:20px; animation:fadeUp .3s ease both; }
.mp-breadcrumb a { color:#0ea5e9; text-decoration:none; font-weight:600; }

/* ── Stats header ── */
.mp-stats {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:14px; margin-bottom:28px;
  animation:fadeUp .4s ease both;
}
@media(max-width:600px) { .mp-stats { grid-template-columns:repeat(2,1fr); } }
.mp-stat {
  background:var(--bg-card,#fff);
  border:1px solid var(--border-color,#e2e8f0);
  border-radius:16px; padding:18px 16px;
  display:flex; flex-direction:column; gap:4px;
  transition:all .2s;
}
.mp-stat:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,.07); }
.mp-stat-val { font-size:26px; font-weight:900; line-height:1; }
.mp-stat-lbl { font-size:12px; font-weight:600; color:#94a3b8; }

/* ── Header ── */
.mp-header {
  display:flex; align-items:center; justify-content:space-between;
  flex-wrap:wrap; gap:14px; margin-bottom:22px;
  animation:fadeUp .4s .05s ease both;
}
.mp-header h2 { font-size:24px; font-weight:800; color:var(--text-main,#0f172a); margin:0; display:flex; align-items:center; gap:10px; }
.mp-header p { color:#64748b; font-size:13px; margin:4px 0 0; }

/* Filtro de estado */
.mp-filters { display:flex; align-items:center; gap:8px; overflow-x:auto; padding-bottom:4px; scrollbar-width:none; }
.mp-filters::-webkit-scrollbar { display:none; }
.mp-filter-btn {
  padding:6px 14px; border-radius:99px;
  border:1.5px solid var(--border-color,#e2e8f0);
  background:var(--bg-card,#fff); font-size:12px; font-weight:700;
  color:#64748b; cursor:pointer; white-space:nowrap;
  font-family:'DM Sans',sans-serif; transition:all .2s; flex-shrink:0;
}
.mp-filter-btn:hover, .mp-filter-btn.active { border-color:#0ea5e9; background:#0ea5e9; color:#fff; }

/* ── Tarjetas ── */
.pedido-card {
  background:var(--bg-card,#fff);
  border:1px solid var(--border-color,#e2e8f0);
  border-radius:20px; margin-bottom:16px; overflow:hidden;
  transition:box-shadow .25s, transform .25s;
  animation:fadeUp .4s ease-out both;
}
.pedido-card:hover { box-shadow:0 12px 32px rgba(0,0,0,.09); transform:translateY(-2px); }
@keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }

/* Top */
.card-top {
  display:flex; align-items:center; justify-content:space-between;
  padding:16px 22px; border-bottom:1px solid var(--border-color,#f1f5f9);
  flex-wrap:wrap; gap:10px;
}
.card-id { font-size:17px; font-weight:800; color:#0ea5e9; }
.card-fecha { font-size:12px; color:#94a3b8; font-weight:500; }
.card-badge { padding:5px 14px; border-radius:20px; font-size:11px; font-weight:800; }
.b-pendiente  { background:#fef9c3; color:#a16207; }
.b-procesando { background:#dbeafe; color:#1d4ed8; }
.b-enviado    { background:#ede9fe; color:#5b21b6; }
.b-entregado  { background:#dcfce7; color:#15803d; }
.b-cancelado  { background:#fee2e2; color:#b91c1c; }

/* Body */
.card-body {
  display:grid;
  grid-template-columns:1fr auto;
  align-items:center;
  padding:16px 22px; gap:16px;
}
@media(max-width:600px) { .card-body { grid-template-columns:1fr; } }

.card-info { display:flex; gap:24px; flex-wrap:wrap; }
.card-info-item { display:flex; flex-direction:column; gap:3px; }
.card-info-item .lbl { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; color:#94a3b8; }
.card-info-item .val { font-size:14px; font-weight:700; color:var(--text-main,#1e293b); }
.card-total .val { font-size:20px; color:#0ea5e9; }

/* Acciones */
.card-actions { display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
@media(max-width:600px) { .card-actions { justify-content:flex-start; } }
.btn-factura  { background:#0f172a; color:#fff; border:none; padding:8px 16px; border-radius:10px; font-weight:700; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:5px; transition:all .2s; font-family:'DM Sans',sans-serif; }
.btn-factura:hover { background:#1e293b; transform:translateY(-1px); }
.btn-calificar { background:#f59e0b; color:#fff; border:none; padding:8px 16px; border-radius:10px; font-weight:700; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:5px; transition:all .2s; font-family:'DM Sans',sans-serif; }
.btn-calificar:hover { background:#d97706; transform:translateY(-1px); }

/* Progress */
.card-progress { padding:14px 22px 18px; background:var(--bg-body,#fafafa); border-top:1px solid var(--border-color,#f1f5f9); }
.progress-steps { display:flex; align-items:center; }
.step { display:flex; flex-direction:column; align-items:center; gap:4px; flex:1; position:relative; }
.step-dot { width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:800; background:#e2e8f0; color:#94a3b8; z-index:1; transition:all .3s; }
.step-dot.done   { background:#10b981; color:#fff; box-shadow:0 0 0 4px #dcfce7; }
.step-dot.active { background:#0ea5e9; color:#fff; box-shadow:0 0 0 4px #dbeafe; }
.step-lbl { font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.4px; text-align:center; }
.step-lbl.done   { color:#10b981; }
.step-lbl.active { color:#0ea5e9; }
.step::before { content:''; position:absolute; top:14px; right:50%; width:100%; height:2px; background:#e2e8f0; z-index:0; }
.step:first-child::before { display:none; }
.step.done::before   { background:#10b981; }
.step.active::before { background:linear-gradient(to right,#10b981,#0ea5e9); }

/* Cancelado bar */
.card-cancel-bar { padding:10px 22px 14px; background:#fff5f5; border-top:1px solid #fee2e2; display:flex; align-items:center; gap:8px; font-size:13px; color:#b91c1c; font-weight:600; }

/* Fecha actualización */
.card-updated { font-size:11px; color:#0ea5e9; font-weight:600; display:inline-flex; align-items:center; gap:4px; }

/* ── Empty state ── */
.mp-empty { text-align:center; padding:70px 20px; background:var(--bg-card,#fff); border-radius:20px; border:1px solid var(--border-color,#e2e8f0); animation:fadeUp .5s ease both; }
.mp-empty-icon { font-size:64px; display:block; margin-bottom:16px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }
.mp-empty h3 { font-size:20px; font-weight:800; color:var(--text-main,#0f172a); margin:0 0 8px; }
.mp-empty p { color:#64748b; margin:0 0 24px; }
.btn-ir { background:#0ea5e9; color:#fff; padding:13px 28px; border-radius:12px; text-decoration:none; font-weight:700; font-size:15px; display:inline-block; transition:all .2s; box-shadow:0 4px 14px rgba(14,165,233,.35); }
.btn-ir:hover { background:#0284c7; transform:translateY(-2px); }

/* ── Modales ── */
.mod-overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,.8); z-index:999999; align-items:center; justify-content:center; backdrop-filter:blur(5px); }
.mod-box { background:var(--bg-card,#fff); width:95%; max-width:560px; border-radius:22px; overflow:hidden; box-shadow:0 30px 70px rgba(0,0,0,.35); max-height:92vh; overflow-y:auto; animation:modalIn .3s cubic-bezier(.34,1.2,.64,1) both; }
@keyframes modalIn { from{opacity:0;transform:translateY(30px) scale(.96)} to{opacity:1;transform:translateY(0) scale(1)} }

/* ── Sin resultados filtro ── */
.mp-no-results { text-align:center; padding:40px 20px; color:#94a3b8; display:none; }
.mp-no-results span { font-size:36px; display:block; margin-bottom:10px; }

/* ── Print ── */
@media print {
  body * { visibility:hidden; }
  #area-impresion, #area-impresion * { visibility:visible; }
  #area-impresion { position:absolute; left:0; top:0; width:100%; }
}

/* ── Responsive ── */
@media(max-width:600px) {
  .card-top { flex-direction:column; align-items:flex-start; }
  .card-info { gap:14px; }
  .progress-steps { display:none; }
  .mp-wrap { padding:20px 14px 80px; }
}
</style>

<div class="container">
<div class="mp-wrap">

  <!-- Breadcrumb -->
  <div class="mp-breadcrumb">
    <a href="index.php">Inicio</a> › <span>Mis Pedidos</span>
  </div>

  <?php
  // Pre-calcular stats
  $total_gastado = 0;
  $cnt = ['pendiente'=>0,'procesando'=>0,'enviado'=>0,'entregado'=>0,'cancelado'=>0];
  foreach($pedidos as $px) {
    $ex = strtolower(trim($px['estado']));
    if($ex==='completado') $ex='entregado';
    if(isset($cnt[$ex])) $cnt[$ex]++;
    if(!in_array($ex,['cancelado'])) $total_gastado += $px['total'];
  }
  ?>

  <?php if (!empty($pedidos)): ?>
  <!-- Stats -->
  <div class="mp-stats">
    <div class="mp-stat">
      <span class="mp-stat-val" style="color:#0ea5e9;"><?= count($pedidos) ?></span>
      <span class="mp-stat-lbl">📦 Total pedidos</span>
    </div>
    <div class="mp-stat">
      <span class="mp-stat-val" style="color:#10b981;">$<?= number_format($total_gastado,2) ?></span>
      <span class="mp-stat-lbl">💰 Total gastado</span>
    </div>
    <div class="mp-stat">
      <span class="mp-stat-val" style="color:#f59e0b;"><?= $cnt['pendiente']+$cnt['procesando'] ?></span>
      <span class="mp-stat-lbl">⏳ En proceso</span>
    </div>
    <div class="mp-stat">
      <span class="mp-stat-val" style="color:#6366f1;"><?= $cnt['entregado'] ?></span>
      <span class="mp-stat-lbl">✅ Entregados</span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Header + Filtros -->
  <div class="mp-header">
    <div>
      <h2>📦 Mis Pedidos</h2>
      <p>Historial completo de tus compras en TechStore</p>
    </div>
  </div>

  <?php if (!empty($pedidos)): ?>
  <!-- Filtros de estado -->
  <div class="mp-filters" style="margin-bottom:20px;">
    <button class="mp-filter-btn active" onclick="filtrarPedidos('todos',this)">Todos (<?= count($pedidos) ?>)</button>
    <?php if($cnt['pendiente']>0): ?><button class="mp-filter-btn" onclick="filtrarPedidos('pendiente',this)">🟡 Pendiente (<?= $cnt['pendiente'] ?>)</button><?php endif; ?>
    <?php if($cnt['procesando']>0): ?><button class="mp-filter-btn" onclick="filtrarPedidos('procesando',this)">🔵 Procesando (<?= $cnt['procesando'] ?>)</button><?php endif; ?>
    <?php if($cnt['enviado']>0): ?><button class="mp-filter-btn" onclick="filtrarPedidos('enviado',this)">🚚 Enviado (<?= $cnt['enviado'] ?>)</button><?php endif; ?>
    <?php if($cnt['entregado']>0): ?><button class="mp-filter-btn" onclick="filtrarPedidos('entregado',this)">✅ Entregado (<?= $cnt['entregado'] ?>)</button><?php endif; ?>
    <?php if($cnt['cancelado']>0): ?><button class="mp-filter-btn" onclick="filtrarPedidos('cancelado',this)">❌ Cancelado (<?= $cnt['cancelado'] ?>)</button><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (empty($pedidos)): ?>
    <div class="mp-empty">
      <span class="mp-empty-icon">🛍️</span>
      <h3>Aún no has realizado ninguna compra</h3>
      <p>Explora nuestro catálogo y encuentra tus productos favoritos.</p>
      <a href="index.php?c=tienda&a=inicio" class="btn-ir">Ir de Compras 🚀</a>
    </div>
  <?php else: ?>

    <div id="listaPedidos">
    <?php
    $steps_map   = ['pendiente'=>0,'procesando'=>1,'enviado'=>2,'entregado'=>3,'completado'=>3];
    $step_labels = ['🕐','⚙️','🚚','✅'];
    $step_names  = ['Pendiente','Procesando','Enviado','Entregado'];
    $delay = 0;
    foreach($pedidos as $p):
      $delay += 0.06;
      $est = strtolower(trim($p['estado']));
      $est_key = ($est==='completado') ? 'entregado' : $est;
      $badges = ['pendiente'=>'b-pendiente','procesando'=>'b-procesando','enviado'=>'b-enviado','entregado'=>'b-entregado','completado'=>'b-entregado','cancelado'=>'b-cancelado'];
      $badge_class  = $badges[$est] ?? 'b-pendiente';
      $txt_estado   = ($est==='completado') ? 'Entregado' : ucfirst($est);
      $current_step = $steps_map[$est] ?? 0;
      $es_cancelado = ($est==='cancelado');
    ?>
    <div class="pedido-card" data-estado="<?= $est_key ?>" style="animation-delay:<?= $delay ?>s;">

      <!-- Top -->
      <div class="card-top">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
          <span class="card-id">#<?= str_pad($p['id'],5,'0',STR_PAD_LEFT) ?></span>
          <span class="card-fecha">📅 <?= date('d M Y, H:i',strtotime($p['fecha'])) ?></span>
          <?php if(!empty($p['fecha_actualizacion'])): ?>
            <span class="card-updated">🔄 <?= date('d M Y, H:i',strtotime($p['fecha_actualizacion'])) ?></span>
          <?php endif; ?>
        </div>
        <span class="card-badge <?= $badge_class ?>"><?= $txt_estado ?></span>
      </div>

      <!-- Body -->
      <div class="card-body">
        <div class="card-info">
          <div class="card-info-item card-total">
            <span class="lbl">💰 Total</span>
            <span class="val">$<?= number_format($p['total'],2) ?></span>
          </div>
          <div class="card-info-item">
            <span class="lbl">💳 Pago</span>
            <span class="val" style="font-size:12px;"><?= htmlspecialchars($p['metodo_pago']??'N/A') ?></span>
          </div>
        </div>
        <div class="card-actions">
          <button class="btn-factura" onclick="abrirFactura(<?= $p['id'] ?>)">📄 Factura</button>
          <?php if($est==='entregado'||$est==='completado'): ?>
            <button class="btn-calificar" onclick="abrirResena(<?= $p['id'] ?>)">⭐ Calificar</button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Progress / Cancelado -->
      <?php if(!$es_cancelado): ?>
      <div class="card-progress">
        <div class="progress-steps">
          <?php for($i=0;$i<4;$i++):
            $cls = $i < $current_step ? 'done' : ($i==$current_step ? 'active' : '');
          ?>
          <div class="step <?= $cls ?>">
            <div class="step-dot <?= $cls ?>"><?= $step_labels[$i] ?></div>
            <span class="step-lbl <?= $cls ?>"><?= $step_names[$i] ?></span>
          </div>
          <?php endfor; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="card-cancel-bar">❌ Este pedido fue cancelado</div>
      <?php endif; ?>

    </div>
    <?php endforeach; ?>
    </div>

    <!-- Sin resultados del filtro -->
    <div class="mp-no-results" id="mpNoResults">
      <span>🔍</span>
      <div style="font-size:15px;font-weight:700;">Sin pedidos en este estado</div>
    </div>

  <?php endif; ?>

</div><!-- /mp-wrap -->
</div><!-- /container -->

<!-- Modal Factura -->
<div id="modalFactura" class="mod-overlay">
  <div class="mod-box">
    <div style="background:#f1f5f9;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:2px dashed #cbd5e1;">
      <button onclick="window.print()" style="background:#0f172a;color:white;border:none;padding:8px 16px;border-radius:8px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;">🖨️ Imprimir</button>
      <button id="btnCerrarFactura" style="background:none;border:none;font-size:26px;cursor:pointer;color:#ef4444;font-weight:bold;line-height:1;">&times;</button>
    </div>
    <div id="area-impresion" style="padding:40px 30px;background:white;font-family:'Courier New',Courier,monospace;">
      <div style="text-align:center;margin-bottom:30px;">
        <h1 style="margin:0;font-size:28px;color:#0f172a;font-family:'DM Sans',sans-serif;">Tech<span style="color:#0ea5e9;">Store</span></h1>
        <p style="margin:5px 0;color:#64748b;font-size:13px;">El Salvador, SV | soporte@techstore.com</p>
        <h2 style="margin:15px 0 0;font-size:18px;color:#1e293b;border-top:1px solid #e2e8f0;padding-top:15px;font-family:'DM Sans',sans-serif;">FACTURA COMERCIAL</h2>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:25px;font-size:13px;color:#334155;flex-wrap:wrap;gap:10px;">
        <div><strong>Orden #:</strong> <span id="fac_id"></span><br><strong>Fecha:</strong> <span id="fac_fecha"></span><br><strong>Pago:</strong> <span id="fac_pago"></span></div>
        <div style="text-align:right;"><strong>Cliente:</strong> <span id="fac_cliente"></span><br><strong>Email:</strong> <span id="fac_email"></span><br><strong>Tel:</strong> <span id="fac_tel"></span></div>
      </div>
      <table style="width:100%;border-collapse:collapse;margin-bottom:25px;font-size:13px;">
        <thead><tr style="border-bottom:2px solid #0f172a;">
          <th style="padding:9px 0;text-align:left;">Cant</th>
          <th style="padding:9px 0;text-align:left;">Descripción</th>
          <th style="padding:9px 0;text-align:right;">Precio</th>
          <th style="padding:9px 0;text-align:right;">Subtotal</th>
        </tr></thead>
        <tbody id="fac_productos" style="color:#334155;"></tbody>
      </table>
      <div style="text-align:right;font-size:15px;">
        <p style="margin:4px 0;color:#64748b;">Subtotal: <span id="fac_sub"></span></p>
        <p style="margin:4px 0;color:#10b981;">Envío: <strong>Gratis</strong></p>
        <h3 style="margin:10px 0 0;padding-top:10px;border-top:2px solid #0f172a;font-size:20px;color:#0f172a;">TOTAL: <span id="fac_total"></span></h3>
      </div>
      <div style="text-align:center;margin-top:35px;font-size:12px;color:#94a3b8;border-top:1px dashed #cbd5e1;padding-top:18px;">
        <p style="margin:0;">¡Gracias por tu compra, vuelve pronto!</p>
        <p style="margin:4px 0 0;">www.techstore.com</p>
      </div>
    </div>
  </div>
</div>

<!-- Modal Reseña -->
<div id="modalResena" class="mod-overlay">
  <div class="mod-box" style="max-width:460px;padding:0;">
    <div style="background:linear-gradient(135deg,#0f172a,#1e293b);padding:22px 28px;display:flex;justify-content:space-between;align-items:center;border-radius:22px 22px 0 0;">
      <h2 style="margin:0;color:#fff;font-size:19px;font-weight:800;font-family:'DM Sans',sans-serif;">⭐ Calificar Pedido #<span id="res_id_pedido_txt"></span></h2>
      <button id="btnCerrarResena" style="background:rgba(255,255,255,.1);border:none;color:#fff;width:34px;height:34px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>
    </div>
    <div style="padding:28px;">
      <div id="res_loading" style="text-align:center;padding:20px;color:#64748b;">⏳ Cargando productos...</div>
      <div id="res_todo_ok" style="display:none;text-align:center;padding:30px 10px;">
        <div style="font-size:56px;margin-bottom:12px;">🌟</div>
        <h3 style="font-size:17px;font-weight:800;color:#1e293b;margin:0 0 8px;font-family:'DM Sans',sans-serif;">¡Ya calificaste todos los productos!</h3>
        <p style="color:#64748b;font-size:14px;margin:0 0 20px;font-family:'DM Sans',sans-serif;">Tu opinión ya fue registrada. Gracias por ayudar a la comunidad. 💛</p>
        <button onclick="cerrarModal('modalResena')" style="background:#0f172a;color:#fff;border:none;padding:12px 28px;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;">Cerrar</button>
      </div>
      <div id="res_productos_lista" style="margin-bottom:18px;"></div>
      <form id="formResena" action="index.php?c=tienda&a=dejarResena" method="POST" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']??'' ?>">
        <input type="hidden" name="id_producto" id="res_id_producto" value="">
        <label style="display:block;margin-bottom:8px;font-weight:700;color:#475569;font-size:14px;font-family:'DM Sans',sans-serif;">Puntuación:</label>
        <select name="calificacion" style="width:100%;padding:13px;border-radius:12px;border:1.5px solid #e2e8f0;margin-bottom:18px;font-size:15px;outline:none;background:#f8fafc;cursor:pointer;font-family:'DM Sans',sans-serif;">
          <option value="5">⭐⭐⭐⭐⭐ Excelente</option>
          <option value="4">⭐⭐⭐⭐ Muy Bueno</option>
          <option value="3">⭐⭐⭐ Bueno</option>
          <option value="2">⭐⭐ Regular</option>
          <option value="1">⭐ Malo</option>
        </select>
        <label style="display:block;margin-bottom:8px;font-weight:700;color:#475569;font-size:14px;font-family:'DM Sans',sans-serif;">Tu experiencia:</label>
        <textarea name="comentario" rows="4" required placeholder="Me encantó el producto, llegó muy rápido..." style="width:100%;padding:13px;border-radius:12px;border:1.5px solid #e2e8f0;margin-bottom:22px;font-family:'DM Sans',sans-serif;resize:none;outline:none;box-sizing:border-box;background:#f8fafc;font-size:14px;"></textarea>
        <button type="submit" style="width:100%;background:linear-gradient(135deg,#f59e0b,#d97706);color:white;border:none;padding:15px;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;font-family:'DM Sans',sans-serif;">Enviar Reseña 🚀</button>
      </form>
    </div>
  </div>
</div>

<script>
// ── Filtro por estado ──────────────────────────────────────────────────────
function filtrarPedidos(estado, btn) {
  document.querySelectorAll('.mp-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  let visible = 0;
  document.querySelectorAll('.pedido-card').forEach(card => {
    const match = estado === 'todos' || card.dataset.estado === estado;
    card.style.display = match ? '' : 'none';
    if (match) visible++;
  });
  const noRes = document.getElementById('mpNoResults');
  if (noRes) noRes.style.display = visible === 0 ? 'block' : 'none';
}

// ── Modales ────────────────────────────────────────────────────────────────
function abrirModal(id) { const el=document.getElementById(id); el.style.display='flex'; el.style.opacity='1'; }
function cerrarModal(id) { const el=document.getElementById(id); el.style.transition='opacity .2s ease'; el.style.opacity='0'; setTimeout(()=>{ el.style.display='none'; el.style.opacity='1'; el.style.transition=''; },200); }

['modalFactura','modalResena'].forEach(id => {
  document.getElementById(id).addEventListener('click', function(e) { if(e.target===this) cerrarModal(id); });
});
document.getElementById('btnCerrarFactura').addEventListener('click', () => cerrarModal('modalFactura'));
document.getElementById('btnCerrarResena').addEventListener('click',  () => cerrarModal('modalResena'));

// ── Factura ────────────────────────────────────────────────────────────────
function abrirFactura(id) {
  fetch('index.php?c=tienda&a=facturaDetallesAjax&id=' + id)
  .then(r => r.json())
  .then(data => {
    if(data.error) { alert('Error al cargar la factura.'); return; }
    const p = data.pedido;
    document.getElementById('fac_id').innerText      = String(p.id).padStart(5,'0');
    document.getElementById('fac_fecha').innerText   = p.fecha ? p.fecha.split(' ')[0] : 'N/A';
    document.getElementById('fac_pago').innerText    = p.metodo_pago || 'N/A';
    document.getElementById('fac_cliente').innerText = p.usuario || 'N/A';
    document.getElementById('fac_email').innerText   = p.email   || 'N/A';
    document.getElementById('fac_tel').innerText     = p.telefono || 'N/A';
    const subtotal = parseFloat(p.total);
    document.getElementById('fac_sub').innerText   = '$' + subtotal.toFixed(2);
    document.getElementById('fac_total').innerText = '$' + subtotal.toFixed(2);
    let html = '';
    if(data.detalles && data.detalles.length > 0) {
      data.detalles.forEach(d => {
        const precio=parseFloat(d.precio), cant=parseInt(d.cantidad);
        html += `<tr><td style="padding:9px 0;border-bottom:1px solid #f1f5f9;">${cant}</td><td style="padding:9px 0;border-bottom:1px solid #f1f5f9;">${d.nombre}</td><td style="padding:9px 0;border-bottom:1px solid #f1f5f9;text-align:right;">$${precio.toFixed(2)}</td><td style="padding:9px 0;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:bold;">$${(precio*cant).toFixed(2)}</td></tr>`;
      });
    }
    document.getElementById('fac_productos').innerHTML = html || '<tr><td colspan="4" style="text-align:center;padding:15px;color:#94a3b8;">Sin productos</td></tr>';
    abrirModal('modalFactura');
  }).catch(() => alert('Error de conexión.'));
}

// ── Reseña ─────────────────────────────────────────────────────────────────
function abrirResena(idPedido) {
  document.getElementById('res_id_pedido_txt').innerText = String(idPedido).padStart(5,'0');
  document.getElementById('res_loading').style.display   = 'block';
  document.getElementById('res_todo_ok').style.display   = 'none';
  document.getElementById('formResena').style.display    = 'none';
  document.getElementById('res_productos_lista').innerHTML = '';
  abrirModal('modalResena');

  fetch('index.php?c=tienda&a=facturaDetallesAjax&id=' + idPedido)
  .then(r => r.json())
  .then(data => {
    if(data.error || !data.detalles || data.detalles.length === 0) {
      document.getElementById('res_loading').innerHTML = '<div style="text-align:center;padding:20px;color:#ef4444;">❌ No se pudieron cargar los productos.</div>';
      return;
    }
    const resenados = data.resenados || {};
    let html='', primerPendiente=null, todoCalificado=true;
    data.detalles.forEach(d => {
      const yaReseno = resenados[d.id_producto] === true;
      if(yaReseno) {
        html += `<div style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:10px;border:2px solid #d1fae5;background:#f0fdf4;margin-bottom:8px;"><span style="font-size:20px;">✅</span><div style="flex:1;"><div style="font-weight:700;font-size:13px;color:#1e293b;font-family:DM Sans,sans-serif;">${d.nombre}</div><div style="font-size:12px;color:#94a3b8;">x${d.cantidad} · $${parseFloat(d.precio).toFixed(2)} c/u</div></div><span style="background:#10b981;color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:99px;white-space:nowrap;">Ya calificado ⭐</span></div>`;
      } else {
        todoCalificado = false;
        if(primerPendiente===null) primerPendiente = d.id_producto;
        html += `<div class="res-prod-btn" data-id="${d.id_producto}" onclick="seleccionarProducto(this,'${d.id_producto}')" style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:10px;border:2px solid #e2e8f0;margin-bottom:8px;cursor:pointer;transition:all .2s;"><span style="font-size:20px;">📦</span><div><div style="font-weight:700;font-size:13px;color:#1e293b;font-family:DM Sans,sans-serif;">${d.nombre}</div><div style="font-size:12px;color:#94a3b8;">x${d.cantidad} · $${parseFloat(d.precio).toFixed(2)} c/u</div></div></div>`;
      }
    });
    document.getElementById('res_productos_lista').innerHTML = html;
    document.getElementById('res_loading').style.display = 'none';
    if(todoCalificado) {
      document.getElementById('res_todo_ok').style.display  = 'block';
      document.getElementById('formResena').style.display   = 'none';
    } else {
      document.getElementById('res_todo_ok').style.display  = 'none';
      document.getElementById('formResena').style.display   = 'block';
      const btn = document.querySelector(`.res-prod-btn[data-id="${primerPendiente}"]`);
      if(btn) seleccionarProducto(btn, primerPendiente);
    }
  }).catch(() => {
    document.getElementById('res_loading').innerHTML = '<div style="text-align:center;padding:20px;color:#ef4444;">❌ Error de conexión.</div>';
  });
}

function seleccionarProducto(el, idProducto) {
  document.querySelectorAll('.res-prod-btn').forEach(b => { b.style.borderColor='#e2e8f0'; b.style.background=''; });
  el.style.borderColor = '#f59e0b';
  el.style.background  = '#fffbeb';
  document.getElementById('res_id_producto').value = idProducto;
}
</script>

<?php require_once 'views/partials/chatbot_widget.php'; ?>
<?php require_once 'views/layout/footer.php'; ?>
