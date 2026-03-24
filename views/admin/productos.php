<?php require_once 'config/helper.php'; ?>
<?php
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();

// KPIs de inventario
$total_productos  = count($productos ?? []);
$total_stock      = array_sum(array_column($productos ?? [], 'stock'));
$sin_stock        = count(array_filter($productos ?? [], fn($p) => $p['stock'] == 0));
$stock_bajo       = count(array_filter($productos ?? [], fn($p) => $p['stock'] > 0 && $p['stock'] <= 5));
$total_archivados = count($archivados ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?php echo $seo_title ?? 'TechStore Pro'; ?></title>
<link rel="stylesheet" href="assets/css/estilos.css">
<style>
figure.zoom{background-position:50% 50%;background-repeat:no-repeat;position:relative;width:100%;overflow:hidden;cursor:crosshair;border-radius:16px;margin:0;border:1px solid var(--border-color);background-size:200%}
figure.zoom img{transition:opacity .3s;display:block;width:100%;height:450px;object-fit:cover}
figure.zoom:hover img{opacity:0}

.inv-wrapper{max-width:1100px;margin:0 auto;padding:10px 0 40px}

/* KPI row */
.inv-kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:28px}
.inv-kpi{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:18px 20px;display:flex;align-items:center;gap:14px}
.inv-kpi-icon{font-size:28px;width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.inv-kpi-label{font-size:12px;color:var(--text-muted);font-weight:500}
.inv-kpi-value{font-size:26px;font-weight:900;line-height:1}

/* Formulario */
.inv-form-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:24px;margin-bottom:28px}
.inv-form-card h3{color:#0ea5e9;margin:0 0 18px;font-size:18px}
.inv-form-row{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.inv-form-row .input-group{margin:0}

/* Barra de herramientas */
.inv-toolbar{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:18px}
.inv-search{flex:1;min-width:200px;position:relative}
.inv-search input{width:100%;padding:10px 16px 10px 38px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-main);font-size:14px;box-sizing:border-box}
.inv-search .si{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted)}
.inv-filter select{padding:10px 14px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-main);font-size:14px;cursor:pointer}
.inv-count{font-size:13px;color:var(--text-muted);margin-left:auto;white-space:nowrap;align-self:center}

/* Tabla */
.inv-table-wrap{overflow-x:auto;border-radius:14px;border:1px solid var(--border-color)}
.inv-table{width:100%;border-collapse:collapse;font-size:14px}
.inv-table th{padding:12px 16px;text-align:left;color:var(--text-muted);font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border-color);background:var(--bg-card);white-space:nowrap}
.inv-table td{padding:12px 16px;border-bottom:1px solid var(--border-color);vertical-align:middle;background:var(--bg-card)}
.inv-table tr:last-child td{border-bottom:none}
.inv-table tr:hover td{background:rgba(14,165,233,.04)}
.inv-table tbody tr.hidden-row{display:none}

/* Miniatura con hover zoom */
.thumb-wrap{position:relative;display:inline-block;}
.prod-thumb{width:48px;height:48px;border-radius:8px;object-fit:cover;border:1px solid var(--border-color);transition:transform .2s;cursor:zoom-in;display:block;}
.prod-thumb-placeholder{width:48px;height:48px;border-radius:8px;background:var(--border-color);display:flex;align-items:center;justify-content:center;font-size:20px}
.thumb-preview{display:none;position:absolute;left:58px;top:50%;transform:translateY(-50%);width:120px;height:120px;object-fit:cover;border-radius:10px;border:2px solid #0ea5e9;box-shadow:0 8px 24px rgba(0,0,0,.25);z-index:999;pointer-events:none;}
.thumb-wrap:hover .thumb-preview{display:block;}

/* Badges */
.badge-cat{background:var(--bg-body);padding:4px 10px;border-radius:99px;font-size:11px;font-weight:600;border:1px solid var(--border-color)}
.stock-ok{color:#10b981;font-weight:700}
.stock-low{color:#f59e0b;font-weight:700}
.stock-out{color:#ef4444;font-weight:700}
.stock-pip{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}

/* Acciones */
.inv-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.btn-edit{background:#0ea5e9;color:#fff;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:opacity .2s}
.btn-edit:hover{opacity:.85}
.btn-del{background:#fee2e2;color:#ef4444;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:background .2s}
.btn-del:hover{background:#fecaca}
.btn-archive{background:#fef3c7;color:#b45309;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;border:none;cursor:pointer;transition:background .2s}
.btn-archive:hover{background:#fde68a}
.btn-restore{background:#d1fae5;color:#065f46;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;border:none;cursor:pointer;transition:background .2s}
.btn-restore:hover{background:#a7f3d0}

/* Filas coloreadas por stock */
.row-stock-out td{background:rgba(239,68,68,.04)!important;}
.row-stock-low td{background:rgba(245,158,11,.04)!important;}
.row-stock-out:hover td{background:rgba(239,68,68,.08)!important;}
.row-stock-low:hover td{background:rgba(245,158,11,.08)!important;}

/* Menú de acciones ⋯ */
.action-menu-wrap{position:relative;display:inline-block;}
.btn-dots{background:var(--bg-body);border:1px solid var(--border-color);color:var(--text-main);width:32px;height:32px;border-radius:8px;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;transition:background .15s;}
.btn-dots:hover{background:var(--border-color);}
.action-dropdown{display:none;position:absolute;right:0;top:36px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:500;min-width:150px;overflow:hidden;}
.action-dropdown.open{display:block;animation:fadeDown .15s ease;}
.action-dropdown a,.action-dropdown button{display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;background:none;border:none;border-bottom:1px solid var(--border-color);font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;color:var(--text-main);text-align:left;transition:background .15s;box-sizing:border-box;}
.action-dropdown a:last-child,.action-dropdown button:last-child{border-bottom:none;}
.action-dropdown a:hover,.action-dropdown button:hover{background:var(--bg-body);}
.action-dropdown .drop-del{color:#ef4444!important;}
.action-dropdown .drop-archive{color:#b45309!important;}

/* Contador de caracteres */
.char-counter{font-size:11px;color:var(--text-muted);text-align:right;margin-top:4px;}
.char-counter.over{color:#ef4444;font-weight:700;}

/* Preview imagen URL */
.url-preview-wrap{display:flex;gap:10px;align-items:flex-start;}
.url-preview-img{width:60px;height:60px;border-radius:8px;object-fit:cover;border:1px solid var(--border-color);display:none;flex-shrink:0;}

/* KPI archivados — pulso si hay items */
@keyframes kpiPulse{0%,100%{box-shadow:0 0 0 0 rgba(180,83,9,.3);}50%{box-shadow:0 0 0 6px rgba(180,83,9,0);}}
.kpi-archivados-alert{border-color:#fde68a!important;animation:kpiPulse 2s ease-in-out infinite;}

/* ── Sección archivados ─────────────────────────────────── */
.archived-section{margin-top:36px}
.archived-toggle{display:flex;align-items:center;justify-content:space-between;background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:16px 22px;cursor:pointer;user-select:none;transition:background .2s}
.archived-toggle:hover{background:var(--bg-body)}
.archived-toggle-left{display:flex;align-items:center;gap:12px}
.archived-toggle-title{font-size:16px;font-weight:700;color:var(--text-main)}
.archived-badge{background:#fef3c7;color:#b45309;font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px;border:1px solid #fde68a}
.archived-chevron{font-size:18px;color:var(--text-muted);transition:transform .3s}
.archived-chevron.open{transform:rotate(180deg)}

.archived-body{display:none;margin-top:12px;border:1px solid #fde68a;border-radius:14px;overflow:hidden;background:var(--bg-card)}
.archived-body.open{display:block;animation:fadeDown .25s ease}
@keyframes fadeDown{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}

.archived-row{display:flex;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid var(--border-color);transition:background .15s}
.archived-row:last-child{border-bottom:none}
.archived-row:hover{background:rgba(251,191,36,.06)}
.archived-thumb{width:44px;height:44px;border-radius:8px;object-fit:cover;border:1px solid var(--border-color);flex-shrink:0;opacity:.7}
.archived-thumb-ph{width:44px;height:44px;border-radius:8px;background:var(--border-color);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;opacity:.7}
.archived-info{flex:1;min-width:0}
.archived-name{font-weight:600;color:var(--text-muted);font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.archived-meta{font-size:12px;color:var(--text-muted);margin-top:2px}
.archived-empty{text-align:center;padding:28px;color:var(--text-muted);font-size:14px}
</style>
<script>
if(localStorage.getItem('dark-mode')==='true'){document.documentElement.classList.add('dark-mode')}
function toggleDarkMode(){let h=document.documentElement;h.classList.toggle('dark-mode');localStorage.setItem('dark-mode',h.classList.contains('dark-mode'));document.getElementById('theme-icon').innerText=h.classList.contains('dark-mode')?'☀️':'🌙'}
</script>
</head>
<body>

<?php if(($_SESSION['rol']??'')==='admin' && $conf_nav['modo_mantenimiento']==1): ?>
<div style="background:#ef4444;color:white;text-align:center;padding:10px;font-weight:bold;z-index:9999;position:relative;">
  ⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla)
  <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff;text-decoration:underline;margin-left:10px;">Desactivar</a>
</div>
<?php endif; ?>

<!-- NAVBAR -->
<nav class="navbar"><a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
<div class="mobile-menu-toggle" onclick="document.querySelector('.navbar .menu').classList.toggle('open')">☰</div>
<div class="search-container">
  <form action="index.php" method="GET" class="search-form">
    <input type="hidden" name="c" value="tienda"><input type="hidden" name="a" value="inicio">
    <input type="text" name="q" id="searchInput" placeholder="¿Qué buscas?" autocomplete="off" value="<?php echo e($_GET['q']??''); ?>">
    <span class="search-icon">🔍</span>
  </form>
  <div id="ajaxResults"></div>
</div>
<div class="menu">
  <div class="user-dropdown">
    <button class="btn-user" style="color:#cbd5e1;font-weight:500;">Catálogo <span>▼</span></button>
    <div class="dropdown-content">
      <a href="index.php">Todas las ofertas</a>
      <?php foreach($cats_nav as $cn): ?><a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a><?php endforeach; ?>
    </div>
  </div>
  <button onclick="toggleDarkMode()" style="background:none;border:none;font-size:20px;cursor:pointer;" id="theme-icon"><script>document.write(localStorage.getItem('dark-mode')==='true'?'☀️':'🌙');</script></button>
  <?php if(!isset($_SESSION['usuario'])): ?><a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
  <?php else: ?><?php if($_SESSION['rol']==='admin'): ?><a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9;font-weight:bold;">⚙️ Admin</a><?php endif; ?>
  <div class="user-dropdown"><button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
  <div class="dropdown-content">
    <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
    <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
    <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
    <a href="index.php?c=auth&a=salir" style="color:#ef4444!important;">🚪 Cerrar Sesión</a>
  </div></div><?php endif; ?>
</div></nav>

<!-- CONTENIDO -->
<div class="container">
<div class="inv-wrapper">

  <!-- Cabecera -->
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:24px">
    <h2 style="margin:0;font-size:28px;color:#0ea5e9;font-weight:900;">
      <a href="index.php?c=admin&a=dashboard" style="text-decoration:none;color:var(--text-muted);font-size:22px;">⬅️</a> Gestión de Inventario
    </h2>
  </div>

  <!-- KPIs — ahora incluye archivados -->
  <div class="inv-kpi-row">
    <div class="inv-kpi">
      <div class="inv-kpi-icon" style="background:#dbeafe;">💻</div>
      <div><div class="inv-kpi-label">Productos activos</div><div class="inv-kpi-value" style="color:#3b82f6;"><?php echo $total_productos; ?></div></div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-icon" style="background:#d1fae5;">📦</div>
      <div><div class="inv-kpi-label">Unidades totales</div><div class="inv-kpi-value" style="color:#10b981;"><?php echo $total_stock; ?></div></div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-icon" style="background:#fef9c3;">⚠️</div>
      <div><div class="inv-kpi-label">Stock bajo (≤5)</div><div class="inv-kpi-value" style="color:#f59e0b;"><?php echo $stock_bajo; ?></div></div>
    </div>
    <div class="inv-kpi">
      <div class="inv-kpi-icon" style="background:#fee2e2;">❌</div>
      <div><div class="inv-kpi-label">Sin stock</div><div class="inv-kpi-value" style="color:#ef4444;"><?php echo $sin_stock; ?></div></div>
    </div>
    <!-- ★ KPI nuevo: archivados -->
    <div class="inv-kpi <?php echo $total_archivados > 0 ? 'kpi-archivados-alert' : ''; ?>" style="cursor:pointer;" onclick="toggleArchivados()" title="Ver productos archivados">
      <div class="inv-kpi-icon" style="background:#fef3c7;">🗃️</div>
      <div><div class="inv-kpi-label">Archivados</div><div class="inv-kpi-value" style="color:#b45309;"><?php echo $total_archivados; ?></div></div>
    </div>
  </div>

  <!-- Formulario agregar -->
  <div class="inv-form-card">
    <h3>➕ Añadir Nuevo Artículo</h3>
    <form action="index.php?c=admin&a=crearProducto" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
      <div class="inv-form-row">
        <div class="input-group" style="flex:2;min-width:180px;">
          <input type="text" name="nombre" id="inputNombre" placeholder="Nombre del Producto" maxlength="100" required oninput="contarChars('inputNombre','cntNombre',100)">
          <div class="char-counter" id="cntNombre">0 / 100</div>
        </div>
        <div class="select-wrapper" style="width:180px;"><select name="id_categoria">
          <?php foreach($categorias as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo e($c['nombre']); ?></option><?php endforeach; ?>
        </select></div>
        <div class="input-group" style="width:120px;"><label style="font-size:11px;">Precio Real</label><input type="number" step="0.01" name="precio" placeholder="$" required></div>
        <div class="input-group" style="width:130px;"><label style="font-size:11px;">Precio Tachado</label><input type="number" step="0.01" name="precio_anterior" value="0.00" placeholder="$"></div>
        <div class="input-group" style="width:100px;"><label style="font-size:11px;">Stock</label><input type="number" name="stock" placeholder="Unid." required></div>
      </div>
      <div class="inv-form-row">
        <div class="input-group" style="flex:1;"><label>Imágenes (Hasta 5):</label><input type="file" name="imagenes[]" accept="image/*" multiple style="padding:10px;background:var(--bg-input);border:1px dashed #0ea5e9;"></div>
        <div class="input-group" style="flex:1;">
          <label>O usar URL:</label>
          <div class="url-preview-wrap">
            <input type="url" name="imagen_url" id="inputImagenUrl" placeholder="http://..." oninput="previsualizarUrl(this.value,'previewUrlImg')" style="flex:1;">
            <img id="previewUrlImg" class="url-preview-img" alt="preview">
          </div>
        </div>
      </div>
      <div class="input-group"><textarea name="descripcion" placeholder="Descripción detallada" required style="height:80px;"></textarea></div>
      <button type="submit" class="btn-submit" style="background:#10b981;">Publicar en Tienda 🚀</button>
    </form>
  </div>

  <!-- Barra de herramientas -->
  <div class="inv-toolbar">
    <div class="inv-search">
      <span class="si">🔍</span>
      <input type="text" id="filtroNombre" placeholder="Buscar producto..." oninput="filtrarTabla()">
    </div>
    <div class="inv-filter">
      <select id="filtroCat" onchange="filtrarTabla()">
        <option value="">Todas las categorías</option>
        <?php foreach($categorias as $c): ?>
          <option value="<?php echo strtolower(e($c['nombre'])); ?>"><?php echo e($c['nombre']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="inv-filter">
      <select id="filtroStock" onchange="filtrarTabla()">
        <option value="">Todo el stock</option>
        <option value="ok">Stock normal</option>
        <option value="low">Stock bajo (≤5)</option>
        <option value="out">Sin stock</option>
      </select>
    </div>
    <span class="inv-count" id="contadorProductos"><?php echo $total_productos; ?> productos</span>
  </div>

  <!-- Tabla productos activos -->
  <div class="inv-table-wrap">
    <table class="inv-table" id="tablaProductos">
      <thead>
        <tr>
          <th>Img</th>
          <th>ID</th>
          <th>Nombre</th>
          <th>Categoría</th>
          <th>Precio</th>
          <th>Stock</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($productos as $p): ?>
        <?php
          $stockClass = $p['stock'] == 0 ? 'stock-out' : ($p['stock'] <= 5 ? 'stock-low' : 'stock-ok');
          $stockPip   = $p['stock'] == 0 ? '#ef4444' : ($p['stock'] <= 5 ? '#f59e0b' : '#10b981');
          $stockLabel = $p['stock'] == 0 ? 'out' : ($p['stock'] <= 5 ? 'low' : 'ok');
        ?>
        <tr data-nombre="<?php echo strtolower(e($p['nombre'])); ?>"
            data-cat="<?php echo strtolower(e($p['categoria'] ?? '')); ?>"
            data-stock="<?php echo $stockLabel; ?>"
            class="<?php echo $p['stock'] == 0 ? 'row-stock-out' : ($p['stock'] <= 5 ? 'row-stock-low' : ''); ?>">
          <td>
            <?php if(!empty($p['imagen'])): ?>
              <div class="thumb-wrap">
                <img src="<?php echo e($p['imagen']); ?>" alt="" class="prod-thumb">
                <img src="<?php echo e($p['imagen']); ?>" alt="" class="thumb-preview">
              </div>
            <?php else: ?>
              <div class="prod-thumb-placeholder">📦</div>
            <?php endif; ?>
          </td>
          <td style="color:var(--text-muted);font-size:13px;">#<?php echo $p['id']; ?></td>
          <td style="font-weight:600;color:var(--text-main);"><?php echo e($p['nombre']); ?></td>
          <td><span class="badge-cat"><?php echo e($p['categoria'] ?? '—'); ?></span></td>
          <td>
            <b style="color:#0ea5e9;">$<?php echo number_format($p['precio'],2); ?></b>
            <?php if(!empty($p['precio_anterior']) && $p['precio_anterior'] > 0): ?>
              <br><span style="font-size:11px;color:var(--text-muted);text-decoration:line-through;">$<?php echo number_format($p['precio_anterior'],2); ?></span>
            <?php endif; ?>
          </td>
          <td>
            <span class="<?php echo $stockClass; ?>">
              <span class="stock-pip" style="background:<?php echo $stockPip; ?>"></span><?php echo $p['stock']; ?> uds.
            </span>
          </td>
          <td>
            <!-- Menú ⋯ -->
            <div class="action-menu-wrap">
              <button class="btn-dots" onclick="toggleActionMenu(this)" title="Acciones">⋯</button>
              <div class="action-dropdown">
                <a href="index.php?c=admin&a=editarProducto&id=<?php echo $p['id']; ?>">✏️ Editar</a>
                <button class="drop-archive" onclick="confirmarArchivar(<?php echo $p['id']; ?>, '<?php echo addslashes(e($p['nombre'])); ?>')">🗃️ Archivar</button>
                <button class="drop-del" onclick="confirmarEliminar(<?php echo $p['id']; ?>, '<?php echo addslashes(e($p['nombre'])); ?>')">🗑️ Eliminar</button>
              </div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="inv-empty" id="sinResultados" style="display:none;">😕 No se encontraron productos con ese criterio.</div>
  </div>

  <!-- ★ SECCIÓN ARCHIVADOS -->
  <div class="archived-section" id="seccionArchivados">
    <div class="archived-toggle" onclick="toggleArchivados()">
      <div class="archived-toggle-left">
        <span style="font-size:22px;">🗃️</span>
        <span class="archived-toggle-title">Productos Archivados</span>
        <?php if($total_archivados > 0): ?>
          <span class="archived-badge"><?php echo $total_archivados; ?> oculto<?php echo $total_archivados != 1 ? 's' : ''; ?> de la tienda</span>
        <?php endif; ?>
      </div>
      <span class="archived-chevron" id="archivedChevron">▼</span>
    </div>

    <div class="archived-body" id="archivedBody">
      <?php if(empty($archivados)): ?>
        <div class="archived-empty">🗂️ No hay productos archivados por ahora.</div>
      <?php else: ?>
        <?php foreach($archivados as $a): ?>
        <div class="archived-row">
          <?php if(!empty($a['imagen'])): ?>
            <img src="<?php echo e($a['imagen']); ?>" alt="" class="archived-thumb">
          <?php else: ?>
            <div class="archived-thumb-ph">📦</div>
          <?php endif; ?>
          <div class="archived-info">
            <div class="archived-name"><?php echo e($a['nombre']); ?></div>
            <div class="archived-meta">
              <span class="badge-cat" style="margin-right:6px;"><?php echo e($a['categoria'] ?? '—'); ?></span>
              <b style="color:#0ea5e9;">$<?php echo number_format($a['precio'],2); ?></b>
              &nbsp;·&nbsp; <?php echo $a['stock']; ?> uds. en stock
            </div>
          </div>
          <!-- ★ Botón restaurar -->
          <form action="index.php?c=admin&a=restaurarProducto" method="POST" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
            <button type="submit" class="btn-restore">↩️ Restaurar</button>
          </form>
          <!-- Eliminar definitivo desde archivados -->
          <button class="btn-del" style="margin-left:6px;"
            onclick="confirmarEliminar(<?php echo $a['id']; ?>, '<?php echo addslashes(e($a['nombre'])); ?>')">
            🗑️
          </button>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <!-- /archivados -->

</div>
</div>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-grid">
    <div><h4>TechStore</h4><p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p></div>
    <div><h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a></div>
    <div><h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a></div>
    <div><h4>Contacto Seguro</h4><p>📧 soporte@techstore.com</p><p>📍 San Salvador, El Salvador</p><p>🛡️ Sitio verificado.</p></div>
  </div>
  <div class="footer-bottom">&copy; <?php echo date('Y'); ?> TechStore. Todos los derechos reservados.</div>
</footer>

<!-- FLOTANTES -->
<a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank">💬</a>
<button onclick="abrirSideCart()" class="cart-floating" style="border:none;cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito']??[]); ?></div></button>
<div id="custom-popup" class="modal-overlay"><div class="modal-contenido"><h3 id="popup-titulo"></h3><div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button></div></div>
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
// Menú ⋯ de acciones
function toggleActionMenu(btn) {
  const wrap = btn.closest('.action-menu-wrap');
  const drop  = wrap.querySelector('.action-dropdown');
  // Cerrar cualquier otro abierto
  document.querySelectorAll('.action-dropdown.open').forEach(d => {
    if(d !== drop) d.classList.remove('open');
  });
  drop.classList.toggle('open');
}
// Cerrar menú al hacer clic fuera
document.addEventListener('click', e => {
  if(!e.target.closest('.action-menu-wrap')) {
    document.querySelectorAll('.action-dropdown.open').forEach(d => d.classList.remove('open'));
  }
});

// Contador de caracteres
function contarChars(inputId, counterId, max) {
  const len = document.getElementById(inputId).value.length;
  const el  = document.getElementById(counterId);
  el.textContent = len + ' / ' + max;
  el.classList.toggle('over', len >= max);
}

// Preview de imagen por URL
function previsualizarUrl(url, imgId) {
  const img = document.getElementById(imgId);
  if(url.length > 10) {
    img.src = url;
    img.style.display = 'block';
    img.onerror = () => { img.style.display = 'none'; };
  } else {
    img.style.display = 'none';
  }
}


function filtrarTabla() {
  let q     = document.getElementById('filtroNombre').value.toLowerCase().trim();
  let cat   = document.getElementById('filtroCat').value.toLowerCase();
  let stock = document.getElementById('filtroStock').value;
  let filas = document.querySelectorAll('#tablaProductos tbody tr');
  let visible = 0;
  filas.forEach(tr => {
    let nombre  = tr.dataset.nombre || '';
    let trCat   = tr.dataset.cat   || '';
    let trStock = tr.dataset.stock || '';
    let ok = nombre.includes(q)
          && (cat   === '' || trCat   === cat)
          && (stock === '' || trStock === stock);
    tr.classList.toggle('hidden-row', !ok);
    if(ok) visible++;
  });
  document.getElementById('contadorProductos').textContent = visible + ' productos';
  document.getElementById('sinResultados').style.display = visible === 0 ? 'block' : 'none';
}

// Toggle sección archivados
function toggleArchivados() {
  const body    = document.getElementById('archivedBody');
  const chevron = document.getElementById('archivedChevron');
  body.classList.toggle('open');
  chevron.classList.toggle('open');
  // Guardar estado en localStorage para que recuerde si estaba abierto
  localStorage.setItem('archivados-open', body.classList.contains('open'));
}

// Restaurar estado del panel al cargar
document.addEventListener('DOMContentLoaded', () => {
  if(localStorage.getItem('archivados-open') === 'true') {
    document.getElementById('archivedBody').classList.add('open');
    document.getElementById('archivedChevron').classList.add('open');
  }
});

// Search AJAX navbar
document.getElementById('searchInput')?.addEventListener('input', function(e) {
  let q=e.target.value, resBox=document.getElementById('ajaxResults');
  if(q.length<2){resBox.style.display='none';return}
  fetch('index.php?c=tienda&a=buscarAjax&q='+q).then(r=>r.json()).then(data=>{
    if(data.length>0){let html='';data.forEach(p=>{html+=`<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`});resBox.innerHTML=html;resBox.style.display='block'}else{resBox.style.display='none'}
  });
});
document.addEventListener('click',e=>{if(e.target.id!=='searchInput'){let r=document.getElementById('ajaxResults');if(r)r.style.display='none'}});

function mostrarToast(m,i='✅'){let c=document.getElementById('toast-container'),t=document.createElement('div');t.className='toast';t.innerHTML=`<span style="font-size:20px;">${i}</span> <span>${m}</span>`;c.appendChild(t);setTimeout(()=>t.classList.add('show'),10);setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),300)},3000)}
function abrirSideCart(){document.getElementById('side-cart-menu').classList.add('open');document.getElementById('cart-overlay-bg').classList.add('open');actualizarSideCart()}
function cerrarSideCart(){document.getElementById('side-cart-menu').classList.remove('open');document.getElementById('cart-overlay-bg').classList.remove('open')}
function actualizarSideCart(){fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{document.getElementById('side-cart-items').innerHTML=d.html;document.getElementById('side-cart-total').innerText='$'+d.total;document.getElementById('cart-count').innerText=d.count;document.getElementById('side-cart-footer').style.display=d.count>0?'block':'none'})}
function removerCarrito(k){fetch('index.php?c=tienda&a=removerCarritoAjax&k='+k).then(r=>r.json()).then(()=>{actualizarSideCart();mostrarToast('Producto removido','🗑️')})}

document.addEventListener('DOMContentLoaded',()=>{let s=sessionStorage.getItem('scrollpos_'+window.location.href);if(s)window.scrollTo(0,s)});
window.addEventListener('beforeunload',()=>{sessionStorage.setItem('scrollpos_'+window.location.href,window.scrollY)});
</script>
<script src="assets/js/app.js"></script>

<!-- Form oculto para eliminar producto via POST -->
<form id="formEliminar" action="index.php?c=admin&a=eliminarProducto" method="POST" style="display:none;">
  <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
  <input type="hidden" name="id" id="eliminarId">
</form>

<!-- Form oculto para archivar producto via POST -->
<form id="formArchivar" action="index.php?c=admin&a=archivarProducto" method="POST" style="display:none;">
  <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
  <input type="hidden" name="id" id="archivarId">
</form>

<script>
function confirmarEliminar(id, nombre) {
  Swal.fire({
    title: '¿Eliminar producto?',
    html: 'Vas a eliminar permanentemente:<br><b style="color:#ef4444;">' + nombre + '</b><br><br>Esta acción no se puede deshacer.',
    icon: 'warning',
    background: '#1e293b',
    color: '#fff',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#475569',
    confirmButtonText: '🗑️ Sí, eliminar',
    cancelButtonText: 'Cancelar'
  }).then(result => {
    if(result.isConfirmed) {
      document.getElementById('eliminarId').value = id;
      document.getElementById('formEliminar').submit();
    }
  });
}

function confirmarArchivar(id, nombre) {
  Swal.fire({
    title: '¿Archivar producto?',
    html: '<b style="color:#b45309;">' + nombre + '</b> dejará de mostrarse en la tienda.<br><br>Podrás restaurarlo cuando quieras desde la sección de archivados.',
    icon: 'info',
    background: '#1e293b',
    color: '#fff',
    showCancelButton: true,
    confirmButtonColor: '#b45309',
    cancelButtonColor: '#475569',
    confirmButtonText: '🗃️ Sí, archivar',
    cancelButtonText: 'Cancelar'
  }).then(result => {
    if(result.isConfirmed) {
      document.getElementById('archivarId').value = id;
      document.getElementById('formArchivar').submit();
    }
  });
}
</script>
</body>
</html>
