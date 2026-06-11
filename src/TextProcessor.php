<?php

declare(strict_types=1);

namespace Honeypot;

final class TextProcessor
{
	/** @var Config */
	private $config;

	public function __construct(Config $config)
	{
		$this->config = $config;
	}

	/** @return list<array{title: string, body: string}> */
	public function splitIntoSections(string $text, string $splitLevel): array
	{
		$text = str_replace(["\r\n", "\r"], "\n", $text);
		switch ($splitLevel) {
			case 'h1':
				$sections = $this->splitByHeading($text, 1);
				break;
			case 'h2':
				$sections = $this->splitByHeading($text, 2) ?: $this->splitByHeading($text, 1);
				break;
			case 'h3':
				$sections = $this->splitByHeading($text, 3) ?: $this->splitByHeading($text, 2);
				break;
			default:
				$sections = $this->splitByParagraphs($text);
		}
		return $this->mergeShortSections($sections);
	}

	public function slugify(string $text): string
	{
		$text = mb_strtolower(trim($text), 'UTF-8');
		if (function_exists('transliterator_transliterate')) {
			$text = transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
		}
		$text = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $text) ?? '';
		$text = preg_replace('/[\s_]+/', '-', trim($text)) ?? '';
		$text = trim($text, '-');
		return $text !== '' ? substr($text, 0, 110) : 'section';
	}

	public function textToHtml(string $body): string
	{
		$escaped = htmlspecialchars($body, ENT_QUOTES, 'UTF-8');
		$escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped) ?? $escaped;
		$escaped = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $escaped) ?? $escaped;
		$paragraphs = preg_split('/\n\s*\n/', $escaped) ?: [];
		$out = [];
		foreach ($paragraphs as $p) {
			$p = trim(str_replace("\n", ' ', $p));
			if ($p !== '') {
				$out[] = '<p>' . $p . '</p>';
			}
		}
		return $out !== [] ? implode("\n", $out) : '<p></p>';
	}

	public function makeAbstract(string $body): string
	{
		$plain = trim(preg_replace('/\s+/', ' ', strip_tags($body)) ?? '');
		if (mb_strlen($plain, 'UTF-8') <= 480) {
			return $plain;
		}
		return mb_substr($plain, 0, 477, 'UTF-8') . '…';
	}

	/** @return list<array{title: string, body: string}> */
	private function splitByHeading(string $text, int $level): array
	{
		$pattern = '/^' . preg_quote(str_repeat('#', $level), '/') . '\s+(.+)$/m';
		if (!preg_match($pattern, $text)) {
			return [];
		}
		$parts    = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$sections = [];
		for ($i = 1; $i < count($parts); $i += 2) {
			$title = trim($parts[$i]);
			$body  = trim($parts[$i + 1] ?? '');
			if ($title === '' && $body === '') {
				continue;
			}
			$sections[] = ['title' => $title !== '' ? $title : 'Section', 'body' => $body];
		}
		if ($sections === [] && trim($text) !== '') {
			$sections[] = ['title' => 'Texte', 'body' => trim($text)];
		}
		return $sections;
	}

	/** @return list<array{title: string, body: string}> */
	private function splitByParagraphs(string $text): array
	{
		$blocks   = preg_split('/\n\s*\n/', trim($text)) ?: [];
		$sections = [];
		$n        = 1;
		foreach ($blocks as $block) {
			$block = trim($block);
			if ($block === '') {
				continue;
			}
			$firstLine = strtok($block, "\n");
			$title     = mb_strlen((string) $firstLine, 'UTF-8') <= 120 ? (string) $firstLine : 'Partie ' . $n;
			$sections[] = ['title' => $title, 'body' => $block];
			$n++;
		}
		if ($sections === [] && trim($text) !== '') {
			$sections[] = ['title' => 'Texte', 'body' => trim($text)];
		}
		return $sections;
	}

	/** @param list<array{title: string, body: string}> $sections */
	private function mergeShortSections(array $sections): array
	{
		$min    = $this->config->minSectionChars;
		$merged = [];
		$buffer = null;
		foreach ($sections as $section) {
			$len = mb_strlen(strip_tags($section['body']), 'UTF-8');
			if ($len < $min && $buffer !== null) {
				$buffer['body']  .= "\n\n" . $section['body'];
				$buffer['title'] .= ' / ' . $section['title'];
			} elseif ($len < $min && $buffer === null) {
				$buffer = $section;
			} else {
				if ($buffer !== null) {
					$merged[] = $buffer;
					$buffer   = null;
				}
				$merged[] = $section;
			}
		}
		if ($buffer !== null) {
			$merged[] = $buffer;
		}
		return $merged;
	}
}
