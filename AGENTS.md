# AGENTS.md — Easy API Tests

Instructions pour les contributeurs et agents IA travaillant sur **citizen63000/easy-api-tests**.

## Identité du projet

- Package Composer : `citizen63000/easy-api-tests`
- Namespace principal : `EasyApiTests\`
- Type : bundle Symfony qui fournit des traits et classes pour faciliter les tests fonctionnels d'API REST.
- PHP : `^8.3` (composer.json) ; conteneur Docker en PHP 8.4.

Pour la documentation fonctionnelle complète (installation, configuration, utilisation des traits CRUD, fixtures, assertions), **se référer au `README.md`** qui fait autorité. Ce fichier ne duplique pas ces informations.

## Environnement de développement

Prérequis : Docker avec le plugin Compose.

```bash
docker compose up -d --build
docker compose exec -T app composer install
```

Le répertoire du projet est monté dans `/app` et le `working_dir` du service `app` est déjà `/app`.

## Tests unitaires

### Exécuter les tests

```bash
# Commande recommandée
make test

# Équivalent direct
docker compose exec -T app ./vendor/bin/phpunit --configuration phpunit.xml.dist

# Via le script Composer
docker compose exec -T app composer test

# Un seul fichier
docker compose exec -T app ./vendor/bin/phpunit --configuration phpunit.xml.dist tests/Unit/Core/ApiOutputTest.php

# Filtrer une méthode
docker compose exec -T app ./vendor/bin/phpunit --configuration phpunit.xml.dist --filter testMethodName
```

### Couverture

Xdebug est installé dans le conteneur avec le mode `coverage`.

```bash
make test-coverage
make test-coverage-html
```

Le rapport HTML est écrit dans `coverage/index.html`, répertoire ignoré par Git.

### Écrire et faire évoluer les tests

1. Créer `tests/Unit/<Chemin>/<Classe>Test.php` en respectant la même arborescence que `src/`.
2. Étendre `PHPUnit\Framework\TestCase`.
3. Utiliser le namespace `EasyApiTests\Tests\Unit\<Chemin>` (autoload-dev dans `composer.json`).
4. Exécuter le nouveau fichier, puis `make test`.

Conventions :

- Un test vérifie un comportement précis et possède des assertions explicites.
- Les tests unitaires ne nécessitent ni base de données ni kernel Symfony complet.
- Pour un trait, créer une petite classe concrète de test qui l'utilise.
- Mocker les collaborateurs externes (client HTTP, token storage, etc.).
- Les traits de `src/Crud/` (ex. `CreateTestTrait`) sont des points d'entrée qui délèguent aux fonctions de `src/Crud/Functions/` : tester en priorité les `FunctionsTrait` qui contiennent la logique.

## Conventions du bundle

- Autoload PSR-4 : `EasyApiTests\` vers `src/`.
- PHP 8.3 est la version minimale supportée (composer.json).
- Conserver le style du fichier modifié et des types de retour explicites pour le nouveau code.
- Vérifier les versions réelles dans `composer.json` et `vendor/` avant d'utiliser une API Symfony ou PHPUnit.
- Le script `composer clean-code` existe et utilise PHP-CS-Fixer (configuration dans `.php-cs`).

## Contribution

- La branche principale est `main`.
- Utiliser des messages de commit clairs et des changements limités au sujet.
- Exécuter `make test` avant de soumettre une modification.
- Pour une nouvelle fonctionnalité, ajouter ou adapter les tests unitaires dans le même changement.
- Ne pas publier de version, déployer ou modifier une configuration de production sans autorisation explicite.

## Ressources

- Documentation fonctionnelle : `README.md`
- Package core associé : https://github.com/citizen63000/easy-api-core
- PHPUnit : https://phpunit.readthedocs.io/
- Symfony : https://symfony.com/doc/
