<?php
require '../../config/config.php';
require '../../config/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dompdf\Dompdf;
use Dompdf\Options;
date_default_timezone_set('America/Bogota');

function fechaSoloFecha($fecha) {
  $meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $dt = new DateTime($fecha);
  $dia = $dt->format('j');
  $mes = $meses[$dt->format('n') - 1];
  $anio = $dt->format('Y');
  return "$dia de $mes de $anio";
}
$fechaAhora = date('Y-m-d H:i:s');

function fechaFormateada($fecha) {
  $dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
  $meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $dt = new DateTime($fecha);
  return $dias[$dt->format('w')] . ', ' . $dt->format('j') . ' de ' . $meses[$dt->format('n') - 1] . ' de ' . $dt->format('Y') . ' - ' . $dt->format('g:i A');
}

if (!isset($_GET['autId'])) exit("Falta el parámetro de autorización.");
$autId = $_GET['autId'];

// Obtener datos de la autorización
$stmt = $connection->prepare("SELECT a.*, s.name AS scout_name, s.Last_name AS scout_last, s.rama, p.*, e.* 
                              FROM autorizaciones a
                              JOIN scouts s ON s.scoutID = a.scoutID
                              JOIN padres p ON s.parentID = p.userID
                              JOIN eventos e ON e.eventID = a.eventID
                              WHERE a.autId = ?");
$stmt->bind_param("s", $autId);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) exit("Autorización no encontrada.");

// Obtener firma
$stmtFirma = $connection->prepare("SELECT * FROM firmas_generales WHERE parentID = ? ORDER BY fecha DESC LIMIT 1");
$stmtFirma->bind_param("i", $data['userID']);
$stmtFirma->execute();
$firmaData = $stmtFirma->get_result()->fetch_assoc();
if (!$firmaData) exit("Firma no encontrada.");

$firmaImg = 'data:image/png;base64,' . explode(',', $firmaData['firma'])[1];
$ramaTexto = match ((int)$data['rama']) {
  1 => 'Manada', 2 => 'Tropa', 3 => 'Comunidad', 4 => 'Clan', 5 => 'Grupo', default => 'Desconocida'
};

$hash = hash('sha256', $data['scoutID'] . $data['eventID'] . $autId . time());
$linkVerificacion = 'https://loaiza.cloud/verificar_hash.php?hash=' . $hash;
$scoutName = $data['scout_name'];
$scoutLast = $data['scout_last'];
$rama = $ramaTexto;
$eventTitle = $data['title'];
$eventSection = $data['eventBy'];
$location = $data['location'];
$leave = $data['leave_location'] ?? null;
$arrive = $data['arrive_location'] ?? null;
$parentName = $data['name'] . ' ' . $data['Last_name'];

$cc = $data['cc'];
$phone = $data['phoneNumber'];
$city = $data['city'];
$email = $data['Email'];

$fechaInicio = fechaSoloFecha($data['date']);
$fechaFin = fechaSoloFecha($data['untill']);
$diaInicio = date('d', strtotime($data['date']));
$diaFin = date('d', strtotime($data['untill']));
$mesEvento = fechaSoloFecha($data['date']);

$lugarSalida = $leave ? htmlspecialchars($leave) : 'el mismo lugar';
$lugarLlegada = $leave ? htmlspecialchars($arrive) : 'el mismo lugar';

$fechaPDF = fechaSoloFecha(date('Y-m-d'));
$lugarFecha = "{$data['city']}, $fechaPDF";
$diaInicio = date('d', strtotime($data['date']));
$diaFin = date('d', strtotime($data['untill']));
$mesEvento = fechaSoloFecha($data['date']);

$html = <<<HTML
<html>
  <head>
    <style>
      @page { margin: 0cm; }
      body {
        margin: 0cm;
        font-family: DejaVu Sans, sans-serif;
        font-size: 11px;
        line-height: 1.5;
        color: #000;
      }
      .contenido {
        padding: 3.2cm 2.2cm 2.5cm 2.2cm;
        background-image: url("https://loaiza.cloud/uploads/membrete-grupo.jpg");
        background-position: top center;
        background-repeat: no-repeat;
        background-size: 100% auto;
        min-height: 1000px;
        position: relative;
        box-sizing: border-box;
        overflow: hidden;
      }
      h1.titulo {
        text-align: center;
        font-size: 18px;
        margin-bottom: 20px;
        text-transform: uppercase;
      }
      .bold { font-weight: bold; }
      .code-box {
        background: #1c190d;
        color: #fff;
        padding: 12px;
        text-align: center;
        font-weight: bold;
        border-radius: 6px;
        font-size: 14px;
        margin-top: 20px;
      }
      .firma-box {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-top: 10px;
        gap: 20px;
      }
      .firma {
        text-align: center;
        width: 100%;
      }
      .qr {
        width: 100px;
        text-align: center;
        font-size: 5px;
        margin-top: -130px;
        margin-left: auto;
        margin-right: 0;
        position: relative;
        z-index: 10;
      }
      .legal {
        font-size: 7px;
        text-align: justify;
        margin-top: 55px;
        color: #333;
      }
    </style>
  </head>
  <body>
    <div class="contenido">
      <h1 class="titulo">Autorización de Actividades Variables</h1>
      <p class="bold">{$lugarFecha}</p>
      <p>Señores<br>
      GRUPO SCOUT CÓNDORES 123<br>
      Ciudad</p>

      <p>Con la presente yo <strong>{$parentName}</strong>, identificad@ con C.C. <strong>{$cc}</strong>,
      madre/padre de familia y/o acudiente de <strong>{$scoutName} {$scoutLast}</strong>,
      integrante de la rama <strong>{$rama}</strong>,
      autorizo a mi hij@ para que asista al evento <strong>{$eventTitle}</strong>,
      actividad preparada por el equipo de Jefatura de <strong>{$eventSection}</strong>, a realizarse en <strong>{$location}</strong>,
      del <strong>{$diaInicio}</strong> al <strong>{$diaFin}</strong> de <strong>{$mesEvento}</strong> del presente año.</p>

      <p>Tengo claro que la hora y lugar de encuentro para la actividad es el <strong>{$fechaInicio}</strong>,
      lugar <strong>{$lugarLlegada}</strong>, y que el regreso está programado para el día <strong>{$fechaFin}</strong>
      al <strong>{$lugarSalida}</strong>.</p>

      <p>De igual forma, autorizo a la Jefatura del Grupo Scout “Cóndores 123” para que actúe de la manera más adecuada si llegare a presentarse alguna eventualidad.
      Exonero a la misma de toda responsabilidad. Los gastos que surjan de su atención hospitalaria y/o cirugía serán asumidos por la póliza que otorga la ASC
      o la EPS del menor.</p>

      <p>Declaro conocer el programa y las actividades a realizar dentro del evento y que la autorización que doy es de libre decisión.</p>

      <div class="code-box">Código de Autorización: {$autId}</div>
      <div class="firma-box">
        <div class="firma">
          <img src="{$firmaImg}" height="80"><br>
          <p>__________________________________<br>
          Firma Padre/Madre de familia y/o Acudiente<br>
            C.C. {$cc}<br>
          Nombres y apellidos: {$parentName}<br>
          Teléfono de contacto: {$phone}<br>
                  hash: {$hash}</p>
        </div>
        <div class="qr">
          <img src="https://api.qrserver.com/v1/create-qr-code/?data={$linkVerificacion}&size=80x80" width="50" height="50" alt="Código QR"><br>
          Verificación digital
        </div>
      </div>
<div class="legal">
        Esta autorización se firma digitalmente conforme a la Ley 527 de 1999, el Decreto 2364 de 2012 y la Ley 1581 de 2012.
        La firma electrónica simple tiene plena validez jurídica y equivale a una firma manuscrita en Colombia. 
        La información contenida en este documento es confidencial y se encuentra protegida por la legislación sobre protección de datos personales.<br>
      </div>
      
    </div>
  </body>
</html>
HTML;


$options = new Options();
$options->set('isRemoteEnabled', true);
$pdf = new Dompdf($options);
$pdf->loadHtml($html);
$pdf->setPaper('letter');
$pdf->render();

$pdfPath = "../../uploads/autorizaciones/aut_$autId.pdf";
file_put_contents($pdfPath, $pdf->output());

// Actualizar tabla
$stmt = $connection->prepare("UPDATE autorizaciones SET pdf_pad = ?, ip = ?, date = ?, hash = ? WHERE autId = ?");
$stmt->bind_param("sssss", $pdfPath, $ip, $fechaAhora, $hash, $autId);
$ip = $_SERVER['REMOTE_ADDR'];
$stmt->execute();

// Enviar correo
try {
  $mail = new PHPMailer(true);
  $mail->isSMTP();
  $mail->Host = 'smtp.zoho.com';
  $mail->SMTPAuth = true;
  $mail->Username = SMTP_USER;
  $mail->Password = SMTP_PASS;
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
  $mail->Port = 465;

  $mail->setFrom('info@loaiza.cloud', 'Mi Cóndor');
  $mail->addAddress($data['Email'], $data['name']);
  $mail->Subject = 'Confirmación de Inscripción | Mi Cóndor';
  $mail->isHTML(true);
  $mail->CharSet = 'UTF-8';
$mail->Body = <<<HTML
<html>
  <head>
    <style>
      body {
        font-family: 'Arial', sans-serif;
        background-color: #f9f9f9;
        margin: 0;
        padding: 0;
      }
      .container {
        max-width: 600px;
        margin: auto;
        background-color: #ffffff;
        border-radius: 8px;
        padding: 30px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        color: #333;
      }
      .header {
        text-align: center;
        border-bottom: 2px solid #f3ca24;
        padding-bottom: 10px;
        margin-bottom: 20px;
      }
      .header img {
        max-height: 60px;
      }
      .title {
        font-size: 20px;
        font-weight: bold;
        color: #1c190d;
      }
      .content {
        font-size: 14px;
        line-height: 1.6;
      }
      .content strong {
        color: #1c190d;
      }
      .footer {
        margin-top: 30px;
        font-size: 12px;
        text-align: center;
        color: #999;
      }
      .highlight {
        background-color: #f3ca24;
        color: #1c190d;
        padding: 4px 8px;
        font-weight: bold;
        border-radius: 4px;
      }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="header">
        <img src="https://loaiza.cloud/uploads/logo-simplificado.png" alt="Mi Cóndor" />
      </div>
      <div class="title">¡Inscripción Exitosa!</div>
      <div class="content">
        <p>Hola <strong>{$data['name']}</strong>,</p>

        <p>Tu hij@ ha sido inscrito exitosamente al evento <strong>{$eventTitle}</strong>.</p>

        <p>Adjunto encontrarás el documento de autorización firmado electrónicamente que certifica esta inscripción.</p>

        <p class="highlight">Por favor revisa y conserva el archivo PDF adjunto.</p>

        <p>Si tienes preguntas o necesitas ayuda, no dudes en responder a este correo.</p>

        <p>Gracias por ser parte de <strong>Mi Cóndor</strong>.</p>
      </div>

      <div class="footer">
        © 2025 Mi Cóndor · Grupo Scout Cóndores 123 · Cali, Colombia
      </div>
    </div>
  </body>
</html>
HTML;

  $mail->addAttachment($pdfPath, 'Autorizacion_Evento_MiCondor.pdf');
  $mail->send();

} catch (Exception $e) {
  error_log("Error al enviar correo: " . $mail->ErrorInfo);
}

header("Location: inscribir.php?scoutID={$data['scoutID']}&eventID={$data['eventID']}&success=1");
exit;
