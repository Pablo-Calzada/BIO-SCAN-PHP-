<?php
// --- CONFIGURACIÓN DE CABECERAS (CORS) ---
// Permite que la App de Flutter pueda realizar peticiones a este servidor.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
// Establece que la respuesta del servidor será siempre en formato JSON y codificación UTF-8.
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- PARÁMETROS DE CONEXIÓN ---
$host = '192.168.1.123';
$db   = 'nutricione_utf8';    
$user = 'api';      
$pass = 'CarlosNutricione'; 
$port = '5432';          

try {
    // --- ESTABLECER CONEXIÓN CON SOPORTE UTF-8 ---
    // Se añade 'client_encoding=UTF8' en el DSN para asegurar que PostgreSQL reciba tildes y eñes correctamente.
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=disable;options='--client_encoding=UTF8'";
    $pdo = new PDO($dsn, $user, $pass);
    // Configura PDO para que lance excepciones en caso de errores de SQL.
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Comando adicional de seguridad para forzar el set de caracteres en la sesión actual.
    $pdo->exec("SET NAMES 'UTF8'");

    // --- RECEPCIÓN DE DATOS ---
    // Flutter envía los datos en el cuerpo (body) de la petición como un JSON.
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // --- MAPEO DE VARIABLES ---
    // Extraemos los datos del JSON. Si los apellidos no vienen, se guarda un guion '-' por defecto.
    $nombre    = $data['nombre'] ?? '';
    $apellido1 = !empty($data['apellido_1']) ? $data['apellido_1'] : '-';
    $apellido2 = !empty($data['apellido_2']) ? $data['apellido_2'] : '-';
    $email     = $data['email'] ?? '';
    $dni       = $data['dni'] ?? '';
    $password  = $data['password'] ?? '';

    // Validación simple: no permitimos registros sin email o contraseña.
    if (empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Faltan datos obligatorios"]);
        exit;
    }

    // --- SEGURIDAD: HASHEO DE CONTRASEÑA ---
    // Nunca guardamos contraseñas en texto plano. password_hash utiliza el algoritmo BCrypt.
    $passHash = password_hash($password, PASSWORD_DEFAULT);

    // --- OPERACIÓN EN BASE DE DATOS ---
    // Definimos el INSERT con el orden exacto de columnas solicitado para la tabla 'usuarios'.
    $sql = "INSERT INTO usuarios (dni, nombre, apellido_1, apellido_2, email, contra_cif) 
            VALUES (:dni, :nom, :ape1, :ape2, :email, :pass)";
    
    $stmt = $pdo->prepare($sql);
    
    // Ejecutamos la consulta vinculando los datos para evitar ataques de Inyección SQL.
    $res = $stmt->execute([
        ':dni'   => $dni,
        ':nom'   => $nombre,
        ':ape1'  => $apellido1,
        ':ape2'  => $apellido2,
        ':email' => $email,
        ':pass'  => $passHash 
    ]);

    // Respuesta de éxito para Flutter.
    echo json_encode(["status" => "success", "message" => "Usuario guardado correctamente"]);

} catch (PDOException $e) {
    // Manejo de errores específicos. 
    if ($e->getCode() == '23505') {
        echo json_encode(["status" => "error", "message" => "El email ya está registrado"]);
    } else {
        // En caso de otros errores (conexión, permisos, etc.), devolvemos el mensaje del sistema.
        echo json_encode(["status" => "error", "message" => "Error BD: " . $e->getMessage()]);
    }
}
?>