<?php

declare(strict_types=1);

namespace Honeypot;

use PDO;

final class Repository
{
	/** @var PDO */
	private $pdo;
	/** @var Config */
	private $config;
	/** @var TextProcessor */
	private $text;

	public function __construct(PDO $pdo, Config $config)
	{
		$this->pdo    = $pdo;
		$this->config = $config;
		$this->text   = new TextProcessor($config);
	}

	private function t(string $name): string
	{
		return $this->config->table($name);
	}

	public function listPublishedLabyrinths(): array
	{
		$sql = 'SELECT lab_id, lab_slug, lab_title, lab_intro, lab_published_at
		        FROM ' . $this->t('labyrinth') . ' WHERE lab_status = 1 ORDER BY lab_published_at DESC';
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function getLabyrinthBySlug(string $slug, bool $publishedOnly = true): ?array
	{
		$sql = 'SELECT * FROM ' . $this->t('labyrinth') . ' WHERE lab_slug = :slug';
		if ($publishedOnly) {
			$sql .= ' AND lab_status = 1';
		}
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([':slug' => $slug]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row ?: null;
	}

	public function getLabyrinthById(int $id, bool $publishedOnly = false): ?array
	{
		$sql = 'SELECT * FROM ' . $this->t('labyrinth') . ' WHERE lab_id = :id';
		if ($publishedOnly) {
			$sql .= ' AND lab_status = 1';
		}
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([':id' => $id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row ?: null;
	}

	public function listNodesForLabyrinth(int $labId, bool $publishedOnly = true): array
	{
		$sql = 'SELECT * FROM ' . $this->t('node') . ' WHERE nod_lab_id = :lab';
		if ($publishedOnly) {
			$sql .= ' AND nod_status = 1';
		}
		$sql .= ' ORDER BY nod_ord ASC';
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([':lab' => $labId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	public function getNodeBySlugs(string $labSlug, string $nodeSlug, bool $publishedOnly = true): ?array
	{
		$lab = $this->getLabyrinthBySlug($labSlug, $publishedOnly);
		if (!$lab) {
			return null;
		}
		$sql = 'SELECT n.* FROM ' . $this->t('node') . ' n
		        WHERE n.nod_lab_id = :lab AND n.nod_slug = :node';
		if ($publishedOnly) {
			$sql .= ' AND n.nod_status = 1';
		}
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([':lab' => (int) $lab['lab_id'], ':node' => $nodeSlug]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		return $row ?: null;
	}

	public function getNodeLinks(int $nodId): array
	{
		$sql = 'SELECT l.lnk_type, l.lnk_to_id, n.nod_slug, n.nod_title, lab.lab_slug
		        FROM ' . $this->t('node_link') . ' l
		        JOIN ' . $this->t('node') . ' n ON n.nod_id = l.lnk_to_id
		        JOIN ' . $this->t('labyrinth') . ' lab ON lab.lab_id = n.nod_lab_id
		        WHERE l.lnk_from_id = :id
		        ORDER BY FIELD(l.lnk_type, \'prev\', \'next\', \'hub\', \'glossary\', \'related\'), n.nod_ord';
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([':id' => $nodId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	public function listGlossary(): array
	{
		$sql = 'SELECT glo_id, glo_slug, glo_term, glo_definition FROM ' . $this->t('glossary') . ' ORDER BY glo_term ASC';
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function listAxes(): array
	{
		$sql = 'SELECT axs_id, axs_slug, axs_label, axs_intro FROM ' . $this->t('axis') . ' ORDER BY axs_label';
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function listAllLabyrinthsForAdmin(): array
	{
		$sql = 'SELECT lab.*,
		               (SELECT COUNT(*) FROM ' . $this->t('node') . ' n WHERE n.nod_lab_id = lab.lab_id) AS node_count
		        FROM ' . $this->t('labyrinth') . ' lab
		        ORDER BY lab.lab_updated_at DESC';
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** @param array<string, mixed> $input */
	public function ingestLabyrinth(array $input): int
	{
		$title        = trim((string) ($input['lab_title'] ?? ''));
		$rawText      = trim((string) ($input['raw_text'] ?? ''));
		$splitLevel   = (string) ($input['split_level'] ?? 'h2');
		$axisIds      = array_map('intval', $input['axis_ids'] ?? []);
		$linkGlossary = !empty($input['link_glossary']);
		$authorId     = isset($input['author_id']) ? (int) $input['author_id'] : 0;

		if ($title === '' || $rawText === '') {
			throw new \InvalidArgumentException('Titre et texte sont obligatoires.');
		}
		if (!in_array($splitLevel, ['h1', 'h2', 'h3', 'paragraph'], true)) {
			$splitLevel = 'h2';
		}

		$sections = $this->text->splitIntoSections($rawText, $splitLevel);
		if ($sections === []) {
			throw new \InvalidArgumentException('Aucune section détectée dans le texte.');
		}
		$max = $this->config->maxNodesPerLabyrinth;
		if (count($sections) > $max) {
			throw new \InvalidArgumentException("Trop de sections (" . count($sections) . "). Maximum : {$max}.");
		}

		$now     = date('Y-m-d H:i:s');
		$labSlug = $this->uniqueLabSlug($this->text->slugify($title));

		$stmt = $this->pdo->prepare(
			'INSERT INTO ' . $this->t('labyrinth') . '
			    (lab_slug, lab_title, lab_intro, lab_status, lab_split_level,
			     lab_author_id, lab_created_at, lab_updated_at)
			 VALUES (:slug, :title, :intro, 0, :split, :author, :created, :updated)'
		);
		$stmt->execute([
			':slug' => $labSlug, ':title' => $title,
			':intro' => trim((string) ($input['lab_intro'] ?? '')) ?: null,
			':split' => $splitLevel, ':author' => $authorId > 0 ? $authorId : null,
			':created' => $now, ':updated' => $now,
		]);
		$labId = (int) $this->pdo->lastInsertId();

		$nodeIds = [];
		$usedSlugs = [];
		foreach ($sections as $ord => $section) {
			$nodeSlug  = $this->uniqueNodeSlug($this->text->slugify($section['title']), $usedSlugs);
			$usedSlugs[] = $nodeSlug;
			$bodyHtml  = $this->text->textToHtml($section['body']);
			if ($linkGlossary) {
				$bodyHtml = $this->linkGlossaryTermsInHtml($bodyHtml);
			}
			$ins = $this->pdo->prepare(
				'INSERT INTO ' . $this->t('node') . '
				    (nod_lab_id, nod_slug, nod_title, nod_body, nod_abstract, nod_ord, nod_status)
				 VALUES (:lab, :slug, :title, :body, :abstract, :ord, 0)'
			);
			$ins->execute([
				':lab' => $labId, ':slug' => $nodeSlug, ':title' => $section['title'],
				':body' => $bodyHtml, ':abstract' => $this->text->makeAbstract($section['body']),
				':ord' => $ord,
			]);
			$nodeId = (int) $this->pdo->lastInsertId();
			$nodeIds[] = $nodeId;
			foreach ($axisIds as $axsId) {
				if ($axsId <= 0) {
					continue;
				}
				$ax = $this->pdo->prepare(
					'INSERT IGNORE INTO ' . $this->t('node_axis') . ' (nod_id, axs_id) VALUES (:n, :a)'
				);
				$ax->execute([':n' => $nodeId, ':a' => $axsId]);
			}
		}

		$this->wireSequentialLinks($nodeIds);
		if ($linkGlossary) {
			$this->wireGlossaryRelatedLinks($nodeIds);
		}
		return $labId;
	}

	public function publishLabyrinth(int $labId): void
	{
		$now = date('Y-m-d H:i:s');
		$this->pdo->prepare(
			'UPDATE ' . $this->t('labyrinth') . '
			 SET lab_status = 1, lab_published_at = :now, lab_updated_at = :now WHERE lab_id = :id'
		)->execute([':now' => $now, ':id' => $labId]);
		$this->pdo->prepare(
			'UPDATE ' . $this->t('node') . ' SET nod_status = 1, nod_published_at = :now WHERE nod_lab_id = :id'
		)->execute([':now' => $now, ':id' => $labId]);
	}

	public function deleteLabyrinth(int $labId): void
	{
		$this->pdo->prepare('DELETE FROM ' . $this->t('labyrinth') . ' WHERE lab_id = :id')
			->execute([':id' => $labId]);
	}

	public function linkGlossaryTermsInHtml(string $html): string
	{
		$terms = $this->listGlossary();
		usort($terms, static fn ($a, $b) => mb_strlen($b['glo_term'], 'UTF-8') <=> mb_strlen($a['glo_term'], 'UTF-8'));
		foreach ($terms as $term) {
			$url  = htmlspecialchars($this->config->url('glossary', ['term' => $term['glo_slug']]), ENT_QUOTES, 'UTF-8');
			$word = preg_quote($term['glo_term'], '/');
			$html = preg_replace(
				'/(?<![>a-zA-ZÀ-ÿ])(' . $word . ')(?![^<]*>)/iu',
				'<a href="' . $url . '">$1</a>',
				$html,
				1
			) ?? $html;
		}
		return $html;
	}

	private function uniqueLabSlug(string $base): string
	{
		$slug = $base;
		$n    = 2;
		while ($this->getLabyrinthBySlug($slug, false)) {
			$slug = substr($base, 0, 100) . '-' . $n++;
		}
		return $slug;
	}

	/** @param list<string> $used */
	private function uniqueNodeSlug(string $base, array $used): string
	{
		$slug = $base;
		$n    = 2;
		while (in_array($slug, $used, true)) {
			$slug = substr($base, 0, 100) . '-' . $n++;
		}
		return $slug;
	}

	/** @param list<int> $nodeIds */
	private function wireSequentialLinks(array $nodeIds): void
	{
		$ins = $this->pdo->prepare(
			'INSERT INTO ' . $this->t('node_link') . ' (lnk_from_id, lnk_to_id, lnk_type) VALUES (:f, :t, :type)'
		);
		$c = count($nodeIds);
		for ($i = 0; $i < $c; $i++) {
			if ($i > 0) {
				$ins->execute([':f' => $nodeIds[$i], ':t' => $nodeIds[$i - 1], ':type' => 'prev']);
			}
			if ($i < $c - 1) {
				$ins->execute([':f' => $nodeIds[$i], ':t' => $nodeIds[$i + 1], ':type' => 'next']);
			}
		}
	}

	/** @param list<int> $nodeIds */
	private function wireGlossaryRelatedLinks(array $nodeIds): void
	{
		$glossary = $this->listGlossary();
		$ins = $this->pdo->prepare(
			'INSERT IGNORE INTO ' . $this->t('node_link') . " (lnk_from_id, lnk_to_id, lnk_type) VALUES (:f, :t, 'glossary')"
		);
		$bodyStmt = $this->pdo->prepare('SELECT nod_body FROM ' . $this->t('node') . ' WHERE nod_id = :id');
		foreach ($nodeIds as $fromId) {
			$bodyStmt->execute([':id' => $fromId]);
			$body = (string) ($bodyStmt->fetchColumn() ?: '');
			foreach ($glossary as $term) {
				if (stripos($body, $term['glo_term']) === false) {
					continue;
				}
				foreach ($nodeIds as $toId) {
					if ($toId === $fromId) {
						continue;
					}
					$bodyStmt->execute([':id' => $toId]);
					$body2 = (string) ($bodyStmt->fetchColumn() ?: '');
					if (stripos($body2, $term['glo_term']) !== false) {
						$ins->execute([':f' => $fromId, ':t' => $toId]);
					}
				}
			}
		}
	}
}
