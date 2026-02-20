<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

$host = '192.168.1.123'; 
$db = 'nutricione_utf8';
$user = 'api';
$pass = 'CarlosNutricione';
$port = '5432';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['id_animal']) || !isset($data['nombre']) || !isset($data['items'])) {
        throw new Exception("Faltan datos para guardar la dieta");
    }

    $id_animal = $data['id_animal'];
    $nombre_dieta = trim($data['nombre']);
    $items = $data['items'];

    // Preparamos el array de texto para la columna 'ingredientes' (text[]) de la tabla 'dietas'
    $ingNames = [];
    foreach ($items as $it) {
        $ingNames[] = '"' . str_replace('"', '\"', trim($it['ingrediente'])) . '"';
    }
    $ingArrayPg = '{' . implode(',', $ingNames) . '}';

    // Empezamos transacción segura
    $pdo->beginTransaction();

    // 1. Buscamos si la dieta ya existe para ese perro
    $stmtFind = $pdo->prepare("SELECT id_dieta FROM dietas WHERE id_animal = :id_animal AND nombre = :nombre");
    $stmtFind->execute([':id_animal' => $id_animal, ':nombre' => $nombre_dieta]);
    $row = $stmtFind->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $id_dieta = $row['id_dieta'];
        // Actualizamos el array resumen
        $stmtUpd = $pdo->prepare("UPDATE dietas SET ingredientes = :ingredientes WHERE id_dieta = :id_dieta");
        $stmtUpd->execute([':ingredientes' => $ingArrayPg, ':id_dieta' => $id_dieta]);
        
        // Borramos los items viejos para insertar los nuevos editados
        $stmtDel = $pdo->prepare("DELETE FROM diet_items WHERE id_dieta = :id_dieta");
        $stmtDel->execute([':id_dieta' => $id_dieta]);
    } else {
        // Creamos una nueva "carpeta" de dieta
        $stmtIns = $pdo->prepare("INSERT INTO dietas (id_animal, nombre, ingredientes) VALUES (:id_animal, :nombre, :ingredientes) RETURNING id_dieta");
        $stmtIns->execute([
            ':id_animal' => $id_animal, 
            ':nombre' => $nombre_dieta, 
            ':ingredientes' => $ingArrayPg
        ]);
        $id_dieta = $stmtIns->fetchColumn();
    }

    // 2. Insertamos las "hojas" de ingredientes en la tabla diet_items
    $stmtItem = $pdo->prepare("INSERT INTO diet_items (id_dieta, ingrediente, gramos) VALUES (:id_dieta, :ingrediente, :gramos)");
    foreach ($items as $item) {
        $stmtItem->execute([
            ':id_dieta' => $id_dieta,
            ':ingrediente' => trim($item['ingrediente']),
            ':gramos' => floatval($item['gramos'])
        ]);
    }

    $pdo->commit();

    echo json_encode(["status" => "success", "message" => "Dieta guardada correctamente en maestro-detalle"]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Error DB: " . $e->getMessage()]);
}
?>