<?php
/**
 * Point d'entrée sous-site autonome.
 * Déployer ce dossier public/ comme racine web (+ le reste du dépôt hors web).
 */
declare(strict_types=1);

session_start();

require dirname(__DIR__) . '/bootstrap.php';

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
	http_response_code(500);
	echo 'Créez config.php depuis config.example.php';
	exit;
}
$cfg = require $configFile;

try {
	$pdo = new PDO(
		'mysql:host=' . $cfg['db']['host'] . ';dbname=' . $cfg['db']['name'] . ';charset=utf8mb4',
		$cfg['db']['user'],
		$cfg['db']['pass'],
		[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
	);
} catch (Throwable $e) {
	http_response_code(500);
	echo 'Base de données indisponible.';
	exit;
}

\Honeypot\Bootstrap::init(array_merge($cfg, ['pdo' => $pdo]));

$kernel = new \Honeypot\Kernel(\Honeypot\Bootstrap::config(), \Honeypot\Bootstrap::repository());

$adminPass = (string) ($cfg['admin_password'] ?? '');
$kernel->setRequireAdmin(static function () use ($adminPass): void {
	if ($adminPass === '') {
		http_response_code(403);
		exit('Admin désactivé.');
	}
	if (empty($_SESSION['hp_admin_ok'])) {
		if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['hp_login_pass'])) {
			if (hash_equals($adminPass, (string) $_POST['hp_login_pass'])) {
				$_SESSION['hp_admin_ok'] = 1;
				header('Location: ' . \Honeypot\Bootstrap::config()->url('admin'));
				exit;
			}
		}
		echo '<form method="post"><p><label>Mot de passe admin <input type="password" name="hp_login_pass"></label> <button>OK</button></p></form>';
		exit;
	}
});

$kernel->setRedirect(static function (string $action, array $params = []): void {
	header('Location: ' . \Honeypot\Bootstrap::config()->url($action, $params));
	exit;
});

$action = preg_replace('/[^a-z_]/', '', (string) ($_GET['a'] ?? 'index')) ?: 'index';
$kernel->dispatch($action);
