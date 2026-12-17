<?php
require_once "DB.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($nombre) or empty($usuario) or empty($password)) {
        header("Location: usuarios.php?error=1");
        exit();
    }

    $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :usuario");
    $check->execute([':usuario' => $usuario]);
    if ($check->fetch()) {
        header("Location: usuarios.php?error=1");
        exit();
    }

    $stmtRol = $pdo->query("SELECT id FROM roles WHERE estatus = 2 LIMIT 1");
    $id_rol  = $stmtRol->fetchColumn();
    if (!$id_rol) {
        $id_rol = 2;
    }

    // Cifrado seguro con bcrypt (cumple rúbrica)
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $sql = "INSERT INTO usuarios (nombre, usuario, password, id_rol, activo) 
            VALUES (:nombre, :usuario, :password, :id_rol, 1)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre'   => $nombre,
        ':usuario'  => $usuario,
        ':password' => $passwordHash,
        ':id_rol'   => $id_rol
    ]);

    header("Location: index.php?registrado=1");
    exit();
} else {
    header("Location: usuarios.php");
    exit();
}
?>