# TODO — Problèmes restants

## Améliorations possibles

### 1. Tests unitaires encore trop basés sur la réflexion plutôt que sur le comportement

La plupart des tests des `FunctionsTrait` (`src/Crud/Functions/`) et des traits Crud (`src/Crud/`) vérifient encore l'existence de méthodes et leurs signatures via la réflexion, sans exécuter réellement les méthodes `doTest*` concernées. Celles qui nécessitent un environnement Symfony complet (kernel, base de données, client HTTP) ne sont pas couvertes fonctionnellement.

Pour aller plus loin, il faudrait des tests fonctionnels dans une application hôte Symfony avec une vraie API.

### 2. Nommage de la branche `dev-3.0` de easy-api-core

La branche git `dev-3.0` de `citizen63000/easy-api-core` devient `dev-dev-3.0` dans Composer (double préfixe `dev-`), ce qui prête à confusion dans `composer.json` :

```json
"citizen63000/easy-api-core": "dev-dev-3.0"
```

Envisager de renommer la branche en `3.0` (→ `dev-3.0` dans Composer) ou d'utiliser un alias :

```json
"citizen63000/easy-api-core": "dev-dev-3.0 as 3.0.0"
```

### 3. `EasyApiTestsBundle.php` sans test

**Fichier :** `src/EasyApiTestsBundle.php`

Classe vide étendant `Bundle`, aucun comportement à tester. À documenter comme exclusion volontaire de la couverture.
