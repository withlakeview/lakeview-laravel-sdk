# lakeview/laravel-sdk

The Laravel package for Lakeview's API. It puts the PHP SDK (`lakeview/php-sdk`, repository `withlakeview/lakeview-php-sdk`) into a Laravel app.

The client and every API call are in the PHP SDK, with the API spec, the generator and the shared cases. A call, an answer, the upload, the retries or the signature check is changed there, never here. This package has only what needs Laravel:

- `src/LakeviewServiceProvider.php`: the config, the client in the container, the `lakeview.webhook` alias, and the upload addresses that Telescope must hide.
- `src/Http/StorageHandler.php`: sends file parts through `Http::fake()` without the events and global middleware that would record a presigned address.
- `src/Http/Middleware/VerifyWebhookSignature.php`: reads the config and answers 403; the check itself is the PHP SDK's `Webhook::verify`.
- `config/lakeview-sdk.php` and `resources/boost/`.

## When this package needs a release

`composer.json` accepts one minor version line of the PHP SDK while that is below 1.0. A new call or a fix there reaches apps with `composer update`, so nothing is released here. A breaking release there needs three things here: the new version in `composer.json`, a run of the tests, and a release.

## Checks

- `composer q` runs everything: Rector and Pint in check mode, the comment check, PHPStan on `src/`, and Pest.
- `composer lint` applies Rector and Pint.
- `composer install` installs the lefthook hooks: before a commit, Pint and Rector on staged files and, when PHP is staged, PHPStan on all of `src/`; and a conventional subject on commit.
- `LAKEVIEW_PHP_SDK_DIR=<checkout> LAKEVIEW_PHP_SDK_VERSION=<version> scripts/q-all-php.sh 8.5` checks this package with a PHP SDK that is not released yet.
- GitHub runs `scripts/q-all-php.sh` on a fresh resolve (`composer q` on PHP 8.5, the tests on 8.4 and 8.3, and once more on 8.3 with the oldest packages allowed, Laravel 12 among them) on each pull request that is ready for review (`.github/workflows/ci.yml`). `main` requires it to pass.

## Rules

- Coding standards: `.ai/rules/app.md` (`src/**`), `.ai/rules/tests.md` (`tests/**`), `.ai/rules/comments.md` (`src/**`, `tests/**`, `scripts/**`, `config/**`), `.ai/rules/domain-language.md` (`src/**`, `tests/**`).
- Every public class, config key, environment variable and middleware alias is used by outside apps. A change that breaks a caller is `feat!`.
- Commit types follow release-please: any type with a visible changelog section in `release-please-config.json` (`feat:`, `fix:`, `perf:`, `revert:`, `refactor:`, `docs:`) belongs in the next release. Cleanup that must not release is `chore:`, `test:`, `build:`, `ci:` or `style:`.
- A release is made by hand with the `gh` login; no other token is needed. Pre-1.0, a breaking change is a minor bump and anything else a patch.
    1. From main, open a PR titled `chore(main): release X.Y.Z` that changes only `CHANGELOG.md` and `.release-please-manifest.json`. The new `CHANGELOG.md` section is in release-please's format (see the earlier sections) and lists every breaking change and every commit since the last tag whose type has a visible section in `release-please-config.json`, each with its PR and commit.
    2. Once `CI Gate` has passed, squash-merge it with `gh pr merge <n> --squash`.
    3. `gh release create vX.Y.Z --target <merge commit> --title vX.Y.Z --notes-file <a file holding the new section>`. Packagist picks the tag up by itself; check https://repo.packagist.org/p2/lakeview/laravel-sdk.json.
- `resources/boost/` ships to consumers' Laravel Boost; Boost reads it only from packages that an app requires directly, so it stays here and points to the PHP SDK's `docs/methods.md` for the calls.
- Never cite a document by section number. Say the rule in plain words, or quote it.

## Agent skills

### Issue tracker

Issues and specs live in GitHub Issues on `withlakeview/lakeview-laravel-sdk`, managed with the `gh` CLI. To create, label, link or close issues, see `docs/agents/issue-tracker.md`.

- A `ready-for-agent` ticket is self-contained: build from its body, lakeview's `GLOSSARY.md` and the code.
- Size each ticket for one `/implement` session.
- A ticket names what a caller of the SDK sees and does with terms from lakeview's `GLOSSARY.md`; a word that is not there is added there as a term when the ticket is written, not left for the build to choose.

### Triage labels

Default vocabulary: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

This repo has no glossary of its own. Lakeview owns the vocabulary, so the terms are in `GLOSSARY.md` at the root of the lakeview repo (`../lakeview/GLOSSARY.md` beside this checkout). When a term is missing there, see `docs/agents/domain.md`.
