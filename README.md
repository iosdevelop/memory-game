# Memory Game

A Drupal 12 module with one HTTP endpoint that returns a shuffled memory game grid as JSON. Every card in the grid appears exactly twice.

## Requirements

- Drupal 12 (tested on 12.0.0-beta2)
- PHP 8.5

## Install

Copy or link this repository to `web/modules/custom/memory_game`, then enable it:

```sh
vendor/bin/dr en memory_game
```

Anyone calling the endpoint needs the `access content` permission. The standard install profile gives it to anonymous users.

## API

```
GET /memory-game/card-grid?rows=4&columns=6
```

Rules:

- `rows` and `columns` are required whole numbers from 1 to 6.
- At least one of them must be even, so every card has a pair.
- `rows × columns` can be at most twice the number of cards in the deck. The default deck has 15 cards, so the largest grid is 30 cards (6×5 or 5×6), and 6×6 is rejected.

Each request reshuffles the cards, and responses are never cached.

Success (`200`):

```json
{
  "meta": {
    "success": true, "rows": 2, "columns": 2, "cardCount": 4, "uniqueCardCount": 2,
    "uniqueCards": ["Thor", "Loki"],
    "limits": { "maxSide": 6, "maxCards": 30 }
  },
  "errors": [],
  "data": { "cards": [["Loki", "Thor"], ["Thor", "Loki"]] }
}
```

Invalid input (`400`) lists every problem found:

```json
{
  "meta": { "success": false, "limits": { "maxSide": 6, "maxCards": 30 } },
  "errors": [ { "code": "not_integer", "field": "rows", "message": "`rows` must be a whole number." } ],
  "data": null
}
```

| `code` | `field` | Meaning |
|---|---|---|
| `missing` | `rows` / `columns` | The value is absent or empty |
| `not_integer` | `rows` / `columns` | The value isn't a whole number, e.g. `A`, `2.5`, `2e0` or `rows[]=2` |
| `out_of_range` | `rows` / `columns` | The value is below 1 or above `maxSide` |
| `both_odd` | `null` | Both values are odd |
| `too_many_cards` | `null` | `rows × columns` is more than `maxCards` |

Clients should branch on `code`; `message` is for display only. `limits` tells a client which sizes it can offer. [openapi.yaml](openapi.yaml) has the full schema.

### Examples

| Request | Result |
|---|---|
| `?rows=4&columns=6` | 200 |
| `?rows=3&columns=6` | 200 |
| `?rows=0&columns=6` | 400 `out_of_range` |
| `?rows=10&columns=6` | 400 `out_of_range` |
| `?rows=3&columns=3` | 400 `both_odd` |
| `?rows=6&columns=6` | 400 `too_many_cards` |
| `?rows=A&columns=6` | 400 `not_integer` |

## Changing the deck

The cards come from `CardGrid::DEFAULT_DECK`. To use a different deck, pass it in [memory_game.services.yml](memory_game.services.yml):

```yaml
services:
  Drupal\memory_game\CardGrid:
    autowire: false
    arguments: [['Card A', 'Card B', 'Card C']]
```

Every card in the deck must be unique. `maxCards` adjusts automatically to the deck size.

## Code layout

- [src/CardGrid.php](src/CardGrid.php) holds all validation and grid building. It's plain PHP with no Drupal dependencies.
- [src/Controller/MemoryGameController.php](src/Controller/MemoryGameController.php) reads the query string and returns `CardGrid`'s result as JSON.
- [src/Hook/MemoryGameHooks.php](src/Hook/MemoryGameHooks.php) implements `hook_help` as an OOP hook. The module has no `.module` file.

## Testing

### Unit tests (no Drupal site needed)

```sh
composer install
composer test:unit
```

### Functional tests and static analysis (needs a Drupal 12 site)

The functional tests need a Drupal 12 site. One way to set one up is with DDEV, using the files in [dev/ddev/](dev/ddev/). These steps assume the site lives next to this repo, at `../memorygame-site`:

```sh
mkdir ../memorygame-site && cd ../memorygame-site
ddev config --project-name=memorygame-d12 --project-type=drupal12 --docroot=web --php-version=8.5
ddev start
ddev composer create-project drupal/recommended-project:12.0.0-beta2 --no-interaction
ddev composer require --dev --no-interaction drupal/core-dev:12.0.0-beta2
# drupal/core's release archive leaves out tests/, which holds BrowserTestBase.
ddev composer config preferred-install.drupal/core source
ddev composer reinstall drupal/core --no-interaction
# Mount the module into the site. Do this after create-project: that command
# refuses to run if web/modules already exists.
cp ../memorygame/dev/ddev/docker-compose.mounts.yaml .ddev/ && ddev restart
# Install into MariaDB. Core's `dr install` only supports SQLite, and Drush
# has no Drupal 12 release yet.
mkdir -p scripts && cp ../memorygame/dev/ddev/install-mysql.php scripts/
ddev exec php scripts/install-mysql.php
ddev exec vendor/bin/dr en memory_game
```

Then run:

```sh
# All tests, unit and functional.
ddev exec "SIMPLETEST_DB=mysql://db:db@db/db SIMPLETEST_BASE_URL=http://web \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/custom/memory_game/tests"
# Static analysis: PHPStan level 8 with the Drupal deprecation rules.
ddev exec vendor/bin/phpstan analyse -c web/modules/custom/memory_game/phpstan.neon.dist
# Drupal coding standards.
ddev exec vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/custom/memory_game/src web/modules/custom/memory_game/tests
```
