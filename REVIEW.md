# Review instructions

For whoever reviews a pull request here, person or agent. Project background is in `AGENTS.md` and `CLAUDE.md`.

## Important means

It breaks behaviour, leaks data, loses data, or can't be rolled back. Everything else is a nit.

## Critical changes

These get a second reviewer. Describe them in plain words:

- Login, personal tokens, OAuth and the STAG ticket: who a request acts as, and what a token can reach
- A tool that writes to STAG. The university runs one live system and there is no undo.
- What a tool returns or telemetry stores about a person, especially anyone but the caller
- Database migrations, and anything that deletes or rewrites stored data
- `APP_KEY` and the Passport keys. A changed `APP_KEY` makes every stored STAG ticket unreadable.
- CI, `Dockerfile`, `docker/` and other files that run with secrets

## Always check

- New behaviour has a test that would fail without it
- Tests fake STAG. None of them calls the real one.
- A new tool is registered in `StagMcpServer`, and one that needs a login uses `RequiresStagLogin`
- CI still runs the real linter and tests, and nothing was switched off to make it pass

## Skip

- Anything lint, types or tests already catch
- Generated files and lockfiles
- Style, unless it hides a bug. At most five nits per review.
