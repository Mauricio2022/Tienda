<?php 
$rutas_header = ['views/layout/header.php', 'views/partials/header.php', 'views/header.php'];
foreach($rutas_header as $rh) { if(file_exists($rh)) { require_once $rh; break; } }
?>

<style>
    
    .auth-wrapper { display: flex; justify-content: center; align-items: center; min-height: 80vh; background-color: #f3f4f6; padding: 40px 20px; font-family: 'Segoe UI', system-ui, sans-serif; }
    .auth-card { background-color: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; border: 1px solid #e5e7eb; box-sizing: border-box; }
    .auth-header { text-align: center; margin-bottom: 30px; }
    .auth-header h2 { margin: 0; font-size: 28px; color: #111827; }
    .auth-header span { color: #10b981; }
    .auth-header p { color: #6b7280; font-size: 15px; margin-top: 8px; }
    .form-group { margin-bottom: 20px; text-align: left; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: #374151; }
    .form-group input { width: 100%; padding: 12px 16px; border-radius: 8px; border: 1px solid #d1d5db; background-color: #ffffff; color: #111827; font-size: 15px; box-sizing: border-box; transition: all 0.3s ease; }
    .form-group input:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2); }
    .btn-submit { width: 100%; padding: 14px; background-color: #10b981; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: background-color 0.3s ease; margin-top: 10px; }
    .btn-submit:hover { background-color: #059669; }
    .auth-footer { text-align: center; margin-top: 25px; font-size: 14px; color: #6b7280; }
    .auth-footer a { color: #10b981; text-decoration: none; font-weight: 600; }
</style>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h2>Crear <span>Cuenta</span></h2>
            <p>Únete a la comunidad de UrbanTech.</p>
        </div>
        <form action="index.php?c=auth&a=procesarRegistro" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <div class="form-group">
                <label for="usuario">Nombre y Apellido</label>
                <input type="text" id="usuario" name="usuario" required value="<?= htmlspecialchars($_GET['u'] ?? '', ENT_QUOTES) ?>" placeholder="Ej. Juan Pérez">
            </div>
            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_GET['e'] ?? '', ENT_QUOTES) ?>" placeholder="tu@correo.com">
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required placeholder="Mínimo 8 caracteres">
            </div>
            <button type="submit" class="btn-submit">Registrarse</button>
        </form>
        <div class="auth-footer">
            <p>¿Ya tienes cuenta? <a href="index.php?c=auth&a=login">Inicia Sesión</a></p>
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
        let msg = err == '1' ? 'El correo ya está registrado.' :
                  err == '2' ? 'La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.' :
                  err == '3' ? 'El nombre debe tener entre 3 y 50 caracteres.' :
                  err == '4' ? 'Correo electrónico no válido.' :
                  err == 'nombre_incompleto' ? 'Por favor ingresa tu Nombre y Apellido.' : 'Error al registrar.';
        
        Swal.fire({ title: 'Oops...', text: msg, icon: 'error', confirmButtonColor: '#10b981' });
    }
});
</script>

<?php 
$rutas_footer = ['views/layout/footer.php', 'views/partials/footer.php', 'views/footer.php'];
foreach($rutas_footer as $rf) { if(file_exists($rf)) { require_once $rf; break; } }
?>