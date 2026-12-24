<?php
// admin/panel.php · Resumen general para el administrador
require '../includes/funciones.php';
requerir_rol('admin');

$estados = $pdo->query('SELECT estado, COUNT(*) AS n FROM recursos GROUP BY estado')
               ->fetchAll(PDO::FETCH_KEY_PAIR);
$roles   = $pdo->query('SELECT rol, COUNT(*) AS n FROM usuarios WHERE activo = 1 GROUP BY rol')
               ->fetchAll(PDO::FETCH_KEY_PAIR);
$mas_leidos = $pdo->query("SELECT r.id, r.titulo, r.lecturas, c.nombre AS curso, a.nombre AS asignatura
                           FROM recursos r
                           JOIN cursos c      ON c.id = r.curso_id
                           JOIN asignaturas a ON a.id = r.asignatura_id
                           WHERE r.estado = 'aprobado'
                           ORDER BY r.lecturas DESC LIMIT 5")->fetchAll();
$recientes = $pdo->query("SELECT r.id, r.titulo, r.creado_en, u.nombre AS docente
                          FROM recursos r JOIN usuarios u ON u.id = r.docente_id
                          WHERE r.estado = 'pendiente'
                          ORDER BY r.creado_en LIMIT 5")->fetchAll();

$titulo = 'Panel';
$activo = 'admin/panel.php';
require '../includes/cabecera.php';
?>
<h1>📊 Panel del administrador</h1>
<div class="resumen">
  <a class="dato" href="revisar.php"><strong><?= $estados['pendiente'] ?? 0 ?></strong><?= etiqueta_estado('pendiente') ?></a>
  <div class="dato"><strong><?= $estados['aprobado'] ?? 0 ?></strong><?= etiqueta_estado('aprobado') ?></div>
  <div class="dato"><strong><?= $estados['rechazado'] ?? 0 ?></strong><?= etiqueta_estado('rechazado') ?></div>
  <div class="dato"><strong><?= $roles['estudiante'] ?? 0 ?></strong><span class="gris">Estudiantes</span></div>
  <div class="dato"><strong><?= $roles['docente'] ?? 0 ?></strong><span class="gris">Docentes</span></div>
</div>

<div class="dos-paneles">
  <section class="panel">
    <h2>🏆 Los 5 recursos más leídos</h2>
    <table class="tabla">
      <thead><tr><th>Recurso</th><th>Curso</th><th>Lecturas</th></tr></thead>
      <tbody>
      <?php foreach ($mas_leidos as $r): ?>
        <tr><td><a href="../ver.php?id=<?= (int)$r['id'] ?>"><?= e($r['titulo']) ?></a>
                <br><span class="gris"><?= e($r['asignatura']) ?></span></td>
            <td><?= e($r['curso']) ?></td><td><?= (int)$r['lecturas'] ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="panel">
    <h2>⏳ Esperando revisión</h2>
    <?php if ($recientes): ?>
      <ul class="lista">
        <?php foreach ($recientes as $r): ?>
          <li><a href="revisar.php?id=<?= (int)$r['id'] ?>"><?= e($r['titulo']) ?></a>
              <span class="gris"><?= e($r['docente']) ?> · <?= fecha($r['creado_en']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <a class="boton" href="revisar.php">✅ Ir a la bandeja de revisión</a>
    <?php else: ?>
      <p class="vacio">No hay recursos pendientes. ¡Todo al día!</p>
    <?php endif; ?>
  </section>
</div>
<?php require '../includes/pie.php'; ?>
