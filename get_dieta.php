<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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

    if (!isset($_GET['id_animal'])) {
        throw new Exception("ID de animal requerido");
    }

    $id_animal = intval($_GET['id_animal']);

    // Unimos la tabla maestra (dietas) con la de detalle (diet_items)
    $sql = "SELECT d.nombre, di.ingrediente, di.gramos 
            FROM dietas d
            INNER JOIN diet_items di ON d.id_dieta = di.id_dieta
            WHERE d.id_animal = :id_animal";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_animal' => $id_animal]);
    $dietas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $dietas]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error DB: " . $e->getMessage()]);
}
?>