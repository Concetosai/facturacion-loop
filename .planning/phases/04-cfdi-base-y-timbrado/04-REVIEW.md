---
phase: 04-cfdi-base-y-timbrado
reviewed: 2026-04-15T12:00:00Z
depth: standard
files_reviewed: 25
files_reviewed_list:
  - app/Actions/Cfdi/AssignFolioAction.php
  - app/Actions/Cfdi/BuildCfdiXmlAction.php
  - app/Actions/Cfdi/SealCfdiAction.php
  - app/Actions/Cfdi/StampCfdiAction.php
  - app/Actions/Cfdi/UpdateCfdiDraftAction.php
  - app/Actions/Cfdi/ValidateCfdiXsdAction.php
  - app/Data/CfdiDataMapper.php
  - app/Data/CfdiData.php
  - app/Filament/Resources/CfdiResource/Pages/EditCfdi.php
  - app/Filament/Resources/CfdiResource.php
  - app/Jobs/StampCfdiJob.php
  - app/Services/Pac/Finkok/FinkokFaultMapper.php
  - app/Services/Pac/Finkok/FinkokPacService.php
  - app/Services/Pac/Support/IdempotencyHash.php
  - config/services.php
  - database/migrations/2026_04_16_100005_add_unique_cfdi_relacionados.php
  - tests/Feature/Cfdi/AssignFolioActionTest.php
  - tests/Feature/Cfdi/EditCfdiRelacionadosTest.php
  - tests/Feature/Cfdi/SealCfdiActionTest.php
  - tests/Feature/Cfdi/StampCfdiPipelineIntegrationTest.php
  - tests/Feature/Filament/CfdiResource/CreateCfdiTest.php
  - tests/Feature/Filament/CfdiResource/StampCfdiActionTest.php
  - tests/Feature/Pac/FinkokPacServiceTest.php
  - tests/Feature/Pac/IdempotencyHashTest.php
findings:
  critical: 0
  warning: 1
  info: 3
  total: 4
status: issues_found
---

# Phase 04: Code Review Report (Gap-Closure Re-review)

**Reviewed:** 2026-04-15
**Depth:** standard
**Files Reviewed:** 25 (gap-closure scope)
**Status:** issues_found (minor)

## Summary

This is a retrospective re-review of the gap-closure waves 04-10 through 04-14, which
targeted the 14 findings from the original 04-REVIEW.md. The outcome is very positive:

**Both critical issues are fully resolved.**

- CR-01 (Filament action pre-flipping status) — `CfdiResource::119-124` no longer mutates
  status; `StampCfdiAction` owns the transition. The `Draft`-only guard has also been
  relaxed to "not Stamped", so a Failed retry path works correctly.
- CR-02 (PAC call inside DB transaction) — `StampCfdiAction` now splits the pipeline
  into four explicit phases with the PAC SOAP round-trip strictly outside any
  transaction. A dedicated integration test (`StampCfdiPipelineIntegrationTest`)
  asserts `DB::transactionLevel()` matches the baseline during `stamp()` and that
  Phase 4 persistence failures do not roll back Phase 1 folio/fecha. Excellent work.

All seven Warnings and five Info items are also addressed:

- WR-01: `UpdateCfdiDraftAction` now performs a proper diff (preserve/update/delete) on
  `cfdi_relacionados`, and `EditCfdi::mutateFormDataBeforeFill` loads existing rows into
  the form. Covered by `EditCfdiRelacionadosTest` (6 scenarios including id preservation
  and tipo_relacion in-place update).
- WR-02: `rfcProvCertif` now reads from `config('services.finkok.rfc_prov_certif')`
  with `FINKOK_RFC_PROV_CERTIF` env var.
- WR-03: `CfdiResource::getEloquentQuery` no longer strips `SoftDeletingScope`.
- WR-04: `SealCfdiAction` checks both `file_put_contents` return values and throws
  a descriptive `RuntimeException`.
- WR-05: `IdempotencyHash` no longer depends on `xml_pre_stamp`; it uses only stable
  inputs (RFCs, serie, folio, fecha, total, moneda, tipo). Combined with the new
  locking logic in `StampCfdiAction` (folio/fecha assigned only when null), the hash
  is stable across retries. Covered by `IdempotencyHashTest`.
- WR-06: Temp CSD files are now written to `storage_path('app/private/tmp')` with
  0700 dir perms and 0600 file perms. `Credential::openFiles` is still used (see
  residual note IN-03 below).
- WR-07: New migration `2026_04_16_100005_add_unique_cfdi_relacionados.php` adds a
  unique index on `(cfdi_id, uuid_relacionado)`.
- IN-01: TODO comments added in `CfdiData` and `CfdiDataMapper` referencing phase 05.
- IN-02: `AssignFolioAction` now filters `->where('activo', true)`.
- IN-03 (original): `FinkokFaultMapper::logNon307Alerts` logs warning-level alerts.
- IN-04: `no_identificacion` `TextInput` added to the conceptos repeater.
- IN-05: `StampCfdiJob::failed(Throwable)` now invokes `MarkCfdiFailedAction`.

Residual issues below are minor and do not block the phase. They are the smaller
items I noticed during the re-review pass.

## Warnings

### WR-01: `StampCfdiAction::refresh()` on catch discards the error_message persisted in Phase 1 transition

**File:** `app/Actions/Cfdi/StampCfdiAction.php:127-143`
**Issue:** Both catch branches call `$cfdi->refresh()` before `markFailed`. This is the
right move to drop partial Phase 4 mutations, but it also wipes any in-memory state
that was set but not yet saved. More importantly, the `refresh()` is called on `$cfdi`
before checking `$cfdi->exists` — the check `if ($cfdi->exists)` runs AFTER `$cfdi` has
already been used in Phase 1. In practice this is fine because `CreateCfdiDraftAction`
always persists before stamping, but the guard is cosmetic: a non-existent Cfdi would
have already thrown during Phase 1's `$cfdi->save()`.

Also note that the two catch blocks are now identical. Collapse into a single
`catch (Throwable $e)` to reduce the risk of divergence:

```php
} catch (Throwable $e) {
    if ($cfdi->exists) {
        $cfdi->refresh();
    }
    $this->markFailed->execute($cfdi, $e->getMessage());
    throw $e;
}
```

The separate `PacException` branch is only meaningful if you want to log or classify
it differently — right now it does not.

## Info

### IN-01: `FinkokPacService` catches `CfdiAlreadyStampedException` in the first `catch` clause that will never fire

**File:** `app/Services/Pac/Finkok/FinkokPacService.php:50-57` and `73-80`
**Issue:** `$service->stamp($command)` is a raw Finkok SDK call; it never throws
`CfdiAlreadyStampedException` directly. That exception is raised by
`$this->mapper->mapOrThrow($result)` which runs AFTER the try/catch block. The
`catch (CfdiAlreadyStampedException|PacCommunicationException $e)` clause is therefore
dead for `CfdiAlreadyStampedException`. Not a bug, but misleading.

**Fix:** Drop `CfdiAlreadyStampedException` from the catch union — keep only
`PacCommunicationException` — or add a comment explaining the defensive intent.

---

### IN-02: `IdempotencyHash` includes `receptor.rfc` which is effectively derivable from `emisor + serie + folio`

**File:** `app/Services/Pac/Support/IdempotencyHash.php:14-23`
**Issue:** Once a `(emisor_id, invoice_serie_id, folio)` triple is assigned, the CFDI
is uniquely identified — receptor, moneda and tipo_comprobante are additional
discriminators but do not change across retries. Including them is harmless for
correctness but adds surface area: if any of those fields are later normalized
(e.g., trailing whitespace stripped), the hash will silently change. Consider
documenting the intent (defense-in-depth vs. minimal key) or trimming to the
minimal set.

**Fix:** Either add a docblock explaining why all fields are included, or reduce to
`emisor_rfc | serie_id | folio | fecha`.

---

### IN-03: `SealCfdiAction` still writes the decrypted CSD key to disk

**File:** `app/Actions/Cfdi/SealCfdiAction.php:69-98`
**Issue:** WR-06 was partially addressed (temp dir hardened, perms set, return values
checked). The residual concern from the original review — that
`phpcfdi/credentials` may support an in-memory `Credential::create($cer, $key, $pass)`
constructor — was not explored. Check whether the installed version exposes it:

```bash
vendor/bin/sail composer show phpcfdi/credentials
```

If the in-memory constructor exists, switching eliminates the disk-write window
entirely. If not, the current hardening is acceptable; add a comment citing the
version check so future upgrades can revisit.

---

_Reviewed: 2026-04-15_
_Reviewer: Claude (gsd-code-reviewer)_
_Depth: standard_
