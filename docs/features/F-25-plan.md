# F-25 — Implementation plan

1. `App\Modules\Reporting\ReportService` with explicit org-scoped aggregates.
2. `ReportController`: three report endpoints + `GET /reports/export`.
3. CSV (`fputcsv`) and XLSX (ZipArchive/SpreadsheetML) writers.
4. Permissions `reports.view` / `reports.export`; routes.
5. `tests/Feature/ReportingTest.php`; API docs; review.
