# Extensions NovaCreneaux

Catalogue officiel des extensions de NovaCreneaux (dépôt `YoannFm/NovaCreneaux`), le système de réservation de créneaux.

## Installer une extension

Dans NovaCreneaux : **Admin > Extensions**. Le site lit le catalogue de ce dépôt (`index.json`), télécharge l'archive
de l'extension choisie et vérifie sa signature avant de l'installer. Aucune copie de fichier à la main n'est nécessaire.

Une extension est du code PHP qui s'exécute avec tous les droits du site : seules les archives signées de ce catalogue
peuvent être activées.

## Contenu du dépôt

| Chemin | Rôle |
|---|---|
| `plugins/<id>/` | Sources d'une extension (`plugin.json`, `src/`, `routes/`, `resources/views/`, `database/migrations/`) |
| `index.json`, `index.json.sig` | Catalogue signé, régénéré à chaque publication |
| Releases `<id>-X.Y.Z` | Archive `<id>-X.Y.Z.zip` et sa signature `.zip.sig` |

## Publication

Chaque étiquette `<id>-X.Y.Z` lance le workflow `.github/workflows/release.yml` : il construit l'archive de l'extension
avec les scripts de NovaCreneaux, la signe, vérifie la signature avec la clé publique des extensions du site, crée la
release, puis régénère et signe `index.json`.

## Licence

MIT, voir `LICENSE`.
