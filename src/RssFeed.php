<?php

declare(strict_types=1);

namespace Honeypot;

final class RssFeed
{
	/** @var Repository */
	private $repo;
	/** @var Config */
	private $config;

	public function __construct(Repository $repo, Config $config)
	{
		$this->repo   = $repo;
		$this->config = $config;
	}

	public function render(int $limit = 50): string
	{
		$items = [];
		foreach ($this->repo->listPublishedLabyrinths() as $lab) {
			foreach ($this->repo->listNodesForLabyrinth((int) $lab['lab_id'], true) as $node) {
				$items[] = [
					'title'    => $node['nod_title'] . ' — ' . $lab['lab_title'],
					'link'     => $this->config->absoluteUrl('read', [
						'lab' => $lab['lab_slug'], 'node' => $node['nod_slug'],
					]),
					'date'     => $node['nod_published_at'] ?? $lab['lab_published_at'],
					'abstract' => $node['nod_abstract'] ?? '',
				];
			}
		}
		usort($items, static fn ($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
		$items = array_slice($items, 0, $limit);

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<rss version=\"2.0\"><channel>\n";
		$xml .= '<title>' . htmlspecialchars($this->config->siteName . ' — corpus', ENT_XML1) . "</title>\n";
		$xml .= '<link>' . htmlspecialchars($this->config->absoluteUrl('index'), ENT_XML1) . "</link>\n";
		$xml .= "<description>Flux des textes publiés</description>\n";
		foreach ($items as $item) {
			$xml .= "<item>\n";
			$xml .= '<title>' . htmlspecialchars($item['title'], ENT_XML1) . "</title>\n";
			$xml .= '<link>' . htmlspecialchars($item['link'], ENT_XML1) . "</link>\n";
			$xml .= '<pubDate>' . htmlspecialchars(gmdate('D, d M Y H:i:s', strtotime($item['date'] ?: 'now')) . ' GMT', ENT_XML1) . "</pubDate>\n";
			$xml .= '<description>' . htmlspecialchars($item['abstract'], ENT_XML1) . "</description>\n";
			$xml .= "</item>\n";
		}
		return $xml . "</channel></rss>";
	}
}
