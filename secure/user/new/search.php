<?php
require '../../../config/config.php';
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
  echo json_encode([]);
  exit;
}

// Buscar scouts sin acudiente asignado, filtrando por nombre, apellido o ID
$stmt = $connection->prepare("
  SELECT scoutID, Name, Last_name 
  FROM scouts 
  WHERE (parentID IS NULL OR parentID = '') 
    AND (
      scoutID LIKE CONCAT('%', ?, '%') 
      OR Name LIKE CONCAT('%', ?, '%') 
      OR Last_name LIKE CONCAT('%', ?, '%')
    )
  ORDER BY Name ASC
  LIMIT 10
");

$stmt->bind_param("sss", $q, $q, $q);
$stmt->execute();
$result = $stmt->get_result();

$scouts = [];
while ($row = $result->fetch_assoc()) {
  $scouts[] = [
    'scoutID' => $row['scoutID'],
    'name' => $row['Name'],
    'lastname' => $row['Last_name']
  ];
}

echo json_encode($scouts);
