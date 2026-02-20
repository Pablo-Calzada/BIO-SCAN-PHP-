<?php
header("Access-Control-Allow-Origin: *");
header("Access-Controll-Allow-Headers: Content-Type");
header("Access-COntroll-Allow-Methods: POST, OPTIONS");
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {http_response_code(200); exit(); }

$host = '192.168.1.123';
$db = 'nutricione_utf8';
$user = 'api';
$pass = 'CarlosNutricione';
$port = '5432';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id_animal'])) throw new Exception("ID de mascota requerido");

    $pdo->prepare("DELETE FROM dietas WHERE id_animal = :id")->execute(['id' => $data['id_animal']]);

    $stmt = $pdo->prepare("DELETE FROM animales WHERE id_animal = :id");
    $stmt->execute([':id' => $data['id_animal']]);

    echo json_encode(["status" => "success", "message" => "Mascota eliminada"]);
} catch (Exception $e){
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

?>