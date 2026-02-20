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

    // --- EL PARCHE DE CARLOS PARA LA Ñ ---
    $hecesPermitidas = ['estreñido', 'ideal', 'blanda', 'liquida'];
    $hecesInput = isset($data['heces']) ? (string)$data['heces'] : '';
    $hecesInput = trim($hecesInput);
    
    // En el PHP de Carlos:
    $hecesInput = isset($data['heces']) ? (string)$data['heces'] : '';
    $hecesInput = trim(mb_strtolower($hecesInput, 'UTF-8'));
    // Forzamos a quitar la ñ por si acaso, para que la BD no reviente
    $hecesInput = str_replace(['estreñido', 'Ã±'], 'estrenido', $hecesInput);

    $hecesPermitidas = ['estrenido', 'ideal', 'blanda', 'liquida'];
    $hecesFinal = in_array($hecesInput, $hecesPermitidas, true) ? $hecesInput : 'ideal';

    $patologiaRaw = $data['patologias'] ?? 'Ninguna';
    $patologiasPG = '{"' . str_replace('"', '\"', mb_strtolower($patologiaRaw, 'UTF-8')) . '"}';

    $sql = "UPDATE animales SET
            nombre = :nom, raza = :raza, nacimiento_ano = :ano, nacimiento_mes = :mes,
            peso_kg = :peso, actividad = :act, esterilizado = :est, apetito = :ape,
            heces = :hec, patologias = :pat, alergias_detalle = :aler
            WHERE id_animal = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'      => $data['id_animal'],
        ':nom'     => $data['nombre'],
        ':raza'    => $data['raza'],
        ':ano'     => intval($data['nacimiento_ano']),
        ':mes'     => intval($data['nacimiento_mes']),
        ':peso'    => floatval($data['peso_kg']),
        ':act'     => $data['actividad'],
        ':est'     => ($data['esterilizado'] === true || $data['esterilizado'] === 'true') ? 'true': 'false',
        ':ape'     => $data['apetito'],
        ':hec'     => $hecesFinal,
        ':pat'     => $patologiasPG,
        ':aler'    => $data['alergias_detalle'] ?? ''
    ]);

    echo json_encode(["status" => "success", "message" => "Perfil actualizado con éxito"]);
} catch (Exception $e){
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>