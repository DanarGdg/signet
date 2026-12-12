# Agent Guidelines

## Agent skills

### Issue tracker

Issues and specs are tracked as local markdown files under `.scratch/`. See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context layout (`GLOSSARY.md` at repo root, ADRs in `docs/adr/`). See `docs/agents/domain.md`.

## Testing

During per-ticket implementation, run only targeted tests covering the new behavior and directly affected modules via `php bin/run-single-test.php <test-file>`. Reserve the full suite (`php bin/run-all-unit-tests.php`) and smoke scripts for final regression tickets or when explicitly requested.
