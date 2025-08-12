<?php
session_start();
include 'db.php';

// Verificar login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$rol = $_SESSION['rol'];
$usuario_tecnico_id = $_SESSION['tecnico_id'] ?? null;

// --- GESTIÓN DE USUARIOS (solo admin) ---
if ($rol === 'admin') {
    if (isset($_POST['guardar_usuario'])) {
        $user_id = intval($_POST['user_id'] ?? 0);
        $username_u = trim($_POST['username_u']);
        $password_u = trim($_POST['password_u']);
        $rol_usuario = $_POST['rol_usuario'];
        $tecnico_id_asignado = $_POST['tecnico_id_asignado'] ?: null;

        if ($user_id === 0) {
            if ($password_u === '') {
                die("Debe ingresar contraseña para nuevo usuario.");
            }
            $stmt = $mysqli->prepare("INSERT INTO usuarios (username, password, rol, tecnico_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $username_u, $password_u, $rol_usuario, $tecnico_id_asignado);
            $stmt->execute();
            $stmt->close();
        } else {
            if ($password_u === '') {
                $stmt = $mysqli->prepare("UPDATE usuarios SET username=?, rol=?, tecnico_id=? WHERE id=?");
                $stmt->bind_param("ssii", $username_u, $rol_usuario, $tecnico_id_asignado, $user_id);
            } else {
                $stmt = $mysqli->prepare("UPDATE usuarios SET username=?, password=?, rol=?, tecnico_id=? WHERE id=?");
                $stmt->bind_param("sssii", $username_u, $password_u, $rol_usuario, $tecnico_id_asignado, $user_id);
            }
            $stmt->execute();
            $stmt->close();
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    $result_usuarios = $mysqli->query("SELECT u.*, t.nombre AS tecnico_nombre FROM usuarios u LEFT JOIN tecnicos t ON u.tecnico_id = t.id ORDER BY u.id");
}

// Función para asignar técnico automático
function asignarTecnicoAutomatico($mysqli) {
    $result = $mysqli->query("SELECT id FROM tecnicos WHERE disponible = 1 LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        return $row['id'];
    }
    return null;
}

// Crear nuevo técnico (solo admin)
if (isset($_POST['crear_tecnico']) && $rol === 'admin') {
    $nombre_tecnico = trim($_POST['nombre_tecnico']);
    if ($nombre_tecnico !== '') {
        $stmt = $mysqli->prepare("INSERT INTO tecnicos (nombre, disponible) VALUES (?, 1)");
        $stmt->bind_param("s", $nombre_tecnico);
        $stmt->execute();
        $stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Crear solicitud (todos pueden)
if (isset($_POST['crear_solicitud'])) {
    $tipo = $_POST['tipo_mantenimiento'];
    $descripcion = $_POST['descripcion'];
    $tecnico_manual = $_POST['tecnico_manual'] ?? null;

    if ($rol === 'admin' && $tecnico_manual && $tecnico_manual != 'automatico') {
        $tecnico_id = intval($tecnico_manual);
    } else {
        $tecnico_id = asignarTecnicoAutomatico($mysqli);
    }

    $stmt = $mysqli->prepare("INSERT INTO solicitudes (tipo_mantenimiento, descripcion, tecnico_id, estado, fecha_solicitud) VALUES (?, ?, ?, 'pendiente', NOW())");
    $stmt->bind_param("ssi", $tipo, $descripcion, $tecnico_id);
    $stmt->execute();
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Actualizar solicitud con control de permisos
if (isset($_POST['actualizar_solicitud'])) {
    $id = intval($_POST['id']);
    $estado = $_POST['estado'];
    $obs_tecnico = $_POST['observacion_tecnico'] ?? '';
    $obs_usuario = $_POST['observacion_usuario'] ?? '';

    if ($rol === 'admin') {
        if ($estado === 'resuelto') {
            $fecha_cierre = date('Y-m-d H:i:s');
            $stmt = $mysqli->prepare("UPDATE solicitudes SET estado=?, observacion_tecnico=?, observacion_usuario=?, fecha_cierre=? WHERE id=?");
            $stmt->bind_param("ssssi", $estado, $obs_tecnico, $obs_usuario, $fecha_cierre, $id);
        } else {
            $stmt = $mysqli->prepare("UPDATE solicitudes SET estado=?, observacion_tecnico=?, observacion_usuario=? WHERE id=?");
            $stmt->bind_param("sssi", $estado, $obs_tecnico, $obs_usuario, $id);
        }
    } elseif ($rol === 'tecnico') {
        $stmt_val = $mysqli->prepare("SELECT tecnico_id FROM solicitudes WHERE id=?");
        $stmt_val->bind_param("i", $id);
        $stmt_val->execute();
        $stmt_val->bind_result($tecnico_solicitud);
        $stmt_val->fetch();
        $stmt_val->close();

        if ($tecnico_solicitud == $usuario_tecnico_id) {
            if ($estado === 'resuelto') {
                $fecha_cierre = date('Y-m-d H:i:s');
                $stmt = $mysqli->prepare("UPDATE solicitudes SET estado=?, fecha_cierre=? WHERE id=?");
                $stmt->bind_param("ssi", $estado, $fecha_cierre, $id);
            } else {
                $stmt = $mysqli->prepare("UPDATE solicitudes SET estado=? WHERE id=?");
                $stmt->bind_param("si", $estado, $id);
            }
        } else {
            die("No tienes permiso para actualizar esta solicitud.");
        }
    } else {
        die("No tienes permiso para actualizar solicitudes.");
    }

    $stmt->execute();
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Consultas para mostrar datos
$result_solicitudes = $mysqli->query("SELECT s.*, t.nombre AS tecnico_nombre FROM solicitudes s LEFT JOIN tecnicos t ON s.tecnico_id = t.id ORDER BY s.fecha_solicitud DESC");
$result_tecnicos = $mysqli->query("SELECT * FROM tecnicos");

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mantenimiento Computadores - Colegio</title>
<style>
  /* Reset y base */
  * {
    box-sizing: border-box;
  }
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #eef2f7;
    margin: 20px;
    color: #2c3e50;
  }
  h1, h2, h3 {
    color: #34495e;
    font-weight: 700;
    letter-spacing: 0.5px;
  }
  a {
    color: #2980b9;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
  }
  a:hover {
    text-decoration: underline;
    color: #3498db;
  }
  p {
    margin-bottom: 15px;
  }
  form {
    background: white;
    padding: 25px 30px;
    margin-bottom: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    max-width: 700px;
    animation: fadeInScale 0.6s ease forwards;
  }
  label {
    font-weight: 600;
    display: block;
    margin-top: 15px;
    margin-bottom: 8px;
    color: #34495e;
    user-select: none;
    letter-spacing: 0.2px;
  }
  input[type="text"],
  input[type="password"],
  select,
  textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #d7d7e3;
    border-radius: 10px;
    font-size: 16px;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
    resize: vertical;
    min-height: 40px;
  }
  textarea {
    min-height: 100px;
  }
  input[type="text"]:focus,
  input[type="password"]:focus,
  select:focus,
  textarea:focus {
    border-color: #667eea;
    box-shadow: 0 0 10px rgba(102, 126, 234, 0.5);
    outline: none;
  }
  button {
    margin-top: 25px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: none;
    border-radius: 12px;
    color: white;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    padding: 14px 0;
    width: 100%;
    user-select: none;
    transition: background 0.4s ease, box-shadow 0.4s ease;
  }
  button:hover {
    background: linear-gradient(135deg, #764ba2, #667eea);
    box-shadow: 0 12px 28px rgba(118, 75, 162, 0.7);
  }
  table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 12px 25px rgba(0,0,0,0.07);
    margin-bottom: 60px;
  }
  th, td {
    padding: 15px 20px;
    border-bottom: 1px solid #ddd;
    text-align: left;
    vertical-align: middle;
    font-size: 15px;
  }
  th {
    background-color: #667eea;
    color: white;
    font-weight: 700;
    letter-spacing: 0.5px;
  }
  tr:hover {
    background-color: #f4f8ff;
    transition: background-color 0.3s ease;
  }
  .accion-form {
    max-width: 380px;
  }
  hr {
    border: none;
    border-top: 1px solid #ddd;
    margin: 40px 0;
  }
  small {
    color: #666;
    font-style: italic;
  }
  @keyframes fadeInScale {
    from {
      opacity: 0;
      transform: scale(0.95);
    }
    to {
      opacity: 1;
      transform: scale(1);
    }
  }
  @media (max-width: 750px) {
    form, table {
      width: 100%;
      overflow-x: auto;
    }
    button {
      font-size: 16px;
      padding: 12px 0;
    }
  }
</style>
</head>
<body>

<p>Bienvenido, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= $rol ?>) - <a href="logout.php">Cerrar sesión</a></p>

<?php if($rol === 'admin'): ?>
<h2>Agregar Nuevo Técnico</h2>
<form method="POST" style="max-width: 400px;">
  <label>Nombre del técnico:</label>
  <input type="text" name="nombre_tecnico" required placeholder="Nombre completo">
  <button type="submit" name="crear_tecnico">Agregar Técnico</button>
</form>

<hr>

<h2>Gestión de Usuarios</h2>
<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>Usuario</th>
      <th>Rol</th>
      <th>Técnico Asociado</th>
      <th>Editar</th>
    </tr>
  </thead>
  <tbody>
    <?php while ($user = $result_usuarios->fetch_assoc()): ?>
    <tr>
      <td><?= $user['id'] ?></td>
      <td><?= htmlspecialchars($user['username']) ?></td>
      <td><?= $user['rol'] ?></td>
      <td><?= htmlspecialchars($user['tecnico_nombre'] ?? '') ?></td>
      <td>
        <button style="padding:6px 14px; font-size:14px; border-radius:8px; background:#764ba2; color:#fff; border:none; cursor:pointer; transition: background 0.3s;"
                onmouseover="this.style.background='#667eea'"
                onmouseout="this.style.background='#764ba2'"
                onclick="editarUsuario(<?= $user['id'] ?>,'<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>','<?= $user['rol'] ?>','<?= $user['tecnico_id'] ?? '' ?>')">
          Editar
        </button>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<h3 id="form-usuario-titulo">Crear Nuevo Usuario</h3>
<form method="POST" id="form-usuario" style="max-width: 400px;">
  <input type="hidden" name="user_id" id="user_id" value="0">

  <label>Usuario:</label>
  <input type="text" name="username_u" id="username_u" required>

  <label>Contraseña:</label>
  <input type="password" name="password_u" id="password_u" placeholder="Dejar vacío para no cambiar">

  <label>Rol:</label>
  <select name="rol_usuario" id="rol_usuario" required onchange="mostrarSelectTecnico()">
    <option value="usuario">Usuario</option>
    <option value="tecnico">Técnico</option>
    <option value="admin">Admin</option>
  </select>

  <div id="div-tecnico" style="display:none; margin-top: 10px;">
    <label>Técnico asociado:</label>
    <select name="tecnico_id_asignado" id="tecnico_id_asignado">
      <option value="">-- Ninguno --</option>
      <?php
        $result_tecnicos2 = $mysqli->query("SELECT * FROM tecnicos");
        while ($tec = $result_tecnicos2->fetch_assoc()) {
          echo "<option value='{$tec['id']}'>".htmlspecialchars($tec['nombre'])."</option>";
        }
      ?>
    </select>
  </div>

  <button type="submit" name="guardar_usuario">Guardar Usuario</button>
</form>

<hr>
<?php endif; ?>

<h1>Radicar Solicitud de Mantenimiento</h1>
<form method="POST" style="max-width: 600px;">
  <label>Tipo de mantenimiento:</label>
  <select name="tipo_mantenimiento" required>
    <option value="preventivo">Preventivo</option>
    <option value="correctivo">Correctivo</option>
  </select>

  <label>Descripción del problema:</label>
  <textarea name="descripcion" required></textarea>

  <label>Asignar técnico:</label>
  <select name="tecnico_manual" <?= $rol !== 'admin' ? 'disabled' : '' ?>>
    <option value="automatico">Asignar automáticamente</option>
    <?php
    $result_tecnicos->data_seek(0);
    while($t = $result_tecnicos->fetch_assoc()): ?>
      <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nombre']) ?></option>
    <?php endwhile; ?>
  </select>
  <?php if($rol !== 'admin'): ?>
    <small>Solo admins pueden asignar técnicos manualmente</small>
  <?php endif; ?>

  <button type="submit" name="crear_solicitud">Radicar Solicitud</button>
</form>

<hr>

<h2>Listado de Solicitudes</h2>
<table>
<thead>
<tr>
  <th>ID</th>
  <th>Tipo</th>
  <th>Descripción</th>
  <th>Técnico</th>
  <th>Estado</th>
  <th>Fecha Solicitud</th>
  <th>Observaciones Técnico</th>
  <th>Observaciones Usuario</th>
  <th>Acciones</th>
</tr>
</thead>
<tbody>
<?php while ($sol = $result_solicitudes->fetch_assoc()) : ?>
<tr>
  <td><?= $sol['id'] ?></td>
  <td><?= $sol['tipo_mantenimiento'] ?></td>
  <td><?= htmlspecialchars($sol['descripcion']) ?></td>
  <td><?= htmlspecialchars($sol['tecnico_nombre'] ?? 'No asignado') ?></td>
  <td><?= $sol['estado'] ?></td>
  <td><?= $sol['fecha_solicitud'] ?></td>
  <td><?= htmlspecialchars($sol['observacion_tecnico']) ?></td>
  <td><?= htmlspecialchars($sol['observacion_usuario']) ?></td>
  <td>
    <?php
    $puede_editar = false;
    if ($rol === 'admin') {
        $puede_editar = true;
    } elseif ($rol === 'tecnico' && $sol['tecnico_id'] == $usuario_tecnico_id) {
        $puede_editar = true;
    }
    ?>

    <?php if ($puede_editar): ?>
    <form method="POST" style="max-width:350px;">
      <input type="hidden" name="id" value="<?= $sol['id'] ?>">
      <label>Estado:</label>
      <select name="estado">
        <option value="pendiente" <?= $sol['estado']=='pendiente'?'selected':'' ?>>Pendiente</option>
        <option value="en proceso" <?= $sol['estado']=='en proceso'?'selected':'' ?>>En proceso</option>
        <option value="resuelto" <?= $sol['estado']=='resuelto'?'selected':'' ?>>Resuelto</option>
      </select>

      <?php if($rol === 'admin'): ?>
      <label>Obs Técnico:</label>
      <textarea name="observacion_tecnico"><?= htmlspecialchars($sol['observacion_tecnico']) ?></textarea>

      <label>Obs Usuario:</label>
      <textarea name="observacion_usuario"><?= htmlspecialchars($sol['observacion_usuario']) ?></textarea>
      <?php endif; ?>

      <button type="submit" name="actualizar_solicitud">Actualizar</button>
    </form>
    <?php else: ?>
      Estado: <?= $sol['estado'] ?><br>
      Obs Técnico: <?= htmlspecialchars($sol['observacion_tecnico']) ?><br>
      Obs Usuario: <?= htmlspecialchars($sol['observacion_usuario']) ?>
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<script>
function editarUsuario(id, username, rol, tecnico_id) {
  document.getElementById('form-usuario-titulo').innerText = 'Editar Usuario ID ' + id;
  document.getElementById('user_id').value = id;
  document.getElementById('username_u').value = username;
  document.getElementById('password_u').value = '';
  document.getElementById('rol_usuario').value = rol;
  mostrarSelectTecnico();
  if (rol === 'tecnico') {
    document.getElementById('tecnico_id_asignado').value = tecnico_id || '';
  } else {
    document.getElementById('tecnico_id_asignado').value = '';
  }
}

function mostrarSelectTecnico() {
  const rol = document.getElementById('rol_usuario').value;
  const divTec = document.getElementById('div-tecnico');
  if (rol === 'tecnico') {
    divTec.style.display = 'block';
  } else {
    divTec.style.display = 'none';
    document.getElementById('tecnico_id_asignado').value = '';
  }
}
</script>

</body>
</html>
