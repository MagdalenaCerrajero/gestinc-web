<?php
require_once 'config/database.php';

if(!isset($_GET['id'])){
    header("Location: login.php");
    exit();
}

$id = intval($_GET['id']);
$mensaje = "";

if(isset($_POST['cambiar'])){

    $nueva = $_POST['password'];
    $confirmar = $_POST['confirmar'];

    if($nueva !== $confirmar){
        $mensaje = "Las contraseñas no coinciden.";
    } else {

        $hash = password_hash($nueva, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $id]);

        $mensaje = "Contraseña actualizada correctamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cambiar contraseña</title>
<link rel="stylesheet" href="css/assets/style.css">
</head>

<body>

<div class="layout">
<div class="contenido">

<div class="card-form">

<h2>Nueva contraseña</h2>

<?php if($mensaje): ?>
<p style="margin-bottom:15px;">
<?= $mensaje ?>
</p>
<?php endif; ?>

<form method="post">

<label>Nueva contraseña</label>
<input type="password" name="password" required>

<label>Confirmar contraseña</label>
<input type="password" name="confirmar" required>

<button type="submit" name="cambiar" class="btn-principal">
Cambiar contraseña
</button>

</form>

<p style="margin-top:15px;">
<a href="login.php">Volver al login</a>
</p>

</div>
</div>
</div>

</body>
</html>