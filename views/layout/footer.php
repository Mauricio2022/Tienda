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
    <script>
        document.getElementById('searchInput')?.addEventListener('input', function(e) {
            let q = e.target.value; let resBox = document.getElementById('ajaxResults');
            if (q.length < 2) { resBox.style.display = 'none'; return; }
            fetch('index.php?c=tienda&a=buscarAjax&q=' + q).then(r => r.json()).then(data => {
                if (data.length > 0) {
                    let html = '';
                    data.forEach(p => { html += `<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`; });
                    resBox.innerHTML = html; resBox.style.display = 'block';
                } else { resBox.style.display = 'none'; }
            });
        });
        document.addEventListener('click', function(e) {
            if (e.target.id !== 'searchInput') { let r = document.getElementById('ajaxResults'); if (r) r.style.display = 'none'; }
        });
        function mostrarToast(mensaje, icono = '✅') {
            let container = document.getElementById('toast-container'); let toast = document.createElement('div');
            toast.className = 'toast'; toast.innerHTML = `<span style="font-size:20px;">${icono}</span> <span>${mensaje}</span>`;
            container.appendChild(toast);
            setTimeout(() => { toast.classList.add('show'); }, 10);
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3000);
        }
        function abrirSideCart() {
            document.getElementById('side-cart-menu').classList.add('open'); document.getElementById('cart-overlay-bg').classList.add('open');
            actualizarSideCart();
        }
        function cerrarSideCart() {
            document.getElementById('side-cart-menu').classList.remove('open'); document.getElementById('cart-overlay-bg').classList.remove('open');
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
                actualizarSideCart(); mostrarToast('Producto removido', '🗑️');
            });
        }
    </script>
    <script src="assets/js/app.js?v=1.0.1"></script>
    <?php require_once 'views/partials/chatbot_widget.php'; ?>
</body>
</html>