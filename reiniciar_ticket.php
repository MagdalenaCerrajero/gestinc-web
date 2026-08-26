<?php
require_once 'auth.php';
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador'){
    header("Location: dashboard.php");
    exit();
}

$mensaje = "";

if(isset($_POST['confirmar_reset'])){
    try {

        $conn->query("UPDATE incidencias SET ticket = 0");

        $mensaje = "Tickets reseteados correctamente.";

    } catch (PDOException $e) {
        $mensaje = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mantenimiento - GestInc</title>

<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>

.reset-card {
    background: #1e293b;
    padding: 30px;
    text-align: center;
    border: 1px solid #ef4444;
    border-radius: 12px;
    max-width: 500px;
    margin: auto;
}

.btn-reset {
    width: 100%;
    padding: 14px;
    background: #ef4444;
    border: none;
    border-radius: 10px;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.btn-volver {
    display: block;
    margin-top: 15px;
    text-decoration: none;
    color: #3b82f6;
}

/* ===== RESPONSIVE ===== */

@media (max-width: 768px) {

    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        flex-direction: row;
        justify-content: space-around;
        padding: 10px;
    }

    .contenido {
        padding: 20px;
    }

}

</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido">

<h1>Mantenimiento del Sistema</h1>

<div class="reset-card">

<h2 style="color:#ef4444;">¿Reiniciar contador de tickets?</h2>

<p style="margin:20px 0;color:#94a3b8;">
Esta acción pondrá el número de ticket de todas las incidencias a 0.
</p>

<?php if($mensaje): ?>
<div style="background:#dcfce7;color:#166534;padding:10px;border-radius:8px;margin-bottom:15px;">
<?php echo $mensaje; ?>
</div>
<?php endif; ?>

<form method="POST">
<button type="submit" name="confirmar_reset" class="btn-reset">
SÍ, REINICIAR AHORA
</button>
</form>

<a href="dashboard.php" class="btn-volver">
No, volver al Dashboard
</a>

</div>

</main>
</div>

</body>
</html>
