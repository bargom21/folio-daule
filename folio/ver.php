<?php
// ver.php · Lector de un recurso
require 'includes/funciones.php';
requerir_sesion();

$id   = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT r.*, c.nombre AS curso, a.nombre AS asignatura, a.color,
                              u.nombre AS docente
                       FROM recursos r
                       JOIN cursos c      ON c.id = r.curso_id
                       JOIN asignaturas a ON a.id = r.asignatura_id
                       JOIN usuarios u    ON u.id = r.docente_id
                       WHERE r.id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();

$puede = $r && ($r['estado'] === 'aprobado' || rol() === 'admin'
                || (int)$r['docente_id'] === (int)$_SESSION['id']);
if (!$puede) {
    http_response_code(404);
    $titulo = 'Recurso no disponible';
    require 'includes/cabecera.php';
    echo '<p class="vacio">Recurso no disponible. <a href="catalogo.php">Volver al catálogo</a>.</p>';
    require 'includes/pie.php';
    exit;
}

if ($r['estado'] === 'aprobado') {
    $pdo->prepare('UPDATE recursos SET lecturas = lecturas + 1 WHERE id = ?')->execute([$id]);
    $r['lecturas']++;
}

$guardado = false;
if (rol() === 'estudiante') {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM estante WHERE usuario_id = ? AND recurso_id = ?');
    $stmt->execute([$_SESSION['id'], $id]);
    $guardado = $stmt->fetchColumn() > 0;
}

$titulo = $r['titulo'];
require 'includes/cabecera.php';
?>
<p class="migas"><a href="catalogo.php">Catálogo</a> › <?= e($r['asignatura']) ?></p>
<div class="lector">
  <aside class="ficha" style="--color: <?= e($r['color']) ?>">
    <span class="etiqueta"><?= e(TIPOS[$r['tipo']]) ?></span>
    <h1><?= e($r['titulo']) ?></h1>
    <p class="autor"><?= e($r['autor']) ?></p>
    <?php if ($r['estado'] !== 'aprobado'): ?><p><?= etiqueta_estado($r['estado']) ?></p><?php endif; ?>
    <dl>
      <dt>Curso</dt><dd><?= e($r['curso']) ?></dd>
      <dt>Asignatura</dt><dd><?= e($r['asignatura']) ?></dd>
      <dt>Publicado por</dt><dd><?= e($r['docente']) ?></dd>
      <dt>Fecha</dt><dd><?= fecha($r['creado_en']) ?></dd>
      <dt>Tamaño</dt><dd><?= tamano_legible((int)$r['tamano']) ?></dd>
      <dt>Lecturas</dt><dd><?= (int)$r['lecturas'] ?></dd>
    </dl>
    <?php if ($r['descripcion']): ?><p class="descripcion"><?= nl2br(e($r['descripcion'])) ?></p><?php endif; ?>
    <a class="boton" href="archivo.php?id=<?= $id ?>" target="_blank">
      Abrir en pantalla completa</a>
    <?php if (rol() === 'estudiante' && $r['estado'] === 'aprobado'): ?>
      <form method="post" action="estante.php">
        <?= campo_token() ?>
        <input type="hidden" name="recurso_id" value="<?= $id ?>">
        <input type="hidden" name="volver" value="ver">
        <?php if ($guardado): ?>
          <button class="boton boton-claro" name="accion" value="quitar">★ Quitar de mi estante</button>
        <?php else: ?>
          <button class="boton boton-claro" name="accion" value="guardar">⭐ Guardar en mi estante</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </aside>
  <iframe class="visor" src="archivo.php?id=<?= $id ?>"
          title="Lector de PDF"></iframe>
</div>
<?php require 'includes/pie.php'; ?>
