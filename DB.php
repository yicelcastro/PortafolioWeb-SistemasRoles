<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar variables de entorno desde .env si el archivo existe
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
            }
        }
    }
}

$host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '';
$port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306';
$db   = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '';
$user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?: '';
$pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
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