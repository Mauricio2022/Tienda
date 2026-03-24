<?php
require_once 'config/helper.php';
$csrf_token = generate_csrf();
$email = $_GET['e'] ?? '';
$rutas_header = ['views/layout/header.php', 'views/partials/header.php', 'views/header.php'];
foreach($rutas_header as $rh) { if(file_exists($rh)) { require_once $rh; break; } }
?>

<style>
    .auth-wrapper { display:flex; justify-content:center; align-items:center; min-height:80vh; background:#f3f4f6; padding:40px 20px; font-family:'Segoe UI', sans-serif; }
    .auth-card { background:#ffffff; padding:40px; border-radius:12px; box-shadow:0 10px 15px -3px rgba(0,0,0,0.1); width:100%; max-width:420px; border:1px solid #e5e7eb; box-sizing:border-box; }
    .auth-header { text-align:center; margin-bottom:30px; }
    .auth-header h2 { margin:0; font-size:26px; color:#111827; }
    .auth-header p { color:#6b7280; font-size:15px; margin-top:8px; }
    .form-group { margin-bottom:20px; }
    .form-group label { display:block; margin-bottom:8px; font-size:14px; font-weight:600; color:#374151; }
    .form-group input { width:100%; padding:12px 16px; border-radius:8px; border:1px solid #d1d5db; font-size:15px; box-sizing:border-box; transition:all 0.3s; text-align:center; letter-spacing:8px; font-size:22px; font-weight:bold; }
    .form-group input:focus { outline:none; border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14,165,233,0.2); }
    .btn-submit { width:100%; padding:14px; background:#0ea5e9; color:white; border:none; border-radius:8px; font-size:16px; font-weight:bold; cursor:pointer; margin-top:10px; transition:background 0.3s; }
    .btn-submit:hover { background:#0284c7; }
    .btn-reenviar { width:100%; padding:12px; background:none; color:#0ea5e9; border:2px solid #0ea5e9; border-radius:8px; font-size:14px; font-weight:bold; cursor:pointer; margin-top:10px; transition:all 0.3s; }
    .btn-reenviar:hover { background:#f0f9ff; }
    .auth-footer { text-align:center; margin-top:20px; font-size:14px; color:#6b7280; }
    .auth-footer a { color:#0ea5e9; text-decoration:none; font-weight:600; }
    .codigo-info { background:#f0f9ff; border-left:4px solid #0ea5e9; padding:12px 15px; border-radius:6px; margin-bottom:25px; font-size:14px; color:#0369a1; }
</style>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h2>🔑 Desbloquear Cuenta</h2>
            <p>Te enviamos un código de 6 dígitos a tu correo.</p>
        </div>

        <div class="codigo-info">
            📧 Revisa la bandeja de entrada de <b><?= htmlspecialchars($email) ?></b> y escribe el código que recibiste.
        </div>

        <!-- Formulario para verificar el código -->
        <form action="index.php?c=auth&a=verificarDesbloqueo" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <div class="form-group">
                <label>Código de 6 dígitos:</label>
                <input type="text" name="codigo" maxlength="6" placeholder="000000" autofocus required>
            </div>
            <button type="submit" class="btn-submit">✅ Verificar y Desbloquear</button>
        </form>

        <!-- Formulario para reenviar el código -->
        <form action="index.php?c=auth&a=enviarCodigoDesbloqueo" method="POST" style="margin-top:5px;">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <button type="submit" class="btn-reenviar">🔄 Reenviar código</button>
        </form>

        <div class="auth-footer">
            <a href="index.php?c=auth&a=login">← Volver al inicio de sesión</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const p = new URLSearchParams(window.location.search);
    if(p.get('error') === 'codigo_invalido') {
        Swal.fire({ title: 'Código incorrecto', text: 'El código es inválido o ya expiró. Solicita uno nuevo.', icon: 'error', confirmButtonColor: '#ef4444' });
    }
    if(p.get('msg') === 'codigo_enviado') {
        Swal.fire({ title: '📧 Código enviado', text: 'Revisa tu correo. El código expira en 15 minutos.', icon: 'success', confirmButtonColor: '#10b981' });
    }
});
</script>

<?php
$rutas_footer = ['views/layout/footer.php', 'views/partials/footer.php', 'views/footer.php'];
foreach($rutas_footer as $rf) { if(file_exists($rf)) { require_once $rf; break; } }
?>
