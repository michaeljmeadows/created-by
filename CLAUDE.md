# CLAUDE.md

This package provides one trait, `CreatedBy`, which records who created, updated and deleted an Eloquent model. It is used by the club and inleaguewith apps.

## Commands

- `composer test`: run the tests.
- `composer code-standards`: Pint, then PHPStan at level 10.
- `vendor/bin/pint`: fix code style.
- `composer analyse`: PHPStan only.
- `vendor/bin/phpunit --filter=it_records_the_creator`: run one test.

## Package constraints

- PHP 8.3+ and Laravel 12 and 13 must keep working, so use no PHP 8.4-only syntax.
- `src/traits` is lower case on purpose and matches the autoload map. Do not rename it or either namespace (`michaeljmeadows\Traits`, `Michaeljmeadows\Traits`).
- The relationship method names, the `created_by`, `updated_by` and `deleted_by` columns and the event behaviour are public API.
- Methods added to the trait land on every model that uses it, so avoid adding helpers.
- The `App\Models\User` fallback passed to `config()` is deliberate. Keep it.
- Do not add application layers.
- Ask before adding or upgrading a dependency.

## PHP

- `declare(strict_types=1)` in every PHP file.
- Type all parameters and declare all return types.
- Make closures `static` where possible, with typed parameters and return types.
- Prefer `protected` over `private`.
- No `else`: return early.
- Methods are 20 lines or fewer.
- Use descriptive variable names.
- Do not declare classes `final`.
- Prefer helpers such as `config()` and `auth()` to facades.
- Prefer attributes to PHPDoc annotations.
- Add comments only when the code is complex enough to warrant them.

## Testing

- PHPUnit with Orchestra Testbench.
- Mark tests with `#[Test]` and name them in snake_case without a `test_` prefix.
- Test outcomes, not implementation. Do not use reflection.
- No comments in tests. Helpers are `protected`.
- Tests run on Testbench's in-memory SQLite `testing` connection. Leave `DB_CONNECTION` unset or set it to `testing`.

## Git

- Work on `main`.
- Show the whole diff and wait for approval before committing.
- One conventional commit subject line, with no body, `Co-Authored-By` or session trailers.
- Push `main`. Never force-push.
- Releases are git tags. Recommend a version and ask before tagging.
