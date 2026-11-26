<?php
/*
  Cele patru corpuri ale muzeului, folosite pe Acasa si pe pagina Tur virtual.
  Linkul turului 360 pentru fiecare corp se pune in setarile temei (tabul Vizită și tur).

  Se foloseste asa:
    $sectiuni = require __DIR__ . '/sectiuni.php';
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

return [
	['corp' => 'A', 'titlu' => mi_t('Artă și expoziții temporare'),               'text' => mi_t('Secția de artă, biblioteca și expoziția dedicată Marii Uniri.'),              'img' => 'images/muzeu/sectiuni/arta.jpg'],
	['corp' => 'B', 'titlu' => mi_t('Biserica, Armata, Școala și Viața Satului'), 'text' => mi_t('Piese de uz curent, unelte, costume populare și scoarțe.'),                  'img' => 'images/muzeu/sectiuni/biserica.jpg'],
	['corp' => 'C', 'titlu' => mi_t('Casa țărănească'),                           'text' => mi_t('Casă strămutată din satul Oprișenești, refăcută cu sprijinul Muzeului Brăilei.'), 'img' => 'images/muzeu/sectiuni/casa.jpg'],
	['corp' => 'D', 'titlu' => mi_t('Depozitul de unelte'),                       'text' => mi_t('Căruțe tradiționale pictate, cu motive specifice regiunii.'),                'img' => 'images/muzeu/sectiuni/unelte.jpg'],
];
