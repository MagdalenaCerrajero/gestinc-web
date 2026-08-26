<?php
require_once 'auth.php';
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador'){
    echo 0;
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE rol='pendiente_tecnico'");
$stmt->execute();
echo $stmt->fetchColumn();