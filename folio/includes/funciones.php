<?php
// includes/funciones.php · Sesiones, roles, seguridad y utilidades de Folio
require __DIR__ . '/conexion.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Las páginas de las carpetas admin/ y docente/ necesitan subir un nivel
define('RAIZ', in_array(basename(dirname($_SERVER['SCRIPT_FILENAME'])), ['admin', 'docente'], true) ? '../' : '');

const LIMITE_PDF = 20 * 1024 * 1024;   // 20 MB
const POR_PAGINA = 12;
const TIPOS   = ['libro' => 'Libro', 'guia' => 'Guía', 'taller' => 'Taller', 'presentacion' => 'Presentación'];
const ESTADOS = ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'];
const ROLES   = ['estudiante' => 'Estudiante', 'docente' => 'Docente', 'admin' => 'Administrador'];

// Escapa el texto antes de mostrarlo (evita XSS)
function e($texto): string
{
    return htmlspecialchars((string)($texto ?? ''), ENT_QUOTES, 'UTF-8');
}

function ir(string $ruta): never
{
    header('Location: ' . RAIZ . $ruta);
    exit;
}

function requerir_sesion(): void
{
    if (!isset($_SESSION['id'])) {
        ir('login.php');
    }
}

function requerir_rol(string ...$roles): void
{
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles, true)) {
        ir('login.php?acceso=denegado');
    }
}

function rol(): ?string
{
    return $_SESSION['rol'] ?? null;
}

// ----- Token CSRF: un código secreto por sesión en cada formulario -----
function token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campo_token(): string
{
    return '<input type="hidden" name="csrf" value="' . token() . '">';
}

function verificar_token(): void
{
    if (!hash_equals(token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud no válida. Vuelve a cargar la página e inténtalo otra vez.');
    }
}

// ----- Mensajes que se muestran una sola vez -----
function avisar(string $tipo, string $texto): void
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

function aviso(): string
{
    if (empty($_SESSION['aviso'])) {
        return '';
    }
    [$tipo, $texto] = $_SESSION['aviso'];
    unset($_SESSION['aviso']);
    return '<p class="aviso aviso-' . e($tipo) . '">' . e($texto) . '</p>';
}

function errores(array $lista): string
{
    if (!$lista) {
        return '';
    }
    $html = '<div class="aviso aviso-error"><ul>';
    foreach ($lista as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }
    return $html . '</ul></div>';
}

// ----- Utilidades -----
function cursos(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre, nivel, orden FROM cursos ORDER BY orden, nombre')->fetchAll();
}

function asignaturas(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre, color FROM asignaturas ORDER BY nombre')->fetchAll();
}

function opciones(array $filas, $seleccion, string $todas = ''): string
{
    $html = $todas !== '' ? '<option value="0">' . e($todas) . '</option>' : '';
    foreach ($filas as $f) {
        $sel = ((int)$seleccion === (int)$f['id']) ? ' selected' : '';
        $html .= '<option value="' . (int)$f['id'] . '"' . $sel . '>' . e($f['nombre']) . '</option>';
    }
    return $html;
}

function etiqueta_estado(string $estado): string
{
    return '<span class="estado estado-' . e($estado) . '">' . e(ESTADOS[$estado] ?? $estado) . '</span>';
}

function tamano_legible(int $bytes): string
{
    return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
}

function fecha(?string $f): string
{
    return $f ? date('d/m/Y', strtotime($f)) : '';
}

// Tarjeta de un recurso (catálogo, inicio y estante)
function tarjeta(array $r): string
{
    ob_start(); ?>
<article class="libro" style="--color: <?= e($r['color']) ?>">
  <span class="etiqueta"><?= e(TIPOS[$r['tipo']]) ?></span>
  <h3><?= e($r['titulo']) ?></h3>
  <p class="autor"><?= e($r['autor']) ?></p>
  <p class="meta"><?= e($r['curso']) ?> · <?= e($r['asignatura']) ?></p>
  <a class="boton" href="<?= RAIZ ?>ver.php?id=<?= (int)$r['id'] ?>">Leer</a>
</article>
<?php
    return ob_get_clean();
}
