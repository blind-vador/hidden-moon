<?php

declare(strict_types=1);

namespace Honeypot;

use PDO;

/** Génère des entrées urlset pour sitemap.xml (tableau loc/lastmod/changefreq/priority). */
final class SitemapBuilder
{
	/** @var PDO */
	private $pdo;
	/** @var Config */
	private $config;

	public function __construct(PDO $pdo, Config $config)
	{
		$this->pdo    = $pdo;
		$this->config = $config;
	}

	/** @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}> */
	public function entries(): array
	{
		$today = date('Y-m-d');
		$base  = rtrim($this->config->baseUrl, '/');
		$out   = [];

		foreach (['index', 'about', 'glossary', 'feed'] as $action) {
			$out[] = $this->entry($base . $this->config->url($action), $today, 'weekly', '0.5');
		}

		$labTable  = $this->config->table('labyrinth');
		$nodeTable = $this->config->table('node');

		try {
			$labs = $this->pdo->query("SELECT lab_slug, lab_published_at FROM {$labTable} WHERE lab_status = 1");
			foreach ($labs as $lab) {
				$out[] = $this->entry(
					$base . $this->config->url('maze', ['lab' => $lab['lab_slug']]),
					$this->xmlDate($lab['lab_published_at'] ?? $today),
					'weekly',
					'0.6'
				);
			}
			$nodes = $this->pdo->query(
				"SELECT lab.lab_slug, n.nod_slug, n.nod_published_at
				 FROM {$nodeTable} n
				 JOIN {$labTable} lab ON lab.lab_id = n.nod_lab_id
				 WHERE n.nod_status = 1 AND lab.lab_status = 1
				 ORDER BY n.nod_published_at DESC LIMIT 2000"
			);
			foreach ($nodes as $row) {
				$out[] = $this->entry(
					$base . $this->config->url('read', ['lab' => $row['lab_slug'], 'node' => $row['nod_slug']]),
					$this->xmlDate($row['nod_published_at'] ?? $today),
					'monthly',
					'0.55'
				);
			}
		} catch (\Throwable $e) {
			// Tables absentes : retourne seulement les pages statiques.
		}
		return $out;
	}

	public function renderXml(): string
	{
		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ($this->entries() as $e) {
			$xml .= "  <url>\n";
			$xml .= '    <loc>' . htmlspecialchars($e['loc'], ENT_XML1) . "</loc>\n";
			$xml .= '    <lastmod>' . $e['lastmod'] . "</lastmod>\n";
			$xml .= '    <changefreq>' . $e['changefreq'] . "</changefreq>\n";
			$xml .= '    <priority>' . $e['priority'] . "</priority>\n";
			$xml .= "  </url>\n";
		}
		$xml .= '</urlset>';
		return $xml;
	}

	private function entry(string $loc, string $lastmod, string $freq, string $prio): array
	{
		return ['loc' => $loc, 'lastmod' => $lastmod, 'changefreq' => $freq, 'priority' => $prio];
	}

	private function xmlDate(?string $date): string
	{
		if ($date === null || $date === '') {
			return date('Y-m-d');
		}
		$ts = strtotime($date);
		return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
	}
}
