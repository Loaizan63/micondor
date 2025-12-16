<?php
require '../config/config.php'; // Ajusta la ruta si es necesario
ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv'])) {
    $file = $_FILES['csv']['tmp_name'];
    if (($handle = fopen($file, "r")) !== false) {
        fgetcsv($handle); // Saltar encabezado

        while (($data = fgetcsv($handle, 1000, ",")) !== false) {
            [$scoutID, $nombreCompleto, $genero, $documento, $nacimiento, $celular, $email, $ciudad, $rh, $direccion] = $data;

            $nombres = explode(" ", $nombreCompleto, 2);
            $name = $nombres[0] ?? '';
            $last_name = $nombres[1] ?? '';

            $genderS = match (strtoupper(trim($genero))) {
                'M', 'HOMBRE' => 0,
                'F', 'MUJER'  => 1,
                default       => 2,
            };

            $fechaActual = date('Y-m-d H:i:s');

            $stmt = $connection->prepare("INSERT INTO clan (scoutID, since, Name, Last_name, documento, born_date, email, direccion, cel, ficha, rh, pass, status, genderS, createdAt, LastTime)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, '', 1, ?, ?, ?)");
            $stmt->bind_param("ssssssssssiss", $scoutID, $fechaActual, $name, $last_name, $documento, $nacimiento, $email, $direccion, $celular, $rh, $genderS, $fechaActual, $fechaActual);
            $stmt->execute();
        }

        fclose($handle);
        echo "Importación completada.";
    } else {
        echo "Error al abrir el archivo.";
    }
}
?>

<!-- Formulario -->
<form method="POST" enctype="multipart/form-data">
  <label>Sube el archivo CSV:</label>
  <input type="file" name="csv" accept=".csv" required>
  <button type="submit">Importar</button>
</form>
