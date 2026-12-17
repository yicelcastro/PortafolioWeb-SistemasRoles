<?php
require_once "DB.php";
if (isset($_SESSION['id'])) {
    header("Location: portafolio.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="contenedor">
        <h2>Crear <span>Cuenta</span></h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="alerta">Ese nombre de usuario ya existe o faltan datos.</div>
        <?php endif; ?>

        <form action="guardar.php" method="POST">
            <label>Nombre completo</label>
            <input type="text" name="nombre" required placeholder="Ej. Yicel Castro">

            <label>Usuario</label>
            <input type="text" name="usuario" required placeholder="Ej. yicel25">

            <label>Contraseña</label>
            <input type="password" name="password" required placeholder="Crea una contraseña">

            <button type="submit" class="btn-verde btn-full"><i class="fas fa-user-plus"></i> Registrarme</button>
        </form>

        <a href="index.php" class="enlace">¿Ya tienes cuenta? Inicia sesión aquí</a>
    </div>
</body>
</html>
