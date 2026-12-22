# Changelog

## 4.6.0 - 2026-12-22

- Changed: the `bc-check` job installs `roave/backward-compatibility-check` in a directory of its own
  (`$RUNNER_TEMP/roave-bc-check`, Composer package cache restored), no longer restores the bundle's `vendor/` and no
  longer waits for the `setup` job. The tool requires `symfony/console`
  ^7, and `symfony/framework-bundle` 8.1.14+ conflicts with console 7: as a dev dependency of `composer-ci.json` it
  pinned the CI lock of every bundle with FrameworkBundle to Symfony 7.4, and the check then compared a Symfony 8 tag
  with a Symfony 7 `HEAD` (false breaks in Symfony's own bundle class hierarchy).
- Added: `composer-ci.json` must not mention `roave/backward-compatibility-check` at all (`NotContainsRule`).
- Changed: the PHPUnit cells and the Elasticsearch job no longer remove the tool from the CI manifest.
- Upgrading: `COMPOSER=composer-ci.json composer remove --dev --no-update roave/backward-compatibility-check`, then
  `COMPOSER=composer-ci.json composer update` on PHP 8.4, pin `php-bundle.yml@v4.6.0`. Run the check locally from a
  separate install: `mkdir -p /tmp/roave-bc-check && composer require --working-dir=/tmp/roave-bc-check
  roave/backward-compatibility-check:^8.20` (Composer does not create the working directory).

## 4.5.2 - 2026-12-08

- Changed: the `rector.php` templates need Rector 2.9.3 or newer. They drop `withPreparedSets(instanceOf:, earlyReturn:)`
  (deprecated, the rules moved to `codeQuality` and `codingStyle`) and the skips of `NewlineAfterStatementRector`
  and `PostIncDecToPreIncDecRector`, and skip `EventSubscriberToAttributeRector` unconditionally.
- Changed: `php-bundle.yml` runs `actions/checkout@v7`, `actions/cache@v6` and `actions/upload-artifact@v7`.
- Upgrading: `COMPOSER=composer-ci.json composer update 'phpstan/*' rector/rector -W` if the lock holds Rector below
  2.9.3 (2.9.4 fixes the case-only class rename of 2.9.3), copy the `rector.php` template, pin `php-bundle.yml@v4.5.2`.

## 4.5.1 - 2026-12-07

- Fixed: the `rector.php` templates skip `EventSubscriberToAttributeRector` (Rector 2.9.3). It rewrites event
  subscribers to `#[AsEventListener]`, which needs the host's autoconfiguration; bundles register subscribers explicitly.
- Upgrading: copy the `rector.php` template of the bundle's profile, pin `php-bundle.yml@v4.5.1`.

## 4.5.0 - 2026-12-04

- Added: `composer-ci.json` must require `msstc4php/phpstan-rules` (not under `php74`: the rules need PHP 8.2). The
  rules catch what deptrac cannot see: debug output, service locators, framework types in inner layers.
- Added: `.github/dependabot.yml` must exist, so dependency updates, this standard's tag included, arrive as pull
  requests that run the checks.
- Upgrading: `COMPOSER=composer-ci.json composer require --dev msstc4php/phpstan-rules:^0.2`, copy
  `.github/dependabot.yml` from skeleton-bundle, pin `php-bundle.yml@v4.5.0`. A keyed locator typed
  `Psr\Container\ContainerInterface` becomes `Symfony\Contracts\Service\ServiceProviderInterface<T>`.

## 4.4.0 - 2026-11-27

- Added: a `symfony-versions` entry may set `php-max`, the highest PHP of the matrix it is tested with. Symfony 5.4 is
  out of support and calls `spl_object_hash()`, which PHP 8.6 deprecates: `{"version":"5.4.*","label":"5.4","php-max":"8.5"}`.
- Upgrading: pin `php-bundle.yml@v4.4.0`; nothing else changes.

## 4.3.0 - 2026-11-27

- Added: PHP 8.6 to the default `php-versions` of the PHPUnit matrix (`["8.2","8.3","8.4","8.5","8.6"]`), with
  Symfony 7.4 and 8. The templates are unchanged: PHPStan still analyses for PHP 8.2–8.5.
- Upgrading: pin `php-bundle.yml@v4.3.0`; nothing else changes. A bundle that cannot run on PHP 8.6 yet sets
  `php-versions` in its `checks.yml`.

## 4.2.0 - 2026-11-27

- Added: `.github/workflows/checks.yml` must run on a `schedule` (`schedule:` with a `- cron:` entry). CI otherwise runs
  only on a push, so an advisory published after the last push stayed unseen by `composer audit` (eighteen packages
  carried the Symfony advisories of 2026-11-25 until someone pushed).
- Upgrading: add to the `on:` of `checks.yml` a weekly run, e.g. `schedule: [{cron: '23 4 * * 1'}]`, and pin
  `php-bundle.yml@v4.2.0`. From 4.0.x also copy the 4.1.1 `rector.php` of your profile.

## 4.1.2 - 2026-11-27

- Fixed: `php-bundle.yml` checks the standard out at its own tag (`v4.1.2`); 4.1.1 still verified bundles against the
  4.1.0 templates, so a bundle with the 4.1.1 `rector.php` failed "Standard compliance".
- Fixed: the vendor cache key carries the ISO week (UTC). Without a lock file the cached vendor never resolved again,
  so `composer audit` kept failing on versions a newer release had already fixed.
- Upgrading: pin `php-bundle.yml@v4.1.2`; nothing else changes. Releasing the standard: bump the `ref:` in
  `php-bundle.yml` together with the tag.

## 4.1.1 - 2026-11-25

- Fixed: the `rector.php` templates (default, `php74`, `php84`) skip `PostIncDecToPreIncDecRector` only where the rule
  still exists. Rector 2.9 removed it, and a skip of a missing rule fails `rector process` ("These rules from
  $rectorConfig->skip() do not exist"); Rector 2.8 and earlier still skip it as before.
- Upgrading: copy the new `rector.php` and pin `php-bundle.yml@v4.1.1` (or the templates `ref:`); nothing else changes.

## 4.1.0 - 2026-11-09

- Changed: `ComposerManifestRule` accepts the `msstc4php` vendor next to `msstc4symfony`, for bundles of package
  families whose core is a plain `msstc4php` library (`msstc4php/vo-base-bundle`).
- Upgrading: pin `php-bundle.yml@v4.1.0`; nothing else changes.

## 4.0.0 - 2026-10-26

- Removed: Codecov. The workflow has no `slug` and `run-codecov` inputs and no `CODECOV_TOKEN` secret, a
  `symfony-versions` entry has no `codecov` key (an extra key is ignored), and the standard reports a leftover
  `codecov.yml` instead of requiring it. The PHPUnit cells run without a coverage driver and write no `coverage.xml` or `junit.xml`;
  Infection keeps its own coverage run.
- Changed: the `.gitignore` template drops `/junit.xml`.
- Upgrading: pin `php-bundle.yml@v4.0.0` and remove `slug`, `run-codecov` and the `secrets:` block from `checks.yml`
  (GitHub rejects an input or secret the workflow does not declare; `secrets: inherit` is fine), drop the `codecov` keys from `symfony-versions`, delete
  `codecov.yml` and its `.gitattributes` line, remove `/junit.xml` from `.gitignore` and the Codecov badge from the
  README. Remove `codecov/*` from the required status checks if branch protection lists them; the `CODECOV_TOKEN`
  secret and the Codecov app can go too.

## 3.3.0 - 2026-10-22

- Added: the `library` package kind, declared as `"extra": {"bundle-standard": {"kind": "library"}}` (default
  `bundle`). A library's `src/` holds the layer directories without `DependencyInjection/`, plus `Resources/`, and no
  `<Name>Bundle.php`; its `deptrac.yaml` is the new `templates/deptrac-library.yaml` (the canonical layers without
  `DependencyInjection` and `BundleRoot`); every compiler pass in it is a violation; its `composer.json` needs neither
  `extra.symfony.require` nor `conflict.symfony/symfony = "*"`.
- Added: `PackageKindRule` reports a `kind` other than `bundle` or `library`; the rest of the package is then checked
  as a bundle.
- Changed: `StandardDefinition::rules()` takes the kind as a third argument (default `PackageKind::Bundle`);
  `SourceLayoutRule`, `CompilerPassLocationRule`, `DeptracConfigRule` and `ComposerManifestRule` take it as a
  constructor argument. `DeptracConfigRule` throws `StandardTemplateException` for a template of the other kind, or
  one with a `BundleRoot` layer but no `%BUNDLE_CLASS_PATTERN%` placeholder (or the reverse).
- Changed: the PHPUnit cells of a library pin only the Symfony components its `composer-ci.json` lists, without the
  kernel core, and assert the version of the first of them; a library without Symfony components pins and asserts
  nothing. Bundles are pinned and checked as before.
- Upgrading: bundles change nothing but the tag. A library declares the kind and copies
  `templates/deptrac-library.yaml` to `deptrac.yaml`. A library without Symfony components passes the single
  `symfony-versions` entry `[{"version":"none","label":"none","codecov":true}]`. Its version is never pinned, but it
  names the PHPUnit checks (`PHPUnit (PHP 8.4, Symfony none)`), so update the required status checks. The label is
  part of the cache key.

## 3.2.0 - 2026-10-22

- Added: the `run-phpstan-per-symfony` input (default `true`). The PHP 8.4 PHPUnit cell of each `symfony-versions`
  entry also runs `phpstan analyse -c phpstan-ci.neon` against the dependencies it has just resolved. The `PHPStan`
  job sees one Symfony version only, and the dependency releases of the day its cache was filled. The `matrix` job
  warns for an entry that has no PHP 8.4 cell.
- Upgrading: no file changes. The new step may report findings that the `PHPStan` job does not. Fix them, or add
  one-version findings to `phpstan-baseline.neon`. A package whose code targets several majors of an optional
  library at once (Elastica 7 next to 8/9) cannot be analysed against one install: set
  `run-phpstan-per-symfony: false`.

## 3.1.0 - 2026-10-22

- Added: `.php-cs-fixer.dist.php` (all profiles) enables `ordered_class_elements` with its default order.
- Fixed: the `Makefile` template declares every target in `.PHONY`; the `test` and `test-integration` hints no
  longer claim that every integration suite needs the `composer-ci.json` install.
- Fixed: the comments of `phpunit.xml.dist` (deprecations silenced with `@`, such as `trigger_deprecation()`, are
  not counted) and `phpstan-ci.neon` (the baseline may, not must, carry `class.notFound` entries).
- Upgrading: copy `.php-cs-fixer.dist.php`, `Makefile`, `phpunit.xml.dist` and `phpstan-ci.neon` of your profile (the
  `php74` `phpunit.xml.dist` is unchanged) and run `make fix`: it moves class elements in `src/` and `tests/` into the
  rule's order without changing any logic.

## 3.0.0 - 2026-10-19

- Added: `DeptracConfigRule` — `deptrac.yaml` declares the canonical layers of `templates/deptrac.yaml` with
  `^<bundle class>$` as `BundleRoot`, holds only `paths: [./src]`, `layers` and `ruleset`, and may only narrow the
  canonical ruleset (`exclude_files` and `skip_violations` are rejected).
- Added: `SourceLayoutRule` — `src/` holds only the layer directories, `Resources/` and one `<Name>Bundle.php`;
  `src/Domain/` only the Domain and DomainService directories.
- Added: `CompilerPassLocationRule` — every named or anonymous class that implements `CompilerPassInterface` or
  extends a Symfony `…Pass` lives in `src/DependencyInjection/CompilerPass/`.
- Added: `templates/deptrac.yaml`; root keys other than `deptrac` and transitive `+Layer` dependencies are rejected;
  the key order inside a layer is not significant.
- Added: `phpstan.dist.neon` (php82, php84) sets `checkMissingOverrideMethodAttribute: true` — `#[\Override]` on every
  overriding or implementing method.
- Added: `SourceLayoutRule` also rejects class declarations under `src/Resources/` and dot directories in `src/`.
- Changed: `bin/verify-standard.php` exits with code 2 and "The standard cannot be loaded: …" when a template is broken
  (checked even when the bundle lacks `deptrac.yaml`), and "The bundle cannot be read: …" for an unreadable directory or file.
- Changed: the `php74` profile is exempt from the three layout rules.
- Changed: `symfony/yaml` moved from `require-dev` to `require`.
- Changed: the reference bundle of the test suite is skeleton-bundle.
- Upgrading: copy `templates/deptrac.yaml` and `templates/phpstan.dist.neon`, move classes into the canonical layers, add
  `#[\Override]` where PHPStan reports `method.missingOverride`.

## 2.0.1 - 2026-10-14

- Fixed: `symfony/polyfill` and `symfony/polyfill-*` in `require` is checked like the contracts packages (one major per alternative,
  e.g. `^1.31`) instead of being held to the lockstep `^7.4|^8.0`.

## 2.0.0 - 2026-10-14

- Changed: the default runtime profile is `php82` — `require.php` must be `>=8.2`; the shared templates keep the
  code on PHP 8.2 (`phpstan.dist.neon` `phpVersion: {min: 80200, max: 80599}`, `rector.php`
  `withPhpVersion(PHP_82)` + `withPhpSets(php82: true)`, `.php-cs-fixer.dist.php` `new_expression_parentheses`).
- Changed: `php-versions` defaults to `["8.2","8.3","8.4","8.5"]`; the "minimal" job runs on PHP 8.2 by default.
- Added: the `php84` profile with its own templates (the previous shared ones).
- Added: the `matrix` job builds the PHPUnit cells and skips those below the package's runtime profile or below
  a `symfony-versions` entry's new `php` field (Symfony 8 → `"php":"8.4"`); the prefer-lowest cell is the first
  remaining pair; no remaining pair or an unknown runtime profile fails the job; `run-codecov` with no cell to
  upload from warns. The cells drop Infection, which needs PHP 8.3.
- Changed: Codecov uploads from the `PRIMARY_PHP` (8.4) cell instead of a hard-coded `8.4`.

### Upgrading from 1.x

- A package without a declared profile requires `php >=8.2` and takes the new `rector.php`, `phpstan.dist.neon`
  and `.php-cs-fixer.dist.php`; its code must parse on PHP 8.2 (no typed class constants, no `new X()->m()`);
  `composer-ci.json` requires `friendsofphp/php-cs-fixer` `^3.76` (`new_expression_parentheses`).
- PHP 8.3/8.4 functions need the matching `symfony/polyfill-php8x` (in `require` when `src/` calls them); only the
  PHP 8.2/8.3 PHPUnit cells catch a missing one. Rector no longer adds `#[Override]` to new code.
- A package that needs PHP 8.4 declares `"extra": {"bundle-standard": {"runtime": "php84"}}` and takes the
  templates from `templates/php84/`.
- A package passing its own `symfony-versions` adds each entry's lowest PHP: `"php":"8.2"` to Symfony 7.4,
  `"php":"8.4"` to Symfony 8.

## 1.1.0 - 2026-10-05

- Optional Elasticsearch integration job (`elasticsearch` input).

## 1.0.0 - 2026-10-04

- First release: the verifier and the reusable workflow.
