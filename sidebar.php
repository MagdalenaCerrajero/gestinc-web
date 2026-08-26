<?php
/*
 * sidebar.php — Menú lateral compartido por todas las páginas.
 *
 * Uso: <?php include 'sidebar.php'; ?>
 *
 * Requiere que la página que lo incluye tenga:
 *   - Sesión iniciada (auth.php / session_start)
 *   - $conn (conexión PDO) disponible para calcular notificaciones admin
 */

$rol = $_SESSION['user_rol'] ?? 'usuario';
$pagina = basename($_SERVER['PHP_SELF']);

$_sidebar_pendientes = 0;
if($rol === 'administrador' && isset($conn)){
    try {
        $stmt_pend = $conn->query("SELECT COUNT(*) FROM usuarios WHERE rol='pendiente_tecnico'");
        if($stmt_pend) $_sidebar_pendientes = (int) $stmt_pend->fetchColumn();
    } catch (Throwable $e) {
        $_sidebar_pendientes = 0;
    }
}

function _sidebarActivo($paginaActual, $archivos) {
    if(!is_array($archivos)) $archivos = [$archivos];
    return in_array($paginaActual, $archivos) ? 'class="activo"' : '';
}
?>
<aside class="sidebar">
    <h2>GestInc</h2>

    <a href="dashboard.php" <?= _sidebarActivo($pagina, 'dashboard.php') ?>>🏠 Dashboard</a>

    <a href="incidencias.php" <?= _sidebarActivo($pagina, ['incidencias.php','editar_incidencia.php']) ?>>📋 Incidencias</a>

    <a href="nueva_incidencia.php" <?= _sidebarActivo($pagina, 'nueva_incidencia.php') ?>>➕ Nueva</a>

    <?php if($rol === 'administrador'): ?>
        <a href="gestionar_usuarios.php" <?= _sidebarActivo($pagina, 'gestionar_usuarios.php') ?> style="position:relative;">
            🔔 Solicitudes
            <?php if($_sidebar_pendientes > 0): ?>
                <span class="notif-badge"><?= $_sidebar_pendientes ?></span>
            <?php endif; ?>
        </a>
        <a href="disponibilidad.php" <?= _sidebarActivo($pagina, 'disponibilidad.php') ?>>📊 Disponibilidad</a>
    <?php endif; ?>

    <?php if($rol === 'administrador' || $rol === 'tecnico'): ?>
        <a href="cuadrante_tecnicos.php" <?= _sidebarActivo($pagina, 'cuadrante_tecnicos.php') ?>>📅 Cuadrante</a>
    <?php endif; ?>

    <?php if($rol === 'administrador'): ?>
        <a href="reiniciar_ticket.php" <?= _sidebarActivo($pagina, 'reiniciar_ticket.php') ?>>🔄 Reiniciar Tickets</a>
    <?php endif; ?>

    <a href="esquema.php" <?= _sidebarActivo($pagina, 'esquema.php') ?>>🗂 Esquema BD</a>

    <a href="logout.php" class="logout">🚪 Cerrar sesión</a>
</aside>
