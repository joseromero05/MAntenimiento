<?php
session_start();
include 'db.php';

if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    $stmt = $mysqli->prepare("SELECT id, password, rol, tecnico_id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $hashed_pass, $rol, $tecnico_id);
        $stmt->fetch();

        // Si usas password plano (solo para pruebas, usa password_hash en producción)
        if ($pass === $hashed_pass) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $user;
            $_SESSION['rol'] = $rol;
            $_SESSION['tecnico_id'] = $tecnico_id;
            header("Location: index.php");
            exit;
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Login</title>
<style>
  /* Reset y base */
  * {
    box-sizing: border-box;
  }
  body {
    background-image: url(img/kackar-mountains-9655200_1280.webp);
    background-size: cover;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    height: 100vh;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #ffffffff;
  }
  form {
    backdrop-filter: blur(2px);
    background-color: transparent;
    padding: 40px 50px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    max-width: 420px;
    width: 100%;
    animation: fadeInScale 0.8s ease forwards;
  }
  h2 {
    text-align: center;
    margin-bottom: 30px;
    font-weight: 700;
    color: #4b3ca7;
    letter-spacing: 1.2px;
  }
  label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    user-select: none;
    letter-spacing: 0.3px;
  }
  input[type="text"],
  input[type="password"] {
    width: 100%;
    padding: 14px 18px;
    margin-bottom: 25px;
    border: 2px solid #d7d7e3;
    border-radius: 10px;
    font-size: 16px;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
  }
  input[type="text"]:focus,
  input[type="password"]:focus {
    border-color: #667eea;
    box-shadow: 0 0 8px rgba(102, 126, 234, 0.5);
    outline: none;
  }
  button {
    width: 100%;
    padding: 16px 0;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: none;
    border-radius: 12px;
    color: #fff;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 15px rgba(102,126,234,0.4);
    transition: background 0.4s ease, box-shadow 0.4s ease;
    user-select: none;
  }
  button:hover {
    background: linear-gradient(135deg, #764ba2, #667eea);
    box-shadow: 0 12px 25px rgba(118, 75, 162, 0.7);
  }
  p.error {
    background-color: #ff6b6b;
    color: white;
    padding: 12px 15px;
    border-radius: 10px;
    font-weight: 600;
    text-align: center;
    margin-bottom: 25px;
    box-shadow: 0 6px 12px rgba(255, 107, 107, 0.5);
    animation: fadeIn 0.6s ease forwards;
    user-select: none;
  }

  @keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
  }
  @keyframes fadeInScale {
    from {
      opacity: 0;
      transform: scale(0.85);
    }
    to {
      opacity: 1;
      transform: scale(1);
    }
  }
</style>
</head>
<body>

<form method="POST" action="">
  <h2>Iniciar Sesión</h2>

  <?php if(isset($error)) : ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <label for="username">Usuario:</label>
  <input type="text" name="username" id="username" required autofocus>

  <label for="password">Contraseña:</label>
  <input type="password" name="password" id="password" required>

  <button type="submit" name="login">Entrar</button>
</form>

</body>
</html>
