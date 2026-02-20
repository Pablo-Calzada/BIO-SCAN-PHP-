<?php
// 1. CONFIGURACIÓN DE DEPURACIÓN 
// Estas líneas permiten que si algo falla, el error se muestre en pantalla en lugar de devolver una página en blanco.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. CABECERAS PARA CONECTIVIDAD (CORS)
// Vital para que la App de Flutter no bloquee la petición por seguridad.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
// Forzamos que la respuesta sea JSON con codificación UTF-8 para las tildes.
header('Content-Type: application/json; charset=utf-8');

// 3. DATOS DE CONEXIÓN AL PC DE MI COMPAÑERO
$host = '192.168.1.123';
$db   = 'nutricione_utf8';    
$user = 'api';           
$pass = 'CarlosNutricione'; 
$port = '5432';

try {
    // 4. ESTABLECER CONEXIÓN (PDO)
    // sslmode=disable es fundamental para evitar errores de certificado en red local.
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=disable;options='--client_encoding=UTF8'";
    
    $pdo = new PDO($dsn, $user, $pass);
    // Configuramos para que cualquier fallo lance una excepción capturable.
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 5. CONSULTA A LA TABLA DE ALIMENTOS
    // Obtenemos todos los registros de la tabla 'alimentos' para llenar el catálogo.
    $stmt = $pdo->query("SELECT * FROM alimentos");
    
    // FETCH_ASSOC organiza los datos como un mapa (clave: valor), ideal para JSON.
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 6. SALIDA DE DATOS
    // JSON_UNESCAPED_UNICODE es la clave final: hace que las tildes y eñes 
    // se vean normales en lugar de códigos raros.
    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // Si el servidor falla (mala IP, tabla inexistente, etc.), 
    // Flutter recibirá este mensaje para que se vea qué arreglar.
    echo json_encode([
        "status" => "error",
        "message" => "Error en el servidor: " . $e->getMessage()
    ]);
}
?>