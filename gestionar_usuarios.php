<?php
require_once 'auth.php';
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador'){
    header("Location: dashboard.php");
    exit();
}

$mensaje = '';
$tipo = '';

/* ===== APROBAR ===== */
if(isset($_GET['aprobar'])){
    $id = intval($_GET['aprobar']);

    $stmtNombre = $conn->prepare("SELECT nombre FROM usuarios WHERE id=:id");
    $stmtNombre->execute(['id'=>$id]);
    $nombreUser = $stmtNombre->fetchColumn();

    $stmt = $conn->prepare("UPDATE usuarios SET rol='tecnico' WHERE id=:id");
    $stmt->execute(['id'=>$id]);

    $mensaje = "Usuario $nombreUser aprobado como técnico.";
    $tipo = "exito";
}

/* ===== RECHAZAR ===== */
if(isset($_GET['rechazar'])){
    $id = intval($_GET['rechazar']);

    $stmtNombre = $conn->prepare("SELECT nombre FROM usuarios WHERE id=:id");
    $stmtNombre->execute(['id'=>$id]);
    $nombreUser = $stmtNombre->fetchColumn();

    $stmt = $conn->prepare("UPDATE usuarios SET rol='usuario' WHERE id=:id");
    $stmt->execute(['id'=>$id]);

    $mensaje = "Solicitud de $nombreUser rechazada.";
    $tipo = "error";
}

$stmt = $conn->prepare("SELECT id, nombre, email FROM usuarios WHERE rol='pendiente_tecnico'");
$stmt->execute();
$pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Solicitudes Técnicos</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>
.admin-box{
background:#1e293b;
padding:30px;
border-radius:15px;
margin-top:30px;
}

.btn-accion{
padding:6px 12px;
border-radius:6px;
text-decoration:none;
font-size:0.8rem;
font-weight:600;
margin-right:8px;
display:inline-block;
cursor:pointer;
}

.btn-aprobar{ background:#10b981; color:white; }
.btn-aprobar:hover{ background:#059669; }

.btn-rechazar{ background:#ef4444; color:white; }
.btn-rechazar:hover{ background:#dc2626; }

/* ===== MENSAJE ===== */
.alerta{
padding:15px;
border-radius:8px;
margin-bottom:20px;
font-weight:600;
animation:fadeIn 0.4s ease;
}

.alerta.exito{
background:#064e3b;
color:#34d399;
border:1px solid #10b981;
}

.alerta.error{
background:#7f1d1d;
color:#f87171;
border:1px solid #ef4444;
}

@keyframes fadeIn{
from{opacity:0;transform:translateY(-5px);}
to{opacity:1;transform:translateY(0);}
}

/* ===== MODAL ===== */
.modal-confirm{
display:none;
position:fixed;
z-index:9999;
left:0;
top:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.7);
align-items:center;
justify-content:center;
}

.modal-box{
background:#1e293b;
padding:30px;
border-radius:12px;
width:90%;
max-width:400px;
text-align:center;
color:white;
box-shadow:0 10px 30px rgba(0,0,0,0.6);
}

.modal-buttons{
margin-top:20px;
display:flex;
justify-content:center;
gap:15px;
}

.btn-confirm{
padding:8px 18px;
border-radius:6px;
border:none;
cursor:pointer;
font-weight:bold;
}

.confirm-aprobar{ background:#10b981; color:white; }
.confirm-rechazar{ background:#ef4444; color:white; }
.btn-cancel{ background:#64748b; color:white; }
</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido">

<h1>Solicitudes de Técnico</h1>

<?php if($mensaje): ?>
<div class="alerta <?php echo $tipo; ?>" id="alertaMensaje">
<?php echo htmlspecialchars($mensaje); ?>
</div>
<?php endif; ?>

<div class="admin-box">

<?php if(empty($pendientes)): ?>
<p>No hay solicitudes pendientes 🎉</p>
<?php else: ?>

<table class="tabla-usuarios">
<thead>
<tr>
<th>Nombre</th>
<th>Email</th>
<th>Acciones</th>
</tr>
</thead>
<tbody>

<?php foreach($pendientes as $u): ?>
<tr>
<td><?php echo htmlspecialchars($u['nombre']); ?></td>
<td><?php echo htmlspecialchars($u['email']); ?></td>
<td>
<span class="btn-accion btn-aprobar"
onclick="abrirModal(<?php echo $u['id']; ?>,'aprobar','<?php echo htmlspecialchars($u['nombre']); ?>')">
Aprobar
</span>

<span class="btn-accion btn-rechazar"
onclick="abrirModal(<?php echo $u['id']; ?>,'rechazar','<?php echo htmlspecialchars($u['nombre']); ?>')">
Rechazar
</span>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

<?php endif; ?>

</div>

</main>
</div>

<!-- MODAL -->
<div id="modalConfirm" class="modal-confirm">
<div class="modal-box">
<h3 id="modalTitulo"></h3>
<p id="modalTexto"></p>
<div class="modal-buttons">
<button id="btnAceptar" class="btn-confirm"></button>
<button onclick="cerrarModal()" class="btn-confirm btn-cancel">Cancelar</button>
</div>
</div>
</div>

<script>
let accionActual='';
let usuarioId=0;

function abrirModal(id,accion,nombre){
usuarioId=id;
accionActual=accion;
document.getElementById('modalConfirm').style.display="flex";

let btn=document.getElementById('btnAceptar');

if(accion==='aprobar'){
document.getElementById('modalTitulo').innerText="Aprobar Técnico";
document.getElementById('modalTexto').innerText="¿Seguro que quieres aprobar a "+nombre+"?";
btn.innerText="Aprobar";
btn.className="btn-confirm confirm-aprobar";
}else{
document.getElementById('modalTitulo').innerText="Rechazar Solicitud";
document.getElementById('modalTexto').innerText="¿Seguro que quieres rechazar a "+nombre+"?";
btn.innerText="Rechazar";
btn.className="btn-confirm confirm-rechazar";
}
}

document.getElementById('btnAceptar').onclick=function(){
window.location="?"+accionActual+"="+usuarioId;
}

function cerrarModal(){
document.getElementById('modalConfirm').style.display="none";
}

window.onclick=function(e){
if(e.target==document.getElementById('modalConfirm')){
cerrarModal();
}
}

/* Auto ocultar mensaje */
setTimeout(()=>{
let alerta=document.getElementById('alertaMensaje');
if(alerta){
alerta.style.transition="opacity 0.5s";
alerta.style.opacity="0";
setTimeout(()=>alerta.remove(),500);
}
},3000);
</script>

</body>
</html>