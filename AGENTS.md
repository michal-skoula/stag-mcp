# Working in this repository

Read [CONTRIBUTING.md](CONTRIBUTING.md) before your first commit. It covers commits, pull requests and what happens in review.

Read [CLAUDE.md](CLAUDE.md) too, whichever agent you are. It holds the code style and the Laravel guidelines.

## What this project is

An MCP server, written in Laravel, that gives AI assistants the timetable, grades, exams and other records in IS/STAG, the study information system of Czech universities. Students and teachers sign in, link their STAG account once and connect their assistant to `/mcp/stag`. [README.md](README.md) explains both layers of authentication and how to write a tool.

## Commands

```sh
composer setup                          # install, create .env, migrate, make OAuth keys, build assets
composer dev                            # run it on http://127.0.0.1:8000
vendor/bin/pint                         # format; CI runs it with --test
composer test                           # every test
php artisan test --compact --filter=x   # some of them
php artisan mcp:inspect                 # call the tools by hand, against the real STAG
docker build -t stag-mcp .              # the container image
```

## Things to know

- STAG's API is odd and its documentation is often wrong. `.claude/skills/stag-quirks/SKILL.md` lists what was found by trying. Read it before you touch a STAG call, and `.claude/skills/writing-stag-tools/SKILL.md` before you add or change a tool.
- STAG is a production system with real student records, and its writes are plain GET requests. Never call a writing endpoint to see what it does.
- Without OAuth signing keys, `/mcp/stag` answers 500 instead of 401 to anyone without a valid personal token. The tests pass either way, so they won't tell you.
- There is no page at `/`. It answers 404. Use `/up` or `/login` to see whether the app runs.
- `/up` doesn't touch the database. `/login` does, because sessions are stored there.

## Deploys

Every push to `main` deploys to production, so nothing goes there except through a pull request. The server runs PHP 8.5 with nginx, MySQL, a queue worker and the scheduler.

The container runs the same app on PHP 8.4, see "Running it in Docker" in the README. Code has to work on both versions.
