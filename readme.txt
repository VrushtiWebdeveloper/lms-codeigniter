================================================================================
          Student & Tutor Learning Management System (LMS)
          Developed by Mindlink Research Academy
================================================================================

  Project Title   : Student & Tutor Learning Management System (LMS)
  Project Type    : Full-Stack Web Application
  Framework       : CodeIgniter (PHP)
  Database        : MySQL
  Version         : 1.0.0

--------------------------------------------------------------------------------
  PROJECT DESCRIPTION
--------------------------------------------------------------------------------

  A professional, fully functional Online Learning Management System built
  for students, instructors, and administrators. The platform supports course
  creation, student enrolment, lesson delivery, payment processing, progress
  tracking, and a comprehensive admin panel — all wrapped in a modern,
  responsive UI optimised for desktop, tablet, and mobile devices.

--------------------------------------------------------------------------------
  TECHNOLOGIES USED
--------------------------------------------------------------------------------

  Frontend  : HTML5, CSS3, JavaScript, Bootstrap 4, jQuery
  Backend   : PHP 7.4+ (CodeIgniter Framework)
  Database  : MySQL 5.7+
  Server    : Apache (XAMPP recommended for local setup)
  Payments  : Stripe, PayPal, QR Code / UPI

--------------------------------------------------------------------------------
  SETUP INSTRUCTIONS (LOCAL — XAMPP)
--------------------------------------------------------------------------------

  Step 1  — Download and install XAMPP from https://www.apachefriends.org
             Make sure Apache and MySQL services are running.

  Step 2  — Extract the project zip file (Learning_management.zip).

  Step 3  — Copy the extracted folder "Learning_management" into your
             XAMPP htdocs directory:
               Windows : C:\xampp\htdocs\
               Mac/Linux: /Applications/XAMPP/htdocs/

  Step 4  — Open phpMyAdmin in your browser:
               http://localhost/phpmyadmin

  Step 5  — Create a new database named:
               dblms

  Step 6  — Import the SQL file into the database:
               File location: db/dblms.sql
               In phpMyAdmin: Select "dblms" → click "Import" → choose the file
               → click "Go".

  Step 7  — Configure your database connection:
               File: application/config/database.php
               Update the following fields if needed:
                 hostname : localhost
                 username : root
                 password : (leave blank for default XAMPP)
                 database : dblms

  Step 8  — Open the project in your browser:
               http://localhost/Learning_management

--------------------------------------------------------------------------------
  LOGIN DETAILS
--------------------------------------------------------------------------------

  Admin Login
  ───────────
  URL      : http://localhost/Learning_management/admin
  Email    : admin@example.com
  Password : admin

  Student Login (Demo)
  ────────────────────
  URL      : http://localhost/Learning_management/login
  Email    : student@example.com
  Password : 12345678

  Note: It is strongly recommended to change all default passwords
        immediately after first login.

--------------------------------------------------------------------------------
  KEY FEATURES
--------------------------------------------------------------------------------

  Course Management
    - Add, edit, and delete courses with thumbnail, price, and category
    - Section and lesson management (video, PDF, text, external links)
    - Free and paid course support
    - Course discount and coupon system

  User Management
    - Student, instructor, and admin roles
    - Secure registration and login with bcrypt password hashing
    - Profile management with photo upload
    - Manual student enrolment by admin

  Payment System
    - Stripe and PayPal payment gateway integration
    - QR Code / UPI payment option with transaction ID verification
    - Automatic enrolment after successful payment
    - Payment history and reporting

  Student Dashboard
    - My Courses — view enrolled courses and continue learning
    - Progress tracking per lesson and course
    - Course ratings and reviews

  Admin Panel
    - Dashboard with user, course, and revenue statistics
    - User management — add, edit, suspend, delete accounts
    - Course approval and management
    - Reports and analytics
    - System settings (logo, payment keys, footer, email config)

  Security
    - CSRF protection on all forms
    - Bcrypt password hashing
    - Login rate limiting (brute force protection)
    - XSS filtering on all inputs
    - SQL injection prevention via CodeIgniter Active Record

  UI / UX
    - Fully responsive — works on mobile, tablet, and desktop
    - Clean dark-themed navbar and footer
    - Custom pink / magenta brand logo

--------------------------------------------------------------------------------
  PROJECT STRUCTURE
--------------------------------------------------------------------------------

  Learning_management/
  ├── application/
  │   ├── config/          — Database, routes, email configuration
  │   ├── controllers/     — Home, Admin, Login, User, etc.
  │   ├── models/          — Crud_model, User_model, Payment_model, etc.
  │   ├── views/
  │   │   ├── frontend/    — Student-facing pages (home, courses, checkout)
  │   │   └── backend/     — Admin panel pages
  │   ├── libraries/       — Stripe SDK, Login rate limiter, Secure uploader
  │   └── helpers/         — Common helper functions
  ├── assets/              — CSS, JS, images, fonts
  ├── db/
  │   └── dblms.sql        — Full database export
  ├── uploads/
  │   ├── system/          — Logo, favicon, QR code image
  │   ├── courses/         — Course thumbnails
  │   └── user_image/      — Student and instructor profile photos
  ├── system/              — CodeIgniter core (do not modify)
  ├── index.php            — Application entry point
  └── readme.txt           — This file

--------------------------------------------------------------------------------
  PROJECT TIMELINE
--------------------------------------------------------------------------------

  Phase 1 — Requirement Analysis  (Week 1)
            Gathered client requirements and defined project scope.

  Phase 2 — Design & UI           (Week 2)
            Wireframes, UI design, responsive layout, and brand identity.

  Phase 3 — Development           (Week 3–4)
            Backend coding, database integration, front-end implementation,
            and payment gateway setup.

  Phase 4 — Testing & QA          (Week 5)
            Bug fixing, security testing, cross-device and browser validation.

  Phase 5 — Deployment            (Week 6)
            Production deployment, client handover, and documentation delivery.

--------------------------------------------------------------------------------
  DELIVERABLES
--------------------------------------------------------------------------------

  - Full source code (PHP, HTML, CSS, JavaScript)
  - MySQL database with seed data (db/dblms.sql)
  - Responsive front-end interface
  - Admin panel with full CRUD functionality
  - Payment gateway integration (Stripe, PayPal, QR/UPI)
  - This README and setup documentation

--------------------------------------------------------------------------------
  OPTIONAL FUTURE ENHANCEMENTS
--------------------------------------------------------------------------------

  - Quizzes, assignments, and automated certificate generation
  - Advanced analytics dashboard with charts
  - Multi-language (i18n) support
  - Email notification system for enrolments and payments
  - Mobile application (iOS / Android)
  - Live class / webinar integration

--------------------------------------------------------------------------------
  CREDITS
--------------------------------------------------------------------------------

  Developed by  : Mindlink Research Academy
  Website       : www.mindlinkresearch.com
  Email         : info@mindlinkresearch.com

  This project is developed as a client-ready, production-grade application.
  All rights reserved © 2025 Mindlink Research Academy.

================================================================================