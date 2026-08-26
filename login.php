<?php
session_start();
require_once 'config/database.php'; 

$error = null;
$mensajeIntro = "Entrando en entorno GestInc...";

if(isset($_GET['logout'])){
    $mensajeIntro = "Saliendo del entorno GestInc...";
}

if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['user_rol'] = $user['rol'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Correo o contraseña incorrectos";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GestInc - Acceso</title>
<link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">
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
        aparecer 1.5s ease-in forwards 2s,
        desenfocar 2s ease-in-out forwards 3.5s;
}

.capa-negra {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(15, 23, 42, 0);
    z-index: 2;
    animation: oscurecer 2s ease-in-out forwards 3.5s;
}

.texto-carga {
    position: absolute;
    z-index: 100;
    color: white;
    font-size: 1.2rem;
    letter-spacing: 5px;
    text-transform: uppercase;
    animation: desvanecer 2s ease-in-out forwards;
}

.login-card {
    position: relative;
    z-index: 50;
    background: #ffffff;
    width: 420px;
    padding: 50px 40px;
    border-radius: 30px;
    box-shadow: 0 40px 100px rgba(0, 0, 0, 0.8);
    text-align: center;
    opacity: 0;
    transform: translateY(30px);
    animation: entrarLogin 1s cubic-bezier(0.22, 1, 0.36, 1) forwards 5s;
}

.logo-text { 
    font-size: 3rem; 
    font-weight: 900; 
    color: #2563eb; 
    margin: 0; 
    letter-spacing: -2px; 
}

.logo-dot { color: #ef4444; }

.form-group { 
    text-align: left; 
    margin-bottom: 22px; 
}

label { 
    display: block; 
    font-size: 0.75rem; 
    font-weight: 800; 
    color: #475569; 
    margin-bottom: 8px; 
    text-transform: uppercase; 
}

input { 
    width: 100%; 
    padding: 14px; 
    border: 2px solid #f1f5f9; 
    border-radius: 12px; 
    background: #f8fafc; 
    font-size: 1rem; 
}

.btn-acceder { 
    width: 100%; 
    padding: 16px; 
    background: #2563eb; 
    color: white; 
    border: none; 
    border-radius: 12px; 
    font-weight: 700; 
    cursor: pointer; 
}

.registro-link {
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid #e2e8f0;
    font-size: 0.9rem;
    color: #64748b;
    text-align: center;
}

.registro-link a {
    color: #2563eb;
    font-weight: 600;
    text-decoration: none;
}

.registro-link a:hover {
    text-decoration: underline;
}

/* ================= RESPONSIVE SOLO MOVIL ================= */

@media (max-width: 768px) {

    .login-card {
        width: 90%;
        padding: 30px 20px;
    }

    .texto-carga {
        font-size: 0.9rem;
        letter-spacing: 2px;
        text-align: center;
        padding: 0 10px;
    }

}

/* ANIMACIONES (NO TOCADAS) */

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

@keyframes entrarLogin { 
    to { opacity: 1; transform: translateY(0); } 
}

</style>
</head>

<body>

<div class="texto-carga"><?php echo $mensajeIntro; ?></div>
<div class="fondo-incidencias"></div>
<div class="capa-negra"></div>

<div class="login-card">
    <p class="logo-text">GestInc<span class="logo-dot">.</span></p>
    <p style="color:#64748b; margin-bottom:30px;">Identificación de Usuario</p>

    <?php if($error): ?>
        <div style="background:#fff1f2;color:#9f1239;padding:10px;border-radius:8px;margin-bottom:15px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>Correo Electrónico</label>
            <input type="email" name="email" placeholder="usuario@gestinc.com" required autofocus>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>

        <button type="submit" name="login" class="btn-acceder">Entrar al Panel</button>
		<p style="margin-top:15px; text-align:center;">
    <a href="recuperar_password.php" style="color:#3b82f6;">
        ¿Olvidaste tu contraseña?
    </a>
</p>
        <p class="registro-link">
            ¿No tienes cuenta?
            <a href="registro.php">Regístrate</a>
        </p>
    </form>
</div>

</body>
</html>
