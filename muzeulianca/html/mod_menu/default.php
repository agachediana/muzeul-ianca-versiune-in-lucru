<?php
/*
  Meniul principal (inlocuieste afisarea standard a modulului mod_menu)

  Elementele de pe primul nivel care au si sub-submeniuri devin automat un
  meniu mai lat (de exemplu Despre, Muzeul in imagini). Se poate forta asta
  punand clasa mega in campul Link Class al elementului de meniu.

  Variabilele vin de la mod_menu: $list, $path, $active_id, $default_id, $params
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// „Muzeul pe scurt” (cartea muzeului) e doar in romana: in celelalte limbi nu apare in meniul de sus
// (ramane in subsol), ca pe muzeu.savingdog.win
if (mi_limba() !== 'ro') {
	$list = array_values($list);
	foreach ($list as $k => $it) {
		if ($it->alias === 'muzeul-pe-scurt' && !$it->deeper) {
			// daca era ultimul din submeniu, inchiderea submeniului trece la elementul dinainte
			if ($it->shallower && $k > 0) {
				$list[$k - 1]->shallower  = true;
				$list[$k - 1]->level_diff = $it->level_diff;
			}
			unset($list[$k]);
		}
	}
}

// nivelul de baza al meniului, de obicei 1
$base = $list ? (int) reset($list)->level : 1;

// elementele de pe primul nivel care au nepoti primesc meniul lat
$mega = [];
foreach ($list as $item) {
	if ((int) $item->level >= $base + 2 && isset($item->tree[$base - 1])) {
		$mega[$item->tree[$base - 1]] = true;
	}
}

$chev = '<svg class="nav__chev" aria-hidden="true"><use href="#i-chev"/></svg>';
?>
<ul class="nav__list">
<?php foreach ($list as $i => $item) :
	$itemParams = $item->getParams();
	$isTop      = (int) $item->level === $base;
	$isCurrent  = $item->id == $active_id
		|| ($item->type === 'alias' && $itemParams->get('aliasoptions') == $active_id);
	$isActive   = in_array($item->id, $path);
	$anchorCss  = trim((string) $itemParams->get('menu-anchor_css', ''));
	$hasSub     = (bool) $item->deeper;

	$classes = [$isTop ? 'nav__item' : 'nav__subitem', 'item-' . $item->id];
	if ($hasSub && $isTop) {
		$classes[] = 'has-sub';
	}
	if ($isTop && (!empty($mega[$item->id]) || preg_match('/\bmega\b/', $anchorCss))) {
		$classes[] = 'nav__item--mega';
	}
	if ($isActive) {
		$classes[] = 'is-active';
	}

	// linkul (separatoarele si titlurile de grup nu au)
	// titlul in limba paginii (tradus automat, vezi partials/limba.php)
	$title  = mi_tr('meniu', (int) $item->id, 'title', $item->title);
	$href   = in_array($item->type, ['separator', 'heading'], true) ? '' : $item->flink;
	$target = $href !== '' && (int) $item->browserNav === 1 ? ' target="_blank" rel="noopener"' : '';
	$aria   = $isCurrent ? ' aria-current="page"' : '';

	echo '<li class="' . $e(implode(' ', $classes)) . '">';

	if ($isTop) {
		// elementele cu submeniu sunt butoane, submeniul se deschide la hover sau click
		if ($hasSub) {
			echo '<button class="nav__link" type="button" aria-expanded="false">' . $e($title) . ' ' . $chev . '</button>';
		} else {
			echo '<a class="nav__link" href="' . $e($href) . '"' . $target . $aria . '>' . $e($title) . '</a>';
		}
	} elseif ($href === '') {
		echo '<a role="presentation">' . $e($title) . '</a>';
	} else {
		echo '<a href="' . $e($href) . '"' . $target . $aria . '>' . $e($title) . '</a>';
	}

	if ($item->deeper) {
		echo '<ul class="nav__sub">';
	} elseif ($item->shallower) {
		echo '</li>';
		echo str_repeat('</ul></li>', $item->level_diff);
	} else {
		echo '</li>';
	}
endforeach; ?>
</ul>
