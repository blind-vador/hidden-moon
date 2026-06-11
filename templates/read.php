<?php use Honeypot\Bootstrap; ?>
<nav>
	<a href="<?= $hp->url('index') ?>">Corpus</a> →
	<a href="<?= $hp->url('maze', ['lab' => $lab['lab_slug']]) ?>"><?= Bootstrap::e($lab['lab_title']) ?></a> →
	<?= Bootstrap::e($node['nod_title']) ?>
</nav>
<article>
	<h1><?= Bootstrap::e($node['nod_title']) ?></h1>
	<?php if (!empty($node['nod_abstract'])): ?>
		<p><strong>Résumé.</strong> <?= Bootstrap::e($node['nod_abstract']) ?></p>
	<?php endif; ?>
	<div><?= $node['nod_body'] ?></div>
</article>
<nav>
	<ul>
	<?php foreach ($links as $lnk): ?>
		<?php if ($lnk['lnk_type'] === 'prev' || $lnk['lnk_type'] === 'next'): ?>
			<li><a href="<?= $hp->url('read', ['lab' => $lnk['lab_slug'], 'node' => $lnk['nod_slug']]) ?>"><?= Bootstrap::e($lnk['nod_title']) ?></a></li>
		<?php endif; ?>
	<?php endforeach; ?>
	</ul>
	<p><a href="<?= $hp->url('maze', ['lab' => $lab['lab_slug']]) ?>">Sommaire</a></p>
</nav>
