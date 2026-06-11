<?php

declare(strict_types=1);

namespace Honeypot;

/** Bloc robots.txt prêt à coller ou fusionner. */
final class RobotsBuilder
{
	/** @var Config */
	private $config;

	public function __construct(Config $config)
	{
		$this->config = $config;
	}

	public function block(): string
	{
		$p   = trim($this->config->routePrefix, '/');
		$url = rtrim($this->config->baseUrl, '/') . $this->config->basePath . '/' . $p;

		return <<<TXT
# ── honeypot-corpus ({$p}) — coller dans robots.txt ──
# Public : index, maze, read, glossary, about, feed
Allow: /{$p}/index
Allow: /{$p}/maze
Allow: /{$p}/read
Allow: /{$p}/glossary
Allow: /{$p}/about
Allow: /{$p}/feed
Disallow: /{$p}/admin
Disallow: /{$p}/help
Disallow: /{$p}/compose
Disallow: /{$p}/ingest
Disallow: /{$p}/preview_maze
Disallow: /{$p}/publish_maze
Disallow: /{$p}/del_maze
# Sitemap dédié optionnel :
# Sitemap: {$url}/sitemap.xml

TXT;
	}
}
