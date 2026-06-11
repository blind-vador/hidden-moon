<?php use Honeypot\Bootstrap; require __DIR__ . '/_admin_styles.php'; ?>
<div class="hp-help">
<h1>Aide — corpus éditorial</h1>

<p class="hp-lead">Ce module transforme un <strong>texte collé</strong> en un <strong>parcours de lecture</strong> : plusieurs pages reliées entre elles (suite, retour, glossaire). Le contenu reste lisible par les humains et indexable par les moteurs de recherche.</p>

<nav class="hp-admin-nav">
	<a href="<?= $hp->url('admin') ?>">← Tableau de bord</a>
	· <a href="<?= $hp->url('compose') ?>">Composer un parcours</a>
</nav>

<h2>Objectif</h2>
<p>Publier des textes longs sous forme de <em>labyrinthe</em> : chaque section devient une page avec son URL, un sommaire, des liens « page suivante / précédente », et éventuellement des renvois vers le glossaire. Pas de pièce jointe : tout passe par le collage dans un formulaire.</p>

<h2>Vocabulaire</h2>
<dl>
	<dt>Parcours (labyrinthe)</dt>
	<dd>L’ensemble généré à partir d’un texte : un titre, une introduction, et toutes les pages découpées.</dd>

	<dt>Page</dt>
	<dd>Un morceau du texte original, avec son propre titre et son URL (<code>read?lab=…&amp;node=…</code>).</dd>

	<dt>Sommaire</dt>
	<dd>La liste des pages d’un parcours (<code>maze?lab=…</code>), visible avant la lecture détaillée.</dd>

	<dt>Glossaire</dt>
	<dd>Liste de termes définis (ex. validisme, intersectionnalité). Si l’option est activée à la composition, les pages qui contiennent un terme reçoivent un lien vers sa définition.</dd>

	<dt>Axes thématiques</dt>
	<dd>Étiquettes optionnelles (matérialisme, anticapitalisme, etc.) pour classer le parcours. Elles n’apparaissent pas sur le site public pour l’instant ; elles servent surtout à organiser le travail éditorial.</dd>

	<dt>Brouillon / Publié</dt>
	<dd>Après génération, le parcours est en <strong>brouillon</strong> : seuls les administrateurs le voient en prévisualisation. <strong>Publier</strong> le rend visible sur le corpus public et dans le flux RSS.</dd>
</dl>

<h2>Workflow</h2>
<ol>
	<li><strong>Composer</strong> — coller le texte, choisir la découpe, options glossaire / axes.</li>
	<li><strong>Prévisualiser</strong> — vérifier le nombre de pages et le rendu HTML.</li>
	<li><strong>Publier</strong> — rendre le parcours accessible sur <a href="<?= $hp->url('index') ?>">l’index public</a>.</li>
</ol>

<h2>Comment le texte est découpé</h2>
<p>Le découpage se fait selon le niveau choisi dans le formulaire :</p>
<ul>
	<li><strong>Titres <code>##</code></strong> (recommandé) — une page par ligne commençant par <code>## Titre de section</code>.</li>
	<li><strong>Titres <code>#</code></strong> — une page par titre de niveau 1.</li>
	<li><strong>Titres <code>###</code></strong> — une page par sous-titre ; si aucun <code>###</code> n’est trouvé, repli sur <code>##</code> puis <code>#</code>.</li>
	<li><strong>Paragraphes</strong> — une page par bloc séparé par une ligne vide ; le titre de page est la première ligne (tronquée si trop longue).</li>
</ul>
<p>Les sections très courtes (moins d’environ 400 caractères) sont <strong>fusionnées</strong> avec la section précédente pour éviter des pages trop vides.</p>
<p>Le formatage simple est accepté dans le collage : <code>**gras**</code>, <code>*italique*</code>, paragraphes séparés par une ligne vide.</p>

<h3>Exemple</h3>
<pre>## Première partie
Contenu de la première section…

## Deuxième partie
Autre contenu…</pre>
<p>→ deux pages, reliées par des liens suivant / précédent.</p>

<h2>Option « Relier au glossaire »</h2>
<p>Si cette case est cochée, le système parcourt chaque page générée et, lorsqu’un <strong>terme du glossaire</strong> apparaît dans le texte, ajoute un lien de type « glossaire » vers la fiche correspondante. Les termes sont ceux déjà présents en base (voir <a href="<?= $hp->url('glossary') ?>">glossaire public</a>). Décochez si vous ne souhaitez pas ces liens automatiques pour ce parcours.</p>

<h2>Limites</h2>
<ul>
	<li>Pas d’import de fichier Word/PDF : copiez-collez uniquement.</li>
	<li>Environ 80 pages maximum par parcours.</li>
	<li>La suppression d’un parcours est définitive (pages et liens associés).</li>
</ul>
</div>
