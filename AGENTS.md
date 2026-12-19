# TeamPool agent instructions

These instructions apply to AI agents working in this repository.

## Project state

TeamPool currently has the database foundation, `AllocationService`, admin allocation-run persistence, payment webhook intake, contribution processing from queued payment events, and a fan contributions endpoint. Do not assume authentication screens exist unless they are present in the code.

## Scope

- Complete only the requested phase or task.
- Do not implement unrequested business logic or later-phase work.
- Prefer the smallest change that satisfies the request.
- Follow existing Laravel, Vue, Inertia, Pest, and Pint conventions in this repository.

## Documentation history

After every relevant development phase, review and update these files:

- `README.md` — setup, installation, migrations, seeding, and testing instructions
- `AI-LOG.md` — main AI prompts, development plan, implemented changes, mistakes, corrections, and test results
- `NOTES.md` — implemented and skipped features, technical decisions, security checklist, future improvements, and time spent

History rules:

- Append new phase records. Do not delete or rewrite earlier history.
- Keep `README.md` accurate for the current project, and leave earlier phase records in `AI-LOG.md` and `NOTES.md`.
- Document only actual implementations, decisions, and verified test results.
- Never fabricate mistakes, corrections, or time spent.
- If a test was not run, say so.
- If no mistake occurred, record that none was observed.

## Tests

- Structure Pest tests with Arrange, Act, and Assert comments so each part is easy to follow.
- Keep Arrange for setup, Act for the behavior under test, and Assert for the expected result.

## Verification

- Run the relevant tests after behavior changes.
- Record the actual command and result in `AI-LOG.md`.
- Do not claim a browser, seed, or login check that was not performed.

## Git

- Never automatically commit or push changes.
- Commit or push only when the user explicitly asks.
