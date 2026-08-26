<?php
require_once 'auth.php';
require_once 'config/database.php';
date_default_timezone_set('Europe/Madrid');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$rol = $_SESSION['user_rol'];
$nombre = $_SESSION['user_name'];

$total = $conn->query("SELECT COUNT(*) FROM incidencias")->fetchColumn() ?: 0;
$abiertas = $conn->query("SELECT COUNT(*) FROM incidencias WHERE estado='abierta'")->fetchColumn() ?: 0;
$progreso = $conn->query("SELECT COUNT(*) FROM incidencias WHERE estado='en progreso'")->fetchColumn() ?: 0;
$cerradas = $conn->query("SELECT COUNT(*) FROM incidencias WHERE estado='cerrada'")->fetchColumn() ?: 0;
$alta = $conn->query("SELECT COUNT(*) FROM incidencias WHERE prioridad='alta'")->fetchColumn() ?: 0;

$stmt_recientes = $conn->prepare("SELECT ticket, titulo, estado FROM incidencias ORDER BY fecha_creacion DESC LIMIT 5");
$stmt_recientes->execute();
$recientes = $stmt_recientes->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard GestInc</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>
.dashboard-flex{ display:flex; gap:20px; margin-top:30px; align-items:stretch; }
.grafico-box,.recientes-box{
background:#1e293b; padding:25px; border-radius:15px;
color:white; flex:1; min-height:450px;
}
.recientes-box{ flex:1.5; }

.canvas-wrapper{ width:100%; height:450px; margin-top:20px; }

.cards{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
gap:20px;
margin-bottom:40px;
}

.card{
padding:25px;
border-radius:12px;
color:white;
text-align:center;
text-decoration:none;
transition:all .25s ease;
}
.card:hover{ transform:translateY(-4px); box-shadow:0 15px 35px rgba(0,0,0,.5); }
.card p{ font-size:32px; margin-top:10px; font-weight:bold; }

.azul{background:#3b82f6;}
.rojo{background:#ef4444;}
.amarillo{background:#f59e0b;}
.verde{background:#10b981;}
.morado{background:#7c3aed;}

.tabla-mini{ width:100%; border-collapse:collapse; margin-top:20px; }
.tabla-mini th{
text-align:left; padding:12px; color:#3b82f6;
border-bottom:2px solid #334155; font-size:.8em;
}
.tabla-mini td{
padding:15px 12px; border-bottom:1px solid #334155;
font-size:.85em;
}

@media(max-width:768px){
.dashboard-flex{ flex-direction:column; gap:15px; margin-top:20px; }
.grafico-box,.recientes-box{ padding:18px; min-height:auto; }
.canvas-wrapper{ height:300px; margin-top:10px; }
.cards{ gap:12px; margin-bottom:25px; }
.card{ padding:18px; }
.card p{ font-size:26px; }
.tabla-mini td, .tabla-mini th{ padding:10px 8px; font-size:.78em; }
}
</style>
</head>

<body>

<div class="layout">
<?php include 'sidebar.php'; ?>

<main class="contenido">
<h1>Bienvenida, <?php echo htmlspecialchars($nombre); ?></h1>

<div class="cards">
<a href="incidencias.php" class="card azul"><h3>Total</h3><p><?php echo $total; ?></p></a>
<a href="incidencias.php?estado=abierta" class="card rojo"><h3>Abiertas</h3><p><?php echo $abiertas; ?></p></a>
<a href="incidencias.php?estado=en progreso" class="card amarillo"><h3>En progreso</h3><p><?php echo $progreso; ?></p></a>
<a href="incidencias.php?estado=cerrada" class="card verde"><h3>Cerradas</h3><p><?php echo $cerradas; ?></p></a>
<a href="incidencias.php?prioridad=alta" class="card morado"><h3>Alta prioridad</h3><p><?php echo $alta; ?></p></a>
</div>

<div class="dashboard-flex">

<div class="grafico-box">
<h3>Estado de Incidencias</h3>
<div class="canvas-wrapper">
<canvas id="estadoChart"></canvas>
</div>
</div>

<div class="recientes-box">
<h3>Últimas Incidencias</h3>
<table class="tabla-mini">
<thead>
<tr><th>TICKET</th><th>TÍTULO</th><th>ESTADO</th></tr>
</thead>
<tbody>
<?php foreach($recientes as $r): ?>
<tr>
<td>#<?php echo $r['ticket']; ?></td>
<td><?php echo htmlspecialchars($r['titulo']); ?></td>
<td><?php echo $r['estado']; ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>
</main>
</div>

<script>
<?php if($rol === 'administrador'): ?>
function actualizarNotificaciones(){
fetch('notificaciones_pendientes.php')
.then(r=>r.text())
.then(data=>{
let badge=document.querySelector('.notif-badge');
let link=document.querySelector('a[href="gestionar_usuarios.php"]');
let numero=parseInt(data);

if(numero>0){
if(!badge){
let span=document.createElement('span');
span.className='notif-badge';
span.innerText=numero;
link.appendChild(span);
}else{
badge.innerText=numero;
}
}else if(badge){
badge.remove();
}
});
}
setInterval(actualizarNotificaciones,5000);
<?php endif; ?>
</script>

<script>
window.addEventListener('load', function(){

const canvas=document.getElementById('estadoChart');
const ctx=canvas.getContext('2d');

const data=[
{label:'Abiertas',valor:<?php echo $abiertas;?>,color:'#ef4444'},
{label:'En progreso',valor:<?php echo $progreso;?>,color:'#f59e0b'},
{label:'Cerradas',valor:<?php echo $cerradas;?>,color:'#10b981'}
];

let hoverActual = -1;

function resize(){
    let rect = canvas.parentElement.getBoundingClientRect();
    canvas.width = rect.width;
    canvas.height = rect.height;
    draw(hoverActual);
}

function draw(hover){
    hoverActual = hover;

    ctx.clearRect(0,0,canvas.width,canvas.height);

    let w = canvas.width;
    let h = canvas.height;
    let size = Math.min(w,h);
    let cx = w/2;
    let cy = h/2;

    let total = data.reduce((s,i)=>s+i.valor,0);
    let start = -0.5*Math.PI;

    data.forEach((item,i)=>{
        let slice = total ? (item.valor/total)*2*Math.PI : 0;
        ctx.beginPath();
        let r = (i===hover) ? (size/2-20) : (size/2-35);
        ctx.arc(cx,cy,r,start,start+slice);
        ctx.lineTo(cx,cy);
        ctx.fillStyle = item.color;
        ctx.fill();
        start += slice;
    });

    ctx.beginPath();
    ctx.arc(cx,cy,size/3,0,2*Math.PI);
    ctx.fillStyle = "#1e293b";
    ctx.fill();

    ctx.textAlign = "center";
    ctx.textBaseline = "middle";

    let p = "100%";
    let e = "Total";

    if(hover !== -1){
        p = total ? Math.round((data[hover].valor/total)*100)+"%" : "0%";
        e = data[hover].label;
    }

    ctx.font = "bold 26px Arial";
    ctx.fillStyle = "white";
    ctx.fillText(p, cx, cy-10);
    ctx.font = "14px Arial";
    ctx.fillStyle = "#94a3b8";
    ctx.fillText(e, cx, cy+22);
}

function getIndex(x,y){
    let w = canvas.width;
    let h = canvas.height;
    let size = Math.min(w,h);
    let cx = w/2;
    let cy = h/2;

    let dx = x-cx;
    let dy = y-cy;
    let dist = Math.sqrt(dx*dx + dy*dy);
    if(dist < size/3 || dist > size/2) return -1;

    let angle = Math.atan2(dy,dx) + 0.5*Math.PI;
    if(angle < 0) angle += 2*Math.PI;

    let total = data.reduce((s,i)=>s+i.valor,0);
    let cur = 0;

    for(let i=0; i<data.length; i++){
        let slice = total ? (data[i].valor/total)*2*Math.PI : 0;
        if(angle >= cur && angle <= cur+slice) return i;
        cur += slice;
    }
    return -1;
}

canvas.addEventListener("mousemove", e=>{
    let r = canvas.getBoundingClientRect();
    draw(getIndex(e.clientX-r.left, e.clientY-r.top));
});
canvas.addEventListener("mouseleave", ()=>draw(-1));

canvas.addEventListener("touchstart", e=>{
    e.preventDefault();
    let r = canvas.getBoundingClientRect();
    let t = e.touches[0];
    draw(getIndex(t.clientX-r.left, t.clientY-r.top));
}, {passive:false});

canvas.addEventListener("touchmove", e=>{
    e.preventDefault();
    let r = canvas.getBoundingClientRect();
    let t = e.touches[0];
    draw(getIndex(t.clientX-r.left, t.clientY-r.top));
}, {passive:false});

canvas.addEventListener("touchend", ()=>draw(-1));

window.addEventListener('resize', resize);
window.addEventListener('orientationchange', resize);

if(window.ResizeObserver){
    const ro = new ResizeObserver(resize);
    ro.observe(canvas.parentElement);
}

resize();
setTimeout(resize, 100);

});
</script>

</body>
</html>
