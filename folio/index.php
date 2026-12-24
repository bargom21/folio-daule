<?php
// index.php · Página de inicio de Folio
require 'includes/funciones.php';

$total_recursos    = (int)$pdo->query("SELECT COUNT(*) FROM recursos WHERE estado = 'aprobado'")->fetchColumn();
$total_cursos      = (int)$pdo->query('SELECT COUNT(*) FROM cursos')->fetchColumn();
$total_asignaturas = (int)$pdo->query('SELECT COUNT(*) FROM asignaturas')->fetchColumn();

$ultimos = $pdo->query("SELECT r.id, r.titulo, r.autor, r.tipo, c.nombre AS curso,
                               a.nombre AS asignatura, a.color
                        FROM recursos r
                        JOIN cursos c      ON c.id = r.curso_id
                        JOIN asignaturas a ON a.id = r.asignatura_id
                        WHERE r.estado = 'aprobado'
                        ORDER BY r.creado_en DESC LIMIT 4")->fetchAll();

$titulo = 'Inicio';
$activo = 'index.php';
require 'includes/cabecera.php';
?>
<section class="portada">
  <div class="portada-texto">
    <p class="antetitulo">Unidad Educativa Daule</p>
    <h1>Todos los libros y guías de tu curso, en un solo lugar.</h1>
    <p>Folio es la biblioteca virtual de la institución. Los docentes publican sus recursos,
       el administrador los revisa y tú los encuentras y los lees desde la computadora o el celular.</p>
    <div class="acciones">
      <?php if (rol()): ?>
        <a class="boton" href="catalogo.php">🔍 Ir al catálogo</a>
      <?php else: ?>
        <a class="boton" href="login.php">Ingresar</a>
        <a class="boton boton-claro" href="registro.php">Crear cuenta</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="contadores">
    <div><strong><?= $total_recursos ?></strong><span>recursos aprobados</span></div>
    <div><strong><?= $total_cursos ?></strong><span>cursos</span></div>
    <div><strong><?= $total_asignaturas ?></strong><span>asignaturas</span></div>
  </div>
</section>

<section class="pasos">
  <article><span>🔍</span><h3>Busca</h3><p>Filtra por curso, asignatura o tipo de recurso, o escribe el tema que necesitas.</p></article>
  <article><span>📖</span><h3>Lee</h3><p>Abre el PDF dentro de Folio, sin descargar programas ni imprimir.</p></article>
  <article><span>⭐</span><h3>Guarda</h3><p>Agrega a «Mi estante» los recursos que más usas para encontrarlos rápido.</p></article>
</section>

<?php if ($ultimos): ?>
  <h2 class="titulo-seccion">Recién llegados a la biblioteca</h2>
  <div class="estanteria">
    <?php foreach ($ultimos as $r) echo tarjeta($r); ?>
  </div>
<?php endif; ?>
<?php require 'includes/pie.php'; ?>
