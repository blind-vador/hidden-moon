# hidden-moon

Pot de miel **éditorial** : collez un texte, obtenez un **parcours de lecture** (pages liées, sommaire, glossaire, RSS, sitemap). PHP 7.4+, PDO, sans framework.

Dépôt public : [github.com/blind-vador/hidden-moon](https://github.com/blind-vador/hidden-moon)

## Installation rapide (sous-site autonome)

```bash
mysql -u root -p ma_base < sql/install.sql
cp public/config.example.php public/config.php
# Document root → public/ (le reste du dépôt hors web)
```

## Intégration dans un site existant

Voir [INTEGRATION.md](INTEGRATION.md) — adaptateur MVC mince, submodule ou copie du dépôt.

## Contenu

| Zone | Rôle |
|------|------|
| `src/` | Config, Repository, découpe texte, sitemap, RSS |
| `templates/` | Vues PHP (admin, public, aide) |
| `public/` | Entrée autonome + `.htaccess` |
| `sql/install.sql` | Schéma MySQL (`hmoon_*`) |
| `install/` | Blocs robots.txt / sitemap à fusionner |

## Licence

MIT
