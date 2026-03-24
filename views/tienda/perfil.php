<?php
$seo_title = 'Mi Perfil — TechStore';
require_once 'config/helper.php';
require_once 'views/layout/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

<style>
/* ── Variables ── */
:root {
  --sky: #0ea5e9;
  --sky-dark: #0284c7;
  --sky-soft: #eff6ff;
  --emerald: #10b981;
  --red: #ef4444;
  --radius-xl: 22px;
  --radius-lg: 16px;
  --radius-md: 12px;
}

/* ── Wrapper ── */
.pf-page {
  max-width: 960px;
  margin: 0 auto;
  padding: 36px 20px 80px;
  font-family: 'DM Sans', sans-serif;
}

/* ── Hero card (avatar + nombre) ── */
.pf-hero {
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #0c4a6e 100%);
  border-radius: var(--radius-xl);
  padding: 40px 36px;
  display: flex;
  align-items: center;
  gap: 28px;
  margin-bottom: 28px;
  position: relative;
  overflow: hidden;
  animation: fadeUp .5s ease both;
}
.pf-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%230ea5e9' fill-opacity='0.06'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  opacity: 1;
}
.pf-avatar-wrap { position: relative; flex-shrink: 0; }
.pf-avatar {
  width: 88px; height: 88px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--sky), #6366f1);
  display: flex; align-items: center; justify-content: center;
  font-size: 36px; font-weight: 900; color: #fff;
  border: 3px solid rgba(255,255,255,.2);
  box-shadow: 0 0 0 6px rgba(14,165,233,.2);
  position: relative; z-index: 1;
  user-select: none;
}
.pf-avatar-ring {
  position: absolute; inset: -6px;
  border-radius: 50%;
  border: 2px dashed rgba(14,165,233,.4);
  animation: rotate 12s linear infinite;
}
@keyframes rotate { to { transform: rotate(360deg); } }
.pf-hero-info { position: relative; z-index: 1; }
.pf-hero-name {
  font-size: 26px; font-weight: 800; color: #fff;
  margin: 0 0 4px; letter-spacing: -.3px;
}
.pf-hero-email { font-size: 14px; color: rgba(255,255,255,.6); margin: 0 0 12px; }
.pf-hero-badges { display: flex; gap: 8px; flex-wrap: wrap; }
.pf-badge {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 12px; border-radius: 99px;
  font-size: 11px; font-weight: 700;
  background: rgba(255,255,255,.1);
  color: rgba(255,255,255,.85);
  border: 1px solid rgba(255,255,255,.15);
  backdrop-filter: blur(6px);
}
.pf-badge.green { background: rgba(16,185,129,.2); color: #6ee7b7; border-color: rgba(16,185,129,.3); }
.pf-badge.blue  { background: rgba(14,165,233,.2); color: #7dd3fc; border-color: rgba(14,165,233,.3); }
@media(max-width:600px) {
  .pf-hero { flex-direction: column; align-items: flex-start; padding: 28px 22px; }
  .pf-hero-name { font-size: 20px; }
}

/* ── Quick links ── */
.pf-quicklinks {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 28px;
  animation: fadeUp .5s .1s ease both;
}
@media(max-width:600px) { .pf-quicklinks { grid-template-columns: repeat(2, 1fr); } }
.pf-quicklink {
  background: var(--bg-card, #fff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: var(--radius-lg);
  padding: 18px 14px;
  text-align: center;
  text-decoration: none;
  color: var(--text-main, #1e293b);
  transition: all .2s;
  display: flex; flex-direction: column; align-items: center; gap: 8px;
}
.pf-quicklink:hover {
  border-color: var(--sky);
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(14,165,233,.12);
}
.pf-quicklink .ql-icon {
  width: 44px; height: 44px; border-radius: var(--radius-md);
  display: flex; align-items: center; justify-content: center;
  font-size: 20px;
}
.pf-quicklink .ql-label { font-size: 12px; font-weight: 700; color: #64748b; }

/* ── Grid layout ── */
.pf-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}
@media(max-width:700px) { .pf-grid { grid-template-columns: 1fr; } }
.pf-span { grid-column: 1 / -1; }

/* ── Cards ── */
.pf-card {
  background: var(--bg-card, #fff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: var(--radius-xl);
  padding: 26px;
  animation: fadeUp .5s .2s ease both;
}
.pf-card-title {
  font-size: 14px; font-weight: 800;
  color: var(--text-main, #0f172a);
  margin: 0 0 18px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--border-color, #f1f5f9);
  display: flex; align-items: center; gap: 8px;
}

/* ── Form fields ── */
.pf-field { margin-bottom: 18px; }
.pf-field:last-child { margin-bottom: 0; }
.pf-label {
  display: block;
  font-size: 12px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .5px;
  color: #64748b;
  margin-bottom: 7px;
}
.pf-input, .pf-select {
  width: 100%;
  padding: 13px 16px;
  background: var(--bg-body, #f8fafc);
  border: 1.5px solid var(--border-color, #e2e8f0);
  border-radius: var(--radius-md);
  font-size: 14px; font-weight: 500;
  color: var(--text-main, #1e293b);
  font-family: 'DM Sans', sans-serif;
  outline: none;
  transition: border-color .2s, box-shadow .2s;
  appearance: none;
}
.pf-input:focus, .pf-select:focus {
  border-color: var(--sky);
  box-shadow: 0 0 0 3px rgba(14,165,233,.12);
}
.pf-select-wrap { position: relative; }
.pf-select-wrap::after {
  content: '▾';
  position: absolute; right: 14px; top: 50%;
  transform: translateY(-50%);
  color: #94a3b8; pointer-events: none; font-size: 14px;
}
.pf-input-icon { position: relative; }
.pf-input-icon input { padding-left: 42px; }
.pf-input-icon .icon {
  position: absolute; left: 14px; top: 50%;
  transform: translateY(-50%);
  font-size: 16px; pointer-events: none;
}
.pf-hint { font-size: 11px; color: #94a3b8; margin-top: 5px; font-weight: 500; }

/* ── 2-col fields ── */
.pf-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
@media(max-width:480px) { .pf-2col { grid-template-columns: 1fr; } }

/* ── Save button ── */
.pf-save-btn {
  width: 100%;
  padding: 15px;
  background: linear-gradient(135deg, var(--sky), var(--sky-dark));
  color: #fff;
  border: none;
  border-radius: var(--radius-md);
  font-size: 15px; font-weight: 800;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
  transition: all .2s;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  box-shadow: 0 4px 14px rgba(14,165,233,.35);
  margin-top: 6px;
}
.pf-save-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(14,165,233,.45); }
.pf-save-btn:active { transform: translateY(0); }

/* ── Info item (solo lectura) ── */
.pf-info-item {
  display: flex; align-items: center; gap: 14px;
  padding: 14px 0;
  border-bottom: 1px solid var(--border-color, #f1f5f9);
}
.pf-info-item:last-child { border-bottom: none; padding-bottom: 0; }
.pf-info-icon {
  width: 38px; height: 38px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; flex-shrink: 0;
}
.pf-info-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #94a3b8; }
.pf-info-val { font-size: 14px; font-weight: 600; color: var(--text-main, #1e293b); margin-top: 2px; }

/* ── Seguridad card ── */
.pf-security-item {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 0;
  border-bottom: 1px solid var(--border-color, #f1f5f9);
  gap: 12px;
}
.pf-security-item:last-child { border-bottom: none; padding-bottom: 0; }
.pf-security-left { display: flex; align-items: center; gap: 12px; }
.pf-security-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
.pf-security-title { font-size: 13px; font-weight: 700; color: var(--text-main, #1e293b); }
.pf-security-desc { font-size: 11px; color: #94a3b8; margin-top: 1px; }
.pf-btn-sm {
  padding: 7px 16px;
  border-radius: 99px;
  border: 1.5px solid var(--border-color, #e2e8f0);
  background: var(--bg-card, #fff);
  font-size: 12px; font-weight: 700;
  cursor: pointer; white-space: nowrap;
  font-family: 'DM Sans', sans-serif;
  color: var(--text-main, #1e293b);
  transition: all .2s;
  text-decoration: none;
  display: inline-block;
}
.pf-btn-sm:hover { border-color: var(--sky); color: var(--sky); }
.pf-btn-sm.danger:hover { border-color: var(--red); color: var(--red); }

/* ── Status badge ── */
.pf-status {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 3px 10px; border-radius: 99px;
  font-size: 11px; font-weight: 700;
}
.pf-status.ok { background: #dcfce7; color: #15803d; }
.pf-status.warn { background: #fef9c3; color: #a16207; }

/* ── Animación ── */
@keyframes fadeUp { from { opacity:0; transform: translateY(16px); } to { opacity:1; transform: translateY(0); } }

/* ── Breadcrumb ── */
.pf-breadcrumb {
  font-size: 13px; color: #94a3b8;
  display: flex; align-items: center; gap: 7px;
  margin-bottom: 20px;
  animation: fadeUp .4s ease both;
}
.pf-breadcrumb a { color: var(--sky); text-decoration: none; font-weight: 600; }

/* ── Dark mode tweaks ── */
.dark-mode .pf-hero { background: linear-gradient(135deg, #020617 0%, #0c1a2e 60%, #071426 100%); }
.dark-mode .pf-input, .dark-mode .pf-select { background: #0f172a; border-color: #1e293b; color: #f1f5f9; }
.dark-mode .pf-input:focus, .dark-mode .pf-select:focus { background: #0f172a; }
</style>

<div class="container">
<div class="pf-page">

  <!-- Breadcrumb -->
  <div class="pf-breadcrumb">
    <a href="index.php">Inicio</a> ›
    <span>Mi Perfil</span>
  </div>

  <!-- Hero -->
  <div class="pf-hero">
    <div class="pf-avatar-wrap">
      <div class="pf-avatar"><?php echo strtoupper(substr($user['usuario'] ?? 'U', 0, 1)); ?></div>
      <div class="pf-avatar-ring"></div>
    </div>
    <div class="pf-hero-info">
      <h1 class="pf-hero-name"><?php echo e($user['usuario'] ?? ''); ?></h1>
      <p class="pf-hero-email">📧 <?php echo e($user['email'] ?? ''); ?></p>
      <div class="pf-hero-badges">
        <?php if(($_SESSION['rol'] ?? '') === 'admin'): ?>
          <span class="pf-badge blue">⚙️ Administrador</span>
        <?php else: ?>
          <span class="pf-badge">👤 Cliente</span>
        <?php endif; ?>
        <?php if(!empty($user['verificado'])): ?>
          <span class="pf-badge green">✅ Cuenta verificada</span>
        <?php else: ?>
          <span class="pf-badge">⚠️ Sin verificar</span>
        <?php endif; ?>
        <?php if(!empty($user['departamento'])): ?>
          <span class="pf-badge">📍 <?php echo e($user['departamento']); ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick links -->
  <div class="pf-quicklinks">
    <a href="index.php?c=tienda&a=misPedidos" class="pf-quicklink">
      <div class="ql-icon" style="background:#eff6ff;">📦</div>
      <span class="ql-label">Mis Pedidos</span>
    </a>
    <a href="index.php?c=tienda&a=favoritos" class="pf-quicklink">
      <div class="ql-icon" style="background:#fff1f2;">❤️</div>
      <span class="ql-label">Favoritos</span>
    </a>
    <a href="index.php?c=tienda&a=checkout" class="pf-quicklink">
      <div class="ql-icon" style="background:#f0fdf4;">🛒</div>
      <span class="ql-label">Checkout</span>
    </a>
    <a href="index.php?c=auth&a=salir" class="pf-quicklink">
      <div class="ql-icon" style="background:#fff1f2;">🚪</div>
      <span class="ql-label">Cerrar Sesión</span>
    </a>
  </div>

  <!-- Grid principal -->
  <div class="pf-grid">

    <!-- Formulario de envío -->
    <div class="pf-card pf-span">
      <div class="pf-card-title">📍 Datos de Envío</div>
      <?php if(isset($_GET['msg']) && $_GET['msg'] === 'ok'): ?>
        <script>window.addEventListener('DOMContentLoaded',()=>mostrarToast('¡Perfil actualizado con éxito!','✅'));</script>
      <?php endif; ?>
      <form action="index.php?c=tienda&a=guardarPerfil" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="pf-2col">
          <div class="pf-field">
            <label class="pf-label">Departamento</label>
            <div class="pf-select-wrap">
              <select name="departamento" id="deptoSelect" class="pf-select" onchange='cargarMunicipios(this.value,"muniSelect")'>
                <option value="">Selecciona...</option>
                <?php
                $ds = ['Ahuachapán','Cabañas','Chalatenango','Cuscatlán','La Libertad','La Paz','La Unión','Morazán','San Miguel','San Salvador','San Vicente','Santa Ana','Sonsonate','Usulután'];
                foreach($ds as $d): ?>
                  <option value="<?php echo $d; ?>" <?php if(($user['departamento']??'')===$d) echo 'selected'; ?>><?php echo $d; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="pf-field">
            <label class="pf-label">Municipio</label>
            <div class="pf-select-wrap">
              <select name="municipio" id="muniSelect" class="pf-select"></select>
            </div>
          </div>
        </div>
        <div class="pf-field">
          <label class="pf-label">Dirección detallada</label>
          <div class="pf-input-icon">
            <span class="icon">🏠</span>
            <input type="text" name="direccion" class="pf-input" value="<?php echo e($user['direccion'] ?? ''); ?>" placeholder="Colonia, calle, número de casa..." required>
          </div>
          <p class="pf-hint">Ejemplo: Col. Escalón, Calle La Mascota #214, San Salvador</p>
        </div>
        <div class="pf-field">
          <label class="pf-label">Teléfono Celular</label>
          <div class="pf-input-icon">
            <span class="icon">📱</span>
            <input type="text" name="telefono" class="pf-input" value="<?php echo e($user['telefono'] ?? ''); ?>" placeholder="7000-0000" required>
          </div>
          <p class="pf-hint">Se usará para coordinar la entrega de tu pedido.</p>
        </div>
        <button type="submit" class="pf-save-btn">
          <span>💾</span> Guardar Cambios
        </button>
      </form>
    </div>

    <!-- Info de cuenta -->
    <div class="pf-card">
      <div class="pf-card-title">👤 Información de Cuenta</div>
      <div class="pf-info-item">
        <div class="pf-info-icon" style="background:#eff6ff;">👤</div>
        <div>
          <div class="pf-info-lbl">Usuario</div>
          <div class="pf-info-val"><?php echo e($user['usuario'] ?? ''); ?></div>
        </div>
      </div>
      <div class="pf-info-item">
        <div class="pf-info-icon" style="background:#f0fdf4;">📧</div>
        <div>
          <div class="pf-info-lbl">Correo electrónico</div>
          <div class="pf-info-val"><?php echo e($user['email'] ?? ''); ?></div>
        </div>
      </div>
      <div class="pf-info-item">
        <div class="pf-info-icon" style="background:#fef9c3;">🔑</div>
        <div>
          <div class="pf-info-lbl">Estado de cuenta</div>
          <div class="pf-info-val">
            <?php if(!empty($user['verificado'])): ?>
              <span class="pf-status ok">✅ Verificada</span>
            <?php else: ?>
              <span class="pf-status warn">⚠️ Sin verificar</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="pf-info-item">
        <div class="pf-info-icon" style="background:#ede9fe;">⚙️</div>
        <div>
          <div class="pf-info-lbl">Rol</div>
          <div class="pf-info-val"><?php echo ucfirst($user['rol'] ?? 'cliente'); ?></div>
        </div>
      </div>
    </div>

    <!-- Seguridad -->
    <div class="pf-card">
      <div class="pf-card-title">🔒 Seguridad</div>
      <div class="pf-security-item">
        <div class="pf-security-left">
          <div class="pf-security-icon" style="background:#eff6ff;">🔑</div>
          <div>
            <div class="pf-security-title">Contraseña</div>
            <div class="pf-security-desc">Última vez actualizada recientemente</div>
          </div>
        </div>
        <a href="index.php?c=auth&a=recuperar" class="pf-btn-sm">Cambiar</a>
      </div>
      <div class="pf-security-item">
        <div class="pf-security-left">
          <div class="pf-security-icon" style="background:#f0fdf4;">📱</div>
          <div>
            <div class="pf-security-title">Sesión activa</div>
            <div class="pf-security-desc">Dispositivo actual</div>
          </div>
        </div>
        <a href="index.php?c=auth&a=salir" class="pf-btn-sm danger">Cerrar</a>
      </div>
      <div class="pf-security-item">
        <div class="pf-security-left">
          <div class="pf-security-icon" style="background:#fff1f2;">🛡️</div>
          <div>
            <div class="pf-security-title">Protección de datos</div>
            <div class="pf-security-desc">Datos cifrados y protegidos</div>
          </div>
        </div>
        <span class="pf-status ok">Activa</span>
      </div>
    </div>

  </div><!-- /pf-grid -->
</div><!-- /pf-page -->
</div><!-- /container -->

<script>
const deptoMuni = {
  "San Salvador":  ["San Salvador Norte","San Salvador Oeste","San Salvador Este","San Salvador Centro","San Salvador Sur"],
  "La Libertad":  ["La Libertad Norte","La Libertad Centro","La Libertad Oeste","La Libertad Este","La Libertad Costa","La Libertad Sur"],
  "Santa Ana":    ["Santa Ana Norte","Santa Ana Centro","Santa Ana Este","Santa Ana Oeste"],
  "San Miguel":   ["San Miguel Norte","San Miguel Centro","San Miguel Oeste"],
  "Ahuachapán":   ["Ahuachapán Norte","Ahuachapán Centro","Ahuachapán Sur"],
  "Cabañas":      ["Cabañas Este","Cabañas Oeste"],
  "Chalatenango": ["Chalatenango Norte","Chalatenango Centro","Chalatenango Sur"],
  "Cuscatlán":    ["Cuscatlán Norte","Cuscatlán Sur"],
  "La Paz":       ["La Paz Oeste","La Paz Centro","La Paz Este"],
  "La Unión":     ["La Unión Norte","La Unión Sur"],
  "Morazán":      ["Morazán Norte","Morazán Sur"],
  "San Vicente":  ["San Vicente Norte","San Vicente Sur"],
  "Sonsonate":    ["Sonsonate Norte","Sonsonate Centro","Sonsonate Este","Sonsonate Oeste"],
  "Usulután":     ["Usulután Norte","Usulután Este","Usulután Oeste"]
};

function cargarMunicipios(depto, selectId, valorActual = '') {
  const sel = document.getElementById(selectId);
  sel.innerHTML = '';
  (deptoMuni[depto] || []).forEach(m => {
    const opt = document.createElement('option');
    opt.value = m; opt.textContent = m;
    if (m === valorActual) opt.selected = true;
    sel.appendChild(opt);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  cargarMunicipios(
    document.getElementById('deptoSelect').value,
    'muniSelect',
    '<?php echo addslashes($user['municipio'] ?? ''); ?>'
  );
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
