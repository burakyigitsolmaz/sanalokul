<?php

declare(strict_types=1);

/**
 * Veri senkronizasyonu betiği (yemek menüsü + kampüs haberleri).
 *
 * Kullanım (komut satırı):
 *   C:\xampp\php\php.exe scripts\senkron.php
 *   C:\xampp\php\php.exe scripts\senkron.php yemek
 *   C:\xampp\php\php.exe scripts\senkron.php haber
 *
 * Yaptığı iş:
 *   - Ankara Üniversitesi SKS aylık menü XLSX dosyasını indirip yemek_menuleri
 *     tablosunu günceller (aynı tarih varsa üzerine yazar).
 *   - Nallıhan MYO WordPress REST API'den son haberleri dis_haberler tablosuna yazar.
 *
 * Yönetici panelindeki "Veri Senkronizasyonu" sayfasıyla aynı kodu kullanır;
 * Windows Görev Zamanlayıcısı'na günlük olarak eklenebilir.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu betik yalnızca komut satırından çalıştırılır.\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$hedef = strtolower(trim((string) ($argv[1] ?? 'tumu')));

if (!in_array($hedef, ['tumu', 'yemek', 'haber'], true)) {
    fwrite(STDERR, "Kullanım: php scripts/senkron.php [tumu|yemek|haber]\n");
    exit(1);
}

$islemler = $hedef === 'tumu' ? ['yemek', 'haber'] : [$hedef];
$basarisiz = 0;

foreach ($islemler as $kaynak) {
    $sonuc = $kaynak === 'yemek' ? Senkron::yemekGuncelle() : Senkron::haberGuncelle();

    printf(
        "[%s] %s - %s\n",
        $sonuc['ok'] ? 'OK  ' : 'HATA',
        $kaynak,
        $sonuc['mesaj']
    );

    if (!$sonuc['ok']) {
        $basarisiz++;
    }
}

exit($basarisiz === 0 ? 0 : 1);
