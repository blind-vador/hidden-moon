<?php use Honeypot\Bootstrap; require __DIR__ . '/_admin_styles.php'; ?>
<h1>Nouveau parcours</h1>

<p class="hp-lead">Collez votre texte ci-dessous. Chaque section (titre ou paragraphe, selon le mode choisi) deviendra une page du parcours. <a href="<?= $hp->url('help') ?>">Guide complet</a></p>

<?php if (!empty($error) && $error !== 'ingest_failed'): ?>
	<p class="hp-error"><?= Bootstrap::e(rawurldecode($error)) ?></p>
<?php elseif (($error ?? '') === 'ingest_failed'): ?>
	<p class="hp-error">La génération a échoué. Vérifiez que les tables SQL sont installées (<code>sql/install.sql</code>) et que le texte n’est pas vide.</p>
<?php endif; ?>

<form method="post" action="<?= $hp->url('ingest') ?>" class="hp-compose-form">
	<?php if (function_exists('token_pop')) { token_pop(); } ?>

	<fieldset>
		<legend>Identification</legend>
		<p>
			<label for="lab_title"><strong>Titre du parcours</strong></label><br>
			<input id="lab_title" name="lab_title" required maxlength="300" style="width:100%">
			<small>Nom affiché sur l’index et le sommaire public.</small>
		</p>
		<p>
			<label for="lab_intro"><strong>Introduction</strong> <span>(optionnel)</span></label><br>
			<textarea id="lab_intro" name="lab_intro" rows="2" style="width:100%"></textarea>
			<small>Courte présentation du parcours, visible sur la page sommaire.</small>
		</p>
	</fieldset>

	<fieldset>
		<legend>Contenu</legend>
		<p>
			<label for="raw_text"><strong>Texte à découper</strong></label><br>
			<textarea id="raw_text" name="raw_text" required rows="16" style="width:100%" placeholder="## Première section&#10;Votre texte ici…&#10;&#10;## Deuxième section&#10;Suite du texte…"></textarea>
			<small>Copiez-collez depuis votre éditeur. Titres Markdown <code>##</code> recommandés pour structurer les pages.</small>
		</p>
		<p>
			<label for="split_level"><strong>Mode de découpage</strong></label><br>
			<select id="split_level" name="split_level">
				<option value="h2" selected>Une page par titre ## (recommandé)</option>
				<option value="h1">Une page par titre #</option>
				<option value="h3">Une page par titre ###</option>
				<option value="paragraph">Une page par paragraphe (blocs séparés par une ligne vide)</option>
			</select>
		</p>
	</fieldset>

	<fieldset>
		<legend>Options</legend>
		<p>
			<label>
				<input type="checkbox" name="link_glossary" value="1" checked>
				<strong>Relier au glossaire</strong>
			</label><br>
			<small>Lorsqu’un terme du <a href="<?= $hp->url('glossary') ?>" target="_blank">glossaire</a> apparaît dans une page, un lien vers sa définition est ajouté automatiquement. Décochez pour désactiver sur ce parcours.</small>
		</p>
		<?php if (!empty($axes)): ?>
		<p><strong>Axes thématiques</strong> <span>(optionnel)</span><br>
			<small>Classification interne ; n’affecte pas l’affichage public pour l’instant.</small></p>
			<?php foreach ($axes as $ax): ?>
				<label class="hp-axis-label">
					<input type="checkbox" name="axis_ids[]" value="<?= (int)$ax['axs_id'] ?>">
					<?= Bootstrap::e($ax['axs_label']) ?>
				</label><br>
			<?php endforeach; ?>
		<?php endif; ?>
	</fieldset>

	<p>
		<button type="submit">Générer le parcours</button>
		<a href="<?= $hp->url('admin') ?>">Annuler</a>
	</p>
</form>
