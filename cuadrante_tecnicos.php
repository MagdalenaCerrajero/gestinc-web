<?php
require_once 'auth.php';
require_once 'config/database.php';
date_default_timezone_set('Europe/Madrid');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Solo admin y técnico pueden ver el cuadrante
if(!in_array($_SESSION['user_rol'], ['administrador','tecnico'])){
    header("Location: dashboard.php");
    exit();
}

$esAdmin = ($_SESSION['user_rol'] === 'administrador');

$stmt = $conn->query("
    SELECT i.id, i.titulo, i.estado, i.fecha_programada, u.nombre as tecnico
    FROM incidencias i
    LEFT JOIN usuarios u ON i.id_tecnico = u.id
    WHERE i.fecha_programada IS NOT NULL
");

$incidencias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$eventos = [];
$tecnicos = [];

foreach($incidencias as $inc){

    if(empty($inc['fecha_programada'])) continue;

    if(!in_array($inc['tecnico'], $tecnicos)){
        $tecnicos[] = $inc['tecnico'];
    }

    $color = '#e74c3c';
    if($inc['estado'] === 'en progreso') $color = '#f1c40f';
    if($inc['estado'] === 'cerrada') $color = '#2ecc71';

    $start = $inc['fecha_programada'];
    $end   = date('Y-m-d H:i:s', strtotime($inc['fecha_programada'].' +2 hours'));

    $eventos[] = [
        'id'    => $inc['id'],
        'title' => $inc['titulo']." ({$inc['tecnico']})",
        'start' => $start,
        'end'   => $end,
        'color' => $color,
        'extendedProps' => [
            'estado'  => $inc['estado'],
            'tecnico' => $inc['tecnico']
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cuadrante Técnicos</title>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>
.contenido { padding: 40px; }

.filtro-tecnico {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.filtro-tecnico select {
    padding: 8px;
    border-radius: 6px;
    background: #1e293b;
    color: #e2e8f0;
    border: 1px solid #334155;
}

.calendar-scroll-container {
    width: 100%;
    overflow-x: auto;
    background: #1e293b;
    border-radius: 12px;
    padding: 15px;
}

.fc { background: #1e293b; }

.modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0; top: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(4px);
}

.modal-content {
    background: #1e293b;
    margin: 10% auto;
    padding: 25px;
    border-radius: 12px;
    width: 90%;
    max-width: 400px;
    box-sizing: border-box;
}

.cerrar {
    float: right;
    font-size: 22px;
    cursor: pointer;
}

#toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #10b981;
    color: white;
    padding: 12px 20px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.4s ease;
    z-index: 9999;
    pointer-events: none;
}

#toast.error { background: #ef4444; }

@media (max-width: 1024px){
    .contenido { padding: 25px; }
}

@media (max-width: 768px){
    .contenido { padding: 15px; }
    .contenido h1 { font-size: 22px; }

    .filtro-tecnico { flex-direction: column; align-items: stretch; }
    .filtro-tecnico select { width: 100%; }

    .calendar-scroll-container { padding: 8px; }

    .fc .fc-toolbar.fc-header-toolbar {
        flex-direction: column;
        gap: 8px;
    }
    .fc .fc-toolbar-title { font-size: 16px; }
    .fc .fc-button { padding: 4px 8px; font-size: 13px; }

    #calendar { min-width: auto; }

    .modal-content {
        margin: 20px auto;
        width: 92%;
        padding: 18px;
    }

    #toast {
        bottom: 15px;
        right: 15px;
        left: 15px;
        text-align: center;
    }
}
</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido">
    <h1>Cuadrante de Técnicos</h1>

    <div class="filtro-tecnico">
        <label><strong>Filtrar por técnico:</strong></label>
        <select id="filtroTecnico">
            <option value="todos">Todos</option>
            <?php foreach($tecnicos as $tec): ?>
                <option value="<?= $tec ?>"><?= $tec ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="calendar-scroll-container">
        <div id="calendar"></div>
    </div>
</main>
</div>

<div id="modalEvento" class="modal">
    <div class="modal-content">
        <span class="cerrar">&times;</span>

        <h2 id="modalTitulo"></h2>
        <p><strong>Inicio:</strong> <span id="modalInicio"></span></p>
        <p><strong>Fin:</strong> <span id="modalFin"></span></p>

        <hr style="margin:15px 0; border-color:#334155;">

        <label><strong>Estado:</strong></label>
        <select id="modalEstado" style="width:100%; padding:8px; margin-top:8px; border-radius:6px;">
            <option value="abierta">Abierta</option>
            <option value="en progreso">En progreso</option>
            <option value="cerrada">Cerrada</option>
        </select>

        <button id="guardarEstado"
            style="margin-top:15px; width:100%; padding:10px;
                   background:#2563eb; color:white; border:none;
                   border-radius:6px; cursor:pointer;">
            Guardar cambios
        </button>
    </div>
</div>

<div id="toast">Cambios guardados</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const calendarEl = document.getElementById('calendar');
    const eventos = <?php echo json_encode($eventos, JSON_UNESCAPED_UNICODE); ?>;
    const eventosOriginales = [...eventos];

    let eventoActual = null;

    const esMovil = window.innerWidth <= 768;
    const vistaInicial = esMovil ? 'timeGridDay' : 'timeGridWeek';
    const toolbarMovil = { left: 'prev,next', center: 'title', right: 'today' };
    const toolbarPC = { left: 'prev,next today', center: 'title', right: 'timeGridWeek,timeGridDay' };

    const calendar = new FullCalendar.Calendar(calendarEl, {

        initialView: vistaInicial,
        editable: <?= $esAdmin ? 'true' : 'false' ?>,
        eventResizableFromStart: true,

        eventDrop: function(info) {
            actualizarEvento(info);
        },

        eventResize: function(info) {
            actualizarEvento(info);
        },

        eventClick: function(info) {

            eventoActual = info.event;

            document.getElementById('modalTitulo').innerText = info.event.title;
            document.getElementById('modalInicio').innerText = info.event.start.toLocaleString();
            document.getElementById('modalFin').innerText = info.event.end.toLocaleString();
            document.getElementById('modalEstado').value = info.event.extendedProps.estado;

            document.getElementById('modalEvento').style.display = "block";
        },

        locale: 'es',
        firstDay: 1,
        slotMinTime: "06:00:00",
        slotMaxTime: "21:00:00",
        allDaySlot: false,
        height: esMovil ? 550 : 650,
        nowIndicator: true,

        headerToolbar: esMovil ? toolbarMovil : toolbarPC,

        events: eventos
    });

    calendar.render();

    document.getElementById('filtroTecnico').addEventListener('change', function(){

        const valor = this.value.toLowerCase().trim();
        calendar.removeAllEvents();

        if(valor === "todos"){
            eventosOriginales.forEach(e => calendar.addEvent(e));
        } else {
            eventosOriginales
                .filter(e =>
                    (e.extendedProps.tecnico || "")
                    .toLowerCase()
                    .trim() === valor
                )
                .forEach(e => calendar.addEvent(e));
        }
    });

    document.getElementById("guardarEstado").onclick = function(){

        if(!eventoActual) return;

        const nuevoEstado = document.getElementById("modalEstado").value;

        let nuevoColor = "#e74c3c";
        if(nuevoEstado === "en progreso") nuevoColor = "#f1c40f";
        if(nuevoEstado === "cerrada") nuevoColor = "#2ecc71";

        eventoActual.setProp("backgroundColor", nuevoColor);
        eventoActual.setExtendedProp("estado", nuevoEstado);

        fetch("actualizar_estado.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "id=" + eventoActual.id + "&estado=" + nuevoEstado
        })
        .then(r => r.text())
        .then(data => mostrarToast('✅ Estado actualizado'))
        .catch(() => mostrarToast('⚠ Error al guardar', true));

        document.getElementById("modalEvento").style.display = "none";
    };

    document.querySelector(".cerrar").onclick = function(){
        document.getElementById("modalEvento").style.display = "none";
    };

    function actualizarEvento(info){

        const evento = info.event;
        const d = evento.start;
        const pad = n => String(n).padStart(2, '0');
        const start = d.getFullYear() + '-' +
                      pad(d.getMonth()+1) + '-' +
                      pad(d.getDate()) + ' ' +
                      pad(d.getHours()) + ':' +
                      pad(d.getMinutes()) + ':' +
                      pad(d.getSeconds());

        const body = 'id=' + evento.id + '&start=' + encodeURIComponent(start);

        fetch('actualizar_evento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        })
        .then(r => r.text().then(texto => ({ ok: r.ok, texto })))
        .then(res => {
            if(res.ok && res.texto.trim() === 'ok'){
                mostrarToast('✅ Cambios guardados a las ' + pad(d.getHours()) + ':' + pad(d.getMinutes()));
            } else {
                info.revert();               // devuelve la avería a su posición original
                mostrarToast('⚠ ' + res.texto, true);
            }
        })
        .catch(err => {
            info.revert();
            mostrarToast('⚠ Error de conexión', true);
        });
    }

    function mostrarToast(mensaje, esError){
        const toast = document.getElementById('toast');
        toast.innerText = mensaje;
        toast.classList.toggle('error', !!esError);
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';

        clearTimeout(window._toastTimer);
        window._toastTimer = setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
        }, 2500);
    }

});
</script>

</body>
</html>
