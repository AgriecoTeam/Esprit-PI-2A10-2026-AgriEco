# AgriEco

## Overview
AgriEco is a web application developed as part of the Integrated Project (PI) for class **2A10** at **Esprit School of Engineering** (Academic Year 2026-2027), designed to support agricultural management, direct producer-client workflows, anti-waste donations, and role-based access control.

## Features
- User authentication, roles, and permissions management
- Agricultural / producer and client workflows
- CSRF protection, XSS escaping, hardened session handling, and HTTP security headers
- Security audit and test documentation (`SECURITY_TESTS.md`)

## Tech Stack
### Frontend
- HTML5, CSS3, JavaScript

### Backend
- PHP, MySQL (PDO)

## Architecture
- MVC-style structure (`index.php` front controller/router, `config/`, `models/`, controllers, and views) with a `database/agrieco.sql` schema.

## Contributors
- Add team members, roles, and assigned modules (e.g., Leth, Bedis, Koussay, Fares, Yassine Helali — Security).

## Academic Context
Developed at **Esprit School of Engineering - Tunisia**  
Class: **2A10** | Academic Year: **2026-2027**

## Getting Started
1. Clone the repository into your local web server root (e.g., `C:\xampp\htdocs\agrieco` for XAMPP).
2. Start Apache and MySQL in XAMPP.
3. Import `database/agrieco.sql` into MySQL / phpMyAdmin.
4. Open `http://localhost/agrieco/` in your browser.

## Acknowledgments
- Thanks to our PI supervisors and tutors at **Esprit School of Engineering** for their guidance and feedback.