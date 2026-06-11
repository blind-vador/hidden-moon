<?php
/**
 * Copier en config.php et adapter.
 * Sous-site autonome hidden-moon.
 */
return [
	'site_name'    => 'Mon corpus',
	'base_url'     => 'https://corpus.example.org',
	'base_path'    => '',
	'route_prefix' => 'hidden_moon',
	'table_prefix' => 'hmoon_',

	'db' => [
		'host' => '127.0.0.1',
		'name' => 'hidden_moon',
		'user' => 'root',
		'pass' => '',
	],

	'admin_password' => 'change-me',
];
