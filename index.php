<?php
require_once "DB.php";

if (isset($_SESSION['estatus'])) {
    if ($_SESSION['estatus'] === 1) {
        header("Location: admin.php");
    } else {
        header("Location: portafolio.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Portafolio Yicel</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="contenedor">
        <h2>Iniciar <span>Sesión</span></h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="alerta"><i class="fas fa-times-circle"></i> Usuario o contraseña incorrectos.</div>
        <?php endif; ?>

        <?php if (isset($_GET['restringido'])): ?>
            <div class="alerta-warning"><i class="fas fa-ban"></i> <strong>Notificación:</strong> Tu cuenta ha sido bloqueada temporalmente por el administrador.</div>
        <?php endif; ?>

        <?php if (isset($_GET['eliminado'])): ?>
            <div class="alerta"><i class="fas fa-user-slash"></i> <strong>Notificación:</strong> Tu cuenta ha sido eliminada del sistema por el administrador.</div>
        <?php endif; ?>

        <?php if (isset($_GET['registrado'])): ?>
            <div class="exito"><i class="fas fa-check-circle"></i> ¡Registro exitoso! Ya puedes iniciar sesión.</div>
        <?php endif; ?>

        <form action="validar.php" method="POST">
            <label>Usuario</label>
            <input type="text" name="usuario" required placeholder="Ingresa tu usuario">

            <label>Contraseña</label>
            <input type="password" name="password" required placeholder="Ingresa tu contraseña">

            <button type="submit" class="btn-full"><i class="fas fa-sign-in-alt"></i> Entrar</button>
        </form>

        <a href="usuarios.php" class="enlace">¿No tienes cuenta? Regístrate aquí</a>
        <a href="portafolio.php" class="enlace" style="color: #94a3b8;">Entrar al Portafolio como invitado (sin descargas)</a>
    </div>
</body>
</html>
