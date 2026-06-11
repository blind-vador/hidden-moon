<?php

declare(strict_types=1);

/**
 * Chargement sans Composer (copier packages/honeypot/ dans n'importe quel projet).
 */
spl_autoload_register(static function (string $class): void {
	if (strpos($class, 'Honeypot\\') !== 0) {
		return;
	}
	$relative = str_replace('\\', '/', substr($class, strlen('Honeypot\\')));
	$file     = __DIR__ . '/src/' . $relative . '.php';
	if (is_file($file)) {
		require $file;
	}
});
