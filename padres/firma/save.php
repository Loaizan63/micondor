<?php
session_start();
require '../../config/config.php';
require '../../config/vendor/autoload.php';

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
$stmt = $connection->prepare("SELECT * FROM padres WHERE userID = ?");
$stmt->bind_param("i", $parentID);
$stmt->execute();
$padre = $stmt->get_result()->fetch_assoc();

if (!$padre) exit("Usuario no válido.");
// Definir nombres de rama según valor numérico
$ramaLabels = [
  1 => 'Manada',
  2 => 'Tropa',
  3 => 'Comunidad',
  4 => 'Clan',
  5 => 'Grupo' // por si llegas a usarlo
];

// Consultar todos los scouts asociados al acudiente
$stmt2 = $connection->prepare("SELECT Name, Last_name, rama FROM scouts WHERE parentID = ?");
$stmt2->bind_param("i", $parentID);
$stmt2->execute();
$resScout = $stmt2->get_result();

if ($resScout->num_rows === 0) {
  exit("No hay scouts asociados a este acudiente.");
}

// Armar lista de scouts con nombre y rama
$scouts = [];
while ($row = $resScout->fetch_assoc()) {
  $ramaTexto = $ramaLabels[(int)$row['rama']] ?? 'Desconocida';
  $nombreCompleto = $row['Name'] . ' ' . $row['Last_name'] . " (Rama: $ramaTexto)";
  $scouts[] = $nombreCompleto;
}

// Unir lista con formato correcto
$scoutsList = implode(', ', array_slice($scouts, 0, -1));
if (count($scouts) > 1) {
  $scoutsList .= ' y ' . end($scouts);
} else {
  $scoutsList = $scouts[0];
}

$nombre = $padre['name'] . ' ' . $padre['Lname'];
$documento = $padre['cc'];
$email = $padre['Email'];
$ciudad = 'Santiago de Cali';
setlocale(LC_TIME, 'es_CO.UTF-8');
$dia = strftime("%d");
$mes = strftime("%B");
$anio = strftime("%Y");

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
$logoPath = '../../../uploads/logo.png';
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
  ul { padding-left: 20px; margin-top: 10px; }
</style>

<div class='header'>
  <img src='$logoImg' height='60'><br>
  <h2>Consentimiento General</h2>
</div>

<p><strong>Grupo Scout Cóndores 123</strong><br>
Región Scout Valle<br>
Asociación Scouts de Colombia - NIT 860.020.474-3</p>

<p>
El Grupo Scout <strong>Cóndores 123</strong>, como organización educativa adscrita a la Asociación Scouts de Colombia,
solicita a usted, acudiente legal de <strong>$scoutsList</strong>,
autorizado para participar en actividades propias del Movimiento Scout, que formalice su consentimiento para la inscripción,
el tratamiento de datos personales y el uso institucional de información e imágenes del menor.
</p>

<p>
El acudiente <strong>$padre[name] $padre[Lname]</strong>, identificado con C.C. 
<strong>$padre[cc]</strong>, declara haber sido informado de forma clara, completa y oportuna sobre:
</p>

<ul style='margin-left: 15px;'>
  <li>La naturaleza y alcance de las actividades desarrolladas por el Grupo Scout Cóndores 123.</li>
  <li>Los riesgos inherentes a actividades al aire libre y bajo condiciones físicas exigentes, propias del programa educativo scout.</li>
  <li>La responsabilidad del acudiente de mantener afiliación activa del menor a una EPS y/o póliza de salud durante toda su participación.</li>
  <li>El uso de datos personales y registros asociados, los cuales serán almacenados en el sistema \"Mi Cóndor\", y usados exclusivamente con fines administrativos, de contacto, registro y reportes institucionales.</li>
  <li>La posibilidad de ser contactado sobre eventos, actividades, convocatorias, gestiones institucionales y reportes administrativos mediante los datos consignados.</li>
  <li>El uso no comercial de imágenes, grabaciones o declaraciones del menor durante actividades oficiales, exclusivamente con fines de promoción educativa, memoria institucional y representación del Movimiento Scout.</li>
</ul>

<p>
El acudiente autoriza el almacenamiento de esta información en los repositorios institucionales del Grupo Scout Cóndores 123,
en cumplimiento de la <strong>Ley 1581 de 2012</strong> sobre protección de datos personales, 
y declara conocer sus derechos de consulta, actualización, corrección y supresión de datos ante la entidad responsable.
</p>

<p>
Esta autorización incluye el uso de <strong>firma electrónica simple</strong>, conforme a la <strong>Ley 527 de 1999</strong> y el <strong>Decreto 2364 de 2012</strong>,
la cual será capturada mediante trazo digital (canvas) y almacenada de forma segura, acompañada de la fecha, hora, dirección IP y huella digital (hash) del consentimiento otorgado.
</p>
<p>
El Grupo Scout #123 - CONDORES de la Región Scout VALLE de la Asociación Scouts de Colombia ratifica el 
compromiso y pleno respeto a todos los puntos planteados en la presente autorización.
</p>

<p>
Se firma en la ciudad de <strong>$ciudad</strong>, a los <strong>$dia</strong> días del mes de <strong>$mes</strong> del año <strong>$anio</strong>.
</p>

<div class='firma'>
  <p><strong>Firma electrónica:</strong></p>
    <img src='$firmaImg' height='80'><br>
  <p><strong>Nombre:</strong> $nombre</p>
    <p><strong>Cedula de Ciudadania:</strong> $documento</p>
  <small>IP: $ip</small><br>
  <small>Fecha: $fecha</small><br>
  <small>Hash: $hash</small>
</div>

<div class='qr'>
  <p><strong>Verificación del hash (QR):</strong></p>
  <img src='https://api.qrserver.com/v1/create-qr-code/?data=$hash&amp;size=150x150' alt='QR de validación'>
</div>

<div class='legal'>
  <p>Este documento constituye una prueba válida de consentimiento informado firmado electrónicamente por el acudiente registrado.
  La firma digital, IP, y hash de integridad son almacenados en los sistemas oficiales del Grupo Scout Cóndores 123,
  cumpliendo con la legislación colombiana vigente.</p>
</div>
";


$dompdf->loadHtml($html);
$dompdf->setPaper('letter');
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
