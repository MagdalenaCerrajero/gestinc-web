<?php
/*
 * Plantilla de configuracion de la base de datos.
 *   1. Copia este archivo como  config/database.php
 *   2. Rellena los datos de tu servidor MySQL
 * config/database.php esta excluido del repositorio (.gitignore).
 */
$host     = "localhost";
$db_name  = "gestinc";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Error de conexion: " . $e->getMessage();
}
?>
