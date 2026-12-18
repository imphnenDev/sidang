# Runtime Validation Report

**Generated**: 2026-12-19
**Target**: `D:\tugas kuliah\pbl\pwl-sample`

## Summary

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Environment | PASS | 0 | Node.js 24.12.0, PHP 8.3.8, Playwright 1.66.1 |
| Docker | UNAVAILABLE | 0 | Docker command/daemon unavailable |
| Application startup | PASS | 0 | PHP built-in server at `127.0.0.1:8000`, `/` returned HTTP 200 |
| Seminar proposal flow | PASS | 0 | `php tests\seminar_proposal_tahap.php` |
| Sidang skripsi flow | PASS | 0 | `php tests\alur_sidang_skripsi.php` |
| Topic/group flow | PASS | 0 | Immediate resubmit after rejection now uses a unique group name |
| Browser smoke | PASS | 0 | 3/3 tests passed |
| URL reachability | PASS | 0 | `https://example.com` reachable; unreachable localhost rejected |
| HTTP upload validation | PASS | 0 | Valid PNG accepted; text/plain rejected with HTTP 422 |
| Group readiness | PASS | 0 | Partial group rejected; complete group accepted |
| Active quota semantics | PASS | 0 | Pending assignment not counted toward active quota |

**Overall**: PASS — the previously reproduced topic/group worst-case is fixed and verified.

## Test Evidence

### PHP flow tests

- `php tests\seminar_proposal_tahap.php`
  - Result: PASS
  - Evidence: `Pengujian tahap seminar proposal berhasil.`
  - Includes: Penguji 1/2/3 berita acara approval and unreachable-link rejection.
- `php tests\alur_sidang_skripsi.php`
  - Result: PASS
  - Evidence: `Pengujian alur sidang skripsi berhasil.`
- `$env:SIDANG_FLOW_TEST='1'; php tests\pengajuan_topik_flow.php`
  - Result: PASS
  - Exit code: 0
  - Evidence: `Pengajuan topik workflow passed.`
  - The test rejects an invitation and immediately submits a new group without a delay.
  - Includes: active-only quota and complete-group scheduling readiness.

### HTTP upload probe

- `php -S 127.0.0.1:8002 tests\http_upload_probe.php`
- Valid PNG multipart upload: HTTP 200, `mime=image/png`, bytes=68.
- Text/plain multipart upload: HTTP 422.
- Oversized 2 MB+ multipart upload: HTTP 422.

### Fixed issue

- `PengajuanMateriModel.php` now adds a cryptographically random 8-character suffix to group names.
- The previous `YmdHis`-only name collision is no longer reproducible.

### Browser smoke

`npx playwright test browser_smoke.spec.js --reporter=line --workers=1`

- 3 passed in 18 seconds
- Landing page and login link render.
- Invalid login returns an error.
- Protected mahasiswa route redirects unauthenticated users to `/auth`.

## Fixed Issue

### Duplicate group name on immediate resubmit

`PengajuanMateriModel.php` previously created group names using only
`KLP-{mahasiswa_id}-{YmdHis}`. The database unique key caused SQL 1062 when a
rejected group and a replacement group were created in the same second.

The implementation now adds a random 8-character suffix:

```php
'KLP-' . $mahasiswaId . '-' . date('YmdHis') . '-' . $suffix
```

The immediate-resubmit test now passes without `sleep(1)`.

## Flows Verified

- Seminar proposal attempt and reattempt flow.
- Sidang skripsi attempt and reattempt flow.
- Lecturer assignment acceptance/rejection rule.
- Lecturer quota counts active assignments only; pending assignments do not consume quota.
- Group invitation rejection and cancellation.
- Rejected invitation can be replaced by a new member or the chairman can continue as an individual.
- Group acceptance when all invited members confirm.
- Group seminar/sidang scheduling requires all accepted members to be selected together.
- Subjudul and three adviser choices.
- URL validation requires a valid and reachable HTTP/HTTPS URL.
- Evidence upload validates PNG/JPG/WebP MIME and 2 MB maximum through multipart HTTP.
- Invalid login and protected-route redirect.

## Flows Not Runtime-Verified

These are implemented but require seeded authenticated sessions or deeper browser automation:

- Approval berita acara by Penguji 1/2/3 and committee completeness.
- Pembimbing approval of proposal revision.
- Form cache restore after refresh/network failure.
- Online/offline schedule mode.
- Topik-dosen versus topik-usulan mutual exclusion.
- Lecturer expertise (`keahlian`) import/export/search.
- Group seminar/sidang with per-member grading.
- Committee rescheduling after seminar/sidang rejection.
- Student download/export prohibition for all document modules.
- Dashboard upcoming-event notifications.

## Additional Ambiguities / Anomalies to Clarify

1. **Approval semantics**: berita acara requires approval from all three penguji. Approval cannot be revoked or edited after submission.
2. **Revision approval**: penguji approval was removed, but the acceptance rule for pembimbing should explicitly require a pending revision; approval of a clean/lulus case can otherwise become ambiguous.
3. **Group status**: rejection of one member allows the chairman to replace the member or continue as an individual.
4. **Resubmission timing**: the group name collision proves that resubmission must be safe even within one second.
5. **Quota semantics**: only `aktif` assignments consume quota. Pending `diajukan` assignments do not.
6. **File-link validation**: URL format and reachability are checked with HTTP/HTTPS probing.
7. **Evidence photo**: database BLOB storage is implemented and multipart HTTP validation is tested.

## Test-Code Corrections Made

- Updated SQLite test inserts to include the new `link_file` column.
- Added `tests\browser_smoke.spec.js` for landing, invalid login, and protected-route redirect.
- Added `tests\http_upload_probe.php` for multipart upload validation.

## Verdict

`overall: PASS`

The application starts, browser smoke passes, seminar/sidang flows pass, and the
previous immediate-resubmit duplicate-name failure is fixed and verified.
