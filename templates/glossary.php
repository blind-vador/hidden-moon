<?php use Honeypot\Bootstrap; ?>
<h1>Glossaire</h1>
<p><a href="<?= $hp->url('index') ?>">Retour</a></p>
<dl>
<?php foreach ($terms as $t): ?>
	<dt id="term-<?= Bootstrap::e($t['glo_slug']) ?>"><?= Bootstrap::e($t['glo_term']) ?></dt>
	<dd><?= Bootstrap::e($t['glo_definition']) ?></dd>
<?php endforeach; ?>
</dl>
