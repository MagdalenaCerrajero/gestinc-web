<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['rol']!=='administrador'){
    header("Location: incidencias.php?msg=Error: No tienes permiso para esta acción");
    exit();
}

// Reiniciar AUTO_INCREMENT solo si la tabla está vacía
$stmt = $conn->query("SELECT COUNT(*) as total FROM incidencias");
$total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

if($total > 0){
    header("Location: incidencias.php?msg=Error: La tabla no está vacía, no se puede reiniciar el contador");
    exit();
}

// Reiniciar el contador
$conn->exec("ALTER TABLE incidencias AUTO_INCREMENT = 1");

header("Location: incidencias.php?msg=Contador de incidencias reiniciado ✅");
exit();
?>
