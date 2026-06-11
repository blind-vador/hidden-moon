<?php

declare(strict_types=1);

namespace Honeypot;

/**
 * Routeur minimal pour sous-site autonome (public/index.php).
 * L'hôte fournit auth via callbacks optionnels.
 */
final class Kernel
{
	/** @var callable|null fn(): void — doit exit ou throw si refusé */
	private $requireAdmin = null;

	/** @var callable|null fn(string $action, array $params): void */
	private $redirect = null;

	/** @var callable|null fn(array $post): void — CSRF */
	private $verifyCsrf = null;

	/** @var Config */
	private $config;
	/** @var Repository */
	private $repo;

	public function __construct(Config $config, Repository $repo)
	{
		$this->config = $config;
		$this->repo   = $repo;
	}

	public function setRequireAdmin(callable $fn): void
	{
		$this->requireAdmin = $fn;
	}

	public function setRedirect(callable $fn): void
	{
		$this->redirect = $fn;
	}

	public function setVerifyCsrf(callable $fn): void
	{
		$this->verifyCsrf = $fn;
	}

	public function dispatch(string $action): void
	{
		$method = 'action' . str_replace('_', '', ucwords($action, '_'));
		if (!method_exists($this, $method)) {
			$this->go('index');
			return;
		}
		$this->$method();
	}

	private function go(string $action, array $params = []): void
	{
		if ($this->redirect) {
			($this->redirect)($action, $params);
			return;
		}
		header('Location: ' . $this->config->url($action, $params));
		exit;
	}

	private function admin(): void
	{
		if ($this->requireAdmin) {
			($this->requireAdmin)();
		}
	}

	private function render(string $action, array $vars = []): void
	{
		$vars['hp'] = $this->config;
		extract($vars, EXTR_SKIP);
		$inner  = $this->config->templatePath($action);
		$layout = $this->config->templatesDir() . '/_layout.php';
		if (is_file($inner)) {
			if (is_file($layout)) {
				require $layout;
			} else {
				require $inner;
			}
		}
	}

	private function actionIndex(): void
	{
		$this->render('index', ['labyrinths' => $this->repo->listPublishedLabyrinths()]);
	}

	private function actionMaze(): void
	{
		$slug = trim((string) ($_GET['lab'] ?? ''));
		if ($slug === '') {
			$this->go('index');
		}
		$lab = $this->repo->getLabyrinthBySlug($slug, true);
		if (!$lab) {
			$this->go('index');
		}
		$this->render('maze', [
			'lab'   => $lab,
			'nodes' => $this->repo->listNodesForLabyrinth((int) $lab['lab_id'], true),
		]);
	}

	private function actionRead(): void
	{
		$labSlug  = trim((string) ($_GET['lab'] ?? ''));
		$nodeSlug = trim((string) ($_GET['node'] ?? ''));
		if ($labSlug === '' || $nodeSlug === '') {
			$this->go('index');
		}
		$node = $this->repo->getNodeBySlugs($labSlug, $nodeSlug, true);
		if (!$node) {
			$this->go('index');
		}
		$this->render('read', [
			'lab'   => $this->repo->getLabyrinthBySlug($labSlug, true),
			'node'  => $node,
			'links' => $this->repo->getNodeLinks((int) $node['nod_id']),
		]);
	}

	private function actionGlossary(): void
	{
		$this->render('glossary', [
			'terms'     => $this->repo->listGlossary(),
			'highlight' => trim((string) ($_GET['term'] ?? '')),
		]);
	}

	private function actionAbout(): void
	{
		$this->render('about');
	}

	private function actionHelp(): void
	{
		$this->admin();
		$this->render('help');
	}

	private function actionFeed(): void
	{
		header('Content-Type: application/rss+xml; charset=UTF-8');
		echo (new RssFeed($this->repo, $this->config))->render();
		exit;
	}

	private function actionAdmin(): void
	{
		$this->admin();
		$this->render('admin', [
			'labyrinths' => $this->repo->listAllLabyrinthsForAdmin(),
			'notice'     => $_GET['ok'] ?? null,
			'error'      => $_GET['err'] ?? null,
		]);
	}

	private function actionCompose(): void
	{
		$this->admin();
		$this->render('compose', [
			'axes'  => $this->repo->listAxes(),
			'error' => isset($_GET['err']) ? (string) $_GET['err'] : null,
		]);
	}

	private function actionIngest(): void
	{
		$this->admin();
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->go('compose');
		}
		if ($this->verifyCsrf) {
			($this->verifyCsrf)($_POST);
		}
		try {
			$axisIds = isset($_POST['axis_ids']) && is_array($_POST['axis_ids'])
				? array_map('intval', $_POST['axis_ids']) : [];
			$labId = $this->repo->ingestLabyrinth([
				'lab_title'     => $_POST['lab_title'] ?? '',
				'lab_intro'     => $_POST['lab_intro'] ?? '',
				'raw_text'      => $_POST['raw_text'] ?? '',
				'split_level'   => $_POST['split_level'] ?? 'h2',
				'axis_ids'      => $axisIds,
				'link_glossary' => isset($_POST['link_glossary']),
				'author_id'     => (int) ($_SESSION['id'] ?? 0),
			]);
			$this->go('preview_maze', ['id' => $labId]);
		} catch (\InvalidArgumentException $e) {
			$this->go('compose', ['err' => rawurlencode($e->getMessage())]);
		} catch (\Throwable $e) {
			$this->go('compose', ['err' => 'ingest_failed']);
		}
	}

	private function actionPreviewMaze(): void
	{
		$this->admin();
		$labId = (int) ($_GET['id'] ?? 0);
		$lab   = $this->repo->getLabyrinthById($labId, false);
		if (!$lab) {
			$this->go('admin');
		}
		$this->render('preview_maze', [
			'lab'   => $lab,
			'nodes' => $this->repo->listNodesForLabyrinth($labId, false),
		]);
	}

	private function actionPublishMaze(): void
	{
		$this->admin();
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->go('admin');
		}
		if ($this->verifyCsrf) {
			($this->verifyCsrf)($_POST);
		}
		$labId = (int) ($_POST['lab_id'] ?? 0);
		if ($labId > 0) {
			$this->repo->publishLabyrinth($labId);
		}
		$this->go('admin', ['ok' => 'published']);
	}

	private function actionDelMaze(): void
	{
		$this->admin();
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->go('admin');
		}
		if ($this->verifyCsrf) {
			($this->verifyCsrf)($_POST);
		}
		$labId = (int) ($_POST['lab_id'] ?? 0);
		if ($labId > 0) {
			$this->repo->deleteLabyrinth($labId);
		}
		$this->go('admin', ['ok' => 'deleted']);
	}

	private function actionSitemap(): void
	{
		header('Content-Type: application/xml; charset=utf-8');
		echo (new SitemapBuilder(Bootstrap::pdo(), $this->config))->renderXml();
		exit;
	}

	private function actionRobots(): void
	{
		header('Content-Type: text/plain; charset=utf-8');
		echo (new RobotsBuilder($this->config))->block();
		exit;
	}
}
