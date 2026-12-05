# Magento 2 BDD example

[![CI](https://github.com/tkotosz/magento2-bdd-example/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/magento2-bdd-example/actions/workflows/ci.yml)

An example Magento 2 project whose feature is tested with [Behat](https://docs.behat.org) at four levels, from plain
PHP objects to the real `bin/magento` command, with
[bex/behat-magento2-extension](https://github.com/tkotosz/BehatMagento2Extension). It runs in the
[docker-magento](https://github.com/tkotosz/docker-magento) environment.

Magento 2.4.9, PHP 8.5, Behat 4.

## The feature

The module `Acme_StockIndicatorExport` (in `app/code/Acme/StockIndicatorExport`) exports a stock indicator for each
product: red when it's out of stock, yellow when its stock is 10 or less, green otherwise. The export writes a CSV file
(`var/export/stock_indicator_export/stock_indicators_<document id>.csv`), for one product, a list of products or the
whole catalog:

```bash
bin/magento acme:stock-indicator:export my-export ACME-001 ACME-002
bin/magento acme:stock-indicator:export my-export --full
```

[features/stock_indicator_export.feature](features/stock_indicator_export.feature) describes it: its requirements,
business rules, definitions, and the scenarios.

## The module's layers

| Layer | What's in it | Depends on |
|---|---|---|
| `Domain` | products, stock, the export document, stock indicators; the repository interfaces | nothing |
| `Application` | the export commands and their handlers | the domain |
| `Infrastructure` | the catalog from Magento's inventory, CSV files, the console command | Magento |

[Deptrac](https://github.com/deptrac/deptrac) checks that the layers stay apart ([deptrac.yaml](deptrac.yaml)). That's
what makes it possible to test the domain and the application without Magento's database.

## Four levels of testing

The same feature file runs in four Behat suites ([behat.php](behat.php)). Each suite has its own context in
[features/bootstrap/StockIndicatorExport](features/bootstrap/StockIndicatorExport) (`DomainContext`,
`ApplicationContext`, `IntegrationContext`, `EndToEndContext`), with its own definitions of the same steps: compare them
to see what changes from one level to the next.

| Suite | Runs | Magento | Database | Time |
|---|---|---|---|---|
| `domain` | the export with the domain's objects only | no | no | milliseconds |
| `application` | the application's command handlers, created by Magento's object manager, with in-memory test doubles | yes | no | about a second (10 s on the first run) |
| `integration` | the command handlers with Magento's catalog and inventory, and CSV files | yes | yes | seconds |
| `endtoend` | `bin/magento acme:stock-indicator:export`, then reads the CSV file | yes | yes | seconds, a new process per export |

- **domain:** checks the business rules. Fast, but it only covers the domain: the application's handlers don't run.
  With full coverage at the application level, this level is optional.
- **application:** checks the business rules and how the module is put together in Magento: the handlers get their
  dependencies from Magento's DI configuration. The suite's DI file,
  [features/bootstrap/di/in-memory.xml](features/bootstrap/di/in-memory.xml), replaces the catalog and the documents
  with in-memory test doubles, so it needs no database. Most scenarios belong at this level.
- **integration:** checks the module's Magento adapters (the catalog from Magento's inventory, the CSV files) against
  a real Magento. A few scenarios per adapter are enough.
- **endtoend:** checks that everything is wired up, as users run it. Slow; a few scenarios are enough. Here all of
  them run, to show that the same feature works at every level.

The extension gives the `application`, `integration` and `endtoend` suites their Magento services: the contexts and
helper classes get them in their constructors. Every scenario gets a new object manager, so no state carries over.

**The `integration` and `endtoend` suites delete every product before each scenario** (the "whole catalog" scenarios
need an empty catalog). Run them only against a test database, like the one below.

## Setup

With Docker (the environment is [docker-magento](https://github.com/tkotosz/docker-magento)'s
`docker-compose.yml`; Magento's packages come from the [Mage-OS mirror](https://mirror.mage-os.org/), so no access
keys are needed):

```bash
git clone https://github.com/tkotosz/magento2-bdd-example.git
cd magento2-bdd-example
docker compose run --rm install
docker compose up -d --wait
```

`docker compose run --rm install` runs docker-magento's installer: it installs the project's Composer packages, then
installs Magento into the environment's database (developer mode, no two-factor authentication for the admin).

The store is at https://magento.localhost/ (admin: `/admin`, user `admin`, password `admin123`). Other ports, or a
host name, can be set in a `.env` file; see docker-magento's README, which also explains trusting the local HTTPS
certificate.

## Running the tests

```bash
docker compose exec console vendor/bin/behat                       # all four suites
docker compose exec console vendor/bin/behat --suite=application   # one of them
docker compose exec console composer phpstan
docker compose exec console composer deptrac
```

The `domain` and `application` suites also run without the database, and even without Magento installed (CI does that:
see [.github/workflows/ci.yml](.github/workflows/ci.yml)).

## License

[MIT](LICENSE)
