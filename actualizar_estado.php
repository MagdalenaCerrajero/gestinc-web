<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    exit("No autenticado");
}

if(!isset($_POST['id']) || !isset($_POST['estado'])){
    http_response_code(400);
    exit("Datos incompletos");
}

$id = (int) $_POST['id'];
$estado = $_POST['estado'];
$rol = $_SESSION['user_rol'];
$user_id = $_SESSION['user_id'];

if($rol === 'tecnico'){
    $check = $conn->prepare("SELECT id FROM incidencias WHERE id = ? AND id_tecnico = ?");
    $check->execute([$id, $user_id]);
    if(!$check->fetch()){
        http_response_code(403);
        exit("No puedes modificar incidencias que no tienes asignadas");
    }
} elseif($rol !== 'administrador'){
    http_response_code(403);
    exit("No autorizado");
}

$estados_validos = ['abierta', 'en progreso', 'cerrada'];
if(!in_array($estado, $estados_validos)){
    http_response_code(400);
    exit("Estado inválido");
}

$fecha_cierre = ($estado === 'cerrada') ? date('Y-m-d H:i:s') : null;

$stmt = $conn->prepare("UPDATE incidencias SET estado = ?, fecha_cierre = ? WHERE id = ?");

if($stmt->execute([$estado, $fecha_cierre, $id])){
    echo "OK";
} else {
    http_response_code(500);
    echo "Error";
}
