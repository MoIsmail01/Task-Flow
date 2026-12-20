<p align="center">
  <a href="https://taskflow.page.gd/?i=1">
    <img src="https://img.shields.io/badge/Live%20Demo-Visit%20TaskFlow-23958B?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Live Demo">
  </a>
</p>

<p align="center">
  <strong>Live Website:</strong>
  <a href="https://taskflow.page.gd/?i=1">https://taskflow.page.gd</a>
</p>

---
# TaskFlow – Team Task & Project Management System

TaskFlow is a web-based project and task management system designed to help teams organize projects, assign tasks, track progress, and improve collaboration through a centralized platform.

## Features

- User Authentication (Login & Registration)
- Role-Based Access Control (Admin, Manager, Member)
- User Management
- Project Management
- Task Creation and Assignment
- Task Priority and Due Dates
- Kanban Board with Drag & Drop
- Task Comments
- Notifications System
- Dashboard with Task Statistics
- Overdue Tasks Tracking
- Responsive User Interface
- Remember Me Functionality

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Web Page Structure |
| CSS3 | Styling and Responsive Design |
| JavaScript | Client-Side Validation and DOM Manipulation |
| PHP | Backend Development |
| MySQL | Relational Database |
| PDO | Secure Database Operations |

## User Roles

### Admin
- Manage user accounts.
- Change user roles.
- Manage account status.
- Access administrative features.

### Project Manager
- Create and manage projects.
- Add project members.
- Create and assign tasks.
- Monitor project progress.

### Team Member
- View assigned tasks.
- Update permitted task statuses.
- Participate through task comments.

## Installation

### Requirements
- XAMPP
- PHP
- MySQL or MariaDB
- Web Browser

### Setup Instructions

1. Download or clone this repository.
2. Copy the project folder into the XAMPP `htdocs` directory.
3. Start Apache and MySQL.
4. Open phpMyAdmin.
5. Create a new database for TaskFlow.
6. Import `database/taskflow.sql` into the new database.
7. Configure the database connection using the example configuration file.
8. Update the application base URL in `config/app.php` if necessary.
9. Open the project in your browser:

```text
http://localhost/TaskFlow/
```

**Important:** The main SQL installation script recreates project tables. Import it only into a new or empty database. Do not import it over an existing database containing important data.

## Password Recovery

The Forgot Password feature is currently available in Demo Mode. It displays a confirmation message but does not send emails or reset passwords.

## Project Structure

- `actions/` – Backend request handlers.
- `assets/` – CSS, JavaScript, and image files.
- `config/` – Application and database configuration.
- `database/` – SQL database schema.
- `includes/` – Shared components and helper functions.
- `pages/` – Application pages.

## Academic Project

Developed as a Web Programming Course Project.

**Benha University**  
Faculty of Engineering – Shoubra  
Department of Communication & Programming Engineering

## Team

TaskFlow was developed collaboratively by a six-member team.
