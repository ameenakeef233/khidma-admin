# KHIDMA Admin Panel

The **KHIDMA Admin Panel** is the web-based administration component of KHIDMA, a student-focused multi-service platform designed to support campus mobility and student transactions.

It provides an administrative interface for managing and monitoring the platform's services.

## Project Overview

KHIDMA is designed to bring several student services together in one ecosystem, including transportation, delivery, and a student marketplace.

The Admin Panel is developed separately from the KHIDMA mobile application and serves as its web-based administration interface.

## Technology Stack

- **Backend:** Laravel (PHP)
- **Frontend:** Blade, Vite, Tailwind CSS, Alpine.js
- **Database:** Supabase PostgreSQL
- **Package Management:** Composer and npm

## Administrative Modules

The project includes administrative components related to:

- Transport bookings
- Carpool rides
- Delivery requests
- Driver applications
- Marketplace listings and orders
- SOS alerts
- Withdrawal requests

Module availability and functionality may vary during development.

## Getting Started

### Prerequisites

Make sure the following tools are installed:

- PHP
- Composer
- Node.js and npm
- A Supabase project with PostgreSQL access

### 1. Clone the Repository

```bash
git clone <repository-url>
cd khidma-admin
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Configure Environment

Create your local environment file:

```bash
cp .env.example .env
```

Update the database configuration in `.env` using your Supabase PostgreSQL connection details.

Generate the Laravel application key:

```bash
php artisan key:generate
```

### 4. Install Frontend Dependencies

```bash
npm install
```

### 5. Build Frontend Assets

```bash
npm run build
```

### 6. Run the Application

```bash
php artisan serve
```

Open the local development URL displayed in your terminal.

## Development

To run the frontend development server:

```bash
npm run dev
```

In a separate terminal, run:

```bash
php artisan serve
```

## Environment & Security

- Never commit the `.env` file.
- Do not expose database passwords, API keys, or service-role credentials.
- Use `.env.example` as a reference for environment configuration.
- Keep sensitive credentials in local environment variables.

## Project Status

KHIDMA Admin Panel is currently under development as part of the KHIDMA Final Year Project (FYP).

---

**KHIDMA**  
Student Multi-Service Platform