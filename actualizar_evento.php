<?php
require_once 'config/database.php';
require_once 'helpers.php';

if(!isset($_POST['id'], $_POST['start'])){
    http_response_code(400);
    exit("Datos incompletos");
}

$id = (int) $_POST['id'];
$start = $_POST['start'];

// Técnico asignado a la avería que se está moviendo
$stmt = $conn->prepare("SELECT id_tecnico FROM incidencias WHERE id = ?");
$stmt->execute([$id]);
$id_tecnico = $stmt->fetchColumn();

// Evitar que se solape con otra avería del mismo técnico en esa franja
$conflicto = tecnico_ocupado($conn, $id_tecnico, $start, $id);
if($conflicto){
    $hora = date('d/m/Y H:i', strtotime($conflicto['fecha_programada']));
    http_response_code(409);
    exit("Ese técnico ya tiene «{$conflicto['titulo']}» a esa hora ({$hora})");
}

$stmt = $conn->prepare("UPDATE incidencias SET fecha_programada = ? WHERE id = ?");
$stmt->execute([$start, $id]);

echo "ok";