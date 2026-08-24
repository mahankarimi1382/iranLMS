# RISK-REGISTER — Checkpoint 4.0

| ID | Risk | Severity | Probability | Impact | Mitigation |
|---|---|---:|---:|---:|---|
| R-01 | Current Moodle filesystem incomplete | Critical | High | Critical | Restore pinned Moodle source and plugins; add integrity check. |
| R-02 | Root Git repo missing | Critical | High | High | Recreate durable repository/submodule strategy. |
| R-03 | API contract and local_mvpapi implementation drift | High | High | High | Add CI/static method/service checker; rerun API tests. |
| R-04 | Secrets in workspace | High | Medium | High | Rotate tokens/passwords before sharing; use secret manager. |
| R-05 | Demo runtime not production-ready | Medium | High | High | Add nginx/php-fpm/static hosting. |
| R-06 | No browser E2E | Medium | High | Medium | Add Playwright. |
| R-07 | localStorage token | Medium | Medium | High | Move to production auth/BFF strategy. |
| R-08 | Organization model tied to Moodle schema | Medium | High | Medium | Define domain model before .NET migration. |
| R-09 | Cron not configured | Medium | Medium | Medium | Add Moodle cron service/timer. |
| R-10 | npm dependencies use latest | Medium | Medium | Medium | Pin versions and use npm ci. |
