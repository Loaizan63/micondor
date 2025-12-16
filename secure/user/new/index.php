<?php
require '../../../config/config.php';

// Obtener lista de scouts
$scouts = [];
$stmt = $connection->prepare("SELECT * FROM scouts ORDER BY Name ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $scouts[] = $row;
}




?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registro Acudiente | Mi Cóndor</title>
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png" />
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Lexend', sans-serif; }
  </style>
</head>
<body class="bg-[#fcfbf8] flex items-center justify-center min-h-screen px-4">

<main class="w-full max-w-lg bg-white shadow-xl rounded-2xl p-8">
  <div class="text-center mb-6">
    <img src="../../../../uploads/logo-simplificado.png" alt="Logo Mi Cóndor" class="w-20 h-20 mx-auto mb-3">
    <h1 class="text-2xl font-bold text-[#1c190d]">Registro de Acudiente</h1>
  </div>

  <form action="register.php" method="POST" class="space-y-6" autocomplete="off">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nombres</label>
        <input type="text" name="name" id="name" required placeholder="Ej. Juan Carlos"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div>
        <label for="Lname" class="block text-sm font-medium text-gray-700">Apellidos</label>
        <input type="text" name="Lname" id="Lname" required placeholder="Ej. Pérez Gómez"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div>
        <label for="cc" class="block text-sm font-medium text-gray-700">Número de documento</label>
        <input type="text" name="cc" id="cc" required pattern="\d{10}" minlength="10" maxlength="10"
          placeholder="Ej. 1234567890" title="Debe contener exactamente 10 dígitos"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div>
        <label for="cc_from" class="block text-sm font-medium text-gray-700">Expedido en</label>
        <input type="text" name="cc_from" id="cc_from" required placeholder="Ej. Cali"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div>
        <label for="Email" class="block text-sm font-medium text-gray-700">Correo electrónico</label>
        <input type="email" name="Email" id="Email" required placeholder="correo@ejemplo.com"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>
<div class="md:col-span-2">
  <label for="gender" class="block text-sm font-medium text-gray-700">Género</label>
  <select name="gender" id="gender" required
    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500">
    <option value="" disabled selected>Selecciona una opción</option>
    <option value="0">Hombre</option>
    <option value="1">Mujer</option>
    <option value="2">Otro / Prefiero no decirlo</option>
  </select>
</div>

      <div>
        <label for="city" class="block text-sm font-medium text-gray-700">Ciudad</label>
        <input type="text" name="city" id="city" required placeholder="Ej. Cali"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div class="md:col-span-2">
        <label for="direccion" class="block text-sm font-medium text-gray-700">Dirección</label>
        <input type="text" name="direccion" id="direccion" required placeholder="Ej. Calle 123 #45-67"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div>
        <label for="phoneNumber" class="block text-sm font-medium text-gray-700">Número de teléfono</label>
        <input type="tel" name="phoneNumber" id="phoneNumber" required pattern="\d{10}" minlength="10" maxlength="10"
          placeholder="Ej. 3001234567" title="Debe contener exactamente 10 dígitos"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500" />
      </div>

      <div class="relative">
        <label for="scoutID" class="block text-sm font-medium text-gray-700">ID del Scout a cargo</label>
        <input type="text" name="scoutID" id="scoutID" required pattern="\d{9}" minlength="9" maxlength="9"
          placeholder="Ej. 200001" title="Debe contener exactamente 6 dígitos"
          class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500"
          autocomplete="off" />
        <ul id="scoutSuggestions"
          class="absolute z-50 mt-1 bg-white border border-gray-200 rounded-md shadow w-full hidden max-h-60 overflow-y-auto text-sm"></ul>
      </div>
    </div>

    <div class="pt-4">
      <button type="submit"
        class="w-full bg-[#1c190d] text-white font-bold py-2 rounded-lg hover:bg-black transition-colors">
        Registrar acudiente
      </button>
    </div>
  </form>
</main>


</body>
<script>
  const scoutInput = document.getElementById('scoutID');
  const suggestionBox = document.getElementById('scoutSuggestions');

  scoutInput.addEventListener('input', async () => {
    const query = scoutInput.value.trim();
    if (query.length < 2) {
      suggestionBox.classList.add('hidden');
      suggestionBox.innerHTML = '';
      return;
    }

    try {
      const res = await fetch('search.php?q=' + encodeURIComponent(query));
      if (!res.ok) throw new Error("Error en búsqueda");

      const scouts = await res.json();
      suggestionBox.innerHTML = '';

      if (scouts.length > 0) {
        scouts.forEach(scout => {
          const li = document.createElement('li');
          li.textContent = `${scout.name} ${scout.lastname} (ID: ${scout.scoutID})`;
          li.className = 'cursor-pointer px-4 py-2 hover:bg-yellow-100';
          li.addEventListener('click', () => {
            scoutInput.value = scout.scoutID;
            suggestionBox.classList.add('hidden');
          });
          suggestionBox.appendChild(li);
        });
        suggestionBox.classList.remove('hidden');
      } else {
        suggestionBox.classList.add('hidden');
      }
    } catch (err) {
      console.error("Fallo en búsqueda:", err);
    }
  });
  li.textContent = `${scout.name} ${scout.lastname} (ID: ${scout.scoutID})`;
li.addEventListener('click', () => {
  scoutInput.value = scout.scoutID;
});


  scoutInput.addEventListener('blur', () => {
    setTimeout(() => suggestionBox.classList.add('hidden'), 100);
  });
</script>
