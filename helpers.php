<?php
/**
 * Comprueba si un técnico ya tiene otra avería que se solapa con la franja
 * indicada. Cada avería ocupa 2 horas (igual que se muestra en el cuadrante).
 *
 * @param PDO    $conn             Conexión a la base de datos.
 * @param mixed  $id_tecnico       ID del técnico al que se quiere asignar.
 * @param string $fecha_programada Fecha y hora de inicio (formato 'Y-m-d H:i:s').
 * @param int    $excluir_id       ID de incidencia a ignorar (la que se está editando).
 *
 * @return array|false  La incidencia en conflicto (id, titulo, fecha_programada)
 *                       o false si el técnico está libre en esa franja.
 */
function tecnico_ocupado(PDO $conn, $id_tecnico, $fecha_programada, $excluir_id = 0){

    // Sin técnico o sin fecha no puede haber solapamiento.
    if(empty($id_tecnico) || empty($fecha_programada)){
        return false;
    }

    $sql = "SELECT id, titulo, fecha_programada
            FROM incidencias
            WHERE id_tecnico = :tec
              AND fecha_programada IS NOT NULL
              AND estado <> 'cerrada'
              AND id <> :excluir
              AND fecha_programada < DATE_ADD(:inicio1, INTERVAL 2 HOUR)
              AND DATE_ADD(fecha_programada, INTERVAL 2 HOUR) > :inicio2
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'tec'     => $id_tecnico,
        'excluir' => (int) $excluir_id,
        'inicio1' => $fecha_programada,
        'inicio2' => $fecha_programada
    ]);

    $conflicto = $stmt->fetch(PDO::FETCH_ASSOC);
    return $conflicto ?: false;
}
