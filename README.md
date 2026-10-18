# Law Firm Web Application

A web application for a network of law firms: clients browse firms and lawyers and book consultations, lawyers manage their schedule and bookings, and administrators manage firms, services, users and the FAQ.

Project for the **Kompiuterių tinklai ir internetinės technologijos** (Computer Networks and Internet Technologies) course at Kaunas University of Technology (KTU), 3rd year. The UI is in Lithuanian.

## Features

- Registration and login with hashed passwords (`password_hash`) and three roles: client, lawyer, administrator
- Browse law firms, lawyers and their services
- Book a consultation in a free slot of a lawyer's schedule
- Lawyers: manage their schedule, services and incoming bookings (confirm, cancel, mark as completed)
- Administrators: manage firms (incl. working hours), service categories, users and the FAQ
- Statistics page for lawyers and administrators

## Tech stack

PHP 8.1 (mysqli) · MySQL 8.0 · Apache · Bootstrap 3 · Docker Compose (web, database and phpMyAdmin containers)

## Running it

```bash
cp .env.example .env      # set your own database passwords
docker compose up --build
```

On the first start MySQL runs the scripts in [`SQL/`](SQL/) in order — tables, base data, demo users, lawyers and services, schedules, working hours, password hashes and a foreign-key fix — so the app is ready to use.

| URL | What |
|---|---|
| http://localhost | The application |
| http://localhost:8080 | phpMyAdmin |

To start over with a fresh database: `docker compose down -v`, then `up` again.

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@advokatu.lt` | `admin123` |
| Lawyer | `jonas.p@advokatu.lt` | `demo123` |
| Client | `tomas@gmail.com` | `demo123` |

These are seed data for local testing only.

## Design

| Use cases | Database (ER diagram) |
|---|---|
| ![Use case diagram](docs/use-case-diagram.png) | ![ER diagram](docs/er-diagram.png) |

Diagram sources: [`docs/use-case-diagram.puml`](docs/use-case-diagram.puml) (PlantUML) and [`docs/er-diagram.dbml`](docs/er-diagram.dbml) (dbdiagram.io).

## Project structure

```
*.php                  pages (index, login, register, firms, booking, profile, ...)
admin_*.php            admin panel
adv_*.php, mano_*.php  lawyer and client pages
config.php             DB connection (from environment variables) and shared helpers
SQL/                   schema and seed scripts, auto-imported by MySQL
docs/                  diagrams
Dockerfile, docker-compose.yml
```
