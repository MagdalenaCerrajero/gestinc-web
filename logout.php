<?php
session_start();
session_destroy();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cerrando sesión...</title>

<style>

* { margin: 0; padding: 0; box-sizing: border-box; }

body, html {
    height: 100vh;
    width: 100vw;
    font-family: 'Inter', sans-serif;
    background-color: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.fondo-incidencias {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background-image: url('img/fondo-login.png');
    background-size: cover;
    background-position: center;
    z-index: 1;
    opacity: 0;
    animation: 
        aparecer 1.5s ease-in forwards,
        desenfocar 2s ease-in-out forwards 1.5s;
}

.capa-negra {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(15, 23, 42, 0);
    z-index: 2;
    animation: oscurecer 2s ease-in-out forwards 1.5s;
}

.texto-carga {
    position: absolute;
    z-index: 100;
    color: white;
    font-size: 1.2rem;
    letter-spacing: 5px;
    text-transform: uppercase;
    animation: desvanecer 3s ease-in-out forwards;
}

/* RESPONSIVE */

@media (max-width: 768px) {

    .texto-carga {
        font-size: 0.9rem;
        letter-spacing: 2px;
        text-align: center;
        padding: 0 10px;
    }

}

/* ANIMACIONES */

@keyframes desvanecer {
    0% { opacity: 0; }
    20% { opacity: 1; }
    80% { opacity: 1; }
    100% { opacity: 0; visibility: hidden; }
}

@keyframes aparecer { 
    to { opacity: 1; } 
}

@keyframes desenfocar {
    from { filter: blur(0px); transform: scale(1); }
    to { filter: blur(12px); transform: scale(1.05); }
}

@keyframes oscurecer { 
    to { background: rgba(15, 23, 42, 0.75); } 
}

</style>

<script>
setTimeout(function(){
    window.location.href = "login.php";
}, 3000);
</script>

</head>

<body>

<div class="texto-carga">
Saliendo del entorno GestInc...
</div>

<div class="fondo-incidencias"></div>
<div class="capa-negra"></div>

</body>
</html>
