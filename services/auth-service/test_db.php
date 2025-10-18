<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=auth_db', 'root', 'root123');
    echo "Conexión exitosa a la base de datos\n";

    $stmt = $pdo->query("SELECT * FROM usuarios WHERE email = 'admin@pontificia.edu.pe'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "Usuario encontrado:\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Password hash: " . $user['password_hash'] . "\n";

        $password = 'password';
        if (password_verify($password, $user['password_hash'])) {
            echo "Password correcto!\n";
        } else {
            echo "Password incorrecto!\n";
        }
    } else {
        echo "Usuario no encontrado\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
