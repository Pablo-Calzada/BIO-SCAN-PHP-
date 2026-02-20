<?php
// get_dieta.php 
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header('Content-Type: application/json; charset=utf-8');

$host = '192.168.1.123'; 
$db   = 'nutricione_utf8';
$user = 'postgres';
$pass = 'CarlosNutricione';
$port = '5432';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $id_animal = isset($_GET['id_animal']) ? intval($_GET['id_animal']) : 0;

    // ERROR SOLUCIONADO AQUÍ: Ordenamos por id_dieta en lugar de created_at
    $sql = "SELECT ingrediente, gramos FROM diet_items 
            WHERE id_dieta = (
                SELECT id_dieta FROM dietas 
                WHERE id_animal = :id_animal 
                ORDER BY id_dieta DESC 
                LIMIT 1
            )";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_animal' => $id_animal]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $items]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>