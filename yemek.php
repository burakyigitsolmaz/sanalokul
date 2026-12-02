<?php

declare(strict_types=1);

/**
 * Yemekhane - aylık menü takvimi.
 *
 * Veri, Ankara Üniversitesi SKS aylık menü dosyasından senkronize edilir
 * (bkz. admin/senkron.php). Sayfa herkese açıktır; giriş gerektirmez.
 */

require_once __DIR__ . '/src/bootstrap.php';

const AYLAR = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran',
    7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
];

const GUNLER = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];

$pdo        = null;
$hataMesaji = null;
$menu       = [];
$uyari      = null;

$ayParam = trim((string) ($_GET['ay'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}$/', $ayParam)) {
    $ayParam = date('Y-m');
}

try {
    $pdo = Database::get();

    $ayBasi = DateTimeImmutable::createFromFormat('Y-m-d', $ayParam . '-01');

    if ($ayBasi === false) {
        $ayBasi = new DateTimeImmutable(date('Y-m-01'));
    }

    $ayBasi = $ayBasi->setTime(0, 0);

    $sorgu = $pdo->prepare(
        'SELECT * FROM yemek_menuleri
         WHERE tarih BETWEEN :bas AND :son
         ORDER BY tarih'
    );
    $sorgu->execute([
        'bas' => $ayBasi->format('Y-m-d'),
        'son' => $ayBasi->format('Y-m-t'),
    ]);

    foreach ($sorgu->fetchAll() as $satir) {
        $menu[(string) $satir['tarih']] = $satir;
    }

    // İstenen ayda menü yoksa en son yayınlanan ayı göster.
    if ($menu === []) {
        $sonTarih = $pdo->query('SELECT MAX(tarih) FROM yemek_menuleri')->fetchColumn();

        if ($sonTarih !== false && $sonTarih !== null) {
            $sonAy = new DateTimeImmutable((string) $sonTarih);

            if ($sonAy->format('Y-m') !== $ayBasi->format('Y-m')) {
                $ayBasi = $sonAy->setTime(0, 0)->modify('first day of this month');
                $uyari  = 'İstenen ay için menü yayınlanmamış; en son yayınlanan ay gösteriliyor.';

                $sorgu->execute([
                    'bas' => $ayBasi->format('Y-m-d'),
                    'son' => $ayBasi->format('Y-m-t'),
                ]);

                foreach ($sorgu->fetchAll() as $satir) {
                    $menu[(string) $satir['tarih']] = $satir;
                }
            }
        }
    }
} catch (Throwable $hata) {
    $hataMesaji = $hata->getMessage();
}

$ayMetni   = AYLAR[(int) $ayBasi->format('n')] . ' ' . $ayBasi->format('Y');
$bugun     = date('Y-m-d');
$gunSayisi = (int) $ayBasi->format('t');
$bosHane   = (int) $ayBasi->format('N') - 1;   // Pazartesi = 1

$oncekiAy = $ayBasi->modify('-1 month')->format('Y-m');
$sonrakiAy = $ayBasi->modify('+1 month')->format('Y-m');

$menuGunSayisi = count($menu);
$ortalamaKcal  = 0;

foreach ($menu as $satir) {
    $ortalamaKcal += (int) ($satir['toplam_kcal'] ?? 0);
}

$ortalamaKcal = $menuGunSayisi > 0 ? (int) round($ortalamaKcal / $menuGunSayisi) : 0;
$bugunMenu    = $menu[$bugun] ?? null;

$sayfaBaslik = 'Yemekhane';
$aktifMenu   = 'yemek';

require __DIR__ . '/templates/header.php';
?>

<div class="sayfa-basligi">
    <div>
        <h1>Yemekhane Menüsü</h1>
        <p><?= e($ayMetni) ?> · <?= e((string) $menuGunSayisi) ?> günlük menü yayınlandı.</p>
    </div>

    <div class="yt-gezinme">
        <a class="dugme dugme-hayalet dugme-kucuk" href="<?= e(url('yemek.php?ay=' . $oncekiAy)) ?>">‹ Önceki ay</a>
        <a class="dugme dugme-hayalet dugme-kucuk" href="<?= e(url('yemek.php')) ?>">Bu ay</a>
        <a class="dugme dugme-hayalet dugme-kucuk" href="<?= e(url('yemek.php?ay=' . $sonrakiAy)) ?>">Sonraki ay ›</a>
    </div>
</div>

<?php if ($hataMesaji !== null): ?>
    <div class="uyari uyari-hata">
        <span class="uyari-ikon">✕</span>
        <span>Veritabanı bağlantısı kurulamadı: <?= e($hataMesaji) ?></span>
    </div>
<?php endif; ?>

<?php if ($uyari !== null): ?>
    <div class="uyari uyari-bilgi">
        <span class="uyari-ikon">i</span>
        <span><?= e($uyari) ?></span>
    </div>
<?php endif; ?>

<?php if ($bugunMenu !== null): ?>
    <section class="kart yt-bugun-kart">
        <div class="kart-baslik">
            <h3>Bugünün Menüsü</h3>
            <span class="rozet rozet-vurgu">
                <?= e(tarih_tr($bugun)) ?>
                <?php if (!empty($bugunMenu['toplam_kcal'])): ?>
                    · <?= e((string) $bugunMenu['toplam_kcal']) ?> kcal
                <?php endif; ?>
            </span>
        </div>

        <div class="izgara izgara-4" style="gap:12px">
            <?php
            $bugunKalemler = [
                ['Çorba', $bugunMenu['corba'], $bugunMenu['corba_kcal']],
                ['Ana Yemek', $bugunMenu['ana_yemek'], $bugunMenu['ana_kcal']],
                ['Yardımcı Yemek', $bugunMenu['yardimci_yemek'], $bugunMenu['yardimci_kcal']],
                ['Tatlı / Salata', $bugunMenu['tatli_salata'], $bugunMenu['ek_kcal']],
            ];
            ?>
            <?php foreach ($bugunKalemler as [$etiket, $ad, $kcal]): ?>
                <?php if ($ad === null || $ad === ''): ?><?php continue; ?><?php endif; ?>
                <div class="yt-kalem">
                    <div class="yt-kalem-etiket"><?= e($etiket) ?></div>
                    <div class="yt-kalem-ad"><?= e($ad) ?></div>
                    <?php if ($kcal !== null): ?>
                        <div class="metin-silik metin-kucuk"><?= e((string) $kcal) ?> kcal</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="kart">
    <div class="kart-baslik">
        <h3><?= e($ayMetni) ?> Takvimi</h3>
        <?php if ($ortalamaKcal > 0): ?>
            <span class="rozet">Ortalama <?= e((string) $ortalamaKcal) ?> kcal</span>
        <?php endif; ?>
    </div>

    <?php if ($menuGunSayisi === 0): ?>
        <div class="bos-durum">
            Bu ay için yemek menüsü bulunmuyor. Menü, yönetici panelinden
            "Veri Senkronizasyonu" çalıştırıldığında güncellenir.
        </div>
    <?php else: ?>
        <div class="yt-takvim" role="table" aria-label="<?= e($ayMetni) ?> yemek menüsü">
            <div class="yt-baslik-satiri" role="row">
                <?php foreach (GUNLER as $gun): ?>
                    <div class="yt-baslik-hucre" role="columnheader"><?= e($gun) ?></div>
                <?php endforeach; ?>
            </div>

            <div class="yt-izgara">
                <?php for ($i = 0; $i < $bosHane; $i++): ?>
                    <div class="yt-hucre yt-hucre-bos" aria-hidden="true"></div>
                <?php endfor; ?>

                <?php for ($gun = 1; $gun <= $gunSayisi; $gun++): ?>
                    <?php
                    $tarih = $ayBasi->setDate((int) $ayBasi->format('Y'), (int) $ayBasi->format('n'), $gun)
                        ->format('Y-m-d');
                    $satir   = $menu[$tarih] ?? null;
                    $sinif   = 'yt-hucre';
                    $sinif  .= $satir === null ? ' yt-hucre-yok' : '';
                    $sinif  .= $tarih === $bugun ? ' yt-hucre-bugun' : '';
                    ?>
                    <div class="<?= e($sinif) ?>" role="cell">
                        <div class="yt-gun">
                            <strong><?= e((string) $gun) ?></strong>
                            <span class="metin-silik"><?= e(GUNLER[(int) date('N', strtotime($tarih)) - 1]) ?></span>
                        </div>

                        <?php if ($satir === null): ?>
                            <div class="yt-yok">Menü yok</div>
                        <?php else: ?>
                            <ul class="yt-liste">
                                <?php if (!empty($satir['corba'])): ?>
                                    <li><span class="yt-etiket">Çorba</span><?= e($satir['corba']) ?></li>
                                <?php endif; ?>
                                <?php if (!empty($satir['ana_yemek'])): ?>
                                    <li class="yt-ana"><span class="yt-etiket">Ana</span><?= e($satir['ana_yemek']) ?></li>
                                <?php endif; ?>
                                <?php if (!empty($satir['yardimci_yemek'])): ?>
                                    <li><span class="yt-etiket">Yardımcı</span><?= e($satir['yardimci_yemek']) ?></li>
                                <?php endif; ?>
                                <?php if (!empty($satir['tatli_salata'])): ?>
                                    <li><span class="yt-etiket">Tatlı</span><?= e($satir['tatli_salata']) ?></li>
                                <?php endif; ?>
                            </ul>

                            <?php if (!empty($satir['toplam_kcal'])): ?>
                                <div class="yt-kcal"><?= e((string) $satir['toplam_kcal']) ?> kcal</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="form-ipucu" style="margin-top:14px">
            Menü, Ankara Üniversitesi Sağlık, Kültür ve Spor Daire Başkanlığı'nın aylık menü
            dosyasından otomatik olarak alınır. Kalori değerleri bilgilendirme amaçlıdır.
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
