<?php
require_once __DIR__ . '/log.php';
require_once "config.php";

$id = $_GET['id'];

$stmt = $conn->prepare("DELETE FROM transfer_cart WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
