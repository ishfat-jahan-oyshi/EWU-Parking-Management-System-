# EWU-Parking-Management-System-
A web-based Parking Management System developed for East West University (EWU) as the CSE302 Database Systems final project. It allows students and faculty members to find and book parking spaces, guards to manage vehicle entry and exit, and admins to manage users, bookings, and parking information.

## Project Description

This application simulates a real university parking system. Students and faculty members can register their vehicles, check available parking slots, and book parking spaces. Guards can verify bookings and confirm vehicle entry and exit. Admin can view and manage users, parking slots, and bookings.

The main goal is to use limited parking spaces properly and make parking easier for everyone.

## Key Features

- User registration and login
- Separate access for Admin, Student, Faculty, and Guard
- Register vehicles
- View available parking slots
- Separate Car and Bike parking zones
- Book parking slots
- View current bookings and booking history
- Cancel bookings
- Request early exit
- Extend booking time if the next time is available
- Automatic cancellation for no-show bookings
- Guard can verify Booking ID and vehicle registration number
- Confirm vehicle entry and exit
- Admin can view and manage users
- Admin can view and manage bookings
- Receive booking notifications
- Track parking slot status

## User Roles

### Admin
View and manage users, view parking slots, check all bookings, cancel incorrect bookings, and monitor parking information.

### Student
Register vehicles, view available parking slots, book parking spaces, cancel bookings, and view booking history.

### Faculty
Register vehicles, view available parking slots, book parking spaces, cancel bookings, and view booking history.

### Guard
View daily bookings, verify booking details, confirm vehicle entry and exit, and check occupied parking slots.

## Database Design

The system uses seven tables:

- **users** — stores user information, EWU ID, password, and role.
- **parking_zones** — stores parking zone information for cars and bikes.
- **vehicles** — stores registered vehicle information.
- **parking_slots** — stores parking slot numbers and current status.
- **bookings** — stores booking details, date, time, and booking status.
- **notifications** — stores booking-related notifications.
- **user_audit** — stores deleted user information using a database trigger.

The database also includes an AFTER DELETE Trigger and a Stored Procedure to manage deleted user records and retrieve user booking information.

## Tools & Technologies

- **Language:** PHP
- **Database:** MySQL
- **Frontend:** HTML, CSS
- **Editor:** Visual Studio Code (VS Code)
- **Local Server:** XAMPP
- **Database Management:** phpMyAdmin

## How to Run

1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Create a database named `ewu_parking` in phpMyAdmin.
4. Import the project database SQL file.
5. Place the project folder inside the XAMPP `htdocs` directory.
6. Check the database credentials in `db_conn.php`.
7. Open your browser and visit:

   `http://localhost/ewu_parking/`

8. Register or log in with an existing account to use the system.
