# 🐾 API Backend - NUTRICIONE BIO-SCAN

Bienvenido al repositorio del **Backend** de la aplicación móvil **Nutricione BIO-SCAN**. 
Este proyecto proporciona una API RESTful construida en **PHP nativo** que sirve como puente de comunicación entre la aplicación móvil (desarrollada en Flutter) y la base de datos relacional.

## 👥 Equipo de Desarrollo
* **Frontend (Flutter) y Backend (PHP/XAMPP):** Pablo
* **Arquitectura de Base de Datos (PostgreSQL):** Carlos

---

## 🛠️ Stack Tecnológico
* **Lenguaje:** PHP 8.0+
* **Servidor Local:** Apache (vía XAMPP)
* **Base de Datos:** PostgreSQL
* **Conector:** PDO (PHP Data Objects) con codificación forzada a UTF-8 para soporte de caracteres especiales (ñ, tildes).
* **Seguridad:** Encriptación de contraseñas mediante `BCrypt` (`password_hash` y `password_verify`).

---

## 🚀 Guía de Instalación para Evaluación

Para desplegar este backend en un entorno de desarrollo local y probar la conexión con la app, siga estos pasos:

### 1. Clonar el repositorio
El código debe alojarse en el directorio público del servidor web. En el caso de XAMPP, la ruta predeterminada es `htdocs`.
cd C:\xampp\htdocs
git clone [https://github.com/Pablo-Calzada/BIO-SCAN-PHP-.git BIO-SCAN]

### 📂 Estructura del Proyecto y Endpoints
La API está dividida en módulos lógicos según la entidad a la que afectan. Todos los endpoints devuelven respuestas estandarizadas en formato JSON.

### 🔐 Módulo de Autenticación y Usuarios
login.php: Valida las credenciales del usuario comprobando el hash de la contraseña en la base de datos.

save_user.php: Registra un nuevo usuario, encriptando su contraseña antes de la inserción.

recover_password.php: Genera una contraseña temporal aleatoria de 8 caracteres, actualiza el hash en la BBDD y simula el envío por correo electrónico.

change_password.php: Permite al usuario actualizar su contraseña desde la configuración, verificando primero que su contraseña actual es correcta.

### 🐶 Módulo de Mascotas (CRUD Unificado)
El sistema gestiona de forma unificada Perros, Gatos y Hurones en una misma tabla animales, validando tipos de datos y enumeraciones (ENUMs) estrictas.

save_animal.php: (CREATE) Registra una nueva mascota vinculada al ID del usuario activo.

get_animales.php: (READ) Obtiene la lista completa de mascotas asociadas a un usuario.

update_animal.php: (UPDATE) Permite editar el perfil clínico y físico de la mascota (peso, actividad, patologías).

delete_animal.php: (DELETE) Borra permanentemente una mascota y elimina en cascada sus dietas calculadas.

### 🥩 Módulo de Nutrición (Constructor BARF)
get_ingredientes.php: Extrae el listado completo de ingredientes con sus valores macro y micronutricionales.

save_dieta.php: Almacena la receta generada en el constructor BARF, guardando los gramos exactos de cada ingrediente por mascota.

get_dieta.php: Recupera la receta activa de la mascota para poder editarla o visualizar sus valores totales.

### 🛡️ Notas de Seguridad y Arquitectura
CORS: Todos los scripts incluyen cabeceras Access-Control-Allow-Origin: * para permitir peticiones desde la app móvil en fase de desarrollo.

Inyección SQL: Se utilizan exclusivamente Sentencias Preparadas (Prepared Statements) de PDO para prevenir ataques de inyección SQL.

Manejo de Errores: Se utilizan bloques try-catch para capturar excepciones de la base de datos y devolver mensajes de error controlados y legibles al frontend.