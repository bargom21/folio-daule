<?php
// archivo.php · Entrega protegida del PDF (solo con sesión y permiso)
require 'includes/funciones.php';
requerir_sesion();

$id   = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT archivo, estado, docente_id FROM recursos WHERE id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();

$puede = $r && ($r['estado'] === 'aprobado' || rol() === 'admin'
                || (int)$r['docente_id'] === (int)$_SESSION['id']);
$ruta  = $r ? __DIR__ . '/uploads/' . basename($r['archivo']) : '';
if (!$puede || !is_file($ruta)) {
    http_response_code(404);
    exit('Recurso no disponible');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="recurso-' . $id . '.pdf"');
header('Content-Length: ' . filesize($ruta));
header('X-Content-Type-Options: nosniff');
readfile($ruta);
