<?php use Honeypot\Bootstrap; ?>
<nav><a href="<?= $hp->url('index') ?>">Corpus</a> → <?= Bootstrap::e($lab['lab_title']) ?></nav>
<h1><?= Bootstrap::e($lab['lab_title']) ?></h1>
<?php if (!empty($lab['lab_intro'])): ?><p><?= Bootstrap::e($lab['lab_intro']) ?></p><?php endif; ?>
<ol>
<?php foreach ($nodes as $node): ?>
	<li>
		<a href="<?= $hp->url('read', ['lab' => $lab['lab_slug'], 'node' => $node['nod_slug']]) ?>"><?= Bootstrap::e($node['nod_title']) ?></a>
		<?php if (!empty($node['nod_abstract'])): ?><p><?= Bootstrap::e($node['nod_abstract']) ?></p><?php endif; ?>
	</li>
<?php endforeach; ?>
</ol>
<?php if (!empty($nodes[0])): ?>
	<p><a href="<?= $hp->url('read', ['lab' => $lab['lab_slug'], 'node' => $nodes[0]['nod_slug']]) ?>">Commencer la lecture</a></p>
<?php endif; ?>
