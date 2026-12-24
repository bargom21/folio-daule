<?php
// admin/cursos.php · Administración de cursos y asignaturas
require '../includes/funciones.php';
requerir_rol('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');

    try {
        if ($nombre === '') {
            avisar('error', 'El nombre no puede quedar vacío.');
        } elseif ($accion === 'curso') {
            $nivel = ($_POST['nivel'] ?? '') === 'Bachillerato' ? 'Bachillerato' : 'EGB';
            $orden = (int)($_POST['orden'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('UPDATE cursos SET nombre = ?, nivel = ?, orden = ? WHERE id = ?')
                    ->execute([$nombre, $nivel, $orden, $id]);
            } else {
                $pdo->prepare('INSERT INTO cursos (nombre, nivel, orden) VALUES (?, ?, ?)')
                    ->execute([$nombre, $nivel, $orden]);
            }
            avisar('exito', 'Curso guardado.');
        } elseif ($accion === 'asignatura') {
            $color = preg_match('/^#[0-9A-Fa-f]{6}$/', $_POST['color'] ?? '') ? strtoupper($_POST['color']) : '#1E3A5F';
            if ($id > 0) {
                $pdo->prepare('UPDATE asignaturas SET nombre = ?, color = ? WHERE id = ?')
                    ->execute([$nombre, $color, $id]);
            } else {
                $pdo->prepare('INSERT INTO asignaturas (nombre, color) VALUES (?, ?)')
                    ->execute([$nombre, $color]);
            }
            avisar('exito', 'Asignatura guardada.');
        }
    } catch (PDOException $ex) {
        avisar('error', 'Ya existe un curso o una asignatura con ese nombre.');
    }
    ir('admin/cursos.php');
}

$cursos      = cursos($pdo);
$asignaturas = asignaturas($pdo);
$uso = $pdo->query('SELECT asignatura_id, COUNT(*) FROM recursos GROUP BY asignatura_id')->fetchAll(PDO::FETCH_KEY_PAIR);

$titulo = 'Cursos y asignaturas';
$activo = 'admin/cursos.php';
require '../includes/cabecera.php';
?>
<h1>🏷️ Cursos y asignaturas</h1>
<div class="dos-paneles">
  <section class="panel">
    <h2>Cursos (<?= count($cursos) ?>)</h2>
    <?php foreach (array_merge($cursos, [['id' => 0, 'nombre' => '', 'nivel' => 'EGB', 'orden' => count($cursos) + 1]]) as $c): ?>
      <form method="post" action="cursos.php" class="fila-form <?= $c['id'] ? '' : 'nueva' ?>">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="curso">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <input type="number" name="orden" value="<?= (int)$c['orden'] ?>" class="corto" title="Orden">
        <input type="text" name="nombre" value="<?= e($c['nombre']) ?>" placeholder="Nuevo curso" maxlength="60">
        <select name="nivel">
          <option<?= $c['nivel'] === 'EGB' ? ' selected' : '' ?>>EGB</option>
          <option<?= $c['nivel'] === 'Bachillerato' ? ' selected' : '' ?>>Bachillerato</option>
        </select>
        <button class="enlace"><?= $c['id'] ? 'Guardar' : '➕ Agregar' ?></button>
      </form>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2>Asignaturas (<?= count($asignaturas) ?>)</h2>
    <?php foreach (array_merge($asignaturas, [['id' => 0, 'nombre' => '', 'color' => '#1E3A5F']]) as $a): ?>
      <form method="post" action="cursos.php" class="fila-form fila-asig <?= $a['id'] ? '' : 'nueva' ?>">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="asignatura">
        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <input type="color" name="color" value="<?= e($a['color']) ?>" title="Color de las tarjetas">
        <input type="text" name="nombre" value="<?= e($a['nombre']) ?>" placeholder="Nueva asignatura" maxlength="60">
        <span class="gris corto"><?= $a['id'] ? ((int)($uso[$a['id']] ?? 0)) . ' rec.' : '' ?></span>
        <button class="enlace"><?= $a['id'] ? 'Guardar' : '➕ Agregar' ?></button>
      </form>
    <?php endforeach; ?>
  </section>
</div>
<?php require '../includes/pie.php'; ?>
