<?php
// includes/cabecera.php · Parte superior común a todas las páginas
// Variables opcionales: $titulo (texto de la pestaña) y $activo (enlace resaltado)
$titulo = $titulo ?? 'Folio';
$activo = $activo ?? '';

$enlaces = match (rol()) {
    'estudiante' => ['catalogo.php' => '🔍 Catálogo', 'estante.php' => '⭐ Mi estante'],
    'docente'    => ['catalogo.php' => '🔍 Catálogo', 'docente/subir.php' => '📤 Subir recurso',
                     'docente/mis_recursos.php' => '🗂️ Mis recursos'],
    'admin'      => ['admin/panel.php' => '📊 Panel', 'admin/revisar.php' => '✅ Revisión',
                     'catalogo.php' => '🔍 Catálogo', 'admin/usuarios.php' => '👥 Usuarios',
                     'admin/cursos.php' => '🏷️ Cursos'],
    default      => ['index.php' => 'Inicio', 'login.php' => 'Ingresar', 'registro.php' => 'Crear cuenta'],
};

$num_pendientes = 0;
if (rol() === 'admin') {
    $num_pendientes = (int)$pdo->query("SELECT COUNT(*) FROM recursos WHERE estado = 'pendiente'")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · Folio</title>
  <link rel="stylesheet" href="<?= RAIZ ?>css/estilos.css">
</head>
<body>
<header class="barra">
  <a class="logo" href="<?= RAIZ ?>index.php">📚 Folio</a>
  <input type="checkbox" id="menu-toggle">
  <label for="menu-toggle" class="btn-menu" aria-label="Abrir el menú">☰</label>
  <nav class="menu">
    <?php foreach ($enlaces as $ruta => $texto): ?>
      <a href="<?= RAIZ . $ruta ?>" class="<?= $activo === $ruta ? 'activo' : '' ?>">
        <?= e($texto) ?><?php if ($ruta === 'admin/revisar.php' && $num_pendientes > 0): ?>
          <span class="contador"><?= $num_pendientes ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <?php if (rol()): ?>
      <span class="usuario">👤 <?= e($_SESSION['nombre']) ?> · <?= e(ROLES[rol()]) ?></span>
      <a href="<?= RAIZ ?>salir.php" class="salir">Salir</a>
    <?php endif; ?>
  </nav>
</header>
<main class="contenedor">
<?= aviso() ?>
