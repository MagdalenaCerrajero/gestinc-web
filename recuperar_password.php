<?php
require_once 'config/database.php';

$mensaje = "";

if(isset($_POST['buscar'])){

    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if($usuario){
        header("Location: cambiar_password.php?id=".$usuario['id']);
        exit();
    } else {
        $mensaje = "No existe ninguna cuenta con ese email.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Recuperar contraseña</title>
<link rel="stylesheet" href="css/assets/style.css">
</head>

<body>

<div class="layout">
<div class="contenido">

<div class="card-form">

<h2>Recuperar contraseña</h2>

<?php if($mensaje): ?>
<p style="color:#ef4444; margin-bottom:15px;">
<?= $mensaje ?>
</p>
<?php endif; ?>

<form method="post">

<label>Email</label>
<input type="email" name="email" required>

<button type="submit" name="buscar" class="btn-principal">
Continuar
</button>

</form>

</div>
</div>
</div>

</body>
</html>