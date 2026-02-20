<?php
// save_animal.php (Script unificado para todas las especies)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

$host = '192.168.1.123'; 
$db = 'nutricione_utf8'; 
$user = 'api'; 
$pass = 'CarlosNutricione'; 
$port = '5432';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES 'UTF8'");

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) throw new Exception("Error: Sin datos.");

    // Validación de usuario y especie
    if (!isset($data['id_user']) || !isset($data['especie'])) {
        throw new Exception("Error: Faltan datos clave (id_user o especie).");
    }
    $id_user = $data['id_user'];
    $especie = strtolower($data['especie']);

    // SOLUCIÓN AQUÍ: Ya no forzamos las tildes. 
    // Comprobamos que venga uno de los 4 valores esperados y lo pasamos tal cual al ENUM.
    $hecesPermitidas = ['estrenido', 'ideal', 'blanda', 'liquida'];
    $hecesFinal = in_array($data['heces'], $hecesPermitidas) ? $data['heces'] : 'ideal';

    // Tratamiento de Patologías (Array de Postgres)
    $patologiaRaw = $data['patologias'] ?? 'Ninguna';
    $patologiasPG = '{"' . str_replace('"', '\"', mb_strtolower($patologiaRaw, 'UTF-8')) . '"}';

    // Inserción en la tabla unificada
    $sql = "INSERT INTO animales (id_user, especie, nombre, raza, nacimiento_ano, nacimiento_mes, peso_kg, actividad, esterilizado, apetito, heces, patologias, alergias_detalle) 
            VALUES (:id_user, :esp, :nom, :raza, :ano, :mes, :peso, :act, :est, :ape, :hec, :pat, :aler)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id_user' => $id_user,
        ':esp'     => $especie,
        ':nom'     => $data['nombre'],
        ':raza'    => $data['raza'],
        ':ano'     => intval($data['nacimiento_ano']),
        ':mes'     => intval($data['nacimiento_mes']),
        ':peso'    => floatval($data['peso_kg']),
        ':act'     => $data['actividad'],
        ':est'     => ($data['esterilizado'] === true) ? 'true' : 'false',
        ':ape'     => $data['apetito'],
        ':hec'     => $hecesFinal, 
        ':pat'     => $patologiasPG,
        ':aler'    => $data['alergias_detalle'] ?? ''
    ]);

    echo json_encode(["status" => "success", "message" => ucfirst($especie) . " guardado con éxito"]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>