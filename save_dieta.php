<?php
// save_dieta.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

$host = '192.168.1.123'; 
$db = 'nutricione_utf8'; 
$user = 'postgres'; 
$pass = 'CarlosNutricione'; 
$port = '5432';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['items'])) {
        throw new Exception("Error: Datos incompletos.");
    }

    $id_animal = $data['id_animal'];
    $items = $data['items']; 

    // Preparamos el array de ingredientes para la tabla padre
    $nombres_ingredientes = [];
    foreach ($items as $item) {
        $nombreLimpio = str_replace('"', '\"', trim($item['ingrediente']));
        $nombres_ingredientes[] = '"' . $nombreLimpio . '"';
    }
    $ingredientesPG = '{' . implode(',', $nombres_ingredientes) . '}';

    $pdo->beginTransaction();

    // ERROR SOLUCIONADO AQUÍ: Quitamos 'created_at' y 'NOW()' por si Carlos no tiene esa columna
    $stmtDieta = $pdo->prepare("INSERT INTO dietas (id_animal, ingredientes) VALUES (:id_animal, :ingredientes) RETURNING id_dieta");
    $stmtDieta->execute([
        ':id_animal'    => $id_animal,
        ':ingredientes' => $ingredientesPG
    ]);
    $id_dieta = $stmtDieta->fetchColumn();

    // Insertamos los ítems
    $stmtItem = $pdo->prepare("INSERT INTO diet_items (id_dieta, ingrediente, gramos) VALUES (:id_dieta, :ingrediente, :gramos)");
    foreach ($items as $item) {
        $stmtItem->execute([
            ':id_dieta'    => $id_dieta,
            ':ingrediente' => trim($item['ingrediente']),
            ':gramos'      => floatval($item['gramos'])
        ]);
    }

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Dieta guardada con éxito"]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(["status" => "error", "message" => "Error DB: " . $e->getMessage()]);
}
?>