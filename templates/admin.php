<?php use Honeypot\Bootstrap; require __DIR__ . '/_admin_styles.php'; ?>
<h1>Gestion du corpus</h1>

<p class="hp-lead">Créez des <strong>parcours de lecture</strong> à partir de textes collés : le système découpe le contenu en pages liées, puis vous publiez quand le résultat vous convient.</p>

<nav class="hp-admin-nav">
	<a href="<?= $hp->url('compose') ?>"><strong>Nouveau parcours</strong></a>
	· <a href="<?= $hp->url('help') ?>">Aide</a>
	· <a href="<?= $hp->url('index') ?>">Voir le site public</a>
</nav>

<?php if (($notice ?? '') === 'published'): ?>
	<p class="hp-notice">Le parcours a été publié et est visible sur le corpus public.</p>
<?php endif; ?>
<?php if (($notice ?? '') === 'deleted'): ?>
	<p class="hp-notice">Le parcours a été supprimé.</p>
<?php endif; ?>

<?php if (empty($labyrinths)): ?>
	<p>Aucun parcours pour l’instant. <a href="<?= $hp->url('compose') ?>">Composer le premier</a> (coller un texte, sans fichier à joindre).</p>
<?php else: ?>
	<table border="1" cellpadding="6" cellspacing="0" class="hp-table">
		<thead>
			<tr>
				<th>Titre du parcours</th>
				<th>État</th>
				<th>Pages</th>
				<th>Actions</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($labyrinths as $lab): ?>
			<tr>
				<td><?= Bootstrap::e($lab['lab_title']) ?></td>
				<td><?= (int)$lab['lab_status'] === 1 ? 'Publié' : 'Brouillon' ?></td>
				<td><?= (int)($lab['node_count'] ?? 0) ?></td>
				<td>
					<a href="<?= $hp->url('preview_maze', ['id' => (int)$lab['lab_id']]) ?>">Prévisualiser</a>
					<?php if ((int)$lab['lab_status'] === 1): ?>
						· <a href="<?= $hp->url('maze', ['lab' => $lab['lab_slug']]) ?>">Voir en public</a>
					<?php endif; ?>
					<form method="post" action="<?= $hp->url('del_maze') ?>" style="display:inline" onsubmit="return confirm('Supprimer ce parcours et toutes ses pages ?');">
						<?php if (function_exists('token_pop')) { token_pop(); } ?>
						<input type="hidden" name="lab_id" value="<?= (int)$lab['lab_id'] ?>">
						<button type="submit">Supprimer</button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
