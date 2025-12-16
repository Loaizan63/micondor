<?php
session_start();
require './config/config.php';
require './config/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit("Método inválido");

$parentID = (int)$_POST['parentID'];
$firma_base64 = $_POST['firma'];
$ip = $_SERVER['REMOTE_ADDR'];
$fecha = date('Y-m-d H:i:s');

// Verificar firma base64 válida
if (!preg_match('/^data:image\/png;base64,/', $firma_base64)) {
  exit("Firma inválida.");
}
$firmaData = explode(',', $firma_base64)[1];

// Consultar datos del acudiente
$stmt = $connection->prepare("SELECT Fname, Lname, cc, email FROM padres WHERE userID = ?");
$stmt->bind_param("i", $parentID);
$stmt->execute();
$padre = $stmt->get_result()->fetch_assoc();

if (!$padre) exit("Usuario no válido.");

$nombre = $padre['Fname'] . ' ' . $padre['Lname'];
$documento = $padre['cc'];
$email = $padre['email'];

// Generar hash
$contenidoFirmado = $parentID . '|' . $nombre . '|' . $documento . '|' . $ip . '|' . $fecha;
$hash = hash('sha256', $contenidoFirmado);

// Rutas
$directorio = '../uploads/firmas/';
if (!file_exists($directorio)) mkdir($directorio, 0755, true);

// Guardar firma como imagen temporal
$firmaPath = $directorio . 'firma_' . time() . '.png';
file_put_contents($firmaPath, base64_decode($firmaData));

// Preparar logo
$logoPath = '../uploads/logo-simplificado.png';
$logoImg = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));

// Firma para PDF
$firmaImg = 'data:image/png;base64,' . base64_encode(file_get_contents($firmaPath));

// Crear PDF
$pdfName = 'Consentimiento_MiCondor_' . $documento . '_' . time() . '.pdf';
$pdfPath = $directorio . $pdfName;

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

$html = "
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 12px; line-height: 1.5; padding: 20px; }
  .header { text-align: center; margin-bottom: 20px; }
  .section { margin-top: 20px; }
  .firma { margin-top: 40px; text-align: center; }
  .qr { margin-top: 20px; text-align: center; }
  .legal { font-size: 10px; color: #555; margin-top: 30px; text-align: justify; }
  .highlight { font-weight: bold; }
</style>

<div class='header'>
  <img src='$logoImg' height='60'><br>
  <h2>Consentimiento General</h2>
  <p>Grupo Scout Cóndores 123</p>
</div>

<div class='section'>
  <p>Yo, <span class='highlight'>$nombre</span>, identificado con el documento <span class='highlight'>$documento</span>,
  autorizo al Grupo Scout Cóndores 123 a registrar mi consentimiento general y permanente para la participación de mi(s) acudido(s)
  en actividades oficiales, y el tratamiento de mis datos conforme a la Ley 1581 de 2012.</p>

  <p>Declaro conocer que esta firma electrónica tiene validez legal según la <span class='highlight'>Ley 527 de 1999</span>
  y el <span class='highlight'>Decreto 2364 de 2012</span>, y que esta evidencia será almacenada por Mi Cóndor
  para fines administrativos, de seguridad y trazabilidad.</p>
</div>

<div class='firma'>
  <p><strong>Firma electrónica:</strong></p>
  <img src='$firmaImg' height='80'><br>
  <small>IP: $ip</small><br>
  <small>Fecha: $fecha</small><br>
  <small>Hash: $hash</small>
</div>

<div class='qr'>
  <p><strong>Verificación del hash (QR):</strong></p>
  <img src='https://api.qrserver.com/v1/create-qr-code/?data=$hash&amp;size=150x150' alt='QR'>
</div>

<div class='legal'>
  <p>Este documento constituye una prueba legal de consentimiento informado firmado electrónicamente por el acudiente registrado.
  La firma se encuentra cifrada y almacenada en los sistemas del Grupo Scout Cóndores 123 conforme a las leyes colombianas vigentes.</p>
</div>
";

$dompdf->loadHtml($html);
$dompdf->setPaper('A4');
$dompdf->render();
file_put_contents($pdfPath, $dompdf->output());

// Guardar en base de datos
$stmt = $connection->prepare("INSERT INTO firmas_generales 
  (parentID, nombre, documento, firma, ip, fecha, hash, pdf_path)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssssss", $parentID, $nombre, $documento, $firma_base64, $ip, $fecha, $hash, $pdfName);
$stmt->execute();

// Enviar correo
$mail = new PHPMailer(true);
try {
  $mail->isSMTP();
  $mail->Host = 'smtp.zoho.com';
  $mail->SMTPAuth = true;
  $mail->Username = SMTP_USER;
  $mail->Password = SMTP_PASS;
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
  $mail->Port = 465;

  $mail->setFrom('info@loaiza.cloud', 'Mi Cóndor');
  $mail->addAddress($email, $nombre);
  $mail->isHTML(true);
  $mail->Subject = 'Consentimiento General Firmado | Grupo Scout Cóndores 123';
  $mail->CharSet = 'UTF-8';

  $mail->Body = "
    <p>Hola <strong>$nombre</strong>,</p>
    <p>Gracias por registrar tu consentimiento general para el Grupo Scout Cóndores 123.</p>
    <p>Adjuntamos el documento firmado con validez legal para tu respaldo y el de la organización.</p>
    <p><em>Siempre Listos,</em><br>Equipo Mi Cóndor</p>
  ";
  $mail->addAttachment($pdfPath, 'Consentimiento_MiCondor.pdf');
  $mail->send();

} catch (Exception $e) {
  error_log("Correo no enviado: " . $mail->ErrorInfo);
}

unlink($firmaPath); // eliminar imagen temporal

header("Location: confirmacion.php");
exit;
