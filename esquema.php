<?php
require_once 'auth.php';
require_once 'config/database.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Esquema BD - GestInc</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">
<style>

.esquema-page { padding:30px; }

.esquema-intro {
    margin-bottom:30px;
    color:#94a3b8;
    line-height:1.6;
    max-width:800px;
}

.diagrama-box {
    background:#1e293b;
    border:1px solid #334155;
    border-radius:15px;
    padding:25px;
    overflow-x:auto;
    margin-bottom:30px;
    box-shadow:0 10px 30px rgba(0,0,0,0.4);
}

.diagrama-svg {
    display:block;
    margin:0 auto;
    width:100%;
    max-width:900px;
    height:auto;
    min-width:600px;
}

.tabla-card-bg { fill:#1e293b; stroke:#475569; stroke-width:1.5; }
.tabla-title-bg { fill:#2563eb; }
.tabla-title { fill:white; font-family:'Segoe UI',sans-serif; font-weight:bold; font-size:18px; text-anchor:middle; }
.tabla-row { fill:#cbd5e1; font-family:'Segoe UI',sans-serif; font-size:13px; }
.tabla-row.pk { fill:#fbbf24; font-weight:bold; }
.tabla-row.fk { fill:#60a5fa; }

.rel-line {
    fill:none;
    stroke:#64748b;
    stroke-width:2;
    stroke-dasharray:5 4;
    opacity:0.6;
}

.rel-label {
    fill:#94a3b8;
    font-size:11px;
    font-family:'Segoe UI',sans-serif;
    font-style:italic;
}

.flow-dot {
    fill:#3b82f6;
    filter:drop-shadow(0 0 6px #3b82f6);
}
.flow-dot.green { fill:#10b981; filter:drop-shadow(0 0 6px #10b981); }
.flow-dot.orange { fill:#f59e0b; filter:drop-shadow(0 0 6px #f59e0b); }
.flow-dot.red { fill:#ef4444; filter:drop-shadow(0 0 6px #ef4444); }

.tablas-detalles {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(280px,1fr));
    gap:20px;
}

.tabla-detalle {
    background:#1e293b;
    border:1px solid #334155;
    border-radius:12px;
    padding:22px;
    transition:0.3s;
}

.tabla-detalle:hover {
    transform:translateY(-4px);
    box-shadow:0 15px 30px rgba(59,130,246,0.2);
    border-color:#3b82f6;
}

.tabla-detalle h3 {
    color:#3b82f6;
    margin-bottom:14px;
    font-size:1.15rem;
    border-bottom:2px solid #334155;
    padding-bottom:10px;
}

.tabla-detalle ul { list-style:none; padding:0; }

.tabla-detalle li {
    padding:7px 0;
    font-size:0.88rem;
    color:#cbd5e1;
    border-bottom:1px dashed #334155;
}

.tabla-detalle li:last-child { border-bottom:none; }

.campo-pk { color:#fbbf24; font-weight:600; }
.campo-fk { color:#60a5fa; font-weight:600; }

.leyenda {
    display:flex;
    gap:18px;
    flex-wrap:wrap;
    margin-top:18px;
    padding-top:15px;
    border-top:1px solid #334155;
    font-size:0.85rem;
    color:#94a3b8;
}

.leyenda-item {
    display:flex;
    align-items:center;
    gap:8px;
}

.leyenda-dot {
    width:12px;
    height:12px;
    border-radius:50%;
    box-shadow:0 0 8px currentColor;
}

@media(max-width:768px) {
    .esquema-page { padding:15px; }
    .diagrama-box { padding:12px; }
}

</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido esquema-page">

<h1>🗂 Esquema de Base de Datos</h1>

<p class="esquema-intro">
La base de datos de <strong>GestInc</strong> se compone de <strong>3 tablas principales</strong> relacionadas entre sí mediante claves foráneas.
Los puntos de colores que recorren las líneas representan el flujo de datos entre las entidades.
</p>

<div class="diagrama-box">

<svg class="diagrama-svg" viewBox="0 0 900 620" xmlns="http://www.w3.org/2000/svg">

<defs>
    <marker id="arrowhead" markerWidth="8" markerHeight="8" refX="7" refY="3" orient="auto">
        <polygon points="0 0, 8 3, 0 6" fill="#64748b"/>
    </marker>
</defs>

<path id="rel-creador"
    d="M 400,180 C 400,250 190,260 190,320"
    class="rel-line"
    marker-end="url(#arrowhead)"/>
<text x="220" y="245" class="rel-label">crea (id_usuario)</text>

<path id="rel-tecnico"
    d="M 470,180 C 470,260 270,270 270,320"
    class="rel-line"
    marker-end="url(#arrowhead)"/>
<text x="330" y="280" class="rel-label">atiende (id_tecnico)</text>

<path id="rel-autor"
    d="M 530,180 C 530,250 700,260 700,320"
    class="rel-line"
    marker-end="url(#arrowhead)"/>
<text x="540" y="245" class="rel-label">escribe (id_usuario)</text>

<path id="rel-coment"
    d="M 320,395 C 450,395 500,395 580,395"
    class="rel-line"
    marker-end="url(#arrowhead)"/>
<text x="395" y="385" class="rel-label">tiene comentarios (id_incidencia)</text>

<circle r="5" class="flow-dot">
    <animateMotion dur="3s" repeatCount="indefinite">
        <mpath href="#rel-creador"/>
    </animateMotion>
</circle>

<circle r="5" class="flow-dot green">
    <animateMotion dur="3.5s" repeatCount="indefinite" begin="0.6s">
        <mpath href="#rel-tecnico"/>
    </animateMotion>
</circle>

<circle r="5" class="flow-dot orange">
    <animateMotion dur="4s" repeatCount="indefinite" begin="1.2s">
        <mpath href="#rel-autor"/>
    </animateMotion>
</circle>

<circle r="5" class="flow-dot red">
    <animateMotion dur="3.2s" repeatCount="indefinite" begin="1.8s">
        <mpath href="#rel-coment"/>
    </animateMotion>
</circle>

<g transform="translate(340, 30)">
    <rect width="220" height="150" rx="10" class="tabla-card-bg"/>
    <path d="M 0,10 Q 0,0 10,0 L 210,0 Q 220,0 220,10 L 220,40 L 0,40 Z" class="tabla-title-bg"/>
    <text x="110" y="26" class="tabla-title">👤 usuarios</text>
    <text x="15" y="62" class="tabla-row pk">🔑 id (PK)</text>
    <text x="15" y="82" class="tabla-row">nombre</text>
    <text x="15" y="102" class="tabla-row">email</text>
    <text x="15" y="122" class="tabla-row">rol</text>
    <text x="15" y="142" class="tabla-row">password</text>
</g>

<g transform="translate(70, 320)">
    <rect width="250" height="170" rx="10" class="tabla-card-bg"/>
    <path d="M 0,10 Q 0,0 10,0 L 240,0 Q 250,0 250,10 L 250,40 L 0,40 Z" class="tabla-title-bg"/>
    <text x="125" y="26" class="tabla-title">📋 incidencias</text>
    <text x="15" y="62" class="tabla-row pk">🔑 id (PK)</text>
    <text x="15" y="82" class="tabla-row">titulo, descripcion</text>
    <text x="15" y="102" class="tabla-row">estado, prioridad</text>
    <text x="15" y="122" class="tabla-row">fecha_creacion / cierre</text>
    <text x="15" y="142" class="tabla-row fk">🔗 id_usuario (FK)</text>
    <text x="15" y="162" class="tabla-row fk">🔗 id_tecnico (FK)</text>
</g>

<g transform="translate(580, 320)">
    <rect width="240" height="150" rx="10" class="tabla-card-bg"/>
    <path d="M 0,10 Q 0,0 10,0 L 230,0 Q 240,0 240,10 L 240,40 L 0,40 Z" class="tabla-title-bg"/>
    <text x="120" y="26" class="tabla-title">💬 comentarios</text>
    <text x="15" y="62" class="tabla-row pk">🔑 id (PK)</text>
    <text x="15" y="82" class="tabla-row">texto</text>
    <text x="15" y="102" class="tabla-row">fecha</text>
    <text x="15" y="122" class="tabla-row fk">🔗 id_incidencia (FK)</text>
    <text x="15" y="142" class="tabla-row fk">🔗 id_usuario (FK)</text>
</g>

</svg>

<div class="leyenda">
    <div class="leyenda-item"><span class="leyenda-dot" style="background:#3b82f6;color:#3b82f6;"></span> Creador de incidencia</div>
    <div class="leyenda-item"><span class="leyenda-dot" style="background:#10b981;color:#10b981;"></span> Técnico asignado</div>
    <div class="leyenda-item"><span class="leyenda-dot" style="background:#f59e0b;color:#f59e0b;"></span> Autor de comentario</div>
    <div class="leyenda-item"><span class="leyenda-dot" style="background:#ef4444;color:#ef4444;"></span> Incidencia ↔ comentarios</div>
</div>

</div>

<h2 style="margin-bottom:20px;">Descripción de las entidades</h2>

<div class="tablas-detalles">

<div class="tabla-detalle">
<h3>👤 usuarios</h3>
<p style="color:#94a3b8; font-size:0.85rem; margin-bottom:12px;">
Contiene los datos de acceso y perfil de todas las personas que interactúan con el sistema.
</p>
<ul>
<li><span class="campo-pk">id</span> — identificador único (PK)</li>
<li><strong>nombre</strong> — nombre completo</li>
<li><strong>email</strong> — correo (único)</li>
<li><strong>rol</strong> — administrador / técnico / usuario / pendiente_tecnico</li>
<li><strong>password</strong> — hasheada con bcrypt</li>
</ul>
</div>

<div class="tabla-detalle">
<h3>📋 incidencias</h3>
<p style="color:#94a3b8; font-size:0.85rem; margin-bottom:12px;">
Cada fila representa un ticket o avería reportado al sistema.
</p>
<ul>
<li><span class="campo-pk">id</span> — identificador único (PK)</li>
<li><strong>titulo, descripcion</strong> — detalles del problema</li>
<li><strong>fecha_creacion</strong> — fecha del alta</li>
<li><strong>fecha_programada</strong> — cita asignada</li>
<li><strong>fecha_cierre</strong> — fecha de resolución</li>
<li><strong>estado</strong> — abierta / en progreso / cerrada</li>
<li><strong>prioridad</strong> — baja / media / alta</li>
<li><strong>ticket</strong> — número visible al usuario</li>
<li><span class="campo-fk">id_usuario</span> — quién la creó</li>
<li><span class="campo-fk">id_tecnico</span> — quién la atiende</li>
</ul>
</div>

<div class="tabla-detalle">
<h3>💬 comentarios</h3>
<p style="color:#94a3b8; font-size:0.85rem; margin-bottom:12px;">
Mensajes asociados a una incidencia: actualizaciones, dudas o soluciones intermedias.
</p>
<ul>
<li><span class="campo-pk">id</span> — identificador único (PK)</li>
<li><strong>texto</strong> — contenido del comentario</li>
<li><strong>fecha</strong> — momento de creación</li>
<li><span class="campo-fk">id_incidencia</span> — sobre qué incidencia</li>
<li><span class="campo-fk">id_usuario</span> — quién lo escribió</li>
</ul>
</div>

</div>

</main>
</div>

</body>
</html>
