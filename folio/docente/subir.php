<?php
// docente/subir.php · Subida de recursos en PDF
require '../includes/funciones.php';
requerir_rol('docente');

$cursos      = cursos($pdo);
$asignaturas = asignaturas($pdo);
$errores     = [];
$titulo_r = $autor = $descripcion = $tipo = '';
$curso = $asignatura = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_token();
    $titulo_r    = trim($_POST['titulo'] ?? '');
    $autor       = trim($_POST['autor'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $tipo        = $_POST['tipo'] ?? '';
    $curso       = (int)($_POST['curso'] ?? 0);
    $asignatura  = (int)($_POST['asignatura'] ?? 0);

    if (mb_strlen($titulo_r) < 3 || mb_strlen($titulo_r) > 150) {
        $errores[] = 'El título debe tener de 3 a 150 caracteres.';
    }
    if (mb_strlen($autor) < 3 || mb_strlen($autor) > 120) {
        $errores[] = 'Escribe el autor del recurso (de 3 a 120 caracteres).';
    }
    if (mb_strlen($descripcion) > 1000) {
        $errores[] = 'La descripción no puede pasar de 1 000 caracteres.';
    }
    if (!isset(TIPOS[$tipo])) {
        $errores[] = 'Elige el tipo de recurso.';
    }
    if (!in_array($curso, array_map('intval', array_column($cursos, 'id')), true)) {
        $errores[] = 'Elige el curso.';
    }
    if (!in_array($asignatura, array_map('intval', array_column($asignaturas, 'id')), true)) {
        $errores[] = 'Elige la asignatura.';
    }

    $f = $_FILES['archivo']
       ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'tmp_name' => ''];
    $limite = 20 * 1024 * 1024;                        // 20 MB
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['size'] > $limite) {
        $errores[] = 'El PDF supera los 20 MB.';
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $errores[] = 'No se pudo recibir el archivo.';
    } elseif (mime_content_type($f['tmp_name']) !== 'application/pdf') {
        // revisa el contenido real del archivo, no su extensión
        $errores[] = 'Solo se aceptan archivos PDF.';
    }
    if (!$errores) {
        $nombre = bin2hex(random_bytes(16)) . '.pdf';   // 32 caracteres aleatorios
        move_uploaded_file($f['tmp_name'], __DIR__ . '/../uploads/' . $nombre);
        $pdo->prepare('INSERT INTO recursos
            (titulo, autor, descripcion, tipo, curso_id, asignatura_id,
             docente_id, archivo, tamano) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$titulo_r, $autor, $descripcion, $tipo, $curso,
                       $asignatura, $_SESSION['id'], $nombre, $f['size']]);
        avisar('exito', 'Recurso enviado. Quedó en estado «Pendiente» hasta que el administrador lo revise.');
        ir('docente/mis_recursos.php');
    }
}

$titulo = 'Subir recurso';
$activo = 'docente/subir.php';
require '../includes/cabecera.php';
?>
<section class="tarjeta-form ancha">
  <h1>📤 Subir un recurso</h1>
  <p class="nota">El archivo debe estar en PDF y pesar como máximo 20 MB. Se publicará cuando el administrador lo apruebe.</p>
  <?= errores($errores) ?>
  <form method="post" action="subir.php" enctype="multipart/form-data" class="formulario dos-columnas">
    <?= campo_token() ?>
    <label class="completa">Título
      <input type="text" name="titulo" value="<?= e($titulo_r) ?>" required maxlength="150"
             placeholder="Ejemplo: Guía de fracciones y números decimales">
    </label>
    <label>Autor
      <input type="text" name="autor" value="<?= e($autor ?: $_SESSION['nombre']) ?>" required maxlength="120">
    </label>
    <label>Tipo de recurso
      <select name="tipo" required>
        <option value="">Elige el tipo</option>
        <?php foreach (TIPOS as $clave => $nombre): ?>
          <option value="<?= $clave ?>"<?= $tipo === $clave ? ' selected' : '' ?>><?= $nombre ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Curso
      <select name="curso" required><option value="">Elige el curso</option><?= opciones($cursos, $curso) ?></select>
    </label>
    <label>Asignatura
      <select name="asignatura" required><option value="">Elige la asignatura</option><?= opciones($asignaturas, $asignatura) ?></select>
    </label>
    <label class="completa">Descripción (opcional)
      <textarea name="descripcion" rows="4" maxlength="1000"
                placeholder="¿Qué temas contiene? ¿Para qué sirve?"><?= e($descripcion) ?></textarea>
    </label>
    <label class="completa">Archivo PDF
      <input type="file" name="archivo" accept="application/pdf,.pdf" required>
    </label>
    <button type="submit" class="boton">📤 Enviar a revisión</button>
  </form>
</section>
<?php require '../includes/pie.php'; ?>
