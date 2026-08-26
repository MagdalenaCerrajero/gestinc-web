<?php
session_start();
require_once 'config/database.php';

if(isset($_POST['register'])){
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $nombre = trim($_POST['nombre'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');

    $email = strtolower($email);
    $rol = 'usuario';

    // Detectar dominio corporativo
    if(substr($email, -12) === '@gestinc.com'){

        if(empty($nombre) || empty($apellidos)){
            $error = "Para solicitar rol técnico debes completar nombre y apellidos.";
        }

        if($email === 'admin@gestinc.com'){
            $error = "Este administrador ya existe y no puede registrarse manualmente.";
        }

        if(!isset($error)){
            $rol = 'pendiente_tecnico';
        }
    }

    if(!isset($error)){
        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = :email");
        $stmt->execute(['email' => $email]);

        if($stmt->fetch()){
            $error = "El email ya está registrado.";
        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $nombre_completo = !empty($apellidos) ? $nombre . ' ' . $apellidos : $nombre;

            $stmt = $conn->prepare("
                INSERT INTO usuarios (nombre, email, password, rol) 
                VALUES (:nombre, :email, :password, :rol)
            ");

            $result = $stmt->execute([
                'nombre' => $nombre_completo,
                'email' => $email,
                'password' => $hashed_password,
                'rol' => $rol
            ]);

            if($result){
                if($rol === 'pendiente_tecnico'){
                    $success = "Solicitud enviada. Un administrador debe aprobar tu cuenta como técnico.";
                } else {
                    $success = "¡Registro completado! Ahora puedes iniciar sesión.";
                }
            } else {
                $error = "Hubo un error al guardar el usuario.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro GestInc</title>
    <link rel="stylesheet" href="css/assets/style.css?v=<?php echo time(); ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body, html { height: 100vh; width: 100vw; font-family: 'Inter', sans-serif; background-color: #0f172a; display: flex; align-items: center; justify-content: center; overflow: hidden; }

        /* Fondo Animado */
        .fondo-incidencias { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-image: url('img/fondo-login.png'); background-size: cover; background-position: center; z-index: 1; opacity: 0.4; filter: blur(5px); }

        .registro-card { position: relative; z-index: 50; background: #ffffff; width: 420px; padding: 40px 35px; border-radius: 30px; box-shadow: 0 40px 100px rgba(0, 0, 0, 0.4); text-align: center; }

        .logo-text { font-size: 2.2rem; font-weight: 900; color: #2563eb; margin-bottom: 20px; }
        .logo-dot { color: #ef4444; }

        .form-group { text-align: left; margin-bottom: 15px; }
        label { font-size: 0.75rem; font-weight: 800; color: #475569; margin-bottom: 5px; display: block; }
        input { width: 100%; padding: 12px; border: 2px solid #f1f5f9; border-radius: 10px; background: #f8fafc; font-family: inherit; }
        
        .btn-acceder { width: 100%; padding: 14px; background: #2563eb; color: white; border: none; border-radius: 12px; font-weight: 700; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-acceder:hover { background: #1d4ed8; }

        .mensaje { padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 0.85rem; }
        .error { background: #fee2e2; color: #b91c1c; }
        .exito { background: #dcfce7; color: #15803d; }

        .footer-link { margin-top: 20px; font-size: 0.85rem; color: #64748b; }
        .footer-link a { color: #2563eb; text-decoration: none; font-weight: 600; }

        @media (max-width: 768px) {
            .registro-card { width: 90%; padding: 30px 20px; }
        }
    </style>
</head>
<body>

<div class="fondo-incidencias"></div>

<div class="registro-card">
    <div class="logo-text">GestInc<span class="logo-dot">.</span></div>
    
    <?php if(isset($error)): ?>
        <div class="mensaje error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if(isset($success)): ?>
        <div class="mensaje exito"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>NOMBRE</label>
            <input type="text" name="nombre" placeholder="Tu nombre" required>
        </div>

        <div class="form-group">
            <label>APELLIDOS (Solo técnicos)</label>
            <input type="text" name="apellidos" placeholder="Tus apellidos">
        </div>

        <div class="form-group">
            <label>CORREO ELECTRÓNICO</label>
            <input type="email" name="email" placeholder="ejemplo@gestinc.com" required>
        </div>

        <div class="form-group">
            <label>CONTRASEÑA</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>

        <button type="submit" name="register" class="btn-acceder">CREAR CUENTA</button>
    </form>

    <div class="footer-link">
        ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
    </div>
</div>

</body>
</html>