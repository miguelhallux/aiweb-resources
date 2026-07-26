<?php
require_once '../config.php';

header('Content-Type: application/json');

$resource_id = $_GET['resource_id'] ?? 0;

if ($resource_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT tag_id FROM resource_resource_tags WHERE resource_id = ?");
    $stmt->execute([$resource_id]);
    $tags = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($tags);
} else {
    echo json_encode([]);
}