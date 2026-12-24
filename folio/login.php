<?php
// login.php · Inicio de sesión
require 'includes/funciones.php';
$denegado = ($_GET['acceso'] ?? '') === 'denegado';
if (rol() && !$denegado) {
    ir(rol() === 'admin' ? 'admin/panel.php' : 'catalogo.php');
}

$error  = '';
$correo = '';
if ($denegado) {
    $error = 'Esa página no está disponible para tu cuenta. Ingresa con un usuario que tenga permiso.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $clave  = $_POST['clave'] ?? '';

    $stmt = $pdo->prepare('SELECT id, nombre, clave, rol, activo, curso_id
                           FROM usuarios WHERE correo = ?');
    $stmt->execute([$correo]);
    $u = $stmt->fetch();
    if ($u && $u['activo'] && password_verify($clave, $u['clave'])) {
        session_regenerate_id(true);          // evita el robo de la sesión
        $_SESSION['id']       = (int)$u['id'];
        $_SESSION['nombre']   = $u['nombre'];
        $_SESSION['rol']      = $u['rol'];
        $_SESSION['curso_id'] = $u['curso_id'] ? (int)$u['curso_id'] : null;
        header('Location: ' . match ($u['rol']) {
            'admin'   => 'admin/panel.php',
            'docente' => 'docente/mis_recursos.php',
            default   => 'catalogo.php',
        });
        exit;
    }
    $error = $u && !$u['activo']
        ? 'Tu cuenta está desactivada. Comunícate con el administrador.'
        : 'Correo o contraseña incorrectos.';
}

$titulo = 'Ingresar';
$activo = 'login.php';
require 'includes/cabecera.php';
?>
<section class="tarjeta-form">
  <h1>Ingresar a Folio</h1>
  <?php if ($error): ?><p class="aviso aviso-error"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="login.php" class="formulario">
    <?= campo_token() ?>
    <label>Correo electrónico
      <input type="email" name="correo" value="<?= e($correo) ?>" required autofocus>
    </label>
    <label>Contraseña
      <input type="password" name="clave" required>
    </label>
    <button type="submit" class="boton">Ingresar</button>
  </form>
  <p class="nota">¿Eres estudiante y no tienes cuenta? <a href="registro.php">Créala aquí</a>.</p>
</section>
<?php require 'includes/pie.php'; ?>
