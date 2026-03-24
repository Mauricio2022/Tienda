<?php require_once 'config/helper.php'; ?> <?php
                                            require_once 'config/db.php';
                                            $db = Conexion::conectar();
                                            $cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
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
            background-size: 200%;
        }

        figure.zoom img {
            transition: opacity 0.3s;
            display: block;
            width: 100%;
            height: 450px;
            object-fit: cover;
        }

        figure.zoom:hover img {
            opacity: 0;
        }
    </style>
    <script>
        if (localStorage.getItem('dark-mode') === 'true') {
            document.documentElement.classList.add('dark-mode');
        }

        function toggleDarkMode() {
            let html = document.documentElement;
            html.classList.toggle('dark-mode');
            localStorage.setItem('dark-mode', html.classList.contains('dark-mode'));
            document.getElementById('theme-icon').innerText = html.classList.contains('dark-mode') ? '☀️' : '🌙';
        }
    </script>
</head>

<body>
    <div class="top-banner">🎉 ¡Envío GRATIS en tu primera compra pagando con Binance! Usa el código: CRYPTO26</div>
    <nav class="navbar"><a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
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
                <script>
                    document.write(localStorage.getItem('dark-mode') === 'true' ? '☀️' : '🌙');
                </script>
            </button>
            <?php if (!isset($_SESSION['usuario'])): ?><a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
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
    <div class="container">
        <div class='form-container' style='max-width: 800px;'>
            <h2 style='color:#0ea5e9; margin-bottom:20px;'>Carrito de Compras</h2> <?php if (empty($_SESSION['carrito'])): ?> <p style='text-align:center; padding:40px; color:var(--text-muted); font-size:18px;'>Tu carrito está vacío. 🛒</p> <?php else: ?> <table class='tabla-carrito'>
                    <tr>
                        <th>Producto</th>
                        <th style='text-align:right;'>Precio</th>
                    </tr> <?php $total = 0;
                                                                                                                                                                                                                                                foreach ($_SESSION['carrito'] as $item): $total += $item['precio']; ?> <tr>
                            <td><?php echo e($item['nombre']); ?></td>
                            <td style='text-align:right;'>$<?php echo e($item['precio']); ?></td>
                        </tr> <?php endforeach; ?> <tr>
                        <td style='text-align:right; font-weight:bold; font-size:20px;'>Total:</td>
                        <td style='text-align:right; font-weight:bold; color:#0ea5e9; font-size:24px;'>$<?php echo number_format($total, 2); ?></td>
                    </tr>
                </table> <?php if (isset($_SESSION['id_usuario'])): ?> <button class='btn-submit' onclick="window.location.href='index.php?c=tienda&a=checkout'" style='margin-top:20px; font-size:18px;'>Procesar Pago Seguro 🔒</button> <?php else: ?> <button class='btn-submit' onclick="window.location.href='index.php?c=auth&a=login'" style='margin-top:20px; background:#4f46e5;'>Inicia sesión para pagar</button> <?php endif; ?> <?php endif; ?>
        </div>
    </div>
    <a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank" title="Contactar Soporte">💬</a>
    <a href="index.php?c=tienda&a=carrito" class="cart-floating">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito']); ?></div></a>

    <div id="custom-popup" class="modal-overlay">
        <div class="modal-contenido">
            <h3 id="popup-titulo"></h3>
            <div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button>
        </div>
    </div>

    <div id="toast-container"></div>

    <script>
        // BUSCADOR AJAX
        document.getElementById('searchInput')?.addEventListener('input', function(e) {
            let q = e.target.value;
            let resBox = document.getElementById('ajaxResults');
            if (q.length < 2) {
                resBox.style.display = 'none';
                return;
            }
            fetch('index.php?c=tienda&a=buscarAjax&q=' + q).then(r => r.json()).then(data => {
                if (data.length > 0) {
                    let html = '';
                    data.forEach(p => {
                        html += `<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`;
                    });
                    resBox.innerHTML = html;
                    resBox.style.display = 'block';
                } else {
                    resBox.style.display = 'none';
                }
            });
        });
        document.addEventListener('click', function(e) {
            if (e.target.id !== 'searchInput') {
                let r = document.getElementById('ajaxResults');
                if (r) r.style.display = 'none';
            }
        });

        // SISTEMA TOAST
        function mostrarToast(mensaje, icono = '✅') {
            let container = document.getElementById('toast-container');
            let toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `<span style="font-size:20px;">${icono}</span> <span>${mensaje}</span>`;
            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
    </script>
    <script src="assets/js/app.js"></script>
</body>

</html>