<?php
require_once __DIR__ . '/../config/config.php';
giris_kontrol();
$pdo = db_baglan();

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("DELETE FROM musteriler WHERE id=?");
$stmt->execute([$id]);
flash_mesaj('success', 'Müşteri silindi.');
header('Location: ' . APP_URL . '/musteriler/liste.php');
exit;
