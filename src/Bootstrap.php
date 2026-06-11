<?php

declare(strict_types=1);

namespace Honeypot;

use PDO;

/** Point d'entrée global pour hôte monolithique (Prismalab, etc.). */
final class Bootstrap
{
	private static ?Config $config = null;
	private static ?PDO $pdo = null;
	private static ?Repository $repository = null;

	/** @param array<string, mixed> $options */
	public static function init(array $options): void
	{
		self::$config = Config::fromArray($options);
		if (isset($options['pdo']) && $options['pdo'] instanceof PDO) {
			self::$pdo = $options['pdo'];
		}
	}

	public static function config(): Config
	{
		if (self::$config === null) {
			throw new \RuntimeException('Honeypot\\Bootstrap::init() must be called first.');
		}
		return self::$config;
	}

	public static function pdo(): PDO
	{
		if (self::$pdo === null) {
			throw new \RuntimeException('Honeypot PDO not configured.');
		}
		return self::$pdo;
	}

	public static function repository(): Repository
	{
		if (self::$repository === null) {
			self::$repository = new Repository(self::pdo(), self::config());
		}
		return self::$repository;
	}

	/** Raccourci Prismalab : SITE_URL, BASE_PATH, hmoon_, hidden_moon. */
	public static function initPrismalab(PDO $pdo): void
	{
		self::init([
			'pdo'           => $pdo,
			'site_name'     => defined('SITE_NOM') ? SITE_NOM : 'Site',
			'base_url'      => defined('SITE_URL') ? SITE_URL : '',
			'base_path'     => defined('BASE_PATH') ? BASE_PATH : '',
			'route_prefix'  => 'hidden_moon',
			'table_prefix'  => 'hmoon_',
		]);
	}

	public static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}
}
