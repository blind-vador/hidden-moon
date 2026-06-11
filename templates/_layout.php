<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= \Honeypot\Bootstrap::e($hp->siteName) ?></title>
	<link rel="alternate" type="application/rss+xml" href="<?= \Honeypot\Bootstrap::e($hp->url('feed')) ?>" title="RSS corpus">
	<style>
		.hp-lead { max-width: 42rem; line-height: 1.5; }
		.hp-admin-nav { margin: 1rem 0; }
		.hp-notice { padding: 0.5rem 0.75rem; background: #e8f5e9; border-left: 3px solid #2e7d32; }
		.hp-error { color: #b71c1c; }
		.hp-compose-form fieldset { margin: 1.25rem 0; padding: 1rem; border: 1px solid #ccc; }
		.hp-compose-form legend { font-weight: bold; padding: 0 0.25rem; }
		.hp-compose-form small { color: #555; display: block; margin-top: 0.25rem; }
		.hp-table { width: 100%; max-width: 48rem; border-collapse: collapse; }
		.hp-preview-list .hp-preview-body { margin: 0.5rem 0 1.5rem; padding: 0.75rem; background: #fafafa; border: 1px solid #eee; }
		dl dt { font-weight: bold; margin-top: 0.75rem; }
		dl dd { margin-left: 0; margin-bottom: 0.5rem; }
		pre { background: #f5f5f5; padding: 0.75rem; overflow-x: auto; }
	</style>
</head>
<body>
<main>
<?php require $inner; ?>
</main>
</body>
</html>
