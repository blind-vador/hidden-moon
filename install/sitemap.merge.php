<?php
/**
 * Exemple : fusionner les URLs hidden-moon dans le sitemap du site hôte.
 *
 *   require '/chemin/vers/hidden-moon/bootstrap.php';
 *   $entries = require '/chemin/vers/hidden-moon/install/sitemap.merge.php';
 *   foreach ($entries as $e) { $urls[] = formatUrlEntry($e); }
 */
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

/** @var PDO $pdo — fourni par le site hôte */
/** @var array<string, mixed> $honeypotConfig */

$cfg = \Honeypot\Config::fromArray($honeypotConfig ?? [
	'site_name'     => 'Site',
	'base_url'      => 'https://example.org',
	'base_path'     => '',
	'route_prefix'  => 'hidden_moon',
	'table_prefix'  => 'hmoon_',
]);

return (new \Honeypot\SitemapBuilder($pdo, $cfg))->entries();
