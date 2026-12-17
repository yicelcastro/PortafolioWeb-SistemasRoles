<?php
require_once "DB.php";

/**
 * Verifica que exista una sesión activa y que el usuario siga activo en la BD.
 */
function verificarSesionActiva(PDO $pdo, bool $obligatoria = false): ?array {
    $id_sesion = $_SESSION['id'] ?? $_SESSION['usuario_id'] ?? null;

    if (!$id_sesion) {
        if ($obligatoria) {
            header("Location: index.php");
            exit();
        }
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT u.id, u.nombre, u.usuario, u.activo, u.id_rol, r.estatus, r.descripcion AS rol_nombre
        FROM usuarios u
        INNER JOIN roles r ON u.id_rol = r.id
        WHERE u.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id_sesion]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        session_unset();
        session_destroy();
        header("Location: index.php?eliminado=1");
        exit();
    }

    if (intval($usuario['activo']) === 0) {
        session_unset();
        session_destroy();
        header("Location: index.php?restringido=1");
        exit();
    }

    $_SESSION['id']         = intval($usuario['id']);
    $_SESSION['usuario_id'] = intval($usuario['id']);
    $_SESSION['nombre']     = $usuario['nombre'];
    $_SESSION['usuario']    = $usuario['usuario'];
    $_SESSION['id_rol']     = intval($usuario['id_rol']);
    $_SESSION['rol_nombre'] = $usuario['rol_nombre'];
    $_SESSION['estatus']    = intval($usuario['estatus']);

    return $usuario;
}

/**
 * Middleware exclusivo para rutas de Administrador.
 * Si no hay sesión redirige al login; si es Usuario Estándar devuelve HTTP 403 Forbidden.
 */
function requerirAdministrador(PDO $pdo): array {
    $usuario = verificarSesionActiva($pdo, true);

    if (intval($usuario['estatus']) !== 1 and intval($usuario['id_rol']) !== 1) {
        http_response_code(403);
        echo '<!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>403 Acceso Denegado</title>
            <style>
                body { background: #161822; color: #fff; font-family: "Segoe UI", sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
                .box { background: #222533; border: 1px solid #ff8a65; padding: 2.5rem; border-radius: 14px; text-align: center; max-width: 450px; }
                h1 { color: #ff8a65; font-size: 3rem; margin: 0 0 0.5rem; }
                p { color: #cbd5e1; margin-bottom: 1.5rem; }
                a { background: #4dd0e1; color: #002b30; padding: 0.7rem 1.4rem; border-radius: 8px; text-decoration: none; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class="box">
                <h1>403</h1>
                <h2>Acceso Denegado (Forbidden)</h2>
                <p>No tienes permisos de administrador para acceder a este módulo.</p>
                <a href="portafolio.php">Volver a mi Portafolio</a>
            </div>
        </body>
        </html>';
        exit();
    }

    return $usuario;
}
?>