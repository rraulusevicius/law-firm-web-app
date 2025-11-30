# Law Firm Web Application

A full-stack web application for managing a law firm's services, consultations, and user accounts.

## Tech Stack

- **Backend:** PHP
- **Database:** MySQL
- **Containerization:** Docker, Docker Compose

## Features

- User authentication (login, registration)
- Role-based access control (admin vs regular users)
- Service management (paslaugos)
- Consultation booking (registracija_konsultacijai)
- User profile management
- Admin panel for managing users, services, and FAQs

## How to Run

1. Clone the repository
2. Run `docker-compose up`
3. Access the app's database at `localhost:8080`
4. Access the SQL tab and copy paste SQL code from 1 to 6 into the database.
5. Copy/Paste fix_foreign_key.sql file as well, to fix formatting and hashing issues with the passwords of test users.
6. Acess the app at http://localhost/

## Project Structure

- `/SQL` — Database schema and seed data
- `Dockerfile` & `docker-compose.yml` — Container configuration
- `config.php` — Database connection settings
- `admin_*.php` — Admin panel pages
- `*.php` — Frontend pages

## University Project

Built as part of coursework at Kaunas University of Technology (KTU).