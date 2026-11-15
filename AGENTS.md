# Agent guidelines

Laravel Boost is installed. The project's agent guidelines are generated into [CLAUDE.md](CLAUDE.md) from `.ai/guidelines/` and Boost's built-in rules. Read that file, and [docs/REBUILD_PLAN.md](docs/REBUILD_PLAN.md) for the full design.

To regenerate after changing `.ai/guidelines/` or updating packages:

```bash
php artisan boost:update
```
