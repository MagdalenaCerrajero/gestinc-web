<?php
require_once 'auth.php';
require_once 'config/database.php';
date_default_timezone_set('Europe/Madrid');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$rol = $_SESSION['user_rol'];
$user_id = $_SESSION['user_id'];

/* ================= FILTROS ================= */

$estado = $_GET['estado'] ?? '';
$prioridad = $_GET['prioridad'] ?? '';

$where = [];
$params = [];

if($rol === 'usuario'){
    $where[] = "i.id_usuario = :uid";
    $params['uid'] = $user_id;
}

if($rol === 'tecnico'){
    $where[] = "i.id_tecnico = :uid";
    $params['uid'] = $user_id;
}

if($rol === 'pendiente_tecnico'){
    die("Tu solicitud de técnico está pendiente de aprobación.");
}

if(!empty($estado)){
    $where[] = "i.estado = :estado";
    $params['estado'] = $estado;
}

if(!empty($prioridad)){
    $where[] = "i.prioridad = :prioridad";
    $params['prioridad'] = $prioridad;
}

$sql = "
SELECT
    i.*,
    t.nombre as tecnico,
    u.nombre as creador
FROM incidencias i
LEFT JOIN usuarios t ON i.id_tecnico = t.id
LEFT JOIN usuarios u ON i.id_usuario = u.id
";

if(count($where) > 0){
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY i.fecha_creacion DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$incidencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Incidencias - GestInc</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido">

<h1>Listado de Incidencias</h1>

<div class="tabla-wrap">
<table class="responsive">
<thead>
<tr>
<th>Ticket</th>
<th>Título</th>
<th>Estado</th>
<th>Prioridad</th>
<th>Técnico</th>
<th>Creador</th>
<th>Fecha</th>
<th>Acciones</th>
</tr>
</thead>
<tbody>

<?php foreach($incidencias as $inc): ?>
<tr>
<td data-label="Ticket">#<?php echo $inc['id']; ?></td>

<td data-label="Título">
<a href="editar_incidencia.php?id=<?php echo $inc['id']; ?>" class="ver-incidencia">
<?php echo htmlspecialchars($inc['titulo']); ?>
</a>
</td>

<td data-label="Estado">
<span class="badge estado-<?php echo str_replace(' ','-',$inc['estado']); ?>">
<?php echo $inc['estado']; ?>
</span>
</td>

<td data-label="Prioridad">
<span class="badge prioridad-<?php echo $inc['prioridad']; ?>">
<?php echo $inc['prioridad']; ?>
</span>
</td>

<td data-label="Técnico"><?php echo $inc['tecnico'] ?? 'Sin asignar'; ?></td>
<td data-label="Creador"><?php echo $inc['creador']; ?></td>
<td data-label="Fecha"><?php echo date("d/m/Y H:i", strtotime($inc['fecha_creacion'])); ?></td>

<td class="acciones" data-label="Acciones">
<a href="editar_incidencia.php?id=<?php echo $inc['id']; ?>">Editar</a>

<?php if($rol === 'administrador'): ?>
<a href="borrar_incidencia.php?id=<?php echo $inc['id']; ?>" onclick="return confirm('¿Seguro que deseas eliminar esta incidencia?');">
Eliminar
</a>
<?php endif; ?>
</td>

</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</main>
</div>

</body>
</html>
