<?php use Honeypot\Bootstrap; ?>
<h1>Corpus</h1>
<p>Textes structurés en parcours de lecture. <a href="<?= $hp->url('about') ?>">À propos</a>
· <a href="<?= $hp->url('glossary') ?>">Glossaire</a></p>
<?php if (empty($labyrinths)): ?>
	<p>Aucun parcours publié.</p>
<?php else: ?>
	<ul>
		<?php foreach ($labyrinths as $lab): ?>
			<li>
				<h2><a href="<?= $hp->url('maze', ['lab' => $lab['lab_slug']]) ?>"><?= Bootstrap::e($lab['lab_title']) ?></a></h2>
				<?php if (!empty($lab['lab_intro'])): ?>
					<p><?= Bootstrap::e($lab['lab_intro']) ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
