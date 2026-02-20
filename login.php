<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

$host = '192.168.1.123';
$db   = 'nutricione_utf8';
$user = 'postgres';
$pass = 'CarlosNutricione';

try {
    $pdo = new PDO("pgsql:host=$host;dbname=$db", $user, $pass);
    $data = json_decode(file_get_contents('php://input'), true);

    $stmt = $pdo->prepare("SELECT id_user, contra_cif, nombre FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $data['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($data['password'], $user['contra_cif'])) {
        echo json_encode([
            "status" => "success",
            "id_user" => $user['id_user'],
            "nombre" => $user['nombre']
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Credenciales incorrectas"]);
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>