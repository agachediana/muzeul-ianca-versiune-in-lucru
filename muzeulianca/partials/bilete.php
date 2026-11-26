<?php
/*
  Secțiunea „Bilete” de pe Vizită și bilete (#bilete): prețurile, ce include, valabilitatea, cine vinde,
  returul, nemulțumirile, butonul spre Booktes. Textul stă în bilete-text.html (același și în copia
  statică); prețurile vin din setarea temei „Prețurile biletelor”, aceeași pe care o citește asistentul.
  Elementele data-muzeu sunt întrebări pentru muzeu și nu apar pe site.
  Se include din html/com_content/article/vizita.php; are nevoie de $params, $e și $bilete.
*/

defined('_JEXEC') or die;

$randuri = '';
foreach (preg_split('/\R/u', (string) $params->get('preturi', '')) as $r) {
	if (preg_match('/^([^:]+):\s*(.+)$/u', trim($r), $m) && str_contains($m[2], 'lei')) {
		$randuri .= '<tr><th scope="row">' . $e(trim($m[1])) . '</th><td>' . $e(trim($m[2])) . '</td></tr>';
	}
}

if ($randuri !== '' && $bilete !== '' && is_file(__DIR__ . '/bilete-text.html')) {
	$cif  = trim((string) $params->get('cif', ''));
	$text = (string) file_get_contents(__DIR__ . '/bilete-text.html');
	$text = preg_replace('/<!--.*?-->/su', '', $text);
	$text = preg_replace('#<(p|li|span|tr|div)\b[^>]*\sdata-muzeu\b[^>]*>.*?</\1>#su', '', $text);
	$text = strtr($text, ['{{PRETURI}}' => $randuri, '{{CIF}}' => $cif !== '' ? ', CIF ' . $e($cif) : '', '{{BILETE}}' => $e($bilete)]);
	$l    = mi_limba();
	$titlu = ['ro' => 'Bilete', 'en' => 'Tickets', 'fr' => 'Billets', 'de' => 'Eintrittskarten', 'es' => 'Entradas'][$l] ?? 'Bilete';
	$nota  = ['en' => 'The ticket conditions are available in Romanian.', 'fr' => 'Les conditions des billets sont disponibles en roumain.', 'de' => 'Die Bedingungen für die Eintrittskarten sind auf Rumänisch verfügbar.', 'es' => 'Las condiciones de las entradas están disponibles en rumano.'][$l] ?? '';
	$this->document->getWebAssetManager()->registerAndUseStyle('template.muzeulianca.legal', 'media/templates/site/muzeulianca/css/muzeu-legal.css');
	?>
	<section class="mi-bilete" id="bilete" aria-labelledby="bilete-titlu">
		<div class="wrap"><div class="mi-bilete__card">
			<h2 id="bilete-titlu"><?php echo $e($titlu); ?></h2>
			<?php if ($nota) : ?>
				<p class="mi-legal-limba" lang="<?php echo $e($l); ?>"><?php echo $e($nota); ?></p>
				<div lang="ro"><?php echo trim($text); ?></div>
			<?php else : ?>
				<?php echo trim($text); ?>
			<?php endif; ?>
		</div></div>
	</section>
	<?php
}
