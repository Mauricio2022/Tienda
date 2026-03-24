<?php
require_once 'config/helper.php';
$csrf_token = generate_csrf();
$rutas_header = ['views/layout/header.php', 'views/partials/header.php', 'views/header.php'];
foreach($rutas_header as $rh) { if(file_exists($rh)) { require_once $rh; break; } }
?>

<style>
    /* Ocultar botón Ingresar de la barra y dar estilo blanco/claro */
    
    .auth-wrapper { display: flex; justify-content: center; align-items: center; min-height: 80vh; background-color: #f3f4f6; padding: 40px 20px; font-family: 'Segoe UI', system-ui, sans-serif; }
    .auth-card { background-color: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; border: 1px solid #e5e7eb; box-sizing: border-box; }
    .auth-header { text-align: center; margin-bottom: 30px; }
    .auth-header h2 { margin: 0; font-size: 28px; color: #111827; }
    .auth-header span { color: #0ea5e9; }
    .auth-header p { color: #6b7280; font-size: 15px; margin-top: 8px; }
    .form-group { margin-bottom: 20px; text-align: left; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: #374151; }
    .form-group input { width: 100%; padding: 12px 16px; border-radius: 8px; border: 1px solid #d1d5db; background-color: #ffffff; color: #111827; font-size: 15px; box-sizing: border-box; transition: all 0.3s ease; }
    .form-group input:focus { outline: none; border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2); }
    .btn-submit { width: 100%; padding: 14px; background-color: #0ea5e9; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: background-color 0.3s ease; margin-top: 10px; }
    .btn-submit:hover { background-color: #0284c7; }
    .auth-footer { text-align: center; margin-top: 25px; font-size: 14px; color: #6b7280; }
    .auth-footer a { color: #0ea5e9; text-decoration: none; font-weight: 600; }
</style>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h2>UrbanTech <span>SV</span></h2>
            <p>Bienvenido de nuevo, inicia sesión.</p>
        </div>
        <form action="index.php?c=auth&a=procesar" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_GET['e'] ?? '', ENT_QUOTES) ?>" placeholder="tu@correo.com">
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn-submit">Ingresar</button>
        <button type="submit" style="width:100%; background:#0ea5e9; color:white; border:none; padding:12px; border-radius:8px; font-weight:bold; font-size:16px; margin-top:15px; margin-bottom:15px; cursor:pointer; box-shadow:0 4px 6px -1px rgba(14,165,233,0.3); transition: background 0.3s;">Log In</button>
</form>
        <div class="auth-footer">
            <p><a href="index.php?c=auth&a=recuperar">¿Olvidaste tu contraseña?</a></p>
            <p>¿No tienes cuenta? <a href="index.php?c=auth&a=registro">Regístrate aquí</a></p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll('a, button').forEach(el => {
        if(el.innerText.trim() === 'Ingresar' || el.innerText.trim() === 'Iniciar Sesión') el.style.display = 'none';
    });

    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.has('error')) {
        let err = urlParams.get('error');

        if(err === 'intentos') {
            let restantes = urlParams.get('restantes') ?? '1';
            let email = urlParams.get('e') ?? '';
            Swal.fire({
                title: '⚠️ Contraseña incorrecta',
                html: `Te <b>queda${restantes == 1 ? '' : 'n'} ${restantes} intento${restantes == 1 ? '' : 's'}</b> antes de que tu cuenta sea bloqueada.`,
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
                confirmButtonText: 'Intentar de nuevo'
            });
        } else if(err === 'bloqueado') {
            let email = urlParams.get('e') ?? '';
            Swal.fire({
                title: '🔒 Cuenta Bloqueada',
                html: `Tu cuenta ha sido bloqueada por múltiples intentos fallidos.<br><br>
                       <a href="index.php?c=auth&a=desbloqueoForm&e=${email}" 
                          style="background:#0ea5e9; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:bold;">
                          📧 Desbloquear con código por correo
                       </a>`,
                icon: 'error',
                showConfirmButton: false,
                showCloseButton: true
            });
        } else {
            let msg = err == '1' ? 'Correo o contraseña incorrectos.' :
                      err == 'no_verificado' ? 'Tu cuenta aún no está verificada.' :
                      err == 'token_invalido' ? 'Enlace expirado o inválido.' : 'Ocurrió un error al iniciar sesión.';
            Swal.fire({ title: 'Oops...', text: msg, icon: 'error', confirmButtonColor: '#0ea5e9' });
        }
    }
    
    if(urlParams.has('msg')) {
        let m = urlParams.get('msg');
        let msg = m == 'registrado_verificar' ? 'Revisa tu correo para verificar tu cuenta.' :
                  m == 'cuenta_verificada' ? '¡Cuenta verificada! Ya puedes entrar.' :
                  m == 'pass_actualizado' ? 'Contraseña actualizada con éxito.' :
                  m == 'cuenta_desbloqueada' ? '✅ Cuenta desbloqueada. Ya puedes iniciar sesión.' : 'Operación exitosa.';
        Swal.fire({ title: '¡Éxito!', text: msg, icon: 'success', confirmButtonColor: '#10b981' });
    }
});
</script>

<?php 
// Cargar tu footer original
$rutas_footer = ['views/layout/footer.php', 'views/partials/footer.php', 'views/footer.php'];
foreach($rutas_footer as $rf) { if(file_exists($rf)) { require_once $rf; break; } }
?>