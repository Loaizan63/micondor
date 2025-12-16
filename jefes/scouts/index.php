<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
require '../../config/config.php';

function safe($str) {
    return htmlspecialchars($str ?? '');
}

$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nueva_funcion'])) {
        $scoutID = (int)$_POST['scoutID'];
        $nueva_funcion = (int)$_POST['funcion'];
        $rama_funcion = (int)$_POST['rama_funcion'];
        $fecha_actual = date("Y-m-d");

        $stmtCheck = $connection->prepare("SELECT Id FROM funcion WHERE scoutID = ? AND date_until IS NULL ORDER BY date_since DESC LIMIT 1");
        $stmtCheck->bind_param("i", $scoutID);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();

        if ($resCheck && $resCheck->num_rows > 0) {
            $rowPrev = $resCheck->fetch_assoc();
            $stmtUpdate = $connection->prepare("UPDATE funcion SET date_until = ? WHERE Id = ?");
            $stmtUpdate->bind_param("si", $fecha_actual, $rowPrev['Id']);
            $stmtUpdate->execute();
        }

        $stmtNew = $connection->prepare("INSERT INTO funcion (scoutID, funcion, rama_funcion, date_since) VALUES (?, ?, ?, ?)");
        $stmtNew->bind_param("iiis", $scoutID, $nueva_funcion, $rama_funcion, $fecha_actual);
        $stmtNew->execute();

        $mensaje = "✅ Función registrada correctamente.";
    }

    if (isset($_POST['nueva_entrega'])) {
        $scoutID = (int)$_POST['scoutID'];
        $entrega = $_POST['entrega'];
        $fecha = date("Y-m-d");

        $stmt = $connection->prepare("INSERT INTO entregas (scoutID, entrega, fecha) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $scoutID, $entrega, $fecha);
        $stmt->execute();

        $mensaje = "✅ Entrega registrada correctamente.";
    }
}

if (!isset($_GET['scoutID']) || !is_numeric($_GET['scoutID'])) die("ID inválido.");
$scoutID = (int)$_GET['scoutID'];

$stmt = $connection->prepare("SELECT * FROM scouts WHERE scoutID = ?");
$stmt->bind_param("i", $scoutID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $scout = $result->fetch_assoc();
} else {
    $stmt = $connection->prepare("SELECT * FROM clan WHERE scoutID = ?");
    $stmt->bind_param("i", $scoutID);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) die("Scout no encontrado.");
    $scout = $result->fetch_assoc();
}

$stmtFuncion = $connection->prepare("SELECT * FROM funcion WHERE scoutID = ? ORDER BY date_since DESC LIMIT 1");
$stmtFuncion->bind_param("i", $scoutID);
$stmtFuncion->execute();
$resFuncion = $stmtFuncion->get_result();
$rowFuncion = $resFuncion->fetch_assoc();

$funcionTexto = "No se ha definido ninguna función.";
$funcionActiva = null;
$ramaFuncionActiva = null;

if ($rowFuncion) {
    $funcionActiva = $rowFuncion['funcion'];
    $ramaFuncionActiva = $rowFuncion['rama_funcion'];
    $funcionTexto = match (true) {
        $ramaFuncionActiva === 1 => "Lobato",
        $ramaFuncionActiva === 2 && $funcionActiva === 0 => "Scout",
        $ramaFuncionActiva === 2 && $funcionActiva === 1 => "Guía de patrulla",
        $ramaFuncionActiva === 2 && $funcionActiva === 2 => "Sub-guía de patrulla",
        $ramaFuncionActiva === 3 && $funcionActiva === 0 => "Caminante",
        $ramaFuncionActiva === 3 && $funcionActiva === 1 => "Coordinador de equipo",
        $ramaFuncionActiva === 4 && $funcionActiva === 0 => "Rover",
        $ramaFuncionActiva === 4 && $funcionActiva === 1 => "Presidente de Clan",
        $ramaFuncionActiva === 4 && $funcionActiva === 2 => "Representante Juvenil",
        default => "Función no identificada"
    };
}

function calcularEdad($fecha_nac) {
    if (!$fecha_nac) return 'Desconocida';
    $fecha = new DateTime($fecha_nac);
    $hoy = new DateTime();
    return $fecha->diff($hoy)->y;
}
function verificarFichaID($id) {
    $url5 = "https://colombia.siscout.org/generar-ficha-medica-publica/" . substr($id, -5);
    $url4 = "https://colombia.siscout.org/generar-ficha-medica-publica/" . substr($id, -4);

    if (remote_file_exists($url5)) {
        return substr($id, -5);
    } elseif (remote_file_exists($url4)) {
        return substr($id, -4);
    } else {
        return null; // No encontrada
    }
}

function remote_file_exists($url) {
    $headers = @get_headers($url);
    return is_array($headers) && strpos($headers[0], "200") !== false;
}

$fichaID = verificarFichaID($scout["scoutID"]);

$fecha = new DateTime($scout['since'] ?? 'now');
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'America/Bogota', IntlDateFormatter::GREGORIAN, "'Miembro desde el' d 'de' MMMM 'del' yyyy");
$createdAt = $formatter->format($fecha);

function funcionTextoPorRama($funcion, $rama) {
    return match (true) {
        $rama === 1 => 'Lobato',
        $rama === 2 && $funcion === 0 => 'Scout',
        $rama === 2 && $funcion === 1 => 'Guía de patrulla',
        $rama === 2 && $funcion === 2 => 'Sub-guía de patrulla',
        $rama === 3 && $funcion === 0 => 'Caminante',
        $rama === 3 && $funcion === 1 => 'Coordinador de equipo',
        $rama === 4 && $funcion === 0 => 'Rover',
        $rama === 4 && $funcion === 1 => 'Presidente de Clan',
        $rama === 4 && $funcion === 2 => 'Representante Juvenil',
        default => 'No especificado'
    };
}

// Consultas históricas
$stmtHF = $connection->prepare("SELECT * FROM funcion WHERE scoutID = ? ORDER BY date_since DESC");
$stmtHF->bind_param("i", $scoutID);
$stmtHF->execute();
$histFunc = $stmtHF->get_result();

$stmtHE = $connection->prepare("SELECT * FROM entregas WHERE scoutID = ? ORDER BY date DESC");
$stmtHE->bind_param("i", $scoutID);
$stmtHE->execute();
$histEnt = $stmtHE->get_result();
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Detalle del Scout</title>
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">
<header class="bg-[#1c190d] text-white p-4">
  <div class="max-w-5xl mx-auto flex justify-between items-center">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-12 h-12 drop-shadow-md" />
      <div class="text-xl font-bold tracking-tight">Mi Cóndor · Detalles de scout</div>
    <a href="../mis-scouts.php" class="text-sm underline hover:text-[#ffe500]">← Volver</a>
  </div>
</header>
<main class="max-w-4xl mx-auto p-6 bg-white rounded-2xl shadow-lg mt-8 space-y-6">
  <?php if ($mensaje): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded"><?= $mensaje ?></div>
  <?php endif; ?>

  <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
    <?php
      $genero = (int)$scout['genderS'];
      $imgFallback = match($genero) {
        0 => '../../../uploads/perfil-scout-H.png',
        1 => '../../../uploads/perfil-scout-M.png',
        default => '../../uploads/default-n.png'
      };
      $imgURL = "https://colombia.siscout.org/img/logo/profile/{$scoutID}.jpg";
    ?>
    <img src="<?= $imgURL ?>"
         alt="Foto de perfil"
         onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
         class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow object-cover" />

    <div>
      <h2 class="text-2xl font-bold"><?= safe($scout['name']) ?> <?= safe($scout['Last_name']) ?></h2>
      <p class="text-sm text-gray-600"><?= $createdAt ?></p>
      <p class="text-sm"><strong>Edad:</strong> <?= calcularEdad($scout['born_date']) ?> años</p>
      <p class="text-sm"><strong>Función actual:</strong> <?= $funcionTexto ?></p>
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
    <div><strong>Documento:</strong> <?= safe($scout['documento']) ?></div>
    <div><strong>Fecha de nacimiento:</strong> <?= safe($scout['born_date']) ?></div>
    <div><strong>Género:</strong>
      <?= match($scout['genderS']) {
        0 => 'Masculino',
        1 => 'Femenino',
        default => 'No responde'
      } ?>
    </div>
    <div><strong>Celular:</strong> <?= safe($scout['cel']) ?></div>
<div><strong>Email:</strong> <?= safe($scout['email'] ?? $scout['Email'] ?? 'No disponible') ?></div>

    <div><strong>Tipo de Sangre (RH):</strong> <?= safe($scout['rh']) ?></div>
  </div>
    <div class="mt-4">
  <a href="https://colombia.siscout.org/generar-ficha-medica-publica/<?= $fichaID ?>"
     class="inline-block bg-[#1c190d] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-black transition">
    Descargar ficha médica
  </a>
    </div>

  <div class="flex flex-wrap gap-4 mt-6">
    <button onclick="document.getElementById('modal-funcion').showModal()" class="bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-black">Registrar Función</button>
    <button onclick="document.getElementById('modal-entrega').showModal()" class="bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-black">Registrar Entrega</button>
  </div>
  <section class="mt-10 space-y-8">
  <h3 class="text-xl font-bold text-[#1c190d]">📜 Histórico del Scout</h3>

  <!-- Funciones -->
  <div>
    <h4 class="text-lg font-semibold mb-2">🧭 Funciones asignadas</h4>
    <?php if ($histFunc->num_rows > 0): ?>
      <div class="overflow-x-auto">
        <table class="w-full text-sm border border-gray-300 rounded overflow-hidden">
          <thead class="bg-gray-100 text-left">
            <tr>
              <th class="p-2">Función</th>
              <th class="p-2">Desde</th>
              <th class="p-2">Hasta</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $histFunc->fetch_assoc()): ?>
              <tr class="border-t">
                <td class="p-2"><?= funcionTextoPorRama($row['funcion'], $row['rama_funcion']) ?></td>
                <td class="p-2"><?= $row['date_since'] ?></td>
                <td class="p-2"><?= $row['date_until'] ?: 'Actual' ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-gray-600 italic">No se han registrado funciones aún.</p>
    <?php endif; ?>
  </div>

  <!-- Entregas -->
  <div>
    <h4 class="text-lg font-semibold mb-2">🎒 Entregas registradas</h4>
    <?php if ($histEnt->num_rows > 0): ?>
      <div class="overflow-x-auto">
        <table class="w-full text-sm border border-gray-300 rounded overflow-hidden">
          <thead class="bg-gray-100 text-left">
            <tr>
              <th class="p-2">Objeto</th>
              <th class="p-2">Fecha</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $histEnt->fetch_assoc()): ?>
              <tr class="border-t">
                <td class="p-2"><?= htmlspecialchars($row['entrega']) ?></td>
                <td class="p-2"><?= $row['fecha'] ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-gray-600 italic">No se han registrado entregas aún.</p>
    <?php endif; ?>
  </div>
</section>
</main>


<!-- Modal Función -->
<dialog id="modal-funcion" class="rounded-xl shadow-xl w-full max-w-md">
  <form method="POST" class="p-6 space-y-4">
    <h3 class="text-xl font-bold mb-2">Registrar nueva función</h3>

    <input type="hidden" name="scoutID" value="<?= $scoutID ?>">
    <input type="hidden" name="nueva_funcion" value="1">

    <label class="block text-sm font-semibold">Rama</label>
    <select name="rama_funcion" id="ramaSelect" class="w-full border border-gray-300 rounded px-3 py-2" required>
      <option value="1" <?= $ramaFuncionActiva === 1 ? 'selected' : '' ?>>Manada</option>
      <option value="2" <?= $ramaFuncionActiva === 2 ? 'selected' : '' ?>>Tropa</option>
      <option value="3" <?= $ramaFuncionActiva === 3 ? 'selected' : '' ?>>Comunidad</option>
      <option value="4" <?= $ramaFuncionActiva === 4 ? 'selected' : '' ?>>Clan</option>
    </select>

    <label class="block text-sm font-semibold">Función</label>
    <select name="funcion" id="funcionSelect" class="w-full border border-gray-300 rounded px-3 py-2" required></select>

    <div class="flex justify-end gap-2 pt-4">
      <button type="submit" class="bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-black">Guardar</button>
      <button type="button" onclick="document.getElementById('modal-funcion').close()" class="text-sm text-gray-600 hover:underline">Cancelar</button>
    </div>
  </form>

  <script>
    const funcionPorRama = {
      1: [ {value: 0, label: "Lobato"} ],
      2: [
        {value: 0, label: "Scout"},
        {value: 1, label: "Guía de patrulla"},
        {value: 2, label: "Sub-guía de patrulla"}
      ],
      3: [
        {value: 0, label: "Caminante"},
        {value: 1, label: "Coordinador de equipo"}
      ],
      4: [
        {value: 0, label: "Rover"},
        {value: 1, label: "Presidente de Clan"},
        {value: 2, label: "Representante Juvenil"}
      ]
    };

    const funcionActual = <?= $funcionActiva ?? 'null' ?>;
    const ramaActual = <?= $ramaFuncionActiva ?? 'null' ?>;

    function actualizarFunciones() {
      const rama = parseInt(document.getElementById("ramaSelect").value);
      const funcionSelect = document.getElementById("funcionSelect");
      funcionSelect.innerHTML = "";

      if (funcionPorRama[rama]) {
        funcionPorRama[rama].forEach(f => {
          const option = document.createElement("option");
          option.value = f.value;
          option.textContent = f.label;
          if (rama === ramaActual && f.value === funcionActual) {
            option.selected = true;
          }
          funcionSelect.appendChild(option);
        });
      }
    }

    document.getElementById("ramaSelect").addEventListener("change", actualizarFunciones);
    window.addEventListener("DOMContentLoaded", actualizarFunciones);
  </script>
</dialog>



<!-- Modal Entrega -->
<dialog id="modal-entrega" class="rounded-xl shadow-xl w-full max-w-md">
  <form method="POST" class="p-6 space-y-4">
    <h3 class="text-xl font-bold mb-2">Registrar entrega</h3>
    <input type="hidden" name="scoutID" value="<?= $scoutID ?>">
    <input type="hidden" name="nueva_entrega" value="1">
    <label class="block text-sm">Nombre del objeto entregado</label>
    <input type="text" name="entrega" class="w-full border-gray-300 rounded" required>
    <div class="flex justify-end gap-2 pt-2">
      <button type="submit" class="bg-[#1c190d] text-white px-4 py-2 rounded">Guardar</button>
      <button type="button" onclick="document.getElementById('modal-entrega').close()" class="text-sm">Cancelar</button>
    </div>
  </form>
</dialog>

<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123</p>
</footer>
</body>
</html>
