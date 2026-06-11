# Intégration hidden-moon

Micro-package PHP (PDO seul) : collage de texte → labyrinthe de pages liées.

## Structure du dépôt

```
hidden-moon/
  bootstrap.php      # autoload sans Composer
  sql/install.sql    # schéma BDD
  src/               # logique métier
  templates/         # vues PHP ($hp->url())
  public/            # sous-site autonome (index.php + .htaccess)
  install/           # blocs robots / sitemap à fusionner
```

## Mode A — Sous-site autonome

1. `mysql … < sql/install.sql`
2. Document root sur `public/`
3. `cp public/config.example.php public/config.php` et éditer
4. Routes : `index.php?a=index`, `?a=compose`, etc. (ou URLs propres via `.htaccess`)

## Mode B — Module dans un framework MVC

1. Submodule ou copie de ce dépôt (ex. `packages/honeypot/` ou `vendor/hidden-moon/`)
2. Appliquer `sql/install.sql`
3. Après connexion PDO :

```php
require_once '/chemin/vers/hidden-moon/bootstrap.php';
\Honeypot\Bootstrap::initPrismalab($pdo); // utilise SITE_URL, BASE_PATH si définis
```

Ou configuration explicite :

```php
\Honeypot\Bootstrap::init([
    'pdo'           => $pdo,
    'site_name'     => 'Mon site',
    'base_url'      => 'https://www.example.org',
    'base_path'     => '/app/www',
    'route_prefix'  => 'hidden_moon',
    'table_prefix'  => 'hmoon_',
]);
```

4. Contrôleur mince : templates via `Bootstrap::config()->templatePath($action)`, données via `Bootstrap::repository()`, auth admin de l'hôte.

5. **robots.txt** : `install/robots.block.txt` (`{PREFIX}` → `hidden_moon`)

6. **sitemap** : `install/sitemap.merge.php` ou route `/hidden_moon/sitemap`

Voir `install/host.inc_config.snippet.php` pour un exemple d'accroche bootstrap.

## Configuration

| Clé | Exemple | Rôle |
|-----|---------|------|
| `base_url` | `https://www.site.org` | URLs absolues RSS/sitemap |
| `base_path` | `/app/www` | Préfixe chemin local |
| `route_prefix` | `hidden_moon` | Segment URL |
| `table_prefix` | `hmoon_` | Préfixe tables SQL |

## API minimale

```php
$repo = \Honeypot\Bootstrap::repository();
$labId = $repo->ingestLabyrinth([
    'lab_title'     => 'Mon parcours',
    'raw_text'      => "## Partie 1\n…",
    'split_level'   => 'h2',
    'link_glossary' => true,
]);
$repo->publishLabyrinth($labId);
```
