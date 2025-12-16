<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

if (!isset($_SESSION['jwt'])) {
    header("Location: ../secure/login.php");
    exit;
}

if (isset($_GET['url'])) {
    $encodedFile = basename($_GET['url']); // base64
    $rutaBase = __DIR__ . '/../../uploads/fichas/';
    $rutaConPdf = realpath($rutaBase . $encodedFile . '.pdf');
    $rutaSinPdf = realpath($rutaBase . $encodedFile);

    $uploadsBase = realpath($rutaBase);
    $rutaFinal = null;

    if ($rutaConPdf && str_starts_with($rutaConPdf, $uploadsBase) && file_exists($rutaConPdf)) {
        $rutaFinal = $rutaConPdf;
        $claveBusqueda = $encodedFile; // almacenado sin .pdf
    } elseif ($rutaSinPdf && str_starts_with($rutaSinPdf, $uploadsBase) && file_exists($rutaSinPdf)) {
        $rutaFinal = $rutaSinPdf;
        $claveBusqueda = pathinfo($encodedFile, PATHINFO_FILENAME); // por si viene con .pdf
    } else {
        exit("Archivo no encontrado o ruta inválida.");
    }

    // Buscar en todas las tablas
    $nombreArchivo = "FichaMedica.pdf";
    $tablas = ['scouts', 'clan', 'jefes'];
    foreach ($tablas as $tabla) {
        $stmt = $connection->prepare("SELECT name, Last_name FROM $tabla WHERE ficha = ?");
        $stmt->bind_param("s", $claveBusqueda);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $safeName = preg_replace('/[^A-Za-z0-9]/', '', $row['name'] . $row['Last_name']);
            $nombreArchivo = "FichaMedica(" . $safeName . ").pdf";
            break;
        }
    }

    header('Content-Type: application/pdf');
    header("Content-Disposition: inline; filename=\"$nombreArchivo\"");
    readfile($rutaFinal);
    exit;
} else {
    echo "URL inválida.";
}
