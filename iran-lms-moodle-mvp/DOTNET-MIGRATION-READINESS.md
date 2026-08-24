# DOTNET-MIGRATION-READINESS — Checkpoint 4.0

## Verdict

Do **not** start .NET migration now.

The current project is useful for MVP learning and demo, but the source tree/repository instability and API implementation drift must be fixed first.

## Current readiness

| Area | Readiness | Notes |
|---|---|---|
| API Contract | Partial | Exists, but runtime contract cannot be verified in current broken tree. |
| Domain model | Partial | Organization model is Moodle-specific. |
| Auth model | Not ready | Moodle token auth + localStorage; .NET identity strategy undecided. |
| Data ownership | Not ready | Moodle owns users/courses/enrollments/completion/certs. |
| Reporting model | Partial | Reporting APIs exist conceptually; tied to Moodle schema. |
| Frontend decoupling | Partial | React uses API client, but knows Moodle error/data quirks. |
| Test coverage | Partial | API tests exist historically; browser E2E missing. |
| Release stability | Not ready | Current workspace missing root Git and Moodle core files. |

## What should not move to .NET yet

- Core Moodle LMS behavior: courses, activities, enrollments, completions.
- Certificate generation until equivalent service is designed.
- User auth until identity architecture is chosen.

## What could move later

1. API facade/BFF layer.
2. Organization domain service.
3. Reporting/analytics aggregation.
4. Certificate registry/verification service.
5. Eventually course/enrollment services only if Moodle replacement remains desired.

## Preconditions before migration

1. Restore/stabilize repository and Moodle source tree.
2. Add browser E2E and CI.
3. Freeze API Contract v1.
4. Define canonical domain model independent of Moodle schema.
5. Decide identity/auth strategy.
6. Define data migration/ownership matrix.
7. Build production deployment and backup/restore plan.

## Recommended migration path

```text
Stabilize Moodle MVP
  -> Add BFF/API facade, possibly .NET
  -> Move reporting read models to .NET
  -> Move organization management to .NET
  -> Integrate identity provider
  -> Consider replacing LMS backend only after feature parity analysis
```

## Migration risk

High if attempted now. Primary risks:

- Re-implementing Moodle semantics incorrectly.
- Losing certificate/completion integrity.
- Duplicating identity and enrollment data.
- Building .NET against an unstable contract.
