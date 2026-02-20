<?php
// change_password.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

$host = '192.168.1.123';
$db   = 'nutricione_utf8';
$user = 'postgres'; 
$pass = 'CarlosNutricione';

try {
    $pdo = new PDO("pgsql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['id_user']) || empty($data['current_password']) || empty($data['new_password'])) {
        echo json_encode(["status" => "error", "message" => "Faltan datos obligatorios"]);
        exit;
    }

    // 1. Obtenemos el hash actual de la base de datos
    $stmt = $pdo->prepare("SELECT contra_cif FROM usuarios WHERE id_user = :id_user");
    $stmt->execute([':id_user' => $data['id_user']]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userRow) {
        // 2. Comprobamos si la contraseña actual coincide
        if (password_verify($data['current_password'], $userRow['contra_cif'])) {
            
            // 3. Si coincide, encriptamos la nueva contraseña
            $newPassHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
            
            // 4. Actualizamos la base de datos
            $updateStmt = $pdo->prepare("UPDATE usuarios SET contra_cif = :new_pass WHERE id_user = :id_user");
            $updateStmt->execute([':new_pass' => $newPassHash, ':id_user' => $data['id_user']]);
            
            echo json_encode(["status" => "success", "message" => "Contraseña actualizada con éxito"]);
        } else {
            echo json_encode(["status" => "error", "message" => "La contraseña actual es incorrecta"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Usuario no encontrado"]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error de BD: " . $e->getMessage()]);
}
?>