<?php
// ============================================================
// CHATBOT WIDGET - TechStore
// Incluir al final del body en views/layout/footer.php:
// <?php require_once 'views/partials/chatbot_widget.php'; 
// ============================================================
if (!isset($_SESSION)) session_start();
require_once 'config/db.php';

// ── Cargar productos desde BD para el bot ───────────────────
$productos_bot = [];
try {
    $db = Conexion::conectar();
    $res = $db->query("SELECT nombre, precio, stock FROM productos ORDER BY nombre ASC");
    if ($res) {
        while ($r = $res->fetch_assoc()) $productos_bot[] = $r;
    }
} catch (Exception $e) { /* silencioso */ }

// Serializar para JS (solo nombre, precio, stock)
$productos_json = json_encode(array_map(fn($p) => [
    'nombre' => $p['nombre'],
    'precio' => (float)$p['precio'],
    'stock'  => (int)($p['stock'] ?? 0)
], $productos_bot));
?>

<style>
/* ── Botones flotantes ─────────────────────────── */
.float-buttons {
    position: fixed;
    bottom: 100px;
    right: 28px;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 12px;
    z-index: 99998;
}
.fab {
    width: 56px; height: 56px;
    border-radius: 50%;
    border: none;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    transition: transform 0.2s, box-shadow 0.2s;
    position: relative;
}
.fab:hover { transform: translateY(-3px) scale(1.08); box-shadow: 0 10px 28px rgba(0,0,0,0.25); }
.fab-help  { background: #0ea5e9; color: #fff; }
.fab-tooltip {
    position: absolute;
    right: 66px;
    background: #0f172a;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 8px;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s;
    font-family: 'DM Sans', sans-serif;
}
.fab:hover .fab-tooltip { opacity: 1; }
.fab-tooltip::after {
    content: '';
    position: absolute;
    right: -6px; top: 50%;
    transform: translateY(-50%);
    border: 6px solid transparent;
    border-left-color: #0f172a;
    border-right: none;
}

/* ── Ventana del chat ──────────────────────────── */
.chat-window {
    position: fixed;
    bottom: 100px;
    right: 28px;
    width: 360px;
    max-height: 520px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    z-index: 99999;
    overflow: hidden;
    font-family: 'DM Sans', sans-serif;
    animation: chatIn 0.3s cubic-bezier(0.34,1.2,0.64,1) forwards;
}
@keyframes chatIn { from{opacity:0;transform:translateY(20px) scale(0.95)} to{opacity:1;transform:translateY(0) scale(1)} }

.chat-header {
    background: linear-gradient(135deg, #0f172a, #1e3a5f);
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
}
.chat-avatar {
    width: 40px; height: 40px;
    background: #0ea5e9;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.chat-header-info { flex: 1; }
.chat-header-info .name { color: #fff; font-weight: 800; font-size: 15px; margin: 0; }
.chat-header-info .status { color: #7dd3fc; font-size: 12px; font-weight: 500; display: flex; align-items: center; gap: 5px; }
.status-dot { width: 7px; height: 7px; background: #4ade80; border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
.chat-close { background: rgba(255,255,255,0.1); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; transition: background 0.2s; }
.chat-close:hover { background: rgba(239,68,68,0.7); }

/* Chips de sugerencias */
.chat-suggestions {
    padding: 10px 12px 4px;
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    border-bottom: 1px solid #f1f5f9;
    background: #fafafa;
}
.chip {
    background: #f1f5f9;
    border: 1.5px solid #e2e8f0;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    padding: 5px 11px;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.15s;
    font-family: 'DM Sans', sans-serif;
    white-space: nowrap;
}
.chip:hover { background: #0ea5e9; color: #fff; border-color: #0ea5e9; }

/* Mensajes */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 14px 14px 8px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    scroll-behavior: smooth;
}
.chat-messages::-webkit-scrollbar { width: 4px; }
.chat-messages::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 4px; }

.msg { display: flex; gap: 8px; align-items: flex-end; max-width: 90%; }
.msg.bot { align-self: flex-start; }
.msg.user { align-self: flex-end; flex-direction: row-reverse; }
.msg-avatar { width: 28px; height: 28px; background: #0ea5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
.msg-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    font-size: 13.5px;
    line-height: 1.5;
    max-width: 240px;
    word-wrap: break-word;
}
.msg.bot  .msg-bubble { background: #f1f5f9; color: #1e293b; border-bottom-left-radius: 4px; }
.msg.user .msg-bubble { background: #0ea5e9; color: #fff; border-bottom-right-radius: 4px; }
.msg-time { font-size: 10px; color: #94a3b8; margin-top: 3px; text-align: right; }

/* Typing indicator */
.typing .msg-bubble { background: #f1f5f9; padding: 12px 16px; }
.typing-dots { display: flex; gap: 4px; align-items: center; }
.typing-dots span { width: 7px; height: 7px; background: #94a3b8; border-radius: 50%; animation: bounce 1.2s infinite; }
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }
@keyframes bounce { 0%,60%,100%{transform:translateY(0)} 30%{transform:translateY(-6px)} }

/* Input */
.chat-input-wrap {
    padding: 10px 12px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    gap: 8px;
    align-items: center;
    background: #fff;
}
.chat-input {
    flex: 1;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 9px 13px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    outline: none;
    transition: border-color 0.2s;
    color: #1e293b;
}
.chat-input:focus { border-color: #0ea5e9; }
.chat-send {
    width: 38px; height: 38px;
    background: #0ea5e9;
    border: none;
    border-radius: 10px;
    color: #fff;
    cursor: pointer;
    font-size: 16px;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}
.chat-send:hover { background: #0284c7; transform: scale(1.05); }

@media(max-width:420px) {
    .chat-window { width: calc(100vw - 20px); right: 10px; bottom: 155px; }
    .float-buttons { bottom: 155px; }
}
</style>

<!-- Botones flotantes -->
<div class="float-buttons">
    <button class="fab fab-help" onclick="toggleChat()" id="fabHelp" aria-label="Asistente TechStore">
        💬
        <span class="fab-tooltip">¿Necesitas ayuda?</span>
    </button>
</div>

<!-- Ventana del chat -->
<div class="chat-window" id="chatWindow">
    <div class="chat-header">
        <div class="chat-avatar">🤖</div>
        <div class="chat-header-info">
            <p class="name">Asistente TechStore</p>
            <span class="status"><span class="status-dot"></span> En línea ahora</span>
        </div>
        <button class="chat-close" id="chatClose">&times;</button>
    </div>

    <div class="chat-suggestions" id="chatSuggestions">
        <span class="chip" onclick="enviarChip(this)">📦 Envíos</span>
        <span class="chip" onclick="enviarChip(this)">🛡️ Garantía</span>
        <span class="chip" onclick="enviarChip(this)">💳 Pagos</span>
        <span class="chip" onclick="enviarChip(this)">📱 Productos</span>
        <span class="chip" onclick="enviarChip(this)">🕐 Horario</span>
    </div>

    <div class="chat-messages" id="chatMessages"></div>

    <div class="chat-input-wrap">
        <input type="text" class="chat-input" id="chatInput" placeholder="Escribe tu pregunta..." maxlength="200" autocomplete="off">
        <button class="chat-send" id="chatSend">➤</button>
    </div>
</div>

<script>
// ── Productos desde BD ───────────────────────────────────────
const PRODUCTOS = <?= $productos_json ?>;

// ── Estado ───────────────────────────────────────────────────
let chatAbierto = false;
let esperandoRespuesta = false;

// ── Persistencia (La magia que sobrevive al cambio de página) ──
function guardarEstadoChat() {
    const msgsHTML = document.getElementById('chatMessages').innerHTML;
    sessionStorage.setItem('techstore_chat_msgs', msgsHTML);
    sessionStorage.setItem('techstore_chat_estado', chatAbierto);
}

function cargarEstadoChat() {
    const msgsGuardados = sessionStorage.getItem('techstore_chat_msgs');
    const estadoGuardado = sessionStorage.getItem('techstore_chat_estado');
    
    if (msgsGuardados) {
        document.getElementById('chatMessages').innerHTML = msgsGuardados;
        const msgs = document.getElementById('chatMessages');
        msgs.scrollTop = msgs.scrollHeight; // Bajar el scroll automático
    } else {
        // Mensaje de bienvenida solo si es la primera vez en toda la sesión
        setTimeout(() => {
            agregarMensaje('👋 ¡Hola! Soy el asistente de <strong>TechStore</strong>. Puedo ayudarte con productos, precios, envíos, garantías y más. ¿En qué te ayudo? 😊', 'bot');
        }, 300);
    }

    if (estadoGuardado === 'true') {
        abrirChatSilencioso();
    }
}

// ── Helpers ──────────────────────────────────────────────────
function hora() {
    return new Date().toLocaleTimeString('es-SV', {hour:'2-digit', minute:'2-digit'});
}

function agregarMensaje(texto, tipo) {
    const msgs = document.getElementById('chatMessages');
    const div  = document.createElement('div');
    div.className = 'msg ' + tipo;

    let bubble = `<div class="msg-bubble">${texto}`;
    bubble += `<div class="msg-time">${hora()}</div></div>`;

    if (tipo === 'bot') {
        div.innerHTML = `<div class="msg-avatar">🤖</div>${bubble}`;
    } else {
        div.innerHTML = bubble;
    }
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
    
    // Guardar historial cada vez que hay un mensaje nuevo
    guardarEstadoChat();
}

function mostrarTyping() {
    const msgs = document.getElementById('chatMessages');
    const div  = document.createElement('div');
    div.className = 'msg bot typing';
    div.id = 'typingIndicator';
    div.innerHTML = `<div class="msg-avatar">🤖</div><div class="msg-bubble"><div class="typing-dots"><span></span><span></span><span></span></div></div>`;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
}

function quitarTyping() {
    const t = document.getElementById('typingIndicator');
    if (t) t.remove();
}

// ── Motor de respuestas ──────────────────────────────────────
function obtenerRespuesta(msg) {
    const m = msg.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');

    if (/envi[oi]|despacho|entrega|llega|shipping|demora|tarda|dias/.test(m)) {
        return { texto: '🚚 <strong>Envíos gratis</strong> a todo El Salvador. El tiempo de entrega es de <strong>2 a 5 días hábiles</strong> dependiendo de tu departamento. ¡Sin costo adicional! 🎉', wa: false };
    }
    if (/garantia|garantía|defecto|daño|falla|roto|devolu|cambio|plazo/.test(m)) {
        return { texto: '🛡️ Todos nuestros productos tienen <strong>30 días de garantía</strong> contra defectos de fábrica. Si tienes algún problema, contáctanos por WhatsApp y lo resolvemos.', wa: true };
    }
    if (/pago|pagar|tarjeta|stripe|transferencia|binance|metodo|método|efectivo|cripto/.test(m)) {
        return { texto: '💳 Aceptamos los siguientes métodos de pago:<br><br>• 💳 <strong>Tarjeta</strong> (Visa/Mastercard)<br>• 🏦 <strong>Transferencia Bancaria</strong><br>• ₿ <strong>Binance Pay</strong><br><br>Todos los pagos son seguros.', wa: false };
    }
    if (/horario|hora|atencion|atención|disponible|cuando|abierto/.test(m)) {
        return { texto: '🕐 Nuestro horario de atención por WhatsApp es:<br><br><strong>Lunes a Viernes: 7:00 AM – 5:00 PM</strong><br><br>Fuera de ese horario respondemos al día siguiente hábil. 😊', wa: true };
    }

    const prodEncontrado = PRODUCTOS.find(p => {
        const nombre = p.nombre.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        return m.includes(nombre) || nombre.split(' ').some(w => w.length > 3 && m.includes(w));
    });

    if (prodEncontrado) {
        if (prodEncontrado.stock > 0) {
            return { texto: `📱 <strong>${prodEncontrado.nombre}</strong><br><br>💰 Precio: <strong>$${prodEncontrado.precio.toFixed(2)}</strong><br>✅ <strong>En stock</strong> — disponible.`, wa: false };
        } else {
            return { texto: `📱 <strong>${prodEncontrado.nombre}</strong><br><br>😔 Actualmente este producto está <strong>agotado</strong>.`, wa: true };
        }
    }

    if (/producto|catalogo|catálogo|tienen|venden|que hay|disponible|stock|lista/.test(m)) {
        const disponibles = PRODUCTOS.filter(p => p.stock > 0);
        let txt = `🛍️ Tenemos <strong>${disponibles.length} productos disponibles</strong>:<br><br>`;
        disponibles.slice(0, 5).forEach(p => { txt += `• ${p.nombre} — <strong>$${p.precio.toFixed(2)}</strong><br>`; });
        if (disponibles.length > 5) txt += `<em>...y más en nuestro catálogo.</em>`;
        return { texto: txt, wa: false };
    }

    if (/hola|buenas|hey|hi|saludos|buenos|buen/.test(m)) {
        return { texto: '👋 ¡Hola! Bienvenido a <strong>TechStore</strong>. ¿En qué te puedo ayudar? 😊', wa: false };
    }
    if (/gracias|thank|ok|perfecto|genial|listo|entend/.test(m)) {
        return { texto: '😊 ¡Con gusto! Si tienes más preguntas aquí estaré. 🚀', wa: false };
    }

    return { texto: '🤔 No tengo información sobre eso. Pero un agente humano puede ayudarte mejor.', wa: true };
}

// ── Enviar mensaje ───────────────────────────────────────────
function enviarMensaje(texto) {
    texto = texto.trim();
    if (!texto || esperandoRespuesta) return;

    document.getElementById('chatInput').value = '';
    agregarMensaje(texto, 'user');
    esperandoRespuesta = true;

    mostrarTyping();
    setTimeout(() => {
        quitarTyping();
        const resp = obtenerRespuesta(texto);
        agregarMensaje(resp.texto, 'bot');
        esperandoRespuesta = false;
    }, 700 + Math.random() * 400);
}

function enviarChip(el) {
    enviarMensaje(el.innerText.replace(/^[^\w]+/, '').trim());
}

// ── Toggle chat ──────────────────────────────────────────────
function toggleChat() {
    chatAbierto = !chatAbierto;
    aplicarEstadoVisual();
    guardarEstadoChat(); // Guardar si lo abrió o cerró
}

function abrirChatSilencioso() {
    chatAbierto = true;
    aplicarEstadoVisual();
}

function aplicarEstadoVisual() {
    const win = document.getElementById('chatWindow');
    const fab = document.getElementById('fabHelp');
    
    if (chatAbierto) {
        win.style.display = 'flex';
        fab.innerHTML = '✕<span class="fab-tooltip">Cerrar chat</span>';
        document.getElementById('chatInput').focus();
    } else {
        win.style.display = 'none';
        fab.innerHTML = '💬<span class="fab-tooltip">¿Necesitas ayuda?</span>';
    }
}

// ── Inicialización y Eventos ─────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    cargarEstadoChat(); // Restaurar todo al cargar la página
});

document.getElementById('chatClose').addEventListener('click', toggleChat);
document.getElementById('chatSend').addEventListener('click', () => enviarMensaje(document.getElementById('chatInput').value));
document.getElementById('chatInput').addEventListener('keydown', e => { if (e.key === 'Enter') enviarMensaje(e.target.value); });
</script>