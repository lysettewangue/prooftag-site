# Format checks

| | |
|--|--|
| **Step** | 175 — Run format checks |
| **Parent** | [Static analysis](static-analysis.md) |
| **Next** | 176 — Configure continuous integration |
| **Tracker** | [STEP-BY-STEP.md](../STEP-BY-STEP.md) |
| **Date** | 2026-12-01 |
| **Status** | **Clean** — Laravel Pint passes |

## Command

```powershell
php vendor\bin\pint --test --ansi
```

## Result

The initial check found formatting-only differences in 50 PHP files. Laravel
Pint applied its mechanical fixes for import ordering, spacing, brace position
and PHPDoc types. The final check returned:

```text
{"tool":"pint","result":"passed"}
```

No functional tests were run during this step. No public or admin design was
changed.
