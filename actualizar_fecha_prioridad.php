<?php
require_once 'config/database.php';

if(isset($_POST['id']) && isset($_POST['estado'])){
    $stmt = $conn->prepare("UPDATE incidencias SET estado = ? WHERE id = ?");
    $stmt->execute([$_POST['estado'], $_POST['id']]);
    echo "OK";
}
?>