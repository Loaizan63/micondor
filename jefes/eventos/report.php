<?php
require '../../config/config.php';
require '../../config/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// ============================
// 1. Consultar todos los asistentes
// ============================
$sql = "SELECT p.full_name, p.national_id, p.role 
        FROM attendance a
        JOIN participants p ON a.participant_id = p.id
        ORDER BY a.check_in_time DESC";

$result = $connection->query($sql);
$total_asistentes = $result->num_rows;

// ============================
// 2. Datos para PDF
// ============================
$fechaHora = date("Y-m-d H:i:s");  
$logoPath = "../../../uploads/logo-simplificado.png"; 

$logoBase64 = "";
if (file_exists($logoPath)) {
    $logoBase64 = base64_encode(file_get_contents($logoPath));
}

// ============================
// 3. Construir HTML del PDF
// ============================
$html = '
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Asistencia</title>

<style>
    @page {
        margin: 50px 40px 70px 40px;
    }

    body {
        font-family: "DejaVu Sans", sans-serif;
        color: #1c190d;
        font-size: 12px;
    }

    header {
        position: fixed;
        top: -30px;
        left: 0;
        right: 0;
        height: 40px;
        text-align: left;
    }

    footer {
        position: fixed;
        bottom: -40px;
        left: 0;
        right: 0;
        height: 30px;
        text-align: center;
        font-size: 10px;
        color: #666;
    }

    h1 {
        text-align: center;
        font-size: 22px;
        margin-bottom: 10px;
        font-weight: bold;
    }

    .total {
        text-align: center;
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 15px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    thead {
        background: #f3f3f3;
    }

    th {
        padding: 10px;
        text-align: left;
        font-size: 12px;
        text-transform: uppercase;
        color: #444;
        border-bottom: 2px solid #ddd;
    }

    td {
        padding: 10px;
        border-bottom: 1px solid #eee;
    }

    .role-scout {
        color: #0b53d9;
        font-weight: bold;
    }

    .role-ext {
        color: #d1a000;
        font-weight: bold;
    }
</style>
</head>

<body>

<header>
    <img src="data:image/png;base64,' . $logoBase64 . '" height="40">
</header>

<footer>
    Generado por Mi Cóndor © 2025 — ' . $fechaHora . '
</footer>

<h1>Reporte Completo de Asistentes</h1>

<div class="total">Total de asistentes: ' . $total_asistentes . '</div>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>ID</th>
            <th>Rol</th>
        </tr>
    </thead>
    <tbody>
';

while ($row = $result->fetch_assoc()) {
    $roleClass = ($row["role"] === "SCOUT") ? "role-scout" : "role-ext";

    $html .= '
        <tr>
            <td>'.htmlspecialchars($row["full_name"]).'</td>
            <td>'.htmlspecialchars($row["national_id"]).'</td>
            <td class="'.$roleClass.'">'.htmlspecialchars($row["role"]).'</td>
        </tr>
    ';
}

$html .= '
    </tbody>
</table>

</body>
</html>
';

// ============================
// 4. Generar PDF
// ============================
$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('letter', 'portrait');
$dompdf->render();

// Descargar PDF
$dompdf->stream("reporte_asistentes.pdf", ["Attachment" => true]);
