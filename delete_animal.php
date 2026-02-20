<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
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

    // 1. Intentamos borrar las dietas asociadas primero
    try {
        $stmtDietas = $pdo->prepare("DELETE FROM dietas WHERE id_animal = :id");
        $stmtDietas->execute([':id' => $data['id_animal']]);
    } catch (Exception $e) {
        // Si la tabla dietas no existe todavía, lo ignoramos silenciosamente
        // para que no bloquee el borrado del animal.
    }

    // 2. Borramos al paciente de la base de datos
    $stmtAnimal = $pdo->prepare("DELETE FROM animales WHERE id_animal = :id");
    $stmtAnimal->execute([':id' => $data['id_animal']]);

    echo json_encode(["status" => "success", "message" => "Paciente eliminado correctamente"]);
    
} catch (Exception $e){
    // Si falla algo crítico, devolvemos el error real de la base de datos
    echo json_encode(["status" => "error", "message" => "Error DB: " . $e->getMessage()]);
}
?>