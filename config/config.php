<?php
$host = 'localhost';
$usuario = 'u896023791_scouts';
$contrasena = '3sHLG!C~nK=';
$base_de_datos = 'u896023791_scouts';

$connection = new mysqli($host, $usuario, $contrasena, $base_de_datos);

// Verificar conexión
if ($connection->connect_error) {
    die("❌ Error de conexión: " . $connection->connect_error);
}

$connection->set_charset("utf8");
define('SMTP_USER', 'admin@loaiza.cloud');
define('SMTP_PASS', 'Andres6328@');


// Token de acceso para el backend (SDK PHP)
define('MP_ACCESS_TOKEN', 'APP_USR-1773753964177621-041723-230675250b481c3553b3ed43836e9365-826770843');

define('MP_PUBLIC_KEY', 'APP_USR-2048bfe6-f1d2-4e69-a09d-374eb1e614d6');
define('JWT_SECRET', 'uW8xF@93vP&k2z!Mn#Lq7B$dEjT6Ys0h');
?>
