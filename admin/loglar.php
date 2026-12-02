<?php

declare(strict_types=1);

/**
 * Yönetici paneli - işlem logları ve giriş denemeleri.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';

Auth::rolGerekli(['yonetici']);

$sekme = (string) ($_GET['sekme'] ?? 'islem');

if (!in_array($sekme, ['islem', 'giris'], true)) {
    $sekme = 'islem';
}

$arama = trim((string) ($_GET['q'] ?? ''));
$tablo = (string) ($_GET['tablo'] ?? '');
$durum = (string) ($_GET['durum'] ?? '');
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$limit = 25;
$offset = ($sayfa - 1) * $limit;

if (!in_array($durum, ['', 'basarili', 'basarisiz'], true)) {
    $durum = '';
}

if ($sekme === 'giris') {
    [$kayitlar, $toplam] = Yonetici::girisDenemeleri($arama, $durum, $limit, $offset);
} else {
    [$kayitlar, $toplam] = Yonetici::loglar($arama, $tablo, $limit, $offset);
}

$ozet        = Yonetici::girisOzeti();
$sayfaSayisi = max(1, (int) ceil($toplam / $limit));

$sayfaBaslik = 'İşlem Logları';
$aktifMenu   = 'panel';
$panelAktif  = 'loglar';

/** Sayfalama bağlantısı için ortak sorgu dizesi. */
$sorguDizesi = static function (int $hedefSayfa) use ($sekme, $arama, $tablo, $durum): string {
    $parcalar = ['sekme=' . rawurlencode($sekme), 'sayfa=' . $hedefSayfa];

    if ($arama !== '') {
        $parcalar[] = 'q=' . rawurlencode($arama);
    }

    if ($sekme === 'giris') {
        if ($durum !== '') {
            $parcalar[] = 'durum=' . rawurlencode($durum);
        }
    } elseif ($tablo !== '') {
        $parcalar[] = 'tablo=' . rawurlencode($tablo);
    }

    return implode('&', $parcalar);
};

require dirname(__DIR__) . '/templates/admin_bas.php';
?>

<div class="sayfa-basligi">
    <div>
        <h1>İşlem Logları</h1>
        <p>
            <?= e((string) $toplam) ?> kayıt · sayfa <?= e((string) $sayfa) ?> / <?= e((string) $sayfaSayisi) ?>
            <?php if ($sekme === 'giris'): ?>
                · son 24 saatte <strong><?= e((string) $ozet['son24_basarisiz']) ?></strong> başarısız giriş
            <?php endif; ?>
        </p>
    </div>
</div>

<nav class="sekme-cubugu" aria-label="Log sekmeleri">
    <a class="sekme <?= $sekme === 'islem' ? 'aktif' : '' ?>"
       href="<?= e(url('admin/loglar.php?sekme=islem')) ?>">
        İşlem Kayıtları
    </a>
    <a class="sekme <?= $sekme === 'giris' ? 'aktif' : '' ?>"
       href="<?= e(url('admin/loglar.php?sekme=giris')) ?>">
        Giriş Denemeleri
        <?php if ($ozet['son24_basarisiz'] > 0): ?>
            <span class="sekme-sayi"><?= e((string) $ozet['son24_basarisiz']) ?></span>
        <?php endif; ?>
    </a>
</nav>

<?php if ($sekme === 'giris'): ?>
    <div class="izgara izgara-4" style="gap:12px;margin-bottom:16px">
        <div class="kart" style="margin:0">
            <div class="metin-silik metin-kucuk">Son 24 saat · başarısız</div>
            <div style="font-size:24px;font-weight:700;margin-top:4px;color:var(--hata)">
                <?= e((string) $ozet['son24_basarisiz']) ?>
            </div>
        </div>
        <div class="kart" style="margin:0">
            <div class="metin-silik metin-kucuk">Son 24 saat · başarılı</div>
            <div style="font-size:24px;font-weight:700;margin-top:4px;color:var(--basari)">
                <?= e((string) $ozet['son24_basarili']) ?>
            </div>
        </div>
        <div class="kart" style="margin:0">
            <div class="metin-silik metin-kucuk">Toplam başarısız</div>
            <div style="font-size:24px;font-weight:700;margin-top:4px">
                <?= e((string) $ozet['toplam_basarisiz']) ?>
            </div>
        </div>
        <div class="kart" style="margin:0">
            <div class="metin-silik metin-kucuk">Farklı IP (başarısız)</div>
            <div style="font-size:24px;font-weight:700;margin-top:4px">
                <?= e((string) $ozet['farkli_ip']) ?>
            </div>
        </div>
    </div>

    <form class="filtre-cubuk" method="get" action="<?= e(url('admin/loglar.php')) ?>">
        <input type="hidden" name="sekme" value="giris">
        <div class="filtre-alan">
            <label class="form-etiket" for="q">Ara</label>
            <input class="form-girdi" id="q" name="q" value="<?= e($arama) ?>"
                   placeholder="E-posta veya IP">
        </div>
        <div class="filtre-alan">
            <label class="form-etiket" for="durum">Durum</label>
            <select class="form-girdi" id="durum" name="durum">
                <option value="">Tümü</option>
                <option value="basarisiz" <?= $durum === 'basarisiz' ? 'selected' : '' ?>>Başarısız</option>
                <option value="basarili" <?= $durum === 'basarili' ? 'selected' : '' ?>>Başarılı</option>
            </select>
        </div>
        <div class="filtre-eylem">
            <button class="dugme dugme-birincil dugme-kucuk" type="submit">Filtrele</button>
            <a class="dugme dugme-hayalet dugme-kucuk" href="<?= e(url('admin/loglar.php?sekme=giris')) ?>">Sıfırla</a>
        </div>
    </form>

    <section class="kart">
        <div class="kart-baslik"><h3>Giriş Denemeleri</h3></div>

        <?php if ($kayitlar === []): ?>
            <div class="bos-durum">Eşleşen giriş denemesi yok.</div>
        <?php else: ?>
            <div class="tablo-sarmal">
                <table class="tablo">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>E-posta</th>
                            <th class="gizle-mobil">Kullanıcı</th>
                            <th>Durum</th>
                            <th class="gizle-mobil">IP</th>
                            <th class="metin-sag">Zaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kayitlar as $g): ?>
                            <tr>
                                <td><?= e((string) $g['id']) ?></td>
                                <td><strong><?= e($g['eposta']) ?></strong></td>
                                <td class="metin-kucuk gizle-mobil">
                                    <?= e(trim((string) ($g['kim'] ?? '')) !== '' ? trim((string) $g['kim']) : '—') ?>
                                </td>
                                <td>
                                    <?php if ((int) $g['basarili'] === 1): ?>
                                        <span class="rozet rozet-basari">Başarılı</span>
                                    <?php else: ?>
                                        <span class="rozet rozet-hata">Başarısız</span>
                                    <?php endif; ?>
                                </td>
                                <td class="metin-kucuk gizle-mobil"><?= e($g['ip']) ?></td>
                                <td class="metin-sag sayi"><?= e(date('d.m.Y H:i', strtotime((string) $g['zaman']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <form class="filtre-cubuk" method="get" action="<?= e(url('admin/loglar.php')) ?>">
        <input type="hidden" name="sekme" value="islem">
        <div class="filtre-alan">
            <label class="form-etiket" for="q">Ara</label>
            <input class="form-girdi" id="q" name="q" value="<?= e($arama) ?>"
                   placeholder="İşlem, kişi veya IP">
        </div>
        <div class="filtre-alan">
            <label class="form-etiket" for="tablo">Tablo</label>
            <select class="form-girdi" id="tablo" name="tablo">
                <option value="">Tümü</option>
                <?php foreach (Yonetici::logTablolari() as $t): ?>
                    <option value="<?= e($t) ?>" <?= $tablo === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filtre-eylem">
            <button class="dugme dugme-birincil dugme-kucuk" type="submit">Filtrele</button>
            <a class="dugme dugme-hayalet dugme-kucuk" href="<?= e(url('admin/loglar.php')) ?>">Sıfırla</a>
        </div>
    </form>

    <section class="kart">
        <div class="kart-baslik"><h3>Kayıtlar</h3></div>

        <?php if ($kayitlar === []): ?>
            <div class="bos-durum">Eşleşen işlem kaydı yok.</div>
        <?php else: ?>
            <div class="tablo-sarmal">
                <table class="tablo">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>İşlem</th>
                            <th>Kim</th>
                            <th class="gizle-mobil">Tablo</th>
                            <th class="gizle-mobil">Kayıt ID</th>
                            <th class="gizle-mobil">IP</th>
                            <th class="metin-sag">Zaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kayitlar as $l): ?>
                            <tr>
                                <td><?= e((string) $l['id']) ?></td>
                                <td><strong><?= e($l['islem']) ?></strong></td>
                                <td class="metin-kucuk gizle-mobil"><?= e(trim((string) $l['kim'])) ?></td>
                                <td class="metin-kucuk gizle-mobil"><?= e($l['tablo_adi'] ?? '—') ?></td>
                                <td class="metin-kucuk sayi gizle-mobil"><?= e($l['kayit_id'] === null ? '—' : (string) $l['kayit_id']) ?></td>
                                <td class="metin-kucuk gizle-mobil"><?= e($l['ip'] ?? '—') ?></td>
                                <td class="metin-sag sayi"><?= e(date('d.m.Y H:i', strtotime((string) $l['zaman']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($sayfaSayisi > 1): ?>
    <div class="sayfalama" style="margin-top:12px;display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
        <?php for ($s = 1; $s <= $sayfaSayisi; $s++): ?>
            <a class="dugme dugme-hayalet dugme-kucuk <?= $s === $sayfa ? 'dugme-birincil' : '' ?>"
               href="<?= e(url('admin/loglar.php?' . $sorguDizesi($s))) ?>">
                <?= e((string) $s) ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/templates/admin_son.php'; ?>
