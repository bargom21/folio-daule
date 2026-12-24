<?php
// includes/conexion.php · Conexión a la base de datos folio_db con PDO
$pdo = new PDO(
    'mysql:host=localhost;dbname=folio_db;charset=utf8mb4',
    'folio_app', 'una_clave_segura',
    [PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
     PDO::ATTR_EMULATE_PREPARES   => false]
);
