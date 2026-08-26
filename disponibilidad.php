<?php
require_once 'auth.php';
require_once 'config/database.php';
require_once 'helpers.php';
date_default_timezone_set('Europe/Madrid');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Si no es admin, no redirigir a login (es jarring), enviarlo al dashboard
if($_SESSION['user_rol'] !== 'administrador'){
    header("Location: dashboard.php");
    exit();
}

$fecha_filtro = $_GET['fecha'] ?? date('Y-m-d');
$horas_dia = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar'])) {

    $id_incidencia = $_POST['id_incidencia'];
    $id_tecnico = $_POST['id_tecnico'];
    $f_cita = $_POST['fecha_asignacion'];
    $h_cita = $_POST['hora_cita'];

    $fecha_completa = $f_cita . " " . $h_cita . ":00";

    // Evitar solapamiento: el técnico no puede tener otra avería en esa franja
    $conflicto = tecnico_ocupado($conn, $id_tecnico, $fecha_completa, $id_incidencia);
    if($conflicto){
        $hora = date('d/m/Y H:i', strtotime($conflicto['fecha_programada']));
        $aviso = "Ese técnico no está disponible: ya tiene «{$conflicto['titulo']}» a esa hora ({$hora}). Elige otra hora u otro técnico.";
        header("Location: disponibilidad.php?fecha=$f_cita&err=" . urlencode($aviso));
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE incidencias
        SET id_tecnico = :tec,
            fecha_programada = :fec,
            estado = 'en progreso'
        WHERE id = :id
    ");

    $stmt->execute([
        'tec'=>$id_tecnico,
        'fec'=>$fecha_completa,
        'id'=>$id_incidencia
    ]);

    header("Location: disponibilidad.php?fecha=$f_cita&ok=1");
    exit();
}

$tecnicos = $conn->query("
    SELECT id,nombre
    FROM usuarios
    WHERE rol='tecnico'
    ORDER BY nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);

$pendientes = $conn->query("
    SELECT id,titulo,ticket
    FROM incidencias
    WHERE estado!='cerrada'
    AND id_tecnico IS NULL
    ORDER BY ticket DESC
")->fetchAll(PDO::FETCH_ASSOC);

$stmt_inc = $conn->prepare("
    SELECT id_tecnico,
           DATE_FORMAT(fecha_programada,'%H:00') as hora,
           titulo
    FROM incidencias
    WHERE DATE(fecha_programada)=:fecha
    AND id_tecnico IS NOT NULL
    AND estado!='cerrada'
");

$stmt_inc->execute(['fecha'=>$fecha_filtro]);

$ocupacion=[];

while($row=$stmt_inc->fetch(PDO::FETCH_ASSOC)){
    $ocupacion[$row['id_tecnico']][$row['hora']]=$row['titulo'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Disponibilidad</title>

<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>

html, body {
    overflow-x: hidden;
    max-width: 100%;
}

.disponibilidad-page{
max-width:1400px;
margin:0 auto;
padding:40px 20px 60px 20px;
box-sizing:border-box;
width:100%;
}

.header-disponibilidad{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:40px;
flex-wrap:wrap;
gap:20px;
}

.header-disponibilidad h1{
margin:0;
}

.fecha-form{
display:flex;
flex-direction:column;
background:#182232;
padding:14px 18px;
border-radius:14px;
border:1px solid #2f3c55;
box-shadow:0 15px 35px rgba(0,0,0,0.5);
min-width:220px;
box-sizing:border-box;
}

.fecha-form label{
font-size:0.75rem;
color:#94a3b8;
margin-bottom:6px;
}

.fecha-form input{
background:#0f172a;
border:1px solid #334155;
color:#e2e8f0;
padding:8px 10px;
border-radius:8px;
font-size:0.9rem;
transition:0.2s;
width:100%;
box-sizing:border-box;
}

.fecha-form input:focus{
outline:none;
border-color:#3b82f6;
box-shadow:0 0 0 3px rgba(59,130,246,0.15);
}

.disponibilidad-flex{
display:flex;
gap:40px;
align-items:flex-start;
flex-wrap:wrap;
width:100%;
}

.cuadrante-box{
flex:3;
min-width:600px;
}

.asignacion-box{
flex:1;
max-width:420px;
}

.tabla-matriz-wrap{
width:100%;
overflow-x:auto;
-webkit-overflow-scrolling:touch;
}

.tabla-matriz{
border-collapse:separate;
border-spacing:6px;
background:#16202f;
padding:15px;
border-radius:14px;
border:1px solid rgba(255,255,255,0.05);
}

.tabla-matriz th{
background:#243447;
color:white;
padding:14px 6px;
font-size:0.75rem;
border-radius:6px;
}

.nombre-t{
background:#e2e8f0;
color:#1e293b;
font-weight:bold;
padding-left:12px;
min-width:140px;
white-space:nowrap;
}

.c-libre{
background:#dcfce7;
color:#166534;
text-align:center;
cursor:pointer;
height:50px;
border-radius:8px;
transition:0.2s;
min-width:50px;
}

.c-libre:hover{
background:#bbf7d0;
}

.c-ocupado{
background:#fee2e2;
color:#dc2626;
text-align:center;
height:50px;
border-radius:8px;
min-width:50px;
}

.card-cuadrante,
.card-asignacion{
background: linear-gradient(145deg, #1f2a3c, #182232);
padding: 30px;
border-radius: 18px;
border: 1px solid #2f3c55;
width:100%;
box-sizing:border-box;
box-shadow:
    0 20px 50px rgba(0,0,0,0.6),
    inset 0 1px 0 rgba(255,255,255,0.06);
overflow:hidden;
}

.card-asignacion form{
display:flex;
flex-direction:column;
gap:18px;
margin-top:15px;
width:100%;
}

.card-asignacion select,
.card-asignacion input{
padding:12px;
border-radius:8px;
border:1px solid #334155;
background:#0f172a;
color:#e2e8f0;
width:100%;
max-width:100%;
box-sizing:border-box;
font-size:0.95rem;
}

.card-asignacion select{
text-overflow:ellipsis;
}

.card-asignacion select:focus,
.card-asignacion input:focus{
outline:none;
border-color:#3b82f6;
}

.btn-principal{
padding:12px;
background:#2563eb;
color:white;
border:none;
border-radius:8px;
font-weight:600;
cursor:pointer;
transition:0.2s;
width:100%;
box-sizing:border-box;
}

.btn-principal:hover{
background:#1d4ed8;
}

@media(max-width:1100px){
.cuadrante-box{
min-width:0;
width:100%;
flex:1 1 100%;
}
.asignacion-box{
max-width:100%;
width:100%;
flex:1 1 100%;
}
}

@media(max-width:768px){
.disponibilidad-page{
padding:15px 8px 30px 8px;
}

.header-disponibilidad{
margin-bottom:20px;
gap:12px;
}

.header-disponibilidad h1{
font-size:22px;
}

.fecha-form{
min-width:0;
width:100%;
}

.disponibilidad-flex{
gap:18px;
}

.card-cuadrante,
.card-asignacion{
padding:16px;
border-radius:12px;
}

.tabla-matriz{
padding:8px;
border-spacing:4px;
}

.tabla-matriz th{
font-size:0.7rem;
padding:8px 4px;
}

.nombre-t{
min-width:110px;
font-size:0.85rem;
padding-left:8px;
}

.c-libre,
.c-ocupado{
height:42px;
font-size:0.9rem;
min-width:42px;
}
}

</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido disponibilidad-page">

<div class="header-disponibilidad">
    <h1>Control de Disponibilidad</h1>
    <form method="GET" class="fecha-form">
        <label for="fecha">📅 Fecha</label>
        <input type="date"
               id="fecha"
               name="fecha"
               value="<?php echo $fecha_filtro; ?>"
               onchange="this.form.submit()">
    </form>
</div>

<div class="disponibilidad-flex">

<div class="cuadrante-box">
<div class="card-cuadrante">
<h3 style="margin-bottom:15px;">📅 Cuadrante Técnicos</h3>

<div class="tabla-matriz-wrap">
<table class="tabla-matriz">
<thead>
<tr>
<th>TÉCNICO</th>
<?php foreach($horas_dia as $h) echo "<th>$h</th>"; ?>
</tr>
</thead>
<tbody>
<?php foreach($tecnicos as $t): ?>
<tr>
<td class="nombre-t"><?php echo $t['nombre']; ?></td>
<?php foreach($horas_dia as $h):
$det=$ocupacion[$t['id']][$h]??null; ?>
<td class="<?php echo $det?'c-ocupado':'c-libre'; ?>"
onclick="<?php echo !$det?"fillForm('".$t['id']."','".$h."')":""; ?>">
<?php echo $det?'❌':'✅'; ?>
</td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</div>

<div class="asignacion-box">
<div class="card-asignacion">
<h3>⚡ Asignación Rápida</h3>

<?php if(isset($_GET['err'])): ?>
<div style="background:#fee2e2; color:#991b1b; padding:12px; border-radius:8px; margin-bottom:14px; font-size:0.9rem;">
⚠️ <?php echo htmlspecialchars($_GET['err']); ?>
</div>
<?php elseif(isset($_GET['ok'])): ?>
<div style="background:#dcfce7; color:#166534; padding:12px; border-radius:8px; margin-bottom:14px; font-size:0.9rem;">
✅ Incidencia asignada correctamente.
</div>
<?php endif; ?>

<form method="POST">

<label>Incidencia</label>
<select name="id_incidencia" required>
<option value="">Seleccionar...</option>
<?php foreach($pendientes as $p): ?>
<option value="<?php echo $p['id']; ?>">
#<?php echo $p['ticket']; ?> - <?php echo $p['titulo']; ?>
</option>
<?php endforeach; ?>
</select>

<label>Técnico</label>
<select name="id_tecnico" id="selT" required>
<option value="">Elegir...</option>
<?php foreach($tecnicos as $t): ?>
<option value="<?php echo $t['id']; ?>"><?php echo $t['nombre']; ?></option>
<?php endforeach; ?>
</select>

<label>Fecha</label>
<input type="date" name="fecha_asignacion"
value="<?php echo $fecha_filtro; ?>" required>

<label>Hora</label>
<select name="hora_cita" id="selH">
<?php foreach($horas_dia as $h) echo "<option>$h</option>"; ?>
</select>

<button type="submit" name="asignar" class="btn-principal">
Confirmar
</button>

</form>
</div>
</div>

</div>
</main>
</div>

<script>
function fillForm(id,hora){
document.getElementById('selT').value=id;
document.getElementById('selH').value=hora;
}
</script>

</body>
</html>
