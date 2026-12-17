<?php
require_once "DB.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $sql = "SELECT u.*, r.descripcion AS rol_nombre, r.estatus 
            FROM usuarios u 
            INNER JOIN roles r ON u.id_rol = r.id 
            WHERE u.usuario = :usuario LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':usuario' => $usuario]);
    $user = $stmt->fetch();

    $esHashValido   = $user && password_verify($password, $user['password']);
    $esTextoAntiguo = $user && !$esHashValido && ($password === $user['password']);

    if ($esHashValido or $esTextoAntiguo) {
        // Verificar estado activo ANTES de crear sesión
        if (intval($user['activo']) === 0) {
            header("Location: index.php?restringido=1");
            exit();
        }

        // Si tenía contraseña en texto plano, actualizarla automáticamente a bcrypt en BD
        if ($esTextoAntiguo) {
            $nuevoHash = password_hash($password, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE usuarios SET password = :hash WHERE id = :id");
            $upd->execute([':hash' => $nuevoHash, ':id' => $user['id']]);
        }

        session_regenerate_id(true);
        $_SESSION['id']         = intval($user['id']);
        $_SESSION['usuario_id'] = intval($user['id']);
        $_SESSION['nombre']     = $user['nombre'];
        $_SESSION['usuario']    = $user['usuario'];
        $_SESSION['id_rol']     = intval($user['id_rol']);
        $_SESSION['rol_nombre'] = $user['rol_nombre'];
        $_SESSION['estatus']    = intval($user['estatus']);

        if ($_SESSION['estatus'] === 1 or $_SESSION['id_rol'] === 1) {
            header("Location: admin.php");
        } else {
            header("Location: portafolio.php");
        }
        exit();
    } else {
        header("Location: index.php?error=1");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>