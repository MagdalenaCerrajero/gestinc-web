<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'administrador'){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['confirmar']) || $_GET['confirmar'] !== 'si'){
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Generar demo</title>";
    echo "<style>body{font-family:sans-serif;background:#0f172a;color:#e2e8f0;padding:40px;text-align:center}";
    echo "a{display:inline-block;padding:14px 24px;border-radius:8px;text-decoration:none;margin:8px;font-weight:600}";
    echo ".ok{background:#dc2626;color:white}.cancel{background:#334155;color:white}</style></head><body>";
    echo "<h1>⚠ Generar datos demo</h1>";
    echo "<p>Esto <strong>BORRARÁ TODAS las incidencias</strong> y creará 60 demo.</p>";
    echo "<p>¿Estás segura?</p>";
    echo "<a href='generar_demo.php?confirmar=si' class='ok'>Sí, borrar y regenerar</a>";
    echo "<a href='dashboard.php' class='cancel'>Cancelar</a>";
    echo "</body></html>";
    exit();
}

date_default_timezone_set('Europe/Madrid');

$conn->exec("DELETE FROM incidencias");

$titulos = [
    "Pantalla azul en equipo oficina 3",
    "Fallo de red en planta 2",
    "Servidor principal lento",
    "Impresora no imprime en recepción",
    "Error de credenciales en PC administración",
    "Correo corporativo no sincroniza",
    "Equipo no arranca tras actualización",
    "Aplicación interna se cierra inesperadamente",
    "VPN no conecta desde remoto",
    "Problema con acceso a carpeta compartida"
];

$usuarios = $conn->query("SELECT id FROM usuarios WHERE rol = 'usuario'")->fetchAll(PDO::FETCH_COLUMN);
$tecnicos = $conn->query("SELECT id FROM usuarios WHERE rol = 'tecnico'")->fetchAll(PDO::FETCH_COLUMN);

if(empty($usuarios) || empty($tecnicos)){
    die("Faltan usuarios o técnicos en la base de datos.");
}

for($i = 0; $i < 60; $i++){

    $titulo = $titulos[array_rand($titulos)];
    $tituloLower = strtolower($titulo);

    if(strpos($tituloLower, "servidor") !== false || strpos($tituloLower, "vpn") !== false){
        $prioridad = "alta";
    } elseif(strpos($tituloLower, "red") !== false || strpos($tituloLower, "pantalla") !== false){
        $prioridad = "media";
    } else {
        $prioridad = "baja";
    }

    $random = rand(1,100);

    if($random <= 70){
        $estado = "cerrada";
    } elseif($random <= 90){
        $estado = "en progreso";
    } else {
        $estado = "abierta";
    }

    if($estado === "abierta"){
        $diasAtras = rand(0, 3);
    } elseif($estado === "en progreso"){
        $diasAtras = rand(1, 7);
    } else {
        $diasAtras = rand(5, 30);
    }
    $hora = rand(8, 18);
    $minuto = rand(0, 59);
    $fecha_creacion = date(
        'Y-m-d H:i:s',
        strtotime("-$diasAtras days") + ($hora * 3600) + ($minuto * 60)
    );

    if(strpos($tituloLower, "pantalla") !== false){
        $descripcion = "El equipo muestra pantalla azul tras actualización reciente.";
    } elseif(strpos($tituloLower, "red") !== false){
        $descripcion = "Equipos sin conectividad. Se revisa infraestructura de red.";
    } elseif(strpos($tituloLower, "servidor") !== false){
        $descripcion = "Servidor con lentitud en carga de servicios internos.";
    } elseif(strpos($tituloLower, "impresora") !== false){
        $descripcion = "Impresora no procesa trabajos correctamente.";
    } elseif(strpos($tituloLower, "credenciales") !== false){
        $descripcion = "Sistema no valida credenciales del usuario.";
    } elseif(strpos($tituloLower, "correo") !== false){
        $descripcion = "Correo corporativo no sincroniza correctamente.";
    } elseif(strpos($tituloLower, "vpn") !== false){
        $descripcion = "VPN no establece conexión desde remoto.";
    } else {
        $descripcion = "Incidencia técnica reportada por el usuario.";
    }

    $fecha_cierre = null;

    if($estado === "cerrada"){
        if($prioridad === "alta"){
            $horas = rand(1,6);
        } elseif($prioridad === "media"){
            $horas = rand(6,24);
        } else {
            $horas = rand(24,72);
        }
        $fecha_cierre = date('Y-m-d H:i:s', strtotime($fecha_creacion . " +$horas hours"));
        $descripcion .= "\n\nSolución aplicada: Servicio reiniciado y funcionamiento verificado correctamente.";
    }

    $id_usuario = $usuarios[array_rand($usuarios)];
    $id_tecnico = $tecnicos[array_rand($tecnicos)];

    $ticket = strtoupper(substr(md5(uniqid()),0,6));

    $stmt = $conn->prepare("
        INSERT INTO incidencias
        (titulo, descripcion, fecha_creacion, estado, id_usuario, id_tecnico, archivo, ticket, fecha_cierre, prioridad)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $titulo,
        $descripcion,
        $fecha_creacion,
        $estado,
        $id_usuario,
        $id_tecnico,
        null,
        $ticket,
        $fecha_cierre,
        $prioridad
    ]);
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Demo generada</title>";
echo "<style>body{font-family:sans-serif;background:#0f172a;color:#e2e8f0;padding:40px;text-align:center}";
echo "a{display:inline-block;padding:14px 24px;border-radius:8px;background:#2563eb;color:white;text-decoration:none;margin-top:20px;font-weight:600}</style></head><body>";
echo "<h1>✅ 60 incidencias demo generadas</h1>";
echo "<a href='dashboard.php'>Volver al dashboard</a>";
echo "</body></html>";
