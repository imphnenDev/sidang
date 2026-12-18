# Migration and Seeder Validation Report

**Generated**: 2026-12-19
**Target**: `D:\tugas kuliah\pbl\pwl-sample`

## Result

**Overall**: PASS

The clean database lifecycle passed:

1. Create temporary database.
2. Run `composer migrate`.
3. Run `composer seed`.
4. Run `composer seed` again.
5. Run clean rollback-all.
6. Drop temporary database.

## Commands Executed

```powershell
mysql -uroot -e "DROP DATABASE IF EXISTS sidang_migration_test; CREATE DATABASE sidang_migration_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$env:DB_NAME='sidang_migration_test'
composer migrate
composer seed
composer seed

# Separate clean rollback-all check
mysql -uroot -e "DROP DATABASE IF EXISTS sidang_migration_test; CREATE DATABASE sidang_migration_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$env:DB_NAME='sidang_migration_test'
php vendor\bin\phinx migrate
php vendor\bin\phinx rollback -t 0
mysql -uroot -e "DROP DATABASE IF EXISTS sidang_migration_test;"
```

## Evidence

- `composer migrate`: PASS, all 48 migrations applied.
- `composer seed`: PASS.
- Second `composer seed`: PASS, confirming rerun/idempotency.
- Clean `php vendor\bin\phinx rollback -t 0`: PASS, all migrations reverted.
- PHP lint: PASS for all files under `db/migrations/` and `database/seeders/`.
- `git diff --check`: PASS.

## Fixes Applied

### 1. Missing rollback for sidang finalization trigger

`20261212172000_fix_sidang_finalization_with_advisor_scores.php` had only `up()`.
Phinx could migrate it but could not rollback it.

Added `down()` that restores the trigger state that existed before this migration.

### 2. Repair migration rollback was intentionally blocked

`20261212164843_repair_tanggal_layak_skripsi_function.php` threw during rollback.

Added a safe `down()` that recreates the previous `fn_tanggal_layak_skripsi`
function with the same one-argument signature and behavior.

### 3. Pembimbing assignment rollback preserved data too aggressively

`20261212170000_allow_pembimbing_penilaian_per_mahasiswa.php` rejected rollback
whenever any `pembimbing` assignment existed, even when no assessment history
referenced it.

Changed `down()` to:

- Block rollback only when `penilaian_sidang` references a pembimbing assignment.
- Delete pembimbing assignment rows when no assessment history exists.
- Restore the previous unique index.

### 4. Logbook uniqueness was not enforced

`20261219100000_enforce_single_logbook_per_bimbingan.php`:

- Removes duplicate logbooks for the same bimbingan session.
- Removes history rows belonging to deleted duplicate logbooks.
- Keeps the latest logbook as the canonical record.
- Adds a unique index on `logbook_mahasiswa.bimbingan_id`.

## Remaining Rollback Boundary

`20261205115140_finalisasi_komite.php` intentionally rejects rollback if
`sidang.kelompok_id` or `peserta_sidang.kelompok_id` is still `NULL`.

This is a data-safety guard. A rollback-all run on a database containing
individual sidang rows will stop there until null group values are resolved.
This is not a clean migration/seed failure.
