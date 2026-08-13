# 🎓 Student Leave Management System

The **Student Leave Management System** is a web-based application developed using **PHP** with **MySQL** as the backend database.

The system provides a digital platform for students to apply for leave online. The leave request is first reviewed by the **Counsellor** and then forwarded to the **Dean** for final approval or rejection.

This system helps colleges manage student leave applications efficiently and reduces the need for manual paperwork.

## ✅ Features

### 👨‍🎓 Student Module

* Student registration and login
* Student dashboard
* Apply for leave
* Select leave start and end dates
* Enter leave reason
* Submit leave application
* Track leave application status
* View leave history

### 👨‍🏫 Counsellor Module

* Counsellor login
* View assigned student leave requests
* Review leave applications
* Approve or reject leave requests
* Add remarks
* Forward approved requests to the Dean

### 👨‍💼 Dean Module

* Dean login
* View leave requests forwarded by Counsellors
* Review leave applications
* Final approval or rejection
* Add remarks
* View leave application history

## 🔄 Leave Approval Process

```text
Student
   ↓
Apply for Leave
   ↓
Counsellor
   ↓
Approve / Reject
   ↓
Dean
   ↓
Final Approve / Reject
   ↓
Student
   ↓
View Final Status
```

## 🛠 Technologies Used

* PHP
* MySQL
* HTML
* CSS
* Bootstrap
* JavaScript

## 🗂 Project Structure

```text
student_leave_management/
│
├── admin/
├── student/
├── counsellor/
├── dean/
├── css/
├── js/
├── images/
├── includes/
├── database/
└── index.php
```

> The folder structure may vary depending on the actual project implementation.

## 💾 Database

MySQL is used to store:

* Student details
* Counsellor details
* Dean details
* Leave applications
* Leave dates
* Leave reasons
* Approval/rejection status
* Remarks
* Leave history

## 🚀 How to Run the Project

1. Install **XAMPP** or another PHP development environment.
2. Copy the project folder into the `htdocs` directory.
3. Start **Apache** and **MySQL** from XAMPP.
4. Open **phpMyAdmin**.
5. Create the project database.
6. Import the provided SQL database file.
7. Configure the database connection in the PHP configuration file.
8. Open the project in your browser.

Example:

```text
http://localhost/student_leave_management/
```

## 🎯 Project Objective

The main objective of this project is to provide a simple and efficient online system for managing student leave applications through a structured **Student → Counsellor → Dean** approval process.

## 👤 Author

**Ayan Diwan**

**College:** Anand Agricultural University
**Branch:** Agricultural Information Technology
**Email:** [ayandiwan8769@gmail.com](mailto:ayandiwan8769@gmail.com)
