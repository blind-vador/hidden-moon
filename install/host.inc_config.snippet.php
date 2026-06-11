<?php
// Exemple : accroche dans le bootstrap du site hôte (après PDO) :

require_once __DIR__ . '/../bootstrap.php';
\Honeypot\Bootstrap::initPrismalab($pdo);

// Pages publiques à déclarer côté hôte :
// hidden_moon → index, maze, read, glossary, about, feed, sitemap
