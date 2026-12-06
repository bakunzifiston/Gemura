# Gemura Management Platform

Multi-tenant management platform for dairy and livestock operations in Rwanda: farm and animal records, milk production and sales, milk collection centres (MCC), finance (ledger, loans, wallets, payroll), marketplace and inventory, community, administration and reporting. Laravel 13 · PHP 8.4 · PostgreSQL · Blade + Tailwind + Alpine + Chart.js. English and Kinyarwanda.

**Where things are**

| Need | Read |
|---|---|
| Project status and what was built | [PROJECT_IMPLEMENTATION.md](PROJECT_IMPLEMENTATION.md) |
| Install locally | [docs/operations/INSTALLATION.md](docs/operations/INSTALLATION.md) |
| Deploy to production | [docs/operations/DEPLOYMENT.md](docs/operations/DEPLOYMENT.md) |
| Backup and restore | [docs/operations/BACKUP_RESTORE.md](docs/operations/BACKUP_RESTORE.md) |
| Troubleshooting | [docs/operations/TROUBLESHOOTING.md](docs/operations/TROUBLESHOOTING.md) |
| Security review | [docs/operations/SECURITY_REVIEW.md](docs/operations/SECURITY_REVIEW.md) |
| API status (keys, no public HTTP API yet) | [docs/operations/API.md](docs/operations/API.md) |
| Testing | [docs/operations/TESTING.md](docs/operations/TESTING.md) |
| Architecture: isolation, roles, authorization flow | [docs/architecture/](docs/architecture) |
| Database analysis and schema decisions | [docs/database/](docs/database) |
| Module behaviour and open decisions | [docs/modules/](docs/modules) |
| Phase gates and sign-off ledger | [docs/process/PHASE_GATES.md](docs/process/PHASE_GATES.md) |

**Principles** — the database schema is the contract (checked against a machine-readable manifest; one declared additive enhancement); every business record is isolated by account; permissions are enforced centrally (policies + permission service, no super-user bypass); money uses exact decimal arithmetic; every sensitive action is audited; no production data or secrets live in this repository.
# Gemura
