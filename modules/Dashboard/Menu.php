<?php
/**
 * Dashboard module Menu entries
 *
 * @uses $menu global var
 */

$menu['Dashboard']['admin'] = [
	'title' => _( 'Dashboard' ),
	'default' => 'Dashboard/Dashboard.php',
	'Dashboard/Dashboard.php' => _( 'Dashboard' ),
];

$menu['Dashboard']['teacher'] = [
	'title' => _( 'Dashboard' ),
	'default' => 'Dashboard/Dashboard.php',
	'Dashboard/Dashboard.php' => _( 'Dashboard' ),
];

$exceptions['Dashboard']['Dashboard/Dashboard.php'] = true;
