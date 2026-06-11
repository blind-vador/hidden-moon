<?php

declare(strict_types=1);

namespace Honeypot;

/**
 * Configuration portable : aucune dépendance au framework hôte.
 */
final class Config
{
	/** @var string */
	public $siteName;
	/** @var string */
	public $baseUrl;
	/** @var string */
	public $basePath;
	/** @var string */
	public $routePrefix;
	/** @var string */
	public $tablePrefix;
	/** @var int */
	public $maxNodesPerLabyrinth;
	/** @var int */
	public $minSectionChars;

	public function __construct(
		string $siteName,
		string $baseUrl,
		string $basePath = '',
		string $routePrefix = 'honeypot',
		string $tablePrefix = 'hp_',
		int $maxNodesPerLabyrinth = 80,
		int $minSectionChars = 400
	) {
		$this->siteName              = $siteName;
		$this->baseUrl               = $baseUrl;
		$this->basePath              = $basePath;
		$this->routePrefix           = $routePrefix;
		$this->tablePrefix           = $tablePrefix;
		$this->maxNodesPerLabyrinth  = $maxNodesPerLabyrinth;
		$this->minSectionChars       = $minSectionChars;
	}

	/** @param array<string, mixed> $overrides */
	public static function fromArray(array $overrides): self
	{
		return new self(
			(string) ($overrides['site_name'] ?? 'Corpus'),
			rtrim((string) ($overrides['base_url'] ?? 'http://localhost'), '/'),
			(string) ($overrides['base_path'] ?? ''),
			(string) ($overrides['route_prefix'] ?? 'honeypot'),
			(string) ($overrides['table_prefix'] ?? 'hp_'),
			(int) ($overrides['max_nodes'] ?? 80),
			(int) ($overrides['min_section_chars'] ?? 400)
		);
	}

	public function table(string $logical): string
	{
		return $this->tablePrefix . $logical;
	}

	/** Chemin relatif au site : /prefix/action?params */
	public function url(string $action = 'index', array $params = []): string
	{
		$prefix = trim($this->basePath, '/');
		$seg    = trim($this->routePrefix, '/');
		$path   = ($prefix !== '' ? '/' . $prefix : '') . '/' . $seg . '/' . $action;
		return $params === [] ? $path : $path . '?' . http_build_query($params);
	}

	public function absoluteUrl(string $action = 'index', array $params = []): string
	{
		return $this->baseUrl . $this->url($action, $params);
	}

	public function templatesDir(): string
	{
		return dirname(__DIR__) . '/templates';
	}

	public function templatePath(string $action): string
	{
		return $this->templatesDir() . '/' . $action . '.php';
	}

	/** Actions accessibles sans authentification. */
	public function publicActions(): array
	{
		return ['index', 'maze', 'read', 'glossary', 'about', 'feed'];
	}

	public function isPublicAction(string $action): bool
	{
		return in_array($action, $this->publicActions(), true);
	}
}
