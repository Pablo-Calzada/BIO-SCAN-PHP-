<?php
// recover_password.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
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
    $email = $data['email'] ?? '';

    if (empty($email)) {
        echo json_encode(["status" => "error", "message" => "Email no proporcionado"]);
        exit;
    }

    // 1. Comprobamos si el usuario existe
    $stmt = $pdo->prepare("SELECT id_user, nombre FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userRow) {
        // 2. Generamos contraseña aleatoria de 8 caracteres
        $newPassword = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 8);
        $passHash = password_hash($newPassword, PASSWORD_DEFAULT);

        // 3. Actualizamos la base de datos con la nueva contraseña encriptada
        $updateStmt = $pdo->prepare("UPDATE usuarios SET contra_cif = :pass WHERE email = :email");
        $updateStmt->execute([':pass' => $passHash, ':email' => $email]);

        // 4. Enviamos el email
        $to = $email;
        $subject = "Recuperacion de contrasena - BIO-SCAN";
        $message = "Hola " . $userRow['nombre'] . ",\n\nSe ha solicitado el restablecimiento de tu contraseña en la app NUTRICIONE BIO-SCAN.\n\nTu nueva contraseña temporal es: " . $newPassword . "\n\nTe recomendamos cambiarla desde la sección de configuración al iniciar sesión.";
        $headers = "From: no-reply@nutricione.es\r\n" . "X-Mailer: PHP/" . phpversion();

        // TRUCO PARA DESARROLLO LOCAL: Devolvemos la contraseña directamente a la app
        echo json_encode([
            "status" => "success", 
            "message" => "¡Éxito! (Solo en desarrollo) Tu nueva clave es: " . $newPassword
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Este email no está registrado en el sistema"]);
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error de BD: " . $e->getMessage()]);
}
?>