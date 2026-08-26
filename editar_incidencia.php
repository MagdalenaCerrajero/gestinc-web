<?php
require_once 'auth.php';
require_once 'config/database.php';
require_once 'helpers.php';
date_default_timezone_set('Europe/Madrid');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if(!$id){
    header("Location: incidencias.php");
    exit();
}

$rol = $_SESSION['user_rol'];
$user_id = $_SESSION['user_id'];

$horas_dia = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'];

/* ================= OBTENER INCIDENCIA ================= */

$stmt = $conn->prepare("SELECT * FROM incidencias WHERE id = :id");
$stmt->execute(['id' => $id]);
$inc = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$inc){
    echo "Incidencia no encontrada.";
    exit();
}

/* ================= CONTROL DE PERMISOS ================= */

if($rol === 'usuario' && $inc['id_usuario'] != $user_id){
    die("No tienes permiso para editar esta incidencia.");
}

if($rol === 'tecnico' && $inc['id_tecnico'] != $user_id){
    die("No tienes permiso para editar esta incidencia.");
}

/* ================= LISTA DE TÉCNICOS ================= */

$tecnicos = $conn->query("
    SELECT id, nombre
    FROM usuarios
    WHERE rol = 'tecnico'
    ORDER BY nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= ELIMINAR FOTO (solo admin) ================= */

if(isset($_POST['eliminar_foto']) && $rol === 'administrador' && !empty($inc['archivo'])){
    $ruta = __DIR__ . '/uploads/' . $inc['archivo'];
    if(file_exists($ruta)){
        unlink($ruta);
    }
    $stmt_del = $conn->prepare("UPDATE incidencias SET archivo = NULL WHERE id = :id");
    $stmt_del->execute(['id' => $id]);
    header("Location: editar_incidencia.php?id=$id&msg=Foto+eliminada");
    exit();
}

/* ================= AÑADIR COMENTARIO ================= */

if(isset($_POST['comentar'])){
    $texto = trim($_POST['texto_comentario'] ?? '');
    if($texto !== ''){
        $stmt_com = $conn->prepare("
            INSERT INTO comentarios (texto, fecha, id_incidencia, id_usuario)
            VALUES (?, ?, ?, ?)
        ");
        $stmt_com->execute([$texto, date('Y-m-d H:i:s'), $id, $user_id]);
        header("Location: editar_incidencia.php?id=$id#comentarios");
        exit();
    }
}

/* ================= ELIMINAR COMENTARIO (solo admin) ================= */

if(isset($_GET['borrar_comentario']) && $rol === 'administrador'){
    $id_com = (int) $_GET['borrar_comentario'];
    $stmt_del_com = $conn->prepare("DELETE FROM comentarios WHERE id = ? AND id_incidencia = ?");
    $stmt_del_com->execute([$id_com, $id]);
    header("Location: editar_incidencia.php?id=$id#comentarios");
    exit();
}

/* ================= ACTUALIZAR INCIDENCIA ================= */

if(isset($_POST['actualizar'])){

    $titulo = $_POST['titulo'];
    $desc = $_POST['descripcion'];
    $estado = $_POST['estado'];
    $id_tecnico = $_POST['id_tecnico'] ?: null;
    $fecha_programada = $inc['fecha_programada']; // por defecto mantiene

    if($rol === 'usuario' && $estado === 'cerrada'){
        $estado = $inc['estado'];
    }

    if($rol === 'usuario'){
        $id_tecnico = $inc['id_tecnico'];
    }

    if($rol === 'tecnico'){
        $id_tecnico = $inc['id_tecnico'];
    }

    // Admin puede programar fecha+hora
    if($rol === 'administrador'){
        if(!empty($_POST['fecha_programada']) && !empty($_POST['hora_programada'])){
            $fecha_programada = $_POST['fecha_programada'] . ' ' . $_POST['hora_programada'] . ':00';
        } elseif(empty($_POST['fecha_programada']) && empty($_POST['hora_programada'])){
            $fecha_programada = null;
        }
    }

    $fecha_cierre = ($estado === 'cerrada') ? date('Y-m-d H:i:s') : null;

    // Evitar que un técnico tenga dos averías solapadas en la misma franja
    $conflicto = tecnico_ocupado($conn, $id_tecnico, $fecha_programada, $id);
    if($conflicto){
        $hora = date('d/m/Y H:i', strtotime($conflicto['fecha_programada']));
        $aviso = "Ese técnico ya tiene la incidencia «{$conflicto['titulo']}» programada a esa hora ({$hora}). Elige otra hora u otro técnico.";
        header("Location: editar_incidencia.php?id=$id&err=" . urlencode($aviso));
        exit();
    }

    $sql = "UPDATE incidencias
            SET titulo=:t,
                descripcion=:d,
                estado=:e,
                id_tecnico=:tec,
                fecha_programada=:fp,
                fecha_cierre=:fc
            WHERE id=:id";

    $stmt_upd = $conn->prepare($sql);
    $stmt_upd->execute([
        't' => $titulo,
        'd' => $desc,
        'e' => $estado,
        'tec' => $id_tecnico,
        'fp' => $fecha_programada,
        'fc' => $fecha_cierre,
        'id' => $id
    ]);

    header("Location: editar_incidencia.php?id=$id&msg=Actualizado+correctamente");
    exit();
}

/* ================= LEER COMENTARIOS ================= */

$stmt_coms = $conn->prepare("
    SELECT c.*, u.nombre as autor, u.rol as rol_autor
    FROM comentarios c
    LEFT JOIN usuarios u ON c.id_usuario = u.id
    WHERE c.id_incidencia = :id
    ORDER BY c.fecha ASC
");
$stmt_coms->execute(['id' => $id]);
$comentarios = $stmt_coms->fetchAll(PDO::FETCH_ASSOC);

/* Volver a leer la incidencia por si se actualizó */
$stmt = $conn->prepare("SELECT * FROM incidencias WHERE id = :id");
$stmt->execute(['id' => $id]);
$inc = $stmt->fetch(PDO::FETCH_ASSOC);

/* Fecha programada en piezas para los inputs */
$fp_fecha = '';
$fp_hora = '';
if(!empty($inc['fecha_programada'])){
    $fp_fecha = date('Y-m-d', strtotime($inc['fecha_programada']));
    $fp_hora = date('H:i', strtotime($inc['fecha_programada']));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar Incidencia #<?php echo $inc['ticket']; ?></title>

<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">

<style>
body { background: #0f172a; }

.edit-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 10px;
}

.card-edit {
    background: #ffffff;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    color: #1e293b;
    margin-bottom: 25px;
}

.header-edit {
    border-bottom: 2px solid #f1f5f9;
    margin-bottom: 25px;
    padding-bottom: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.header-edit h1 {
    font-size: 1.5rem;
    margin: 0;
}

.ticket-id {
    background: #3b82f6;
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
}

.form-group { margin-bottom: 20px; }

.form-group label {
    display: block;
    font-weight: 700;
    margin-bottom: 8px;
    color: #475569;
    font-size: 0.9rem;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 1rem;
    background: #f8fafc;
    box-sizing: border-box;
    font-family: inherit;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* === FECHA PROGRAMADA === */
.bloque-programacion {
    background: #f0f9ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
}

.bloque-programacion h4 {
    color: #2563eb;
    margin-bottom: 12px;
    font-size: 0.95rem;
}

.bloque-programacion-info {
    color: #64748b;
    font-size: 0.85rem;
    margin-top: 10px;
}

.fila-fp {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

/* === FOTO ADJUNTA === */
.foto-attached {
    text-align: center;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 15px;
}

.foto-attached img {
    max-width: 100%;
    max-height: 320px;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.2s;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.foto-attached img:hover {
    transform: scale(1.02);
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.foto-hint {
    margin-top: 10px;
    color: #64748b;
    font-size: 0.85rem;
}

.btn-eliminar-foto {
    margin-top: 10px;
    background: rgba(239,68,68,0.1);
    color: #ef4444;
    border: 1px solid rgba(239,68,68,0.3);
    padding: 8px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.85rem;
    transition: 0.2s;
}

.btn-eliminar-foto:hover {
    background: #ef4444;
    color: white;
}

.sin-foto {
    text-align: center;
    background: #f8fafc;
    border: 2px dashed #cbd5e1;
    border-radius: 10px;
    padding: 25px;
    color: #94a3b8;
    font-size: 0.9rem;
}

/* === MODAL FOTO === */
.modal-foto {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0; top: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.92);
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}

.modal-foto.activo { display: flex; }

.modal-foto img {
    max-width: 100%;
    max-height: 100%;
    border-radius: 8px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.8);
}

.modal-cerrar {
    position: absolute;
    top: 20px;
    right: 30px;
    color: white;
    font-size: 40px;
    cursor: pointer;
    line-height: 1;
    background: rgba(0,0,0,0.5);
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.2s;
}

.modal-cerrar:hover { background: #ef4444; }

/* === COMENTARIOS === */
.comentarios-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    border-bottom: 2px solid #f1f5f9;
    padding-bottom: 15px;
}

.comentarios-header h2 {
    font-size: 1.3rem;
    margin: 0;
}

.comentarios-count {
    background: #e0f2fe;
    color: #0369a1;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.comentarios-lista {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 25px;
}

.comentario {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}

.comentario.propio {
    flex-direction: row-reverse;
}

.comentario-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #3b82f6;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1rem;
    flex-shrink: 0;
}

.comentario-avatar.tecnico { background: #10b981; }
.comentario-avatar.usuario { background: #f59e0b; }

.comentario-cuerpo {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    flex: 1;
    max-width: 75%;
    position: relative;
}

.comentario.propio .comentario-cuerpo {
    background: #eff6ff;
    border-color: #bfdbfe;
}

.comentario-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
    font-size: 0.8rem;
    flex-wrap: wrap;
    gap: 8px;
}

.comentario-autor {
    font-weight: 600;
    color: #1e293b;
}

.rol-badge {
    background: #ddd6fe;
    color: #5b21b6;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.7rem;
    margin-left: 6px;
    text-transform: uppercase;
    font-weight: 600;
}

.rol-badge.tecnico { background: #d1fae5; color: #065f46; }
.rol-badge.usuario { background: #fef3c7; color: #92400e; }

.comentario-fecha {
    color: #94a3b8;
    font-size: 0.75rem;
}

.comentario-texto {
    color: #334155;
    font-size: 0.95rem;
    line-height: 1.5;
    white-space: pre-wrap;
    word-wrap: break-word;
}

.btn-borrar-comentario {
    background: none;
    border: none;
    color: #ef4444;
    cursor: pointer;
    font-size: 0.75rem;
    padding: 0;
    margin-top: 4px;
    text-decoration: underline;
}

.btn-borrar-comentario:hover { color: #dc2626; }

.sin-comentarios {
    text-align: center;
    color: #94a3b8;
    padding: 30px;
    font-style: italic;
    background: #f8fafc;
    border-radius: 10px;
    border: 2px dashed #e2e8f0;
}

.nuevo-comentario {
    border-top: 2px solid #f1f5f9;
    padding-top: 20px;
}

.nuevo-comentario textarea {
    min-height: 80px;
    resize: vertical;
    margin-bottom: 12px;
}

.nuevo-comentario button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 10px 24px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    font-size: 0.95rem;
}

.nuevo-comentario button:hover { background: #1d4ed8; }

@media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; }
    .fila-fp { grid-template-columns: 1fr; }
    .card-edit { padding: 20px; }
    .modal-cerrar { top: 10px; right: 10px; width: 40px; height: 40px; font-size: 30px; }
    .comentario-cuerpo { max-width: 100%; }
}

.btn-update {
    width: 100%;
    padding: 15px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}

.back-link {
    display: inline-block;
    margin-top: 20px;
    color: #cbd5e1;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="edit-container">
<div class="card-edit">

<div class="header-edit">
<h1>Editar Incidencia</h1>
<span class="ticket-id">Ticket #<?php echo $inc['ticket']; ?></span>
</div>

<?php if(isset($_GET['msg'])): ?>
<div style="background:#dcfce7; color:#166534; padding:15px; border-radius:8px; margin-bottom:20px;">
✅ <?php echo htmlspecialchars($_GET['msg']); ?>
</div>
<?php endif; ?>

<?php if(isset($_GET['err'])): ?>
<div style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:20px;">
⚠️ <?php echo htmlspecialchars($_GET['err']); ?>
</div>
<?php endif; ?>

<form method="POST">

<div class="form-group">
<label>Título del Problema</label>
<input type="text" name="titulo" value="<?php echo htmlspecialchars($inc['titulo']); ?>" required>
</div>

<div class="form-group">
<label>Descripción</label>
<textarea name="descripcion" rows="4" required><?php echo htmlspecialchars($inc['descripcion']); ?></textarea>
</div>

<div class="form-group">
<label>📷 Foto adjunta</label>

<?php if(!empty($inc['archivo'])): ?>
    <div class="foto-attached">
        <img src="uploads/<?= htmlspecialchars($inc['archivo']) ?>"
             alt="Foto incidencia"
             onclick="abrirModal(this.src)">
        <p class="foto-hint">Pulsa la imagen para verla a tamaño completo</p>
    </div>
<?php else: ?>
    <div class="sin-foto">
        📭 Esta incidencia no tiene foto adjunta
    </div>
<?php endif; ?>
</div>

<div class="form-grid">

<div class="form-group">
<label>Estado</label>
<select name="estado">
<option value="abierta" <?php if($inc['estado']=='abierta') echo 'selected'; ?>>Abierta</option>
<option value="en progreso" <?php if($inc['estado']=='en progreso') echo 'selected'; ?>>En progreso</option>
<?php if($rol !== 'usuario'): ?>
<option value="cerrada" <?php if($inc['estado']=='cerrada') echo 'selected'; ?>>Cerrada</option>
<?php endif; ?>
</select>
</div>

<div class="form-group">
<label>Técnico</label>

<?php if($rol === 'administrador'): ?>
<select name="id_tecnico">
<?php else: ?>
<select name="id_tecnico" disabled>
<?php endif; ?>

<option value="">-- Sin asignar --</option>
<?php foreach($tecnicos as $t): ?>
<option value="<?php echo $t['id']; ?>" <?php if($inc['id_tecnico']==$t['id']) echo 'selected'; ?>>
<?php echo htmlspecialchars($t['nombre']); ?>
</option>
<?php endforeach; ?>

</select>

<?php if($rol !== 'administrador'): ?>
<input type="hidden" name="id_tecnico" value="<?php echo $inc['id_tecnico']; ?>">
<?php endif; ?>

</div>

</div>

<!-- BLOQUE DE PROGRAMACIÓN -->
<div class="bloque-programacion">
<h4>📅 Programación</h4>

<div class="fila-fp">
<div class="form-group" style="margin-bottom:0;">
<label>Fecha programada</label>
<input type="date" name="fecha_programada"
       value="<?= $fp_fecha ?>"
       <?= $rol !== 'administrador' ? 'disabled' : '' ?>>
</div>
<div class="form-group" style="margin-bottom:0;">
<label>Hora</label>
<select name="hora_programada" <?= $rol !== 'administrador' ? 'disabled' : '' ?>>
    <option value="">— Sin hora —</option>
    <?php foreach($horas_dia as $h): ?>
        <option value="<?= $h ?>" <?= $fp_hora === $h ? 'selected' : '' ?>><?= $h ?></option>
    <?php endforeach; ?>
</select>
</div>
</div>

<?php if($rol === 'administrador'): ?>
<div class="bloque-programacion-info">
💡 Deja ambos campos vacíos para quitar la programación. Rellenar fecha y hora la planifica en el cuadrante.
</div>
<?php else: ?>
<div class="bloque-programacion-info">
🔒 Solo el administrador puede modificar la programación.
</div>
<?php endif; ?>
</div>

<button type="submit" name="actualizar" class="btn-update">
Guardar Cambios
</button>

</form>

<?php if($rol === 'administrador' && !empty($inc['archivo'])): ?>
<form method="POST" style="margin-top:15px;" onsubmit="return confirm('¿Seguro que quieres eliminar la foto adjunta? Esta acción no se puede deshacer.');">
    <button type="submit" name="eliminar_foto" class="btn-eliminar-foto">
        🗑 Eliminar foto adjunta
    </button>
</form>
<?php endif; ?>

</div>

<!-- ============== COMENTARIOS ============== -->
<div class="card-edit" id="comentarios">

<div class="comentarios-header">
<h2>💬 Comentarios</h2>
<span class="comentarios-count"><?php echo count($comentarios); ?> comentario<?php echo count($comentarios) === 1 ? '' : 's'; ?></span>
</div>

<div class="comentarios-lista">

<?php if(empty($comentarios)): ?>
<div class="sin-comentarios">
Aún no hay comentarios. ¡Sé la primera en comentar!
</div>
<?php else: ?>

<?php foreach($comentarios as $c):
    $propio = ($c['id_usuario'] == $user_id);
    $inicial = strtoupper(substr($c['autor'] ?? '?', 0, 1));
    $rolAutor = $c['rol_autor'] ?? 'usuario';
    $claseRol = '';
    if($rolAutor === 'tecnico') $claseRol = 'tecnico';
    elseif($rolAutor === 'usuario' || $rolAutor === 'pendiente_tecnico') $claseRol = 'usuario';
?>
<div class="comentario <?= $propio ? 'propio' : '' ?>">
    <div class="comentario-avatar <?= $claseRol ?>"><?= htmlspecialchars($inicial) ?></div>
    <div class="comentario-cuerpo">
        <div class="comentario-meta">
            <div>
                <span class="comentario-autor"><?= htmlspecialchars($c['autor'] ?? 'Usuario eliminado') ?></span>
                <span class="rol-badge <?= $claseRol ?>"><?= htmlspecialchars($rolAutor) ?></span>
            </div>
            <span class="comentario-fecha"><?= date('d/m/Y H:i', strtotime($c['fecha'])) ?></span>
        </div>
        <div class="comentario-texto"><?= htmlspecialchars($c['texto']) ?></div>
        <?php if($rol === 'administrador'): ?>
        <button class="btn-borrar-comentario"
                onclick="if(confirm('¿Eliminar este comentario?')) window.location='?id=<?= $id ?>&borrar_comentario=<?= $c['id'] ?>'">
            🗑 Eliminar
        </button>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

</div>

<!-- NUEVO COMENTARIO -->
<form method="POST" class="nuevo-comentario">
<label style="display:block; font-weight:700; margin-bottom:8px; color:#475569; font-size:0.9rem;">
Añadir comentario
</label>
<textarea name="texto_comentario" placeholder="Escribe aquí tu comentario..." required></textarea>
<button type="submit" name="comentar">Publicar comentario</button>
</form>

</div>

<a href="incidencias.php" class="back-link">
← Volver al listado
</a>

</div>

<!-- Modal foto -->
<div class="modal-foto" id="modalFoto" onclick="cerrarModal()">
    <span class="modal-cerrar">&times;</span>
    <img id="modalImg" src="" alt="Foto ampliada">
</div>

<script>
function abrirModal(src){
    document.getElementById('modalImg').src = src;
    document.getElementById('modalFoto').classList.add('activo');
}

function cerrarModal(){
    document.getElementById('modalFoto').classList.remove('activo');
}

document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') cerrarModal();
});
</script>

</body>
</html>
