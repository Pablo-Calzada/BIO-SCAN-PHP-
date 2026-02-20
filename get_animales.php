<?php
// get_perros_usuario.php 
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header('Content-Type: application/json; charset=utf-8');

// Configuración de conexión
$host = '192.168.1.123'; 
$db   = 'nutricione_utf8';
$user = 'api';
$pass = 'CarlosNutricione';
$port = '5432';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;options='--client_encoding=UTF8'";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $id_user = isset($_GET['id_user']) ? $_GET['id_user'] : 0;
    
    $sql = "
        SELECT id_animal as id, nombre, especie, raza, peso_kg, patologias::text 
        FROM animales 
        WHERE id_user = :id_user
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_user' => $id_user]);
    
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $data]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error: " . $e->getMessage()]);
}
?>