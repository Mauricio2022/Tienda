<?php 
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?php echo $seo_title ?? 'TechStore Pro'; ?></title>
    <link rel="stylesheet" href="assets/css/estilos.css">
    <style>
        figure.zoom { background-position: 50% 50%; background-repeat: no-repeat; position: relative; width: 100%; overflow: hidden; cursor: crosshair; border-radius: 16px; margin: 0; border: 1px solid var(--border-color); background-size: 200%; }
        figure.zoom img { transition: opacity 0.3s; display: block; width: 100%; height: 450px; object-fit: cover; }
        figure.zoom:hover img { opacity: 0; }
    </style>
    <script>
        if (localStorage.getItem('dark-mode') === 'true') { document.documentElement.classList.add('dark-mode'); }
        function toggleDarkMode() {
            let html = document.documentElement; html.classList.toggle('dark-mode');
            localStorage.setItem('dark-mode', html.classList.contains('dark-mode'));
            document.getElementById('theme-icon').innerText = html.classList.contains('dark-mode') ? '☀️' : '🌙';
        }
    </script>
</head>
<body>
    <?php if (($_SESSION['rol'] ?? '') == 'admin' && $conf_nav['modo_mantenimiento'] == 1): ?>
        <div style="background:#ef4444; color:white; text-align:center; padding:10px; font-weight:bold; z-index:9999; position:relative;">⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla) <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff; text-decoration:underline; margin-left:10px;">Desactivar</a></div>
    <?php endif; ?>
    <nav class="navbar"><a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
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
                <button class="btn-user" style="color:#cbd5e1; font-weight:500;">Catálogo <span>▼</span></button>
                <div class="dropdown-content">
                    <a href="index.php">Todas las ofertas</a>
                    <?php foreach ($cats_nav as $cn): ?><a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a><?php endforeach; ?>
                </div>
            </div>
            <button onclick="toggleDarkMode()" style="background:none; border:none; font-size:20px; cursor:pointer;" id="theme-icon">
                <script>document.write(localStorage.getItem('dark-mode') === 'true' ? '☀️' : '🌙');</script>
            </button>
            <?php if (!isset($_SESSION['usuario'])): ?><a href="index.php?c=auth&a=login" style="background:#0ea5e9; color:white; padding:10px 20px; border-radius:10px; font-weight:bold; text-decoration:none; display:inline-block; box-shadow:0 4px 6px -1px rgba(14,165,233,0.3); transition:all 0.3s;">Ingresar / Registro</a>
            <?php else: ?><?php if ($_SESSION['rol'] == 'admin'): ?><a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9; font-weight:bold;">⚙️ Admin</a><?php endif; ?>
            <div class="user-dropdown"><button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
                <div class="dropdown-content">
                    <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
                    <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
                    <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
                    <a href="index.php?c=auth&a=salir" style="color:#ef4444 !important;">🚪 Cerrar Sesión</a>
                </div>
            </div><?php endif; ?>
        </div>
    </nav>