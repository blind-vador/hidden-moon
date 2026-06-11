<?php use Honeypot\Bootstrap; require __DIR__ . '/_admin_styles.php'; ?>
<h1>Prévisualisation</h1>

<p class="hp-lead"><strong><?= Bootstrap::e($lab['lab_title']) ?></strong> — <?= count($nodes) ?> page(s) générée(s).
<?= (int)$lab['lab_status'] === 1 ? 'Ce parcours est déjà <strong>publié</strong>.' : 'État : <strong>brouillon</strong> (visible uniquement ici et dans l’admin).' ?></p>

<nav class="hp-admin-nav">
	<a href="<?= $hp->url('admin') ?>">← Tableau de bord</a>
	· <a href="<?= $hp->url('help') ?>">Aide</a>
</nav>

<?php if ((int)$lab['lab_status'] !== 1): ?>
<form method="post" action="<?= $hp->url('publish_maze') ?>" class="hp-publish-form">
	<?php if (function_exists('token_pop')) { token_pop(); } ?>
	<input type="hidden" name="lab_id" value="<?= (int)$lab['lab_id'] ?>">
	<p><button type="submit">Publier sur le corpus public</button>
	<small>Le parcours apparaîtra sur l’index, dans le RSS et le sitemap.</small></p>
</form>
<?php else: ?>
	<p><a href="<?= $hp->url('maze', ['lab' => $lab['lab_slug']]) ?>">Voir le sommaire public</a></p>
<?php endif; ?>

<h2>Pages générées</h2>
<ol class="hp-preview-list">
<?php foreach ($nodes as $node): ?>
	<li>
		<strong><?= Bootstrap::e($node['nod_title']) ?></strong>
		<div class="hp-preview-body"><?= $node['nod_body'] ?></div>
	</li>
<?php endforeach; ?>
</ol>
