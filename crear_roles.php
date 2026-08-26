<?php
require_once 'config/database.php';

// Usuarios a crear
$usuarios = [
    [
        'nombre' => 'Técnico Prueba',
        'email' => 'tecnico@gestinc.com',
        'password' => '1234',
        'rol' => 'tecnico'
    ],
    [
        'nombre' => 'Admin Prueba',
        'email' => 'admin2@gestinc.com',
        'password' => '1234',
        'rol' => 'administrador'
    ]
];

foreach($usuarios as $u){
    // Verificar si el email ya existe
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = :email");
    $stmt->execute(['email' => $u['email']]);
    if($stmt->fetch(PDO::FETCH_ASSOC)){
        echo "El usuario {$u['email']} ya existe.<br>";
        continue;
    }

    // Hashear la contraseña
    $hashed_password = password_hash($u['password'], PASSWORD_DEFAULT);

    // Insertar usuario
    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (:nombre, :email, :password, :rol)");
    $stmt->execute([
        'nombre' => $u['nombre'],
        'email' => $u['email'],
        'password' => $hashed_password,
        'rol' => $u['rol']
    ]);

    echo "Usuario {$u['email']} creado correctamente.<br>";
}

echo "<br>¡Listo! Ahora puedes iniciar sesión con estos usuarios.";
?>
