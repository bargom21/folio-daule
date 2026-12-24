<?php
// catalogo.php · Catálogo con buscador, filtros, orden y paginación
require 'includes/funciones.php';
requerir_sesion();

$q          = trim($_GET['q'] ?? '');
$curso      = (int)($_GET['curso'] ?? 0);
$asignatura = (int)($_GET['asignatura'] ?? 0);
$tipo       = $_GET['tipo'] ?? '';
$orden      = $_GET['orden'] ?? 'recientes';
$pagina     = max(1, (int)($_GET['p'] ?? 1));

$sql = "SELECT r.id, r.titulo, r.autor, r.tipo, c.nombre AS curso,
               a.nombre AS asignatura, a.color
        FROM recursos r
        JOIN cursos c      ON c.id = r.curso_id
        JOIN asignaturas a ON a.id = r.asignatura_id
        WHERE r.estado = 'aprobado'";
$params = [];
if ($q !== '') {
    $sql .= ' AND (r.titulo LIKE ? OR r.autor LIKE ? OR r.descripcion LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($curso > 0) { $sql .= ' AND r.curso_id = ?'; $params[] = $curso; }
if ($asignatura > 0) { $sql .= ' AND r.asignatura_id = ?'; $params[] = $asignatura; }
if (isset(TIPOS[$tipo])) { $sql .= ' AND r.tipo = ?'; $params[] = $tipo; }

// Total de resultados para la paginación
$stmt = $pdo->prepare('SELECT COUNT(*) FROM (' . $sql . ') AS t');
$stmt->execute($params);
$total   = (int)$stmt->fetchColumn();
$paginas = max(1, (int)ceil($total / POR_PAGINA));
$pagina  = min($pagina, $paginas);

$sql .= match ($orden) {
    'leidos' => ' ORDER BY r.lecturas DESC, r.titulo',
    'az'     => ' ORDER BY r.titulo',
    default  => ' ORDER BY r.creado_en DESC',
};
$sql .= ' LIMIT ' . POR_PAGINA . ' OFFSET ' . (($pagina - 1) * POR_PAGINA);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recursos = $stmt->fetchAll();

function enlace_pagina(int $n): string
{
    return 'catalogo.php?' . http_build_query(array_merge($_GET, ['p' => $n]));
}

$titulo = 'Catálogo';
$activo = 'catalogo.php';
require 'includes/cabecera.php';
?>
<h1>Catálogo de recursos</h1>
<form class="buscador" method="get" action="catalogo.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="🔍 Título, autor o tema" class="buscar">
  <select name="curso"><?= opciones(cursos($pdo), $curso, 'Todos los cursos') ?></select>
  <select name="asignatura"><?= opciones(asignaturas($pdo), $asignatura, 'Todas las asignaturas') ?></select>
  <select name="tipo">
    <option value="">Todos los tipos</option>
    <?php foreach (TIPOS as $clave => $nombre): ?>
      <option value="<?= $clave ?>"<?= $tipo === $clave ? ' selected' : '' ?>><?= $nombre ?></option>
    <?php endforeach; ?>
  </select>
  <select name="orden">
    <option value="recientes"<?= $orden === 'recientes' ? ' selected' : '' ?>>Más recientes</option>
    <option value="leidos"<?= $orden === 'leidos' ? ' selected' : '' ?>>Más leídos</option>
    <option value="az"<?= $orden === 'az' ? ' selected' : '' ?>>A–Z</option>
  </select>
  <button type="submit" class="boton">🔍 Buscar</button>
</form>

<p class="resultado">
  <?= $total === 1 ? 'Se encontró 1 recurso' : 'Se encontraron ' . $total . ' recursos' ?>
  <?php if ($q !== '' || $curso || $asignatura || $tipo !== ''): ?>
    · <a href="catalogo.php">Quitar filtros</a>
  <?php endif; ?>
</p>

<?php if ($recursos): ?>
  <div class="estanteria">
    <?php foreach ($recursos as $r) echo tarjeta($r); ?>
  </div>
<?php else: ?>
  <p class="vacio">No hay recursos que coincidan con la búsqueda. Prueba con otras palabras o quita algún filtro.</p>
<?php endif; ?>

<?php if ($paginas > 1): ?>
  <nav class="paginacion">
    <?php for ($n = 1; $n <= $paginas; $n++): ?>
      <a href="<?= e(enlace_pagina($n)) ?>" class="<?= $n === $pagina ? 'actual' : '' ?>"><?= $n ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php require 'includes/pie.php'; ?>
