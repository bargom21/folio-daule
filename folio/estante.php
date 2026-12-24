<?php
// estante.php · «Mi estante»: recursos guardados por el estudiante
require 'includes/funciones.php';
requerir_rol('estudiante');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $recurso = (int)($_POST['recurso_id'] ?? 0);
    if (($_POST['accion'] ?? '') === 'guardar') {
        // Solo se pueden guardar recursos aprobados; la clave primaria evita duplicados
        $pdo->prepare("INSERT IGNORE INTO estante (usuario_id, recurso_id)
                       SELECT ?, id FROM recursos WHERE id = ? AND estado = 'aprobado'")
            ->execute([$_SESSION['id'], $recurso]);
        avisar('exito', 'El recurso se guardó en tu estante.');
    } else {
        $pdo->prepare('DELETE FROM estante WHERE usuario_id = ? AND recurso_id = ?')
            ->execute([$_SESSION['id'], $recurso]);
        avisar('exito', 'El recurso se quitó de tu estante.');
    }
    ir(($_POST['volver'] ?? '') === 'ver' ? 'ver.php?id=' . $recurso : 'estante.php');
}

$stmt = $pdo->prepare("SELECT r.id, r.titulo, r.autor, r.tipo, c.nombre AS curso,
                              a.nombre AS asignatura, a.color
                       FROM estante e
                       JOIN recursos r    ON r.id = e.recurso_id
                       JOIN cursos c      ON c.id = r.curso_id
                       JOIN asignaturas a ON a.id = r.asignatura_id
                       WHERE e.usuario_id = ? AND r.estado = 'aprobado'
                       ORDER BY e.guardado_en DESC");
$stmt->execute([$_SESSION['id']]);
$recursos = $stmt->fetchAll();

$titulo = 'Mi estante';
$activo = 'estante.php';
require 'includes/cabecera.php';
?>
<h1>⭐ Mi estante</h1>
<?php if ($recursos): ?>
  <div class="estanteria">
    <?php foreach ($recursos as $r): ?>
      <div class="con-accion">
        <?= tarjeta($r) ?>
        <form method="post" action="estante.php">
          <?= campo_token() ?>
          <input type="hidden" name="recurso_id" value="<?= (int)$r['id'] ?>">
          <button class="enlace-quitar" name="accion" value="quitar">Quitar</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <p class="vacio">Todavía no guardaste recursos. Abre uno desde el <a href="catalogo.php">catálogo</a>
     y presiona «Guardar en mi estante».</p>
<?php endif; ?>
<?php require 'includes/pie.php'; ?>
