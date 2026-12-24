<?php
// registro.php · Registro de estudiantes
require 'includes/funciones.php';
if (rol()) {
    ir('catalogo.php');
}

$cursos  = cursos($pdo);
$errores = [];
$nombre = $correo = '';
$curso  = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $nombre    = trim($_POST['nombre'] ?? '');
    $correo    = strtolower(trim($_POST['correo'] ?? ''));
    $curso     = (int)($_POST['curso'] ?? 0);
    $clave     = $_POST['clave'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
        $errores[] = 'Escribe tus nombres y apellidos (de 3 a 100 caracteres).';
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no es válido.';
    }
    if (!in_array($curso, array_map('intval', array_column($cursos, 'id')), true)) {
        $errores[] = 'Elige tu curso.';
    }
    if (strlen($clave) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }
    if (!$errores) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = ?');
        $stmt->execute([$correo]);
        if ($stmt->fetchColumn() > 0) {
            $errores[] = 'Ese correo ya está registrado.';
        }
    }
    if (!$errores) {
        $pdo->prepare("INSERT INTO usuarios (nombre, correo, clave, rol, curso_id)
                       VALUES (?, ?, ?, 'estudiante', ?)")
            ->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT), $curso]);
        avisar('exito', 'Tu cuenta fue creada. Ya puedes ingresar con tu correo y tu contraseña.');
        ir('login.php');
    }
}

$titulo = 'Crear cuenta';
$activo = 'registro.php';
require 'includes/cabecera.php';
?>
<section class="tarjeta-form">
  <h1>Crear cuenta de estudiante</h1>
  <p class="nota">Los docentes reciben su cuenta del administrador.</p>
  <?= errores($errores) ?>
  <form method="post" action="registro.php" class="formulario">
    <?= campo_token() ?>
    <label>Nombres y apellidos
      <input type="text" name="nombre" value="<?= e($nombre) ?>" required maxlength="100">
    </label>
    <label>Correo electrónico
      <input type="email" name="correo" value="<?= e($correo) ?>" required maxlength="120">
    </label>
    <label>Curso
      <select name="curso" required>
        <option value="">Elige tu curso</option>
        <?= opciones($cursos, $curso) ?>
      </select>
    </label>
    <label>Contraseña (mínimo 8 caracteres)
      <input type="password" name="clave" required minlength="8">
    </label>
    <label>Confirmar contraseña
      <input type="password" name="confirmar" required minlength="8">
    </label>
    <button type="submit" class="boton">Crear cuenta</button>
  </form>
  <p class="nota">¿Ya tienes cuenta? <a href="login.php">Ingresa aquí</a>.</p>
</section>
<?php require 'includes/pie.php'; ?>
