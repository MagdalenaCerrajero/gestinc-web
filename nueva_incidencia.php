<?php
require_once 'auth.php';
require_once 'config/database.php';
require_once 'helpers.php';
date_default_timezone_set('Europe/Madrid');

$rol = $_SESSION['user_rol'];
$mensaje = "";
$tipoMensaje = "";

$horas_dia = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'];

if(isset($_POST['enviar'])){

    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $prioridad = $_POST['prioridad'];
    $id_usuario = $_SESSION['user_id'];
    $id_tecnico = !empty($_POST['id_tecnico']) ? $_POST['id_tecnico'] : NULL;
    $fecha_creacion = date('Y-m-d H:i:s');
    $nombre_archivo = NULL;

    $fecha_programada = NULL;
    $estado = 'abierta';

    if($rol === 'administrador' && $id_tecnico && !empty($_POST['fecha_programada']) && !empty($_POST['hora_programada'])){
        $fecha_programada = $_POST['fecha_programada'] . ' ' . $_POST['hora_programada'] . ':00';
        $estado = 'en progreso';
    }

    if(isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK){

        $tmp = $_FILES['archivo']['tmp_name'];
        $nombre_original = $_FILES['archivo']['name'];
        $tamano = $_FILES['archivo']['size'];

        $max_size = 5 * 1024 * 1024;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp);
        finfo_close($finfo);

        $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if(!in_array($mime, $tipos_permitidos)){
            $mensaje = "Solo se permiten imágenes (JPG, PNG, GIF, WEBP).";
            $tipoMensaje = "error";
        } elseif($tamano > $max_size){
            $mensaje = "La imagen no puede superar los 5 MB.";
            $tipoMensaje = "error";
        } else {
            $ext = pathinfo($nombre_original, PATHINFO_EXTENSION);
            $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext));
            $nombre_archivo = uniqid('inc_', true) . '.' . $ext;

            $destino = __DIR__ . '/uploads/' . $nombre_archivo;

            if(!move_uploaded_file($tmp, $destino)){
                $mensaje = "No se pudo guardar el archivo en el servidor.";
                $tipoMensaje = "error";
                $nombre_archivo = NULL;
            }
        }
    } elseif(isset($_FILES['archivo']) && $_FILES['archivo']['error'] !== UPLOAD_ERR_NO_FILE){
        $mensaje = "Error al subir el archivo (código: " . $_FILES['archivo']['error'] . ").";
        $tipoMensaje = "error";
    }

    // Evitar solapamiento: el técnico no puede tener otra avería en esa franja
    if($tipoMensaje !== "error"){
        $conflicto = tecnico_ocupado($conn, $id_tecnico, $fecha_programada);
        if($conflicto){
            $hora = date('d/m/Y H:i', strtotime($conflicto['fecha_programada']));
            $mensaje = "Ese técnico ya tiene la incidencia «{$conflicto['titulo']}» programada a esa hora ({$hora}). Elige otra hora u otro técnico.";
            $tipoMensaje = "error";
        }
    }

    if($tipoMensaje !== "error"){
        $stmt = $conn->prepare("
            INSERT INTO incidencias
            (titulo, descripcion, id_usuario, id_tecnico, prioridad, fecha_creacion, fecha_programada, estado, archivo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if($stmt->execute([$titulo, $descripcion, $id_usuario, $id_tecnico, $prioridad, $fecha_creacion, $fecha_programada, $estado, $nombre_archivo])){
            $mensaje = "Incidencia creada correctamente";
            $tipoMensaje = "exito";
        } else {
            $mensaje = "Error al crear la incidencia";
            $tipoMensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nueva Incidencia</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>

.nueva-wrapper{
    max-width:900px;
    margin:0 auto;
    padding:40px 20px 60px 20px;
}

.form-centro{
    display:flex;
    justify-content:center;
}

.card-form{
    background: rgba(30,41,59,0.75);
    backdrop-filter: blur(6px);
    padding: 40px;
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.06);
    box-shadow: 0 30px 60px rgba(0,0,0,0.5);
    width:100%;
}

.card-header{
    margin-bottom:35px;
    padding-bottom:20px;
    border-bottom:1px solid rgba(255,255,255,0.06);
}

.card-header h1{
    font-size:1.8rem;
    letter-spacing:0.5px;
}

.card-form label{
    font-weight:500;
    display:block;
    margin-bottom:6px;
    color:#cbd5e1;
}

.card-form input[type="text"],
.card-form input[type="date"],
.card-form textarea,
.card-form select{
    width:100%;
    padding:14px;
    border-radius:10px;
    border:1px solid #334155;
    background:#0f172a;
    color:#e2e8f0;
    margin-bottom:22px;
    font-size:0.95rem;
    transition:0.25s;
    box-sizing:border-box;
}

.card-form textarea{
    min-height:140px;
    resize:vertical;
}

.card-form input:focus,
.card-form textarea:focus,
.card-form select:focus{
    outline:none;
    border-color:#3b82f6;
    box-shadow:0 0 0 3px rgba(59,130,246,0.15);
}

.bloque-planificacion {
    background: rgba(59,130,246,0.05);
    border: 1px solid rgba(59,130,246,0.2);
    border-radius: 12px;
    padding: 18px;
    margin-bottom: 22px;
}

.bloque-planificacion h3 {
    color: #3b82f6;
    font-size: 1rem;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.fila-fecha-hora {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.fila-fecha-hora > div {
    display: flex;
    flex-direction: column;
}

.fila-fecha-hora input,
.fila-fecha-hora select {
    margin-bottom: 0 !important;
}

.aviso-planificacion {
    font-size: 0.8rem;
    color: #94a3b8;
    margin-top: 12px;
    font-style: italic;
}

.file-upload { margin-bottom: 22px; }

.file-upload-area {
    border: 2px dashed #475569;
    border-radius: 12px;
    padding: 25px;
    text-align: center;
    background: rgba(15,23,42,0.5);
    cursor: pointer;
    transition: 0.25s;
}

.file-upload-area:hover {
    border-color: #3b82f6;
    background: rgba(59,130,246,0.05);
}

.file-upload-area.dragover {
    border-color: #10b981;
    background: rgba(16,185,129,0.08);
}

.file-upload-icon { font-size: 36px; margin-bottom: 8px; }
.file-upload-text { color: #94a3b8; font-size: 0.9rem; margin-bottom: 4px; }
.file-upload-hint { color: #64748b; font-size: 0.8rem; }
.file-upload input[type="file"] { display: none; }

#preview-archivo { margin-top: 14px; text-align: center; }

#preview-archivo img {
    max-width: 100%;
    max-height: 250px;
    border-radius: 10px;
    border: 1px solid #334155;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
}

#preview-nombre {
    color: #cbd5e1;
    font-size: 0.85rem;
    margin-top: 8px;
}

.btn-quitar-archivo {
    margin-top: 10px;
    background: rgba(239,68,68,0.15);
    color: #ef4444;
    border: 1px solid rgba(239,68,68,0.3);
    padding: 6px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.85rem;
    transition: 0.2s;
}

.btn-quitar-archivo:hover {
    background: #ef4444;
    color: white;
}

.btn-principal{
    margin-top:10px;
    padding:14px;
    border-radius:12px;
    background:linear-gradient(135deg,#3b82f6,#2563eb);
    border:none;
    color:white;
    font-weight:600;
    font-size:0.95rem;
    cursor:pointer;
    transition:0.3s;
    width:100%;
}

.btn-principal:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 25px rgba(37,99,235,0.4);
}

.mensaje {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
}

.mensaje.exito {
    background: rgba(16,185,129,0.15);
    color: #10b981;
    border-left: 4px solid #10b981;
}

.mensaje.error {
    background: rgba(239,68,68,0.15);
    color: #ef4444;
    border-left: 4px solid #ef4444;
}

@media(max-width:768px){
    .nueva-wrapper { padding: 20px 12px; }
    .card-form { padding: 22px; }
    .card-header h1 { font-size: 1.4rem; }
    .fila-fecha-hora { grid-template-columns: 1fr; }
}

</style>
</head>

<body>

<div class="layout">

<?php include 'sidebar.php'; ?>

<main class="contenido">

<div class="nueva-wrapper">

<?php if($mensaje): ?>
<div class="mensaje <?php echo $tipoMensaje; ?>">
<?php echo htmlspecialchars($mensaje); ?>
</div>
<?php endif; ?>

<div class="form-centro">

<div class="card-form">

<div class="card-header">
<h1>➕ Crear Nueva Incidencia</h1>
</div>

<form method="post" enctype="multipart/form-data">

<label>Título</label>
<input type="text" name="titulo" required placeholder="Ej: Error en servidor central">

<label>Descripción</label>
<textarea name="descripcion" required placeholder="Detalla brevemente el problema..."></textarea>

<label>Prioridad</label>
<select name="prioridad" required>
    <option value="baja">Baja</option>
    <option value="media" selected>Media</option>
    <option value="alta">Alta</option>
</select>

<?php if($rol === 'administrador'): ?>
<div class="bloque-planificacion">
    <h3>👷 Asignación y planificación</h3>

    <label>Técnico (opcional)</label>
    <select name="id_tecnico" id="selTecnico">
        <option value="">— Sin asignar —</option>
        <?php
        $tecnicos = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='tecnico' ORDER BY nombre");
        foreach($tecnicos as $tec){
            echo "<option value='{$tec['id']}'>{$tec['nombre']}</option>";
        }
        ?>
    </select>

    <div class="fila-fecha-hora">
        <div>
            <label>📅 Fecha programada</label>
            <input type="date" name="fecha_programada" id="inpFecha" min="<?= date('Y-m-d') ?>">
        </div>
        <div>
            <label>🕐 Hora</label>
            <select name="hora_programada" id="selHora">
                <option value="">— Hora —</option>
                <?php foreach($horas_dia as $h): ?>
                    <option value="<?= $h ?>"><?= $h ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="aviso-planificacion">
        💡 Si asignas un técnico, marca fecha y hora para que la incidencia aparezca en el cuadrante.
        Si dejas todo en blanco, podrás asignarla más tarde desde "Disponibilidad".
    </div>
</div>
<?php endif; ?>

<label>📷 Adjuntar foto (opcional)</label>
<div class="file-upload">
    <label for="input-archivo" class="file-upload-area" id="dropArea">
        <div class="file-upload-icon">📎</div>
        <div class="file-upload-text">Haz clic para seleccionar una imagen</div>
        <div class="file-upload-hint">o arrástrala aquí — JPG, PNG, GIF, WEBP — máx 5 MB</div>
    </label>
    <input type="file" name="archivo" id="input-archivo" accept="image/jpeg,image/png,image/gif,image/webp">

    <div id="preview-archivo" style="display:none;">
        <img id="preview-img" src="" alt="Vista previa">
        <div id="preview-nombre"></div>
        <button type="button" class="btn-quitar-archivo" onclick="quitarArchivo()">Quitar imagen</button>
    </div>
</div>

<button type="submit" name="enviar" class="btn-principal">
Crear Incidencia
</button>

</form>

</div>
</div>

</div>

</main>

</div>

<script>
const inputArchivo = document.getElementById('input-archivo');
const dropArea = document.getElementById('dropArea');
const preview = document.getElementById('preview-archivo');
const previewImg = document.getElementById('preview-img');
const previewNombre = document.getElementById('preview-nombre');

inputArchivo.addEventListener('change', function(e){
    mostrarPreview(e.target.files[0]);
});

['dragover','dragenter'].forEach(ev => {
    dropArea.addEventListener(ev, e => {
        e.preventDefault();
        dropArea.classList.add('dragover');
    });
});

['dragleave','drop'].forEach(ev => {
    dropArea.addEventListener(ev, e => {
        e.preventDefault();
        dropArea.classList.remove('dragover');
    });
});

dropArea.addEventListener('drop', e => {
    const file = e.dataTransfer.files[0];
    if(file){
        inputArchivo.files = e.dataTransfer.files;
        mostrarPreview(file);
    }
});

function mostrarPreview(file){
    if(!file) return;

    if(!file.type.startsWith('image/')){
        alert('Solo se permiten imágenes');
        inputArchivo.value = '';
        return;
    }

    if(file.size > 5 * 1024 * 1024){
        alert('La imagen no puede superar los 5 MB');
        inputArchivo.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = e => {
        previewImg.src = e.target.result;
        previewNombre.innerText = file.name + ' (' + (file.size/1024/1024).toFixed(2) + ' MB)';
        preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function quitarArchivo(){
    inputArchivo.value = '';
    preview.style.display = 'none';
}

const selTecnico = document.getElementById('selTecnico');
const inpFecha = document.getElementById('inpFecha');
const selHora = document.getElementById('selHora');

if(selTecnico){
    document.querySelector('form').addEventListener('submit', function(e){
        const tieneTec = selTecnico.value !== '';
        const tieneFecha = inpFecha.value !== '';
        const tieneHora = selHora.value !== '';

        const algoRellenado = tieneTec || tieneFecha || tieneHora;
        const todoRellenado = tieneTec && tieneFecha && tieneHora;

        if(algoRellenado && !todoRellenado){
            e.preventDefault();
            alert('Para programar la incidencia rellena los TRES campos: técnico, fecha y hora.\nO déjalos todos vacíos y prográmala luego desde Disponibilidad.');
        }
    });
}
</script>

</body>
</html>
