<?php
$seccionTexto = match ((int)$event['section']) {
  1 => 'Manada', 2 => 'Tropa', 3 => 'Comunidad', 4 => 'Clan', default => ''
};
?>

<div class="bg-white rounded-2xl shadow-lg flex flex-col overflow-hidden hover:shadow-xl transition-all duration-300">
  <div class="bg-gray-100 p-4 flex justify-center items-center h-44">
    <img src="<?= !empty($event['image']) ? 'https://loaiza.cloud/uploads/eventos/' . $event['image'] : 'https://loaiza.cloud/uploads/eventos/default.png' ?>"
         alt="Logo del evento"
         class="w-28 h-28 object-contain rounded border border-gray-300 shadow-sm" />
  </div>

  <div class="p-5 flex-1 flex flex-col">
    <h3 class="text-lg font-bold mb-1"><?= htmlspecialchars($event['title']) ?></h3>
    <p class="text-sm text-gray-700 mb-2 line-clamp-3"><?= nl2br(htmlspecialchars($event['description'])) ?></p>

    <div class="text-sm space-y-1 mt-auto">
      <p><strong>📍 Lugar:</strong> <?= htmlspecialchars($event['location']) ?></p>
      <p><strong>📆 Fecha:</strong>
        <?= date("d/m/Y h:i A", strtotime($event['date'])) ?>
        <?php if (!empty($event['untill'])): ?> – <?= date("d/m/Y h:i A", strtotime($event['untill'])) ?><?php endif; ?>
      </p>
      <p><strong>💰 Costo:</strong> $<?= number_format($event['cost'], 0, ',', '.') ?></p>
      <?php if ($event['incl-comida']): ?><p class="text-green-600">🍽 Incluye comida</p><?php endif; ?>
      <?php if ($event['incl-trans']): ?><p class="text-blue-600">🚌 Incluye transporte</p><?php endif; ?>
    </div>

    <div class="mt-4 flex justify-between items-center">
      <?php if (!empty($seccionTexto)): ?>
        <span class="inline-block bg-[#ffe500] text-[#1c190d] text-xs font-semibold px-3 py-1 rounded-full">
          Sección <?= $seccionTexto ?>
        </span>
      <?php else: ?>
        <span class="inline-block bg-gray-100 text-gray-700 text-xs font-medium px-3 py-1 rounded-full">
          Edades: <?= (int)$event['age_from'] ?>–<?= (int)$event['age_untill'] ?> años
        </span>
      <?php endif; ?>
      <a href="detalle.php?eventID=<?= urlencode($event['eventID']) ?>" class="text-sm text-blue-600 hover:underline">Ver más →</a>
    </div>
  </div>
</div>
