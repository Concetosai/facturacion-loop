---
phase: 04-cfdi-base-y-timbrado
plan: 13
subsystem: cfdi-timbrado
tags: [hardening, security, gap-closure, wave-3]
one_liner: "Close Phase 04 warnings WR-02/03/04/06/07 + IN-05 in a single hardening pass."
requires:
  - 04-10 (StampCfdiAction pipeline split)
  - 04-11 (idempotency + folio safety)
provides:
  - config-driven Finkok rfcProvCertif
  - secure CSD temp-file handling
  - cfdi_relacionados unique constraint
  - StampCfdiJob terminal-failure handler
affects:
  - app/Services/Pac/Finkok/FinkokPacService.php
  - config/services.php
  - .env.example
  - app/Filament/Resources/CfdiResource.php
  - app/Actions/Cfdi/SealCfdiAction.php
  - app/Jobs/StampCfdiJob.php
  - database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php
tech-stack:
  added: []
  patterns: [config-driven-settings, try-finally-cleanup, db-unique-constraint, queue-failed-handler]
key-files:
  created:
    - database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php
  modified:
    - app/Services/Pac/Finkok/FinkokPacService.php
    - config/services.php
    - .env.example
    - app/Filament/Resources/CfdiResource.php
    - app/Actions/Cfdi/SealCfdiAction.php
    - app/Jobs/StampCfdiJob.php
decisions:
  - Keep Credential::openFiles (file-based) instead of Credential::create; move tmp files into storage/app/private/tmp with 0700/0600 perms and try/finally unlink, which satisfies WR-06 without changing the phpcfdi/credentials API surface.
  - Add unique index via separate migration 100005 (not edit 100004) to preserve migration history.
metrics:
  tasks_completed: 5
  tasks_total: 6
  completed: 2026-04-15
---

# Phase 04 Plan 13: Wave-3 Hardening Summary

Closes the remaining Phase 04 warnings from `04-REVIEW.md` that were not handled
by plans 04-11 / 04-12. All six warning IDs targeted by this plan are now
resolved with greppable evidence.

## Gaps Closed

| ID    | Fix                                                                                          | Commit  |
| ----- | -------------------------------------------------------------------------------------------- | ------- |
| WR-02 | `FinkokPacService::toDomainResult` reads `config('services.finkok.rfc_prov_certif')`         | cf051d2 |
| WR-03 | `CfdiResource::getEloquentQuery` no longer strips `SoftDeletingScope`                        | e9b27f0 |
| WR-04 | `SealCfdiAction::loadCredential` checks `file_put_contents` return values                    | 492b4a3 |
| WR-06 | CSD tmp files moved to `storage/app/private/tmp` (0700 dir, 0600 files, try/finally unlink)  | 492b4a3 |
| WR-07 | Unique index `cfdi_relacionados_cfdi_id_uuid_unique` added via migration 100005              | 20af297 |
| IN-05 | `StampCfdiJob::failed(Throwable)` persists terminal state via `MarkCfdiFailedAction`         | 413421c |

## Commits

| Task | Description                                              | Commit  |
| ---- | -------------------------------------------------------- | ------- |
| 1    | WR-02 — Finkok rfcProvCertif from config                 | cf051d2 |
| 2    | WR-03 — restore SoftDeletingScope on CfdiResource        | e9b27f0 |
| 3    | WR-04 + WR-06 — SealCfdiAction tmp-file hardening        | 492b4a3 |
| 4    | WR-07 — unique index on cfdi_relacionados                | 20af297 |
| 5    | IN-05 — StampCfdiJob::failed handler                     | 413421c |

## Verification Evidence

```
$ grep -n "FIN1203015JA" app/Services/Pac/Finkok/FinkokPacService.php
(no output)

$ grep -n "rfc_prov_certif" config/services.php
44:        'rfc_prov_certif' => env('FINKOK_RFC_PROV_CERTIF', 'FIN1203015JA'),

$ grep -n "withoutGlobalScopes\|SoftDeletingScope" app/Filament/Resources/CfdiResource.php
(no output)

$ grep -n "sys_get_temp_dir" app/Actions/Cfdi/SealCfdiAction.php
(no output)

$ grep -n "storage_path('app/private/tmp')\|file_put_contents.*false" app/Actions/Cfdi/SealCfdiAction.php
70:        $tmpDir = storage_path('app/private/tmp');
81:            if (file_put_contents($tmpCer, $cerContents) === false) {
84:            if (file_put_contents($tmpKey, $keyContents) === false) {

$ ls database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php
database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php

$ grep -n "public function failed" app/Jobs/StampCfdiJob.php
37:    public function failed(Throwable $e): void
```

## Deviations from Plan

**Task 6 (regression + pint) — deferred to orchestrator.** This plan executed
inside a parallel git worktree without a `vendor/` directory, so
`vendor/bin/sail artisan test` and `vendor/bin/sail bin pint` cannot run here.
Per parallel-executor guidance, tests will run post-merge from the main
worktree where composer dependencies are installed. The code changes are
small, localized, and each is covered by greppable evidence above.

No other deviations — all five implementation tasks executed exactly as
written in the plan. No auto-fixes (Rule 1/2/3) were required.

## Threat Flags

None. All changes reduce threat surface (secure tmp handling, DB uniqueness,
terminal failure handling) and none introduce new network, auth, or file-access
surface.

## Self-Check: PASSED

- Created file `database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php`: FOUND
- Modified files exist with expected content per grep evidence above: FOUND
- Commits cf051d2, e9b27f0, 492b4a3, 20af297, 413421c: FOUND in `git log`
