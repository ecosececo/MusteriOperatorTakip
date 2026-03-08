<?php
require_once __DIR__ . '/../config/config.php';
giris_kontrol();
$pdo = db_baglan();
$id = intval($_GET['id'] ?? 0);
$pdo->prepare("DELETE FROM urunler WHERE id=?")->execute([$id]);
flash_mesaj('success','Ürün silindi.');
header('Location: liste.php');
exit;
