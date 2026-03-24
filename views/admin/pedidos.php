<?php
require_once 'config/helper.php';
$csrf_token = generate_csrf();

$rutas_posibles = ['views/admin/header.php','views/admin/layout/header.php','views/layout/header.php','views/partials/header.php','views/header.php'];
foreach ($rutas_posibles as $ruta) {
    if (file_exists($ruta)) { $cont = file_get_contents($ruta); if (stripos($cont, '<nav') !== false || stripos($cont, 'navbar') !== false) { require_once $ruta; break; } }
}

// Contadores por estado para las tarjetas
$contadores = ['pendiente'=>0,'procesando'=>0,'enviado'=>0,'entregado'=>0,'cancelado'=>0];
foreach ($pedidos as $p) {
    $e = strtolower(trim($p['estado'] ?? ''));
    if ($e === 'completado') $e = 'entregado';
    if (isset($contadores[$e])) $contadores[$e]++;
}
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap');

    .pg-pedidos { padding: 30px 24px; max-width: 1300px; margin: 0 auto; font-family: 'DM Sans', sans-serif; min-height: 80vh; }

    /* ── Encabezado ── */
    .pg-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; flex-wrap: wrap; gap: 15px; }
    .pg-titulo { font-size: 26px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px; margin: 0; }

    /* ── Tarjetas de estadísticas ── */
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 14px; margin-bottom: 28px; }
    .stat-card { background: #fff; border-radius: 14px; padding: 16px 20px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 6px; transition: transform 0.2s, box-shadow 0.2s; cursor: pointer; }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
    .stat-card .num { font-size: 30px; font-weight: 800; line-height: 1; }
    .stat-card .lbl { font-size: 13px; font-weight: 600; color: #64748b; }
    .stat-card.all  { border-top: 3px solid #0ea5e9; } .stat-card.all  .num { color: #0ea5e9; }
    .stat-card.pend { border-top: 3px solid #eab308; } .stat-card.pend .num { color: #a16207; }
    .stat-card.proc { border-top: 3px solid #3b82f6; } .stat-card.proc .num { color: #1d4ed8; }
    .stat-card.env  { border-top: 3px solid #6366f1; } .stat-card.env  .num { color: #4f46e5; }
    .stat-card.entr { border-top: 3px solid #10b981; } .stat-card.entr .num { color: #15803d; }
    .stat-card.canc { border-top: 3px solid #ef4444; } .stat-card.canc .num { color: #b91c1c; }

    /* ── Barra de filtros ── */
    .filtros-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; align-items: center; }
    .filtro-btn { padding: 8px 18px; border-radius: 20px; border: 2px solid #e2e8f0; background: #fff; font-size: 13px; font-weight: 700; color: #64748b; cursor: pointer; transition: all 0.2s; font-family: 'DM Sans', sans-serif; }
    .filtro-btn:hover, .filtro-btn.active { border-color: #0ea5e9; background: #0ea5e9; color: white; }
    .search-input { padding: 8px 16px; border-radius: 20px; border: 2px solid #e2e8f0; font-size: 14px; font-family: 'DM Sans', sans-serif; outline: none; min-width: 220px; transition: border-color 0.2s; }
    .search-input:focus { border-color: #0ea5e9; }

    /* ── Tabla ── */
    .tabla-pedidos { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
    .tabla-pedidos th { padding: 12px 16px; color: #64748b; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f1f5f9; text-align: left; background: transparent; }
    .fila-pedido { background: #fff; transition: all 0.25s; }
    .fila-pedido:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.07); position: relative; z-index: 1; }
    .fila-pedido td { padding: 16px; vertical-align: middle; border-top: 1px solid #f8fafc; border-bottom: 1px solid #f8fafc; }
    .fila-pedido td:first-child { border-left: 1px solid #f8fafc; border-radius: 12px 0 0 12px; }
    .fila-pedido td:last-child  { border-right: 1px solid #f8fafc; border-radius: 0 12px 12px 0; }
    .fila-pedido.urgente td:first-child { border-left: 4px solid #ef4444; }
    .fila-pedido.alerta  td:first-child { border-left: 4px solid #eab308; }

    /* ── Badges ── */
    .badge { padding: 5px 13px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }
    .badge-pago { background: #f1f5f9; color: #475569; }
    .badge-pendiente  { background: #fef9c3; color: #a16207; }
    .badge-procesando { background: #dbeafe; color: #1d4ed8; }
    .badge-enviado    { background: #ede9fe; color: #5b21b6; }
    .badge-entregado  { background: #dcfce7; color: #15803d; }
    .badge-cancelado  { background: #fee2e2; color: #b91c1c; }

    /* ── Acciones ── */
    .acciones-wrap { display: flex; align-items: center; gap: 8px; }
    .btn-info  { background: #6366f1; color: #fff; border: none; padding: 7px 14px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; transition: all 0.2s; font-family: 'DM Sans', sans-serif; }
    .btn-info:hover  { background: #4f46e5; transform: translateY(-1px); }
    .btn-check { background: #0ea5e9; color: #fff; border: none; padding: 7px 12px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; transition: all 0.2s; }
    .btn-check:hover { background: #0284c7; transform: translateY(-1px); }
    .select-estado { padding: 7px 10px; border-radius: 8px; border: 1.5px solid #e2e8f0; font-size: 13px; font-weight: 600; color: #475569; outline: none; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: border-color 0.2s; }
    .select-estado:focus { border-color: #0ea5e9; }

    /* ── Empty state ── */
    .empty-msg { text-align: center; padding: 60px 20px; color: #94a3b8; }
    .empty-msg span { font-size: 48px; display: block; margin-bottom: 15px; }

    /* ── Animación entrada ── */
    @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
    .anim-row { animation: fadeUp 0.4s ease-out forwards; opacity: 0; }

    /* ── Modal ── */
    .modal-overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.75); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(4px); opacity:1 !important; }
    .modal-box { background:#fff; width:90%; max-width:600px; border-radius:20px; position:relative; max-height:90vh; overflow-y:auto; box-shadow:0 25px 60px rgba(0,0,0,0.3); opacity:1 !important; }
    .modal-header { padding:24px 28px 18px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center; background:linear-gradient(135deg,#0f172a,#1e293b); border-radius:20px 20px 0 0; }
    .modal-header h2 { margin:0; font-size:20px; font-weight:800; color:#fff; }
    .modal-close { background:rgba(255,255,255,0.1); border:none; font-size:22px; cursor:pointer; color:#fff; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; transition:background 0.2s; pointer-events:all; flex-shrink:0; }
    .modal-close:hover { background:rgba(239,68,68,0.8); }
    .modal-skeleton { background:linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size:200% 100%; animation:shimmer 1.2s infinite; border-radius:6px; height:14px; display:inline-block; width:80%; }
    @keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
    @keyframes modalFadeIn { from{opacity:0; transform:translateY(30px) scale(0.97)} to{opacity:1; transform:translateY(0) scale(1)} }
    .modal-body { padding:25px 30px; }
    .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; background:#f8fafc; padding:18px; border-radius:12px; margin-bottom:20px; border:1px solid #e2e8f0; }
    .info-item { display:flex; flex-direction:column; gap:3px; }
    .info-item .key { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#94a3b8; }
    .info-item .val { font-size:14px; font-weight:600; color:#1e293b; }
    .prod-table { width:100%; border-collapse:collapse; }
    .prod-table th { padding:10px 12px; background:#0ea5e9; color:#fff; font-size:12px; font-weight:700; text-align:left; }
    .prod-table th:last-child { text-align:right; }
    .prod-table td { padding:11px 12px; border-bottom:1px solid #f1f5f9; font-size:14px; color:#334155; }
    .prod-table td:last-child { text-align:right; font-weight:700; color:#0f172a; }
    .total-row { background:#f1f5f9; padding:16px 20px; border-radius:10px; text-align:right; margin-top:15px; }
    .total-row span { font-size:20px; font-weight:900; color:#0ea5e9; }

    @media(max-width:768px) { .stats-grid { grid-template-columns: repeat(3,1fr); } .info-grid { grid-template-columns:1fr; } }
</style>

<div class="pg-pedidos">

    <!-- Encabezado -->
    <div class="pg-header">
        <h1 class="pg-titulo">📦 Gestión de Pedidos</h1>
    </div>

    <!-- Tarjetas de estadísticas -->
    <div class="stats-grid">
        <div class="stat-card all" onclick="filtrarEstado('todos')">
            <div class="num"><?= count($pedidos) ?></div>
            <div class="lbl">📋 Total</div>
        </div>
        <div class="stat-card pend" onclick="filtrarEstado('pendiente')">
            <div class="num"><?= $contadores['pendiente'] ?></div>
            <div class="lbl">🟡 Pendientes</div>
        </div>
        <div class="stat-card proc" onclick="filtrarEstado('procesando')">
            <div class="num"><?= $contadores['procesando'] ?></div>
            <div class="lbl">🔵 Procesando</div>
        </div>
        <div class="stat-card env" onclick="filtrarEstado('enviado')">
            <div class="num"><?= $contadores['enviado'] ?></div>
            <div class="lbl">🚚 Enviados</div>
        </div>
        <div class="stat-card entr" onclick="filtrarEstado('entregado')">
            <div class="num"><?= $contadores['entregado'] ?></div>
            <div class="lbl">✅ Entregados</div>
        </div>
        <div class="stat-card canc" onclick="filtrarEstado('cancelado')">
            <div class="num"><?= $contadores['cancelado'] ?></div>
            <div class="lbl">❌ Cancelados</div>
        </div>
    </div>

    <!-- Barra de filtros -->
    <div class="filtros-bar">
        <input type="text" class="search-input" id="buscador" placeholder="🔍 Buscar por cliente o #orden..." oninput="filtrarTabla()">
        <button class="filtro-btn active" onclick="filtrarEstado('todos')" id="btn-todos">Todos</button>
        <button class="filtro-btn" onclick="filtrarEstado('pendiente')" id="btn-pendiente">🟡 Pendiente</button>
        <button class="filtro-btn" onclick="filtrarEstado('procesando')" id="btn-procesando">🔵 Procesando</button>
        <button class="filtro-btn" onclick="filtrarEstado('enviado')" id="btn-enviado">🚚 Enviado</button>
        <button class="filtro-btn" onclick="filtrarEstado('entregado')" id="btn-entregado">✅ Entregado</button>
        <button class="filtro-btn" onclick="filtrarEstado('cancelado')" id="btn-cancelado">❌ Cancelado</button>
    </div>

    <!-- Alerta de actualización -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'actualizado'): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener("DOMContentLoaded", () => {
                Swal.fire({ title:'¡Actualizado!', text:'Estado guardado correctamente.', icon:'success', confirmButtonColor:'#10b981', timer:2000, showConfirmButton:false });
            });
        </script>
    <?php endif; ?>

    <!-- Tabla -->
    <div style="overflow-x:auto;">
        <table class="tabla-pedidos" id="tablaPedidos">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Actualizado</th>
                    <th>Cliente</th>
                    <th>Total</th>
                    <th>Pago</th>
                    <th>Estado</th>
                    <th style="text-align:center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pedidos)): ?>
                    <tr><td colspan="8"><div class="empty-msg"><span>📭</span>No hay pedidos registrados.</div></td></tr>
                <?php else: ?>
                    <?php $delay = 0; foreach ($pedidos as $p):
                        $delay += 0.04;
                        $est = strtolower(trim($p['estado'] ?? 'pendiente'));
                        if ($est === 'completado') $est = 'entregado';
                        $badges = ['pendiente'=>'badge-pendiente','procesando'=>'badge-procesando','enviado'=>'badge-enviado','entregado'=>'badge-entregado','cancelado'=>'badge-cancelado'];
                        $labels = ['pendiente'=>'🟡 Pendiente','procesando'=>'🔵 Procesando','enviado'=>'🚚 Enviado','entregado'=>'✅ Entregado','cancelado'=>'❌ Cancelado'];
                        $badge_class = $badges[$est] ?? 'badge-pago';
                        $label_txt   = $labels[$est]  ?? ucfirst($est);

                        // Urgencia por tiempo
                        $horas = (time() - strtotime($p['fecha'])) / 3600;
                        $urgencia = '';
                        if (($est === 'pendiente' || $est === 'procesando') && $horas >= 4) $urgencia = 'urgente';
                        elseif (($est === 'pendiente' || $est === 'procesando') && $horas >= 2) $urgencia = 'alerta';
                    ?>
                    <tr class="fila-pedido anim-row <?= $urgencia ?>" 
                        style="animation-delay:<?= $delay ?>s;" 
                        data-estado="<?= $est ?>" 
                        data-cliente="<?= strtolower($p['usuario']) ?>" 
                        data-id="<?= $p['id'] ?>">
                        <td style="color:#0ea5e9; font-weight:800; font-size:15px;">#<?= $p['id'] ?></td>
                        <td style="color:#64748b; font-size:13px;"><?= $p['fecha'] ?></td>
                        <td style="font-size:12px;" id="act-<?= $p['id'] ?>">
                            <?php if(!empty($p['fecha_actualizacion'])): ?>
                                <span style="color:#0ea5e9; font-weight:600;">🔄 <?= date('d M Y, H:i', strtotime($p['fecha_actualizacion'])) ?></span>
                            <?php else: ?>
                                <span style="color:#cbd5e1;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600; color:#1e293b;"><?= htmlspecialchars($p['usuario']) ?></td>
                        <td style="font-weight:800; color:#0f172a; font-size:16px;">$<?= number_format($p['total'], 2) ?></td>
                        <td><span class="badge badge-pago"><?= $p['metodo_pago'] ?></span></td>
                        <td><span class="badge <?= $badge_class ?>"><?= $label_txt ?></span></td>
                        <td>
                            <div class="acciones-wrap">
                                <button onclick="verDetalles(<?= $p['id'] ?>)" class="btn-info">👁️ Info</button>
                                <div style="display:inline-flex; align-items:center; gap:6px;" id="form-wrap-<?= $p['id'] ?>">
                                    <select class="select-estado" id="select-<?= $p['id'] ?>" data-original="<?= $est ?>">
                                        <option value="Pendiente"  <?= $est=='pendiente'  ? 'selected':'' ?>>Pendiente</option>
                                        <option value="Procesando" <?= $est=='procesando' ? 'selected':'' ?>>Procesando</option>
                                        <option value="Enviado"    <?= $est=='enviado'    ? 'selected':'' ?>>Enviado</option>
                                        <option value="Entregado"  <?= $est=='entregado'  ? 'selected':'' ?>>Entregado</option>
                                        <option value="Cancelado"  <?= $est=='cancelado'  ? 'selected':'' ?>>Cancelado</option>
                                    </select>
                                    <button onclick="actualizarPedido(<?= $p['id'] ?>)" class="btn-check" id="btn-save-<?= $p['id'] ?>">✓</button>
                                </div>
                                <span id="tick-<?= $p['id'] ?>" style="display:none; color:#10b981; font-weight:800; font-size:13px;">✅ Actualizado</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de detalles -->
<div id="modalDetalles" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h2>🛍️ Orden #<span id="mod_id"></span></h2>
            <button id="btnCerrarModal" style="background:rgba(255,255,255,0.15); border:none; font-size:22px; cursor:pointer; color:#fff; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; line-height:1; pointer-events:all; flex-shrink:0;">&times;</button>
        </div>
        <div class="modal-body">
            <div class="info-grid">
                <div class="info-item"><span class="key">📅 Fecha</span><span class="val" id="mod_fecha"></span></div>
                <div class="info-item"><span class="key">💳 Pago</span><span class="val" id="mod_pago"></span></div>
                <div class="info-item"><span class="key">👤 Cliente</span><span class="val" id="mod_cliente"></span></div>
                <div class="info-item"><span class="key">✉️ Email</span><span class="val" id="mod_email"></span></div>
                <div class="info-item"><span class="key">📞 Teléfono</span><span class="val" id="mod_tel"></span></div>
                <div class="info-item"><span class="key">📍 Dirección</span><span class="val" id="mod_dir"></span></div>
            </div>
            <table class="prod-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th style="text-align:center;">Cant.</th>
                        <th>Precio</th>
                    </tr>
                </thead>
                <tbody id="mod_productos"></tbody>
            </table>
            <div class="total-row">
                Total: <span id="mod_total"></span>
            </div>
        </div>
    </div>
</div>

<script>
// ── Filtro por estado ────────────────────────────────────────
let filtroActivo = 'todos';

function filtrarEstado(estado) {
    filtroActivo = estado;
    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
    const btn = document.getElementById('btn-' + estado);
    if (btn) btn.classList.add('active');
    filtrarTabla();
}

function filtrarTabla() {
    const q = document.getElementById('buscador').value.toLowerCase();
    document.querySelectorAll('.fila-pedido').forEach(fila => {
        const matchEstado = filtroActivo === 'todos' || fila.dataset.estado === filtroActivo;
        const matchBuscar = q === '' || fila.dataset.cliente.includes(q) || fila.dataset.id.includes(q);
        fila.style.display = (matchEstado && matchBuscar) ? '' : 'none';
    });
}

// ── Badges ───────────────────────────────────────────────────
const badgeClasses = { pendiente:'badge-pendiente', procesando:'badge-procesando', enviado:'badge-enviado', entregado:'badge-entregado', cancelado:'badge-cancelado' };
const badgeLabels  = { pendiente:'🟡 Pendiente', procesando:'🔵 Procesando', enviado:'🚚 Enviado', entregado:'✅ Entregado', cancelado:'❌ Cancelado' };

// ── Actualizar pedido AJAX ───────────────────────────────────
function actualizarPedido(id) {
    const select  = document.getElementById('select-' + id);
    const btnSave = document.getElementById('btn-save-' + id);
    const tick    = document.getElementById('tick-' + id);
    const estado  = select.value;
    const estadoLower = estado.toLowerCase();

    btnSave.disabled = true; btnSave.innerText = '⏳';

    const fd = new FormData();
    fd.append('csrf_token', '<?= $csrf_token ?>');
    fd.append('id', id); fd.append('estado', estado);

    fetch('index.php?c=admin&a=actualizarPedidoAjax', { method:'POST', body:fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                actualizarFilaVisual(id, estadoLower);
                tick.style.display = 'inline';
                setTimeout(() => { tick.style.display = 'none'; }, 3000);
                mostrarToastAdmin('Orden #' + id + ' → ' + estado, '✅');
                actualizarContadores();
            } else {
                alert('Error: ' + (data.msg || 'intenta de nuevo'));
            }
            btnSave.innerText = '✓'; btnSave.disabled = false;
        }).catch(() => { alert('Error de conexión.'); btnSave.innerText = '✓'; btnSave.disabled = false; });
}

function actualizarFilaVisual(id, estadoLower) {
    const fila = document.querySelector(`tr[data-id='${id}']`);
    if (!fila) return;
    const badgeEl = fila.querySelector('.badge:not(.badge-pago)');
    if (badgeEl) { badgeEl.className = 'badge ' + (badgeClasses[estadoLower] || 'badge-pago'); badgeEl.innerText = badgeLabels[estadoLower] || estadoLower; }
    fila.dataset.estado = estadoLower;
    if (estadoLower !== 'pendiente' && estadoLower !== 'procesando') fila.classList.remove('urgente', 'alerta');
    fila.style.background = '#f0fdf4';
    setTimeout(() => { fila.style.background = ''; }, 3000);
    const select = document.getElementById('select-' + id);
    if (select) { select.value = estadoLower.charAt(0).toUpperCase() + estadoLower.slice(1); select.dataset.original = estadoLower; }
    // Actualizar celda de "Actualizado" en tiempo real
    const actCell = document.getElementById('act-' + id);
    if (actCell) {
        const ahora = new Date();
        const opts = { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' };
        actCell.innerHTML = `<span style="color:#0ea5e9;font-weight:600;">🔄 ${ahora.toLocaleDateString('es-SV', opts)}</span>`;
    }
}

// ── Contadores ───────────────────────────────────────────────
function actualizarContadores() {
    const filas = document.querySelectorAll('.fila-pedido');
    const cont = { pendiente:0, procesando:0, enviado:0, entregado:0, cancelado:0 };
    filas.forEach(f => { if (cont[f.dataset.estado] !== undefined) cont[f.dataset.estado]++; });
    document.querySelector('.stat-card.all .num').innerText  = filas.length;
    document.querySelector('.stat-card.pend .num').innerText = cont.pendiente;
    document.querySelector('.stat-card.proc .num').innerText = cont.procesando;
    document.querySelector('.stat-card.env .num').innerText  = cont.enviado;
    document.querySelector('.stat-card.entr .num').innerText = cont.entregado;
    document.querySelector('.stat-card.canc .num').innerText = cont.cancelado;
}

// ── Polling tiempo real cada 15s ─────────────────────────────
function pollingPedidos() {
    fetch('index.php?c=admin&a=pedidosAjax')
        .then(r => r.json())
        .then(data => {
            if (!data || !data.pedidos) return;
            const idsExistentes = new Set([...document.querySelectorAll('.fila-pedido')].map(f => f.dataset.id));
            const tbody = document.querySelector('#tablaPedidos tbody');
            data.pedidos.forEach(p => {
                const idStr = String(p.id);
                if (!idsExistentes.has(idStr)) {
                    const est = (p.estado || 'pendiente').toLowerCase();
                    const tr = document.createElement('tr');
                    tr.className = 'fila-pedido';
                    tr.dataset.estado  = est;
                    tr.dataset.cliente = (p.usuario || '').toLowerCase();
                    tr.dataset.id      = idStr;
                    tr.style.background = '#eff6ff';
                    tr.innerHTML = `
                        <td style="color:#0ea5e9;font-weight:800;font-size:15px;">#${p.id}</td>
                        <td style="color:#64748b;font-size:13px;">${p.fecha}</td>
                        <td style="font-weight:600;color:#1e293b;">${p.usuario}</td>
                        <td style="font-weight:800;color:#0f172a;font-size:16px;">$${parseFloat(p.total).toFixed(2)}</td>
                        <td><span class="badge badge-pago">${p.metodo_pago}</span></td>
                        <td><span class="badge ${badgeClasses[est] || 'badge-pago'}">${badgeLabels[est] || est}</span></td>
                        <td>
                            <div class="acciones-wrap">
                                <button onclick="verDetalles(${p.id})" class="btn-info">👁️ Info</button>
                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                    <select class="select-estado" id="select-${p.id}" data-original="${est}">
                                        <option value="Pendiente"  ${est=='pendiente'  ?'selected':''}>Pendiente</option>
                                        <option value="Procesando" ${est=='procesando' ?'selected':''}>Procesando</option>
                                        <option value="Enviado"    ${est=='enviado'    ?'selected':''}>Enviado</option>
                                        <option value="Entregado"  ${est=='entregado'  ?'selected':''}>Entregado</option>
                                        <option value="Cancelado"  ${est=='cancelado'  ?'selected':''}>Cancelado</option>
                                    </select>
                                    <button onclick="actualizarPedido(${p.id})" class="btn-check" id="btn-save-${p.id}">✓</button>
                                </div>
                                <span id="tick-${p.id}" style="display:none;color:#10b981;font-weight:800;font-size:13px;">✅ Actualizado</span>
                            </div>
                        </td>`;
                    tbody.insertBefore(tr, tbody.firstChild);
                    setTimeout(() => { tr.style.background = ''; }, 5000);
                    actualizarContadores();
                    mostrarToastAdmin('🆕 Nuevo pedido #' + p.id + ' de ' + p.usuario, '🛒');
                }
            });
        }).catch(() => {});
}

setInterval(pollingPedidos, 15000);

// ── Toast ─────────────────────────────────────────────────────
function mostrarToastAdmin(msg, icono = '✅') {
    let container = document.getElementById('toast-admin');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-admin';
        container.style.cssText = 'position:fixed;bottom:30px;right:30px;z-index:999999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(container);
    }
    const t = document.createElement('div');
    t.style.cssText = 'background:#0f172a;color:white;padding:12px 20px;border-radius:10px;font-weight:600;font-size:14px;display:flex;gap:10px;align-items:center;box-shadow:0 8px 20px rgba(0,0,0,0.3);opacity:0;transform:translateY(10px);transition:all 0.3s;font-family:"DM Sans",sans-serif;';
    t.innerHTML = `<span>${icono}</span><span>${msg}</span>`;
    container.appendChild(t);
    setTimeout(() => { t.style.opacity='1'; t.style.transform='translateY(0)'; }, 10);
    setTimeout(() => { t.style.opacity='0'; setTimeout(()=>t.remove(),300); }, 4000);
}

// ── Modal ojito ───────────────────────────────────────────────
function abrirModal() {
    const overlay = document.getElementById('modalDetalles');
    const box = overlay.querySelector('.modal-box');
    overlay.style.display = 'flex';
    overlay.style.opacity = '1';
    if (box) box.style.animation = 'modalFadeIn 0.3s cubic-bezier(0.34,1.2,0.64,1) forwards';
}

function cerrarModal() {
    const overlay = document.getElementById('modalDetalles');
    overlay.style.transition = 'opacity 0.2s ease';
    overlay.style.opacity = '0';
    setTimeout(() => {
        overlay.style.display = 'none';
        overlay.style.opacity = '1';
        overlay.style.transition = '';
    }, 200);
}

function verDetalles(id) {
    document.getElementById('mod_id').innerText = id;
    ['mod_fecha','mod_pago','mod_cliente','mod_email','mod_tel','mod_dir'].forEach(elId => {
        document.getElementById(elId).innerHTML = '<span class="modal-skeleton">&nbsp;</span>';
    });
    document.getElementById('mod_total').innerHTML = '<span class="modal-skeleton" style="width:50%;">&nbsp;</span>';
    document.getElementById('mod_productos').innerHTML = '<tr><td colspan="3" style="padding:18px;"><span class="modal-skeleton" style="width:100%;display:block;margin-bottom:8px;">&nbsp;</span><span class="modal-skeleton" style="width:70%;display:block;">&nbsp;</span></td></tr>';
    abrirModal();

    fetch('index.php?c=admin&a=obtenerDetallesPedidoAjax&id=' + id)
        .then(r => r.json())
        .then(data => {
            if (data.error) { cerrarModal(); alert('Error al cargar los detalles.'); return; }
            const p = data.pedido;
            document.getElementById('mod_fecha').innerText   = p.fecha       || 'N/A';
            document.getElementById('mod_pago').innerText    = p.metodo_pago || 'N/A';
            document.getElementById('mod_cliente').innerText = p.usuario      || 'N/A';
            document.getElementById('mod_email').innerText   = p.email        || 'N/A';
            document.getElementById('mod_tel').innerText     = p.telefono     || 'N/A';
            document.getElementById('mod_dir').innerText     = p.direccion || p.dir_usuario || 'N/A';
            document.getElementById('mod_total').innerText   = '$' + parseFloat(p.total).toFixed(2);
            let html = '';
            if (data.detalles && data.detalles.length > 0) {
                data.detalles.forEach(d => {
                    html += `<tr><td>${d.nombre}</td><td style="text-align:center;">${d.cantidad}</td><td>$${parseFloat(d.precio).toFixed(2)}</td></tr>`;
                });
            } else {
                html = `<tr><td colspan="3" style="text-align:center;padding:20px;color:#94a3b8;">Sin productos registrados.</td></tr>`;
            }
            document.getElementById('mod_productos').innerHTML = html;
        }).catch(() => { cerrarModal(); alert('Error de conexión.'); });
}

document.getElementById('modalDetalles').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});
document.getElementById('btnCerrarModal').addEventListener('click', function() {
    cerrarModal();
});
</script>

<?php
$rutas_footer = ['views/admin/footer.php','views/layout/footer.php','views/partials/footer.php','views/footer.php'];
foreach ($rutas_footer as $rf) { if (file_exists($rf)) { require_once $rf; break; } }
?>
