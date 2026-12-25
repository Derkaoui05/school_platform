# School Absence Management Platform

Production-ready platform for managing students, classes, and absences.
Each professor records and tracks absences for their own assigned classes only.

## Stack

- **API & Admin**: Laravel + Sanctum + Filament + PostgreSQL 16 + OpenAPI (Scramble)
- **Web (Professor & Student)**: Next.js (App Router), TypeScript, Tailwind CSS, Zustand, `next-intl` (`fr` default, `en`, `ar` RTL)
- **DevOps**: Docker Compose (PostgreSQL, Redis, Mailpit, Backend, Web)
- **Mobile (Phase 5)**: React Native (Expo) — planned

## Quick Start (Docker Compose)

```bash
cp .env.example .env
cp backend/.env.example backend/.env
docker compose up -d --build
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate --seed
```

Services:
- Web (Professor / Student): http://localhost:3000
- Admin Panel (Filament): http://localhost:8000/admin
- REST API: http://localhost:8000/api/v1
- OpenAPI Docs: http://localhost:8000/docs/api
- Mailpit UI: http://localhost:8025

## Demo Accounts (Seeded)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@school.test` | `password` |
| Professor 1 | `prof.math@school.test` | `password` |
| Professor 2 | `prof.phys@school.test` | `password` |
| Student 1 | `student1@school.test` | `password` |
| Student 2 | `student2@school.test` | `password` |

## Running Tests

### Backend (Laravel)
```bash
cd backend
php artisan test
```

## Delivery Phases

- [x] **Phase 1**: Setup, Docker Compose, DB schema & migrations, Sanctum auth (cookie + token), roles & policies, Filament panel, Next.js web auth & i18n (`fr`, `en`, `ar` RTL), seeders, auth tests.
- [x] **Phase 2**: Students, professors, classes, subjects, enrollments & transfers, teaching assignments, CSV/Excel import.
- [x] **Phase 3**: Timetable, sessions, attendance sheet (<30s mobile-first), 48h edit rule, AuditLog.
- [x] **Phase 4**: Justifications, configurable alerts, dashboards, PDF & Excel exports.
- [ ] **Phase 5**: Expo mobile app (deferred until requested).
