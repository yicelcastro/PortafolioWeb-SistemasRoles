<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "127.0.0.1";
$db   = "sistema_roles";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;port=3306;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log("Error de conexión BD: " . $e->getMessage());
    http_response_code(500);
    exit("Error interno del servidor. Inténtalo más tarde.");
}

if (basename($_SERVER["SCRIPT_FILENAME"]) === basename(__FILE__)) {
    echo "<h2>¡Bienvenido al servidor!</h2>";
    echo "<p>Conexión a la base de datos <b>" . htmlspecialchars($db) . "</b> establecida correctamente.</p>";
}
?>