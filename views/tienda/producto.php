<?php $seo_title = e($p['nombre']) . ' - TechStore';
require_once 'config/helper.php'; ?> <?php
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

        /* ── Botón atrás ── */
        .btn-back {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 9px 18px; border-radius: 99px;
            background: var(--bg-card, #fff);
            border: 1.5px solid var(--border-color, #e2e8f0);
            color: var(--text-main, #1e293b);
            font-size: 14px; font-weight: 700;
            cursor: pointer; text-decoration: none;
            transition: all .2s; font-family: inherit;
            margin-bottom: 20px; display: inline-flex;
        }
        .btn-back:hover { border-color: #0ea5e9; color: #0ea5e9; transform: translateX(-2px); }

        /* ── Breadcrumb ── */
        .prod-breadcrumb {
            font-size: 13px; color: #94a3b8;
            display: flex; align-items: center; gap: 6px;
            margin-bottom: 16px; flex-wrap: wrap;
        }
        .prod-breadcrumb a { color: #0ea5e9; text-decoration: none; font-weight: 600; }
        .prod-breadcrumb a:hover { text-decoration: underline; }

        /* ── AJAX overlay ── */
        .prod-ajax-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(15,23,42,.55);
            z-index: 99990; align-items: center; justify-content: center;
            backdrop-filter: blur(4px);
        }
        .prod-ajax-overlay.show { display: flex; }
        .prod-spinner {
            width: 52px; height: 52px;
            border: 4px solid rgba(255,255,255,.15);
            border-top-color: #0ea5e9;
            border-radius: 50%;
            animation: spinP .8s linear infinite;
        }
        @keyframes spinP { to { transform: rotate(360deg); } }

        /* Similares clicables */
        .similar-ajax { cursor: pointer; }
        .similar-ajax:hover { border-color: #0ea5e9 !important; transform: translateY(-3px); box-shadow: 0 8px 20px rgba(14,165,233,.15); }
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
    <?php if (($_SESSION['rol'] ?? '') == 'admin' && $conf_nav['modo_mantenimiento'] == 1): ?>
        <div style="background:#ef4444; color:white; text-align:center; padding:10px; font-weight:bold; z-index:9999; position:relative;">⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla) <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff; text-decoration:underline; margin-left:10px;">Desactivar</a></div>
    <?php endif; ?>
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
        <div style='max-width: 1000px; margin: 0 auto;'>

            <!-- Botón atrás + Breadcrumb -->
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:16px; margin-bottom:4px;">
                <button class="btn-back" onclick="history.length > 1 ? history.back() : window.location.href='index.php?c=tienda&a=inicio'">
                    ← Volver
                </button>
                <div class="prod-breadcrumb">
                    <a href="index.php">Inicio</a> ›
                    <a href="index.php?c=tienda&a=inicio">Catálogo</a> ›
                    <?php if(!empty($p['categoria'])): ?>
                        <a href="index.php?c=tienda&a=inicio&cat=<?php echo $p['id_categoria'] ?? ''; ?>"><?php echo e($p['categoria']); ?></a> ›
                    <?php endif; ?>
                    <span style="color:var(--text-main,#1e293b);font-weight:600;"><?php echo e($p['nombre']); ?></span>
                </div>
            </div>
            <div class='form-container' style='display: flex; gap: 40px; flex-wrap: wrap; margin-bottom: 40px;'>
                <div style='flex: 1; min-width: 300px; overflow:hidden;'>
                    <figure id='zoom-container' class='zoom' onmousemove='zoomHover(event)' style='background-image: url("<?php echo e($p['imagen']); ?>");'> <img id='main-product-image' src='<?php echo e($p['imagen']); ?>' alt='<?php echo e($p['nombre']); ?>'> </figure>
                    <div class='mobile-gallery'> 
                        <?php 
                        $imgs = array_filter([$p['imagen'], $p['imagen2'], $p['imagen3'], $p['imagen4'], $p['imagen5']]);
                        foreach ($imgs as $idx => $img): 
                            if (!empty($img)): 
                        ?> 
                            <img src='<?php echo e($img); ?>' onclick='changeMainImage("<?php echo e($img); ?>")' onmouseover='this.style.borderColor="#0ea5e9"' onmouseout='this.style.borderColor="var(--border-color)"'> 
                        <?php 
                            endif;
                        endforeach; 
                        ?> 
                    </div>
                </div>
                <div style='flex: 1; min-width: 300px; display: flex; flex-direction: column; justify-content: center; position:relative;' id="product-info-column"> 
                    <span class='badge-cat' style='align-self: flex-start;'><?php echo e($p['categoria']); ?></span>
                    <h1 style='color: var(--text-main); font-size: 36px; margin-bottom: 10px;'><?php echo e($p['nombre']); ?></h1>
                    <div class='estrellas' style='font-size: 18px; margin-bottom: 20px;'> <?php $prom = round($p['promedio_estrellas'] ?? 0);
                                                                                            for ($i = 1; $i <= 5; $i++) {
                                                                                                echo ($i <= $prom) ? '⭐' : '<span style="color:#cbd5e1;">★</span>';
                                                                                            } ?> <span style='color:var(--text-muted); font-size: 14px;'>(<?php echo $p['total_resenas'] ?? 0; ?> opiniones)</span> </div>
                    <p style='color: var(--text-muted); font-size: 16px; line-height: 1.6; margin-bottom: 25px;'><?php echo nl2br(e($p['descripcion'])); ?></p>
                    <div style='border-top: 1px dashed var(--border-color); padding-top: 20px; margin-bottom: 25px;'> <?php if (isset($p['precio_anterior']) && $p['precio_anterior'] > $p['precio']): ?> <del style='color:var(--text-muted); font-size:20px; margin-right:10px; display:inline-block;'>$<?php echo e($p['precio_anterior']); ?></del> <?php endif; ?> <span style='color: #0ea5e9; font-size: 38px; font-weight: 800;'>$<?php echo e($p['precio']); ?></span>
                        <p style='color: <?php echo $p['stock'] > 0 ? "#10b981" : "#ef4444"; ?>; font-weight: bold; margin-top: 5px;'>Stock: <?php echo e($p['stock']); ?> unid.</p>
                        <p style='color:#10b981; font-weight:bold; font-size:14px; margin-top:10px;'>🚚 Envío Gratis a todo El Salvador</p>
                    </div> <?php if ($p['stock'] > 0): ?>
                        <div style='display:flex; align-items:center; gap:14px; margin-bottom:14px;'>
                            <!-- Contador − N + -->
                            <div style='display:flex; align-items:center; border:2px solid var(--border-color); border-radius:12px; overflow:hidden; background:var(--bg-body); height:52px;'>
                                <button onclick="cambiarCantidad(-1)" style='background:none; border:none; width:44px; height:52px; font-size:22px; cursor:pointer; color:var(--text-main); font-weight:300; transition:background .15s;' onmouseover="this.style.background='var(--border-color)'" onmouseout="this.style.background='none'">−</button>
                                <span id='qty-display' style='min-width:38px; text-align:center; font-size:18px; font-weight:800; color:var(--text-main);'>1</span>
                                <button onclick="cambiarCantidad(1)" style='background:none; border:none; width:44px; height:52px; font-size:22px; cursor:pointer; color:var(--text-main); font-weight:300; transition:background .15s;' onmouseover="this.style.background='var(--border-color)'" onmouseout="this.style.background='none'">+</button>
                            </div>
                            <!-- Botón agregar -->
                            <button id='btn-agregar' class='btn-submit' style='flex:1; font-size:18px; padding:16px; margin:0; transition:background .2s, transform .15s;' onclick='agregarAlCarrito(<?php echo $p['id']; ?>)'>
                                🛒 Agregar al Carrito
                            </button>
                        </div>
                        <p style='font-size:12px; color:var(--text-muted); margin-bottom:14px;'>Máximo <?php echo $p['stock']; ?> unidad<?php echo $p['stock'] != 1 ? 'es' : ''; ?> disponible<?php echo $p['stock'] != 1 ? 's' : ''; ?></p>
                    <?php else: ?>
                        <button class='btn-submit' style='background:#94a3b8; cursor:not-allowed;' disabled>Agotado</button>
                    <?php endif; ?> <div class='trust-badges'>
                        <div class='trust-badge'><span class='icon'>🔒</span><span>Pago 100%<br>Seguro</span></div>
                        <div class='trust-badge'><span class='icon'>🚚</span><span>Envío Gratis<br>Garantizado</span></div>
                        <div class='trust-badge'><span class='icon'>🛡️</span><span>Garantía de<br>Calidad</span></div>
                    </div>
                </div>
            </div> 
            
            <!-- SECCIÓN RESEÑAS CON DESGLOSE -->
            <div style='margin-top:60px; border-top:1px solid var(--border-color); padding-top:30px;'>
                <h2 style='font-size:24px; color:var(--text-main); margin-bottom:20px;'>Opiniones de Clientes</h2>
                
                <?php if (!empty($resenas)): 
                    // Calcular conteo de estrellas
                    $starCounts = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
                    foreach ($resenas as $r) {
                        $cal = (int)$r['calificacion'];
                        if (isset($starCounts[$cal])) $starCounts[$cal]++;
                    }
                    $totalResenas = count($resenas);
                ?>
                    <div style='display:flex; flex-wrap:wrap; gap:40px; margin-bottom: 30px; background:var(--bg-body); padding:20px; border-radius:12px; border:1px solid var(--border-color);'>
                        <div style='display:flex; flex-direction:column; justify-content:center; align-items:center; min-width:150px;'>
                            <span style='font-size:48px; font-weight:900; color:var(--text-main); line-height:1;'><?php echo number_format($p['promedio_estrellas'] ?? 0, 1); ?></span>
                            <div class='estrellas' style='font-size: 20px; margin: 10px 0;'> 
                                <?php $prom = round($p['promedio_estrellas'] ?? 0);
                                for ($i = 1; $i <= 5; $i++) echo ($i <= $prom) ? '⭐' : '<span style="color:#cbd5e1;">★</span>'; ?> 
                            </div>
                            <span style='color:var(--text-muted); font-size:14px;'><?php echo $totalResenas; ?> opiniones</span>
                        </div>
                        
                        <div style='flex:1; min-width:250px;'>
                            <?php for($i=5; $i>=1; $i--): 
                                $pct = $totalResenas > 0 ? ($starCounts[$i] / $totalResenas) * 100 : 0;
                            ?>
                            <div class='rating-row'>
                                <div class='rating-label'><?php echo $i; ?> ⭐</div>
                                <div class='rating-bar-bg'>
                                    <div class='rating-bar-fill' style='width:0;' data-width='<?php echo $pct; ?>%'></div>
                                </div>
                                <div class='rating-count'><?php echo $starCounts[$i]; ?></div>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div style='display:flex; flex-direction:column; gap:20px;'>
                        <?php foreach ($resenas as $r): ?>
                            <div style='background:var(--bg-card); border:1px solid var(--border-color); border-radius:12px; padding:20px; transition:0.3s;' onmouseover="this.style.borderColor='#0ea5e9'" onmouseout="this.style.borderColor='var(--border-color)'">
                                <div style='display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;'>
                                    <div style='display:flex; align-items:center; gap:10px;'>
                                        <div style='width:40px; height:40px; background:#0ea5e9; color:white; border-radius:50%; display:flex; justify-content:center; align-items:center; font-weight:bold; font-size:16px;'>
                                            <?php echo strtoupper(substr($r['nombre_usuario'], 0, 1)); ?>
                                        </div>
                                        <h4 style='font-size:16px; color:var(--text-main); margin:0;'><?php echo e($r['nombre_usuario']); ?></h4>
                                    </div>
                                    <span style='color:var(--text-muted); font-size:13px;'><?php echo date('d M Y', strtotime($r['fecha'])); ?></span>
                                </div>
                                <div class='estrellas' style='font-size: 16px; margin-bottom: 10px; margin-left:50px;'> 
                                    <?php for ($i = 1; $i <= 5; $i++) echo ($i <= $r['calificacion']) ? '⭐' : '<span style="color:#cbd5e1;">★</span>'; ?> 
                                </div>
                                <p style='color:var(--text-muted); font-size:15px; margin:0 0 0 50px; line-height:1.6;'><?php echo nl2br(e($r['comentario'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class='empty-state' style='padding: 40px 20px;'>
                        <span class='icon'>💬</span>
                        <h3 style='margin: 10px 0;'>No hay opiniones aún</h3>
                        <p style='color:var(--text-muted);'>Este producto todavía no tiene reseñas. ¡Anímate a ser el primero después de comprarlo!</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($similares)): ?><div style='margin-top:60px; border-top:1px solid var(--border-color); padding-top:30px;'>
                    <h2 style='font-size:24px; color:var(--text-main); margin-bottom:20px;'>Productos Similares que te encantarán</h2>
                    <div class='grid-productos' style='grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap:15px;'><?php foreach ($similares as $s): ?><div class='producto-card similar-ajax' onclick="navegarProductoAjax(<?php echo $s['id']; ?>)" style="transition:all .2s;"><img src='<?php echo e($s['imagen']); ?>' style='height:160px;'>
                                    <div class='producto-info' style='padding:15px;'>
                                        <h3 style='font-size:15px;'><?php echo e($s['nombre']); ?></h3><b style='color:#0ea5e9;'>$<?php echo e($s['precio']); ?></b>
                                    </div>
                                </div><?php endforeach; ?></div>
                </div><?php endif; ?>
        </div>
        <script>
            function zoomHover(e) {
                let z = e.currentTarget;
                let x = (e.offsetX || e.touches[0].pageX) / z.offsetWidth * 100;
                let y = (e.offsetY || e.touches[0].pageY) / z.offsetHeight * 100;
                z.style.backgroundPosition = x + '% ' + y + '%';
            }

            function changeMainImage(src) {
                document.getElementById('main-product-image').src = src;
                document.getElementById('zoom-container').style.backgroundImage = "url('" + src + "')";
            }
        </script>
    </div>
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
    <a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank" title="Contactar Soporte">💬</a>
    <button onclick="abrirSideCart()" class="cart-floating" style="border:none; cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito'] ?? []); ?></div></button>
    <div id="custom-popup" class="modal-overlay">
        <div class="modal-contenido">
            <h3 id="popup-titulo"></h3>
            <div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button>
        </div>
    </div>
    <div id="toast-container"></div>
    <div id="cart-overlay-bg" class="cart-overlay-bg" onclick="cerrarSideCart()"></div>
    <div id="side-cart-menu" class="side-cart-menu">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:15px; margin-bottom:15px;">
            <h2 style="color:var(--text-main); font-size:22px;">Mi Carrito 🛒</h2><button onclick="cerrarSideCart()" style="background:none; border:none; font-size:24px; cursor:pointer; color:var(--text-muted);">✖</button>
        </div>
        <div id="side-cart-items" style="flex:1; overflow-y:auto; padding-right:10px;"></div>
        <div id="side-cart-footer" style="display:none; border-top:1px solid var(--border-color); padding-top:20px; margin-top:15px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:20px; font-weight:bold; color:var(--text-main);"><span>Total:</span> <span id="side-cart-total">$0.00</span></div>
            <p style="text-align:center; color:#10b981; font-weight:bold; font-size:13px; margin-bottom:10px;">¡Envío Gratis Incluido! 🚚</p>
            <a href="index.php?c=tienda&a=checkout" class="btn-submit" style="text-align:center; text-decoration:none; display:block; padding:15px;">Proceder al Checkout 🔒</a>
        </div>
    </div>

    <div id="sticky-cart-bar" class="sticky-cart-bar">
        <div class="sticky-info">
            <img src="<?php echo e($p['imagen']); ?>" alt="<?php echo e($p['nombre']); ?>">
            <div>
                <h4><?php echo e($p['nombre']); ?></h4>
                <div class="precio">$<?php echo e($p['precio']); ?></div>
            </div>
        </div>
        <div>
            <?php if ($p['stock'] > 0): ?>
                <button class="btn-submit" style="padding:10px 25px; margin:0; font-size:15px;" onclick="agregarAlCarrito(<?php echo $p['id']; ?>); window.scrollTo({top:0, behavior:'smooth'});">🛒 Agregar</button>
            <?php else: ?>
                <button class="btn-submit" style="background:#94a3b8; padding:10px 25px; margin:0; font-size:15px; cursor:not-allowed;" disabled>Agotado</button>
            <?php endif; ?>
        </div>
    </div>

    <script>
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

        function abrirSideCart() {
            document.getElementById('side-cart-menu').classList.add('open');
            document.getElementById('cart-overlay-bg').classList.add('open');
            actualizarSideCart();
        }

        function cerrarSideCart() {
            document.getElementById('side-cart-menu').classList.remove('open');
            document.getElementById('cart-overlay-bg').classList.remove('open');
        }

        function actualizarSideCart() {
            fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r => r.json()).then(d => {
                document.getElementById('side-cart-items').innerHTML = d.html;
                document.getElementById('side-cart-total').innerText = '$' + d.total;
                document.getElementById('cart-count').innerText = d.count;
                document.getElementById('side-cart-footer').style.display = (d.count > 0) ? 'block' : 'none';
            });
        }

        function removerCarrito(k) {
            fetch('index.php?c=tienda&a=removerCarritoAjax&k=' + k).then(r => r.json()).then(d => {
                actualizarSideCart();
                mostrarToast('Producto removido', '🗑️');
            });
        }

        // ── Contador de cantidad ──────────────────────────────────────
        let qty = 1;
        const maxStock = <?php echo (int)$p['stock']; ?>;

        function cambiarCantidad(delta) {
            qty += delta;
            if (qty < 1) qty = 1;
            if (qty > maxStock) qty = maxStock;
            document.getElementById('qty-display').textContent = qty;
        }

        // ── Agregar al carrito con cantidad (FIXED) ──────────────────────────
        function agregarAlCarrito(id) {
            let btn = document.getElementById('btn-agregar');
            if (!btn || btn.disabled) return;

            let original = btn.innerHTML;

            btn.innerHTML = '⏳ Agregando...';
            btn.style.opacity = '0.7';
            btn.disabled = true;

            fetch('index.php?c=tienda&a=agregar', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'id=' + id + '&qty=' + qty
                })
                .then(response => response.json())
                .then(data => {

                    if (data.status === 'ok') {

                        btn.innerHTML = '✅ ¡' + qty + (qty > 1 ? ' unidades agregadas!' : ' unidad agregada!');
                        btn.style.background = '#10b981';
                        actualizarSideCart();

                        mostrarToast(
                            qty > 1 ?
                            qty + ' unidades añadidas al carrito' :
                            'Producto añadido al carrito',
                            '🛒'
                        );

                        // Efecto Flying Image al agregar al carrito
                        animarVueloAlCarrito('main-product-image');

                        // Resetear contador visual
                        qty = 1;
                        document.getElementById('qty-display').textContent = '1';

                    } else {
                        mostrarToast(data.msg || 'Error al agregar', '❌');
                    }

                    btn.style.opacity = '1';

                    setTimeout(() => {
                        btn.innerHTML = original;
                        btn.style.background = '';
                        btn.disabled = false;
                    }, 2000);

                })
                .catch(() => {
                    btn.innerHTML = original;
                    btn.style.opacity = '1';
                    btn.disabled = false;
                    mostrarToast('Error de conexión', '❌');
                });
        }

        // ── Animación Vuelo al Carrito ────────────────────────────────
        function animarVueloAlCarrito(imgId) {
            let img = document.getElementById(imgId);
            let cartIcon = document.querySelector('.cart-floating');
            if(!img || !cartIcon) return;

            let imgRect = img.getBoundingClientRect();
            let cartRect = cartIcon.getBoundingClientRect();

            let flyImg = img.cloneNode();
            flyImg.classList.add('fly-item');
            flyImg.style.width = '100px';
            flyImg.style.height = '100px';
            flyImg.style.left = imgRect.left + (imgRect.width/2) - 50 + 'px';
            flyImg.style.top = imgRect.top + (imgRect.height/2) - 50 + 'px';
            document.body.appendChild(flyImg);

            // Trigger reflow
            void flyImg.offsetWidth;

            flyImg.style.left = cartRect.left + (cartRect.width/2) - 15 + 'px';
            flyImg.style.top = cartRect.top + (cartRect.height/2) - 15 + 'px';
            flyImg.style.width = '20px';
            flyImg.style.height = '20px';
            flyImg.style.opacity = '0.2';
            flyImg.style.transform = 'scale(0.1) rotate(360deg)';

            setTimeout(() => {
                flyImg.remove();
                cartIcon.style.transform = 'scale(1.2)';
                setTimeout(() => cartIcon.style.transform = '', 200);
            }, 800);
        }

        // ── Navegación AJAX a producto similar ───────────────────────
        function navegarProductoAjax(id) {
            const overlay = document.getElementById('prodAjaxOverlay');
            overlay.classList.add('show');

            // Guardar scroll position por si el usuario vuelve
            sessionStorage.setItem('scrollpos_' + window.location.href, window.scrollY);

            // Hacer la transición suave: pequeño fade out, luego navegar
            document.querySelector('.container')?.style && (document.querySelector('.container').style.transition = 'opacity .25s ease');
            document.querySelector('.container')?.style && (document.querySelector('.container').style.opacity = '0');

            setTimeout(() => {
                window.location.href = 'index.php?c=tienda&a=producto&id=' + id;
            }, 250);
        }

        // ── Sticky Cart Bar y Rating Anims ────────────────────────────
        document.addEventListener('DOMContentLoaded', () => {
            // Rating animation on scroll into view
            const observer = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if(entry.isIntersecting) {
                        const fills = entry.target.querySelectorAll('.rating-bar-fill');
                        fills.forEach(f => f.style.width = f.dataset.width);
                        observer.disconnect();
                    }
                });
            });
            const ratingContainer = document.querySelector('.rating-row')?.parentElement;
            if(ratingContainer) observer.observe(ratingContainer);

            // Sticky Bar logic
            const stickyBar = document.getElementById('sticky-cart-bar');
            const mainBtn = document.getElementById('btn-agregar');
            
            window.addEventListener('scroll', () => {
                if(!mainBtn || !stickyBar) return;
                const rect = mainBtn.getBoundingClientRect();
                // Si el botón ya pasó hacia arriba (no está visible), mostrar sticky bar
                if(rect.bottom < 0) {
                    stickyBar.classList.add('visible');
                } else {
                    stickyBar.classList.remove('visible');
                }
            });
        });

    </script>
    <!-- Overlay de carga AJAX -->
    <div class="prod-ajax-overlay" id="prodAjaxOverlay">
        <div class="prod-spinner"></div>
    </div>

       <?php require_once 'views/partials/chatbot_widget.php'; ?>
    <script src="assets/js/app.js?v=1.0.1"></script>
</body>

</html>