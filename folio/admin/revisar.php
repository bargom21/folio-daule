<?php
// admin/revisar.php · Bandeja de revisión: aprobar o rechazar recursos
require '../includes/funciones.php';
requerir_rol('admin');

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $id     = (int)($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    $motivo = trim($_POST['motivo'] ?? '');

    if ($accion === 'aprobar') {
        $pdo->prepare("UPDATE recursos SET estado = 'aprobado', motivo_rechazo = NULL,
                       revisado_por = ?, revisado_en = NOW()
                       WHERE id = ? AND estado = 'pendiente'")
            ->execute([$_SESSION['id'], $id]);
        avisar('exito', 'Recurso aprobado. Ya aparece en el catálogo.');
        ir('admin/revisar.php');
    }
    if ($accion === 'rechazar') {
        if ($motivo === '') {
            $errores[] = 'Escribe el motivo del rechazo.';
        } else {
            $pdo->prepare("UPDATE recursos SET estado = 'rechazado', motivo_rechazo = ?,
                           revisado_por = ?, revisado_en = NOW()
                           WHERE id = ? AND estado = 'pendiente'")
                ->execute([mb_substr($motivo, 0, 255), $_SESSION['id'], $id]);
            avisar('exito', 'Recurso rechazado. El docente verá el motivo en «Mis recursos».');
            ir('admin/revisar.php');
        }
    }
}

$pendientes = $pdo->query("SELECT r.id, r.titulo, r.autor, r.tipo, r.tamano, r.descripcion, r.creado_en,
                                  c.nombre AS curso, a.nombre AS asignatura, a.color, u.nombre AS docente
                           FROM recursos r
                           JOIN cursos c      ON c.id = r.curso_id
                           JOIN asignaturas a ON a.id = r.asignatura_id
                           JOIN usuarios u    ON u.id = r.docente_id
                           WHERE r.estado = 'pendiente'
                           ORDER BY r.creado_en")->fetchAll();

$sel_id = (int)($_GET['id'] ?? ($_POST['id'] ?? ($pendientes[0]['id'] ?? 0)));
$sel = null;
foreach ($pendientes as $p) {
    if ((int)$p['id'] === $sel_id) { $sel = $p; }
}

$titulo = 'Revisión';
$activo = 'admin/revisar.php';
require '../includes/cabecera.php';
?>
<h1>✅ Bandeja de revisión</h1>
<?php if (!$pendientes): ?>
  <p class="vacio">No hay recursos pendientes de revisión.</p>
<?php else: ?>
<div class="revision">
  <aside class="pendientes">
    <p class="gris"><?= count($pendientes) ?> pendiente(s)</p>
    <?php foreach ($pendientes as $p): ?>
      <a href="revisar.php?id=<?= (int)$p['id'] ?>" class="item <?= $sel && $p['id'] === $sel['id'] ? 'actual' : '' ?>"
         style="--color: <?= e($p['color']) ?>">
        <strong><?= e($p['titulo']) ?></strong>
        <span><?= e($p['curso']) ?> · <?= e($p['asignatura']) ?></span>
        <span class="gris"><?= e($p['docente']) ?> · <?= fecha($p['creado_en']) ?></span>
      </a>
    <?php endforeach; ?>
  </aside>
  <?php if ($sel): ?>
  <section class="detalle">
    <h2><?= e($sel['titulo']) ?></h2>
    <p class="gris"><?= e(TIPOS[$sel['tipo']]) ?> · <?= e($sel['curso']) ?> · <?= e($sel['asignatura']) ?>
       · <?= tamano_legible((int)$sel['tamano']) ?> · Autor: <?= e($sel['autor']) ?></p>
    <?php if ($sel['descripcion']): ?><p><?= e($sel['descripcion']) ?></p><?php endif; ?>
    <iframe class="visor visor-bajo" src="../archivo.php?id=<?= (int)$sel['id'] ?>" title="Vista previa"></iframe>
    <?= errores($errores) ?>
    <div class="decision">
      <form method="post" action="revisar.php">
        <?= campo_token() ?>
        <input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
        <button class="boton boton-aprobar" name="accion" value="aprobar">✅ Aprobar</button>
      </form>
      <form method="post" action="revisar.php" class="rechazo">
        <?= campo_token() ?>
        <input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
        <input type="text" name="motivo" maxlength="255" placeholder="Motivo del rechazo (obligatorio)">
        <button class="boton boton-rechazar" name="accion" value="rechazar">Rechazar</button>
      </form>
    </div>
    <p class="nota">Antes de aprobar, verifica que el PDF abra bien, que corresponda al curso y la asignatura,
       que respete los derechos de autor y que no tenga datos personales de estudiantes.</p>
  </section>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require '../includes/pie.php'; ?>
