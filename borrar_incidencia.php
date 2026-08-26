<?php
require_once 'auth.php';
require_once 'config/database.php';

/* ================= SEGURIDAD ================= */

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if($_SESSION['user_rol'] !== 'administrador'){
    header("Location: incidencias.php?msg=No tienes permiso para esta acción");
    exit();
}

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: incidencias.php?msg=Incidencia no válida");
    exit();
}

$id = intval($_GET['id']);

/* ================= OBTENER INCIDENCIA ================= */

$stmt = $conn->prepare("SELECT * FROM incidencias WHERE id = :id");
$stmt->execute(['id' => $id]);
$inc = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$inc){
    header("Location: incidencias.php?msg=La incidencia no existe");
    exit();
}

/* ================= BORRADO ================= */

if(isset($_POST['confirmar'])){

    // Eliminar archivo adjunto si existe
    if(!empty($inc['archivo'])){
        $ruta = "uploads/" . $inc['archivo'];
        if(file_exists($ruta)){
            unlink($ruta);
        }
    }

    $stmt = $conn->prepare("DELETE FROM incidencias WHERE id = :id");
    $stmt->execute(['id' => $id]);

    header("Location: incidencias.php?msg=Incidencia eliminada correctamente");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eliminar Incidencia</title>

<link rel="stylesheet" href="/gestinc_web/css/assets/style.css?v=<?php echo time(); ?>">

<style>
.delete-container{
    max-width:500px;
    margin:80px auto;
}

.card-delete{
    background:#1e293b;
    padding:35px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.4);
    color:#e2e8f0;
}

.card-delete h2{
    margin-bottom:20px;
}

.card-delete p{
    margin-bottom:25px;
    line-height:1.6;
}

.btn-delete{
    width:100%;
    padding:12px;
    background:#dc2626;
    color:white;
    border:none;
    border-radius:8px;
    margin-bottom:12px;
    cursor:pointer;
    font-weight:600;
    transition:0.2s;
}

.btn-delete:hover{
    background:#b91c1c;
}

.btn-cancel{
    width:100%;
    padding:12px;
    background:#334155;
    color:white;
    border-radius:8px;
    text-decoration:none;
    display:block;
    transition:0.2s;
}

.btn-cancel:hover{
    background:#475569;
}
</style>
</head>

<body>

<div class="delete-container">
    <div class="card-delete">

        <h2>⚠️ Eliminar Incidencia</h2>

        <p>
            ¿Seguro que quieres eliminar el ticket 
            <strong>#<?php echo htmlspecialchars($inc['ticket']); ?></strong>?
            <br>
            <strong>Esta acción no se puede deshacer.</strong>
        </p>

        <form method="POST">
            <button type="submit" name="confirmar" class="btn-delete">
                Eliminar definitivamente
            </button>
        </form>

        <a href="incidencias.php" class="btn-cancel">
            Cancelar
        </a>

    </div>
</div>

</body>
</html>