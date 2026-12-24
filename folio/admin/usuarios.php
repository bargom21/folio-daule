<?php
// admin/usuarios.php · Cuentas de docentes, activación y contraseñas temporales
require '../includes/funciones.php';
requerir_rol('admin');

$errores = [];
$nombre = $correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = strtolower(trim($_POST['correo'] ?? ''));
        $clave  = $_POST['clave'] ?? '';
        if (mb_strlen($nombre) < 3) { $errores[] = 'Escribe el nombre del docente.'; }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { $errores[] = 'El correo no es válido.'; }
        if (strlen($clave) < 8) { $errores[] = 'La contraseña temporal debe tener al menos 8 caracteres.'; }
        if (!$errores) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = ?');
            $stmt->execute([$correo]);
            if ($stmt->fetchColumn() > 0) { $errores[] = 'Ese correo ya está registrado.'; }
        }
        if (!$errores) {
            $pdo->prepare("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (?, ?, ?, 'docente')")
                ->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);
            avisar('exito', 'Cuenta de docente creada. Entrega al docente su correo y su contraseña temporal.');
            ir('admin/usuarios.php');
        }
    } elseif ($accion === 'estado' && $id !== $_SESSION['id']) {
        $pdo->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        avisar('exito', 'Se actualizó el estado de la cuenta.');
        ir('admin/usuarios.php');
    } elseif ($accion === 'clave') {
        $nueva = $_POST['nueva'] ?? '';
        if (strlen($nueva) < 8) {
            avisar('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
        } else {
            $pdo->prepare('UPDATE usuarios SET clave = ? WHERE id = ?')
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
            avisar('exito', 'Contraseña actualizada. Pide a la persona que la use para ingresar.');
        }
        ir('admin/usuarios.php');
    }
}

$filtro = $_GET['rol'] ?? '';
$sql = 'SELECT u.id, u.nombre, u.correo, u.rol, u.activo, u.creado_en, c.nombre AS curso
        FROM usuarios u LEFT JOIN cursos c ON c.id = u.curso_id';
$params = [];
if (isset(ROLES[$filtro])) { $sql .= ' WHERE u.rol = ?'; $params[] = $filtro; }
$sql .= " ORDER BY FIELD(u.rol, 'admin', 'docente', 'estudiante'), u.nombre";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$titulo = 'Usuarios';
$activo = 'admin/usuarios.php';
require '../includes/cabecera.php';
?>
<h1>👥 Usuarios</h1>
<section class="panel">
  <h2>Crear cuenta de docente</h2>
  <?= errores($errores) ?>
  <form method="post" action="usuarios.php" class="formulario en-linea">
    <?= campo_token() ?>
    <input type="hidden" name="accion" value="crear">
    <input type="text" name="nombre" value="<?= e($nombre) ?>" placeholder="Nombres y apellidos" required>
    <input type="email" name="correo" value="<?= e($correo) ?>" placeholder="Correo" required>
    <input type="text" name="clave" placeholder="Contraseña temporal (mín. 8)" required minlength="8">
    <button class="boton">Crear docente</button>
  </form>
</section>

<nav class="filtros">
  <a href="usuarios.php" class="<?= $filtro === '' ? 'actual' : '' ?>">Todos</a>
  <?php foreach (ROLES as $clave => $nombre_rol): ?>
    <a href="usuarios.php?rol=<?= $clave ?>" class="<?= $filtro === $clave ? 'actual' : '' ?>"><?= $nombre_rol ?></a>
  <?php endforeach; ?>
</nav>
<div class="tabla-desplazable">
  <table class="tabla">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Curso</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $u): ?>
      <tr class="<?= $u['activo'] ? '' : 'inactivo' ?>">
        <td><?= e($u['nombre']) ?></td>
        <td><?= e($u['correo']) ?></td>
        <td><?= e(ROLES[$u['rol']]) ?></td>
        <td><?= e($u['curso'] ?? '—') ?></td>
        <td><?= $u['activo'] ? '<span class="estado estado-aprobado">Activo</span>' : '<span class="estado estado-rechazado">Inactivo</span>' ?></td>
        <td class="acciones-fila">
          <?php if ((int)$u['id'] !== $_SESSION['id']): ?>
            <form method="post" action="usuarios.php">
              <?= campo_token() ?>
              <input type="hidden" name="accion" value="estado">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button class="enlace-quitar"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
            </form>
          <?php endif; ?>
          <form method="post" action="usuarios.php" class="mini">
            <?= campo_token() ?>
            <input type="hidden" name="accion" value="clave">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="text" name="nueva" placeholder="Nueva contraseña" minlength="8" required>
            <button class="enlace">Asignar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require '../includes/pie.php'; ?>
