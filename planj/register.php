<?php
session_start();
include 'db.php';

$error = '';
if (isset($_POST['registrar'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $password2 = trim($_POST['password2']);

    if ($password !== $password2) {
        $error = "Las contraseñas no coinciden.";
    } else if (strlen($password) < 4) {
        $error = "La contraseña debe tener al menos 4 caracteres.";
    } else {
        // Verificar que no exista usuario
        $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = "El nombre de usuario ya está en uso.";
        } else {
            $stmt->close();

            // En producción usa password_hash!
            $stmt = $mysqli->prepare("INSERT INTO usuarios (username, password, rol) VALUES (?, ?, 'usuario')");
            $stmt->bind_param("ss", $username, $password);
            $stmt->execute();
            $stmt->close();

            header("Location: login.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Registro</title></head>
<body>
<h2>Registro de nuevo usuario</h2>
<?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>
<form method="POST">
  <label>Usuario:</label><br>
  <input type="text" name="username" required><br>
  <label>Contraseña:</label><br>
  <input type="password" name="password" required><br>
  <label>Confirmar contraseña:</label><br>
  <input type="password" name="password2" required><br><br>
  <button type="submit" name="registrar">Registrar</button>
</form>
<p>¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
</body>
</html>
