<?php
// docente/mis_recursos.php · Recursos del docente y su estado de revisión
require '../includes/funciones.php';
requerir_rol('docente');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    verificar_token();
    $stmt = $pdo->prepare("SELECT archivo FROM recursos
                           WHERE id = ? AND docente_id = ? AND estado <> 'aprobado'");
    $stmt->execute([(int)$_POST['id'], $_SESSION['id']]);
    if ($archivo = $stmt->fetchColumn()) {
        $pdo->prepare('DELETE FROM recursos WHERE id = ?')->execute([(int)$_POST['id']]);
        @unlink(__DIR__ . '/../uploads/' . basename($archivo));
        avisar('exito', 'El recurso fue eliminado.');
    } else {
        avisar('error', 'Solo puedes eliminar tus recursos pendientes o rechazados.');
    }
    ir('docente/mis_recursos.php');
}

$stmt = $pdo->prepare('SELECT r.id, r.titulo, r.tipo, r.estado, r.motivo_rechazo, r.lecturas,
                              r.creado_en, c.nombre AS curso, a.nombre AS asignatura
                       FROM recursos r
                       JOIN cursos c      ON c.id = r.curso_id
                       JOIN asignaturas a ON a.id = r.asignatura_id
                       WHERE r.docente_id = ?
                       ORDER BY r.creado_en DESC');
$stmt->execute([$_SESSION['id']]);
$recursos = $stmt->fetchAll();
$conteo   = array_count_values(array_column($recursos, 'estado'));

$titulo = 'Mis recursos';
$activo = 'docente/mis_recursos.php';
require '../includes/cabecera.php';
?>
<div class="encabezado">
  <h1>🗂️ Mis recursos</h1>
  <a class="boton" href="subir.php">📤 Subir recurso</a>
</div>
<div class="resumen">
  <div class="dato"><strong><?= $conteo['pendiente'] ?? 0 ?></strong><?= etiqueta_estado('pendiente') ?></div>
  <div class="dato"><strong><?= $conteo['aprobado'] ?? 0 ?></strong><?= etiqueta_estado('aprobado') ?></div>
  <div class="dato"><strong><?= $conteo['rechazado'] ?? 0 ?></strong><?= etiqueta_estado('rechazado') ?></div>
</div>
<?php if ($recursos): ?>
<div class="tabla-desplazable">
  <table class="tabla">
    <thead><tr><th>Recurso</th><th>Curso y asignatura</th><th>Tipo</th><th>Fecha</th><th>Estado</th><th>Lecturas</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($recursos as $r): ?>
      <tr>
        <td><strong><?= e($r['titulo']) ?></strong>
          <?php if ($r['estado'] === 'rechazado' && $r['motivo_rechazo']): ?>
            <p class="motivo">Motivo: <?= e($r['motivo_rechazo']) ?></p>
          <?php endif; ?></td>
        <td><?= e($r['curso']) ?><br><span class="gris"><?= e($r['asignatura']) ?></span></td>
        <td><?= e(TIPOS[$r['tipo']]) ?></td>
        <td><?= fecha($r['creado_en']) ?></td>
        <td><?= etiqueta_estado($r['estado']) ?></td>
        <td><?= (int)$r['lecturas'] ?></td>
        <td class="acciones-fila">
          <a href="../ver.php?id=<?= (int)$r['id'] ?>">Ver</a>
          <?php if ($r['estado'] !== 'aprobado'): ?>
            <form method="post" action="mis_recursos.php">
              <?= campo_token() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="enlace-quitar" name="accion" value="eliminar">Eliminar</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
  <p class="vacio">Todavía no subiste recursos. <a href="subir.php">Sube el primero</a>.</p>
<?php endif; ?>
<?php require '../includes/pie.php'; ?>
