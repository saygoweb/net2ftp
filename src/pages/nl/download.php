<?php
/** @var callable $h @var callable $url @var array $site @var string $app @var string $version */
$L = [
    'file' => 'Bestand', 'size' => 'Grootte', 'date' => 'Datum',
    'check' => 'Controleer de download: %1$s (Linux), %2$s (macOS) of %3$s (Windows PowerShell) moet dezelfde waarde tonen.',
    'releases' => 'Alle versies', 'source' => 'Broncode',
    'none' => 'Er is op deze server nog geen download gepubliceerd. Vraag het de beheerder:',
];
?>
<h1>Downloaden</h1>
<p class="pg-lead">Installeer <?= $h($app) ?> op uw eigen webserver, voor uw bedrijf, uw klanten of uzelf.
  Het is gratis en open source (GPL 2.0 of later). Huidige versie: <b dir="ltr"><?= $h($version) ?></b>.</p>
<?php require N2F_ROOT . '/src/pages/_shared/download_files.php'; ?>

<h2>Wat u nodig hebt</h2>
<table class="pg-table">
  <tbody>
    <tr><th>Webserver</th><td>Apache 2.4 (mod_php of PHP-FPM), of nginx met PHP-FPM</td></tr>
    <tr><th>PHP</th><td>8.1 of nieuwer, met de extensies ftp, curl, zip, mbstring, openssl of sodium (de meeste zijn standaard geïnstalleerd)</td></tr>
    <tr><th>Database</th><td>MySQL 5.7+ of MariaDB 10.3+ voor de logboeken (optioneel, maar aanbevolen)</td></tr>
    <tr><th>Schijfruimte</th><td>Ongeveer 5 MB voor de code, plus ruimte voor tijdelijke bestanden en deellinks</td></tr>
  </tbody>
</table>
<p>Ontbrekende extensies maken de installatie niet onbruikbaar: <?= $h($app) ?> vertelt precies wat er ontbreekt en de rest blijft werken.
  Zie <a href="<?= $h($url('install')) ?>">installeren</a>.</p>

<h2>Nieuw in <span dir="ltr"><?= $h($version) ?></span></h2>
<ul>
  <li>Daglimieten voor gegevens en servertijd, per bezoeker en per FTP-server, zodat de dienst eerlijk blijft voor iedereen.</li>
  <li>Automatische herkenning van massa-uploads (hetzelfde bestand naar veel servers), met automatische blokkering.</li>
  <li>Een nieuw beheerpaneel: dashboard, onderzoek van misbruikmeldingen, verbruik, blokkeringen, fouten en beveiligingsgebeurtenissen.</li>
  <li>Inloggen met twee factoren en vergrendeling voor de beheerder.</li>
  <li>Oude logboekregels en achtergebleven bestanden worden automatisch verwijderd.</li>
  <li>De informatiepagina's zijn beschikbaar in alle elf talen.</li>
</ul>
