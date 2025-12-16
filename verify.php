<?php
require './config/config.php';
$hash = $_GET['hash'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Verificación de Consentimiento | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" href="../uploads/logo-simplificado.png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex items-center justify-center">

<div class="max-w-xl bg-white shadow-lg rounded-lg p-6 text-center space-y-4">
  <img src="../uploads/logo-simplificado.png" alt="Logo" class="w-16 h-16 mx-auto mb-2">
  <h1 class="text-xl font-bold">Verificación de Consentimiento</h1>

  <?php if ($hash): ?>
    <?php
    $stmt = $connection->prepare("SELECT * FROM firmas_generales WHERE hash = ?");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0):
      $data = $res->fetch_assoc();
    ?>
      <p class="text-green-700 font-semibold">✅ Documento verificado correctamente.</p>
      <div class="text-left text-sm mt-4 space-y-1">
        <p><strong>Nombre:</strong> <?= htmlspecialchars($data['nombre']) ?></p>
        <p><strong>Documento:</strong> <?= htmlspecialchars($data['documento']) ?></p>
        <p><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($data['fecha'])) ?></p>
        <p><strong>IP:</strong> <?= $data['ip'] ?></p>
        <p><strong>Hash:</strong><br><code class="break-all"><?= $data['hash'] ?></code></p>
        <p><strong>PDF:</strong> <a href="../uploads/firmas/<?= urlencode($data['pdf_path']) ?>" target="_blank" class="text-blue-600 underline">Descargar copia firmada</a></p>
      </div>
    <?php else: ?>
      <p class="text-red-600 font-semibold">❌ Hash no encontrado. Verifica que sea correcto.</p>
    <?php endif; ?>
  <?php else: ?>
    <p class="text-sm text-gray-600">Escanea el código QR de un documento de consentimiento o introduce manualmente el hash para verificar su validez.</p>
    <form method="get" class="mt-4 flex flex-col items-center gap-3">
      <input type="text" name="hash" placeholder="Pega aquí el hash..." class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring focus:ring-yellow-400">
      <button class="bg-yellow-400 px-5 py-2 rounded text-sm hover:bg-yellow-500">Verificar</button>
    </form>
  <?php endif; ?>
</div>

</body>
</html>
