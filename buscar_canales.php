<?php
require_once "conexion.php";

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if ($q === '') {

    $stmt = $pdo->query("
        SELECT *
        FROM canales
        ORDER BY numero ASC
    ");

} else {

    $stmt = $pdo->prepare("
        SELECT *
        FROM canales
        WHERE nombre LIKE ?
           OR numero LIKE ?
        ORDER BY numero ASC
    ");

    $buscar = "%{$q}%";

    $stmt->execute([$buscar, $buscar]);
}

echo json_encode(
    $stmt->fetchAll(PDO::FETCH_ASSOC)
);