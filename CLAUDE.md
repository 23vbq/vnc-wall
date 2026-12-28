# Working conventions

- Do not make changes unless explicitly told to. A question ("can we…?", "could you…?", "how would…?") gets an answer or a proposal, not an implementation. Wait for a clear instruction before editing files, installing packages or running commands that change anything.

- Everything in English: code, identifiers, commit messages, docs, config files.
- No comments in code. Exceptions: PHPStan annotations and PHPDoc, only where genuinely needed and confirmed with the user first.
- Tests follow the given / when / then structure: three sections separated by blank lines, without `// given`, `// when`, `// then` comments.
- Code lives in feature modules: `src/<Module>/{Entity,Repository,Controller,Command,Service,Dto,Form,Enum,Security,EventListener}`. Code used by more than one module, such as pagination, lives in `src/Shared`. No DDD layers, no API Platform: REST endpoints are hand-written controllers.
- Calls that change state get their own line. Never hide them in `render()` data or other arguments.
- Do not add a class that nearly duplicates another: extend or merge the existing one (one `UserData` serves both create and edit).
- Generate migrations with `make:migration` and review the result; do not write them by hand. Never run them: the user runs migrations.
- Work in steps, one commit each. Keep application changes and test changes in separate commits.
- Never commit. At most, propose a commit message and leave committing to the user.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/). The type follows the effect: `fix` only when behaviour was wrong, `refactor` for changes with no behaviour change.
- Versioning follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
- `CHANGELOG.md` follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/): every user-facing change gets an entry under `[Unreleased]`, linking its pull request: `([#N](https://github.com/23vbq/vnc-wall/pull/N))`.
- Authentication errors never reveal why sign-in failed: always "Invalid credentials.".

# Commands

Run from the repository root; the app runs in the `app` container.

- Tests: `docker compose exec -u www-data app vendor/bin/phpunit`
- Single test: `docker compose exec -u www-data app vendor/bin/phpunit --filter LoginTest`
- Static analysis: `docker compose exec -u www-data app vendor/bin/phpstan analyse`
- Code style: `docker compose exec -u www-data app vendor/bin/php-cs-fixer check`
