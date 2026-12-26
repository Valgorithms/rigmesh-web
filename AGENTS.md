# Repository Guidelines

- **Single worktree rule:** Use only one worktree at a time.
- **PR-only changes:** All changes go through pull requests against `master`.
- **Offline tests first:** Run `composer test` locally before relying on CI.
- **Public repo hygiene:** Never commit secrets, tokens, IPs, hostnames, usernames, or identifying machine data.
- **Latest PHP only:** Support only PHP `^8.6`.
- **Honest provenance:** Label every result as `measured`, `simulated`, or `untested`.
