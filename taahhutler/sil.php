<?php
require_once __DIR__ . '/../config/config.php';
giris_kontrol();
$pdo = db_baglan();
$id = intval($_GET['id'] ?? 0);
$musteri_id = intval($_GET['musteri_id'] ?? 0);
$pdo->prepare("DELETE FROM taahhutler WHERE id=?")->execute([$id]);
flash_mesaj('success','Taahhüt silindi.');
if ($musteri_id)
    header('Location: ' . APP_URL . '/musteriler/detay.php?id=' . $musteri_id);
else
    header('Location: liste.php');
exit;
