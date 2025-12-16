<?php
session_start();
require './config/config.php';
require './config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

// Clave secreta
$key = 'YOUR_SECRET_KEY';

// Si no hay JWT, redirige al login
if (!isset($_SESSION['jwt'])) {
    header("Location: ./secure/login.php");
    exit;
}

try {
    // Decodificar el token
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));

    // Si existe y es válido, redirigir a la carpeta según source_table
    if (isset($decoded->source_table)) {
        header("Location: ./" . $decoded->source_table . "/");
        exit;
    } else {
        // Si no tiene source_table, se considera inválido
        throw new Exception("JWT sin origen");
    }

} catch (ExpiredException $e) {
    session_unset();
    session_destroy();
    header("Location: ./secure/login.php?expired=1");
    exit;

} catch (Exception $e) {
    session_unset();
    session_destroy();
    header("Location: ./secure/login.php?invalid=1");
    exit;
}
?>