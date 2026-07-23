# CHAPTER THREE: SYSTEM IMPLEMENTATION AND TESTING

## 3.1 Introduction
This chapter discusses the actual development and implementation of the Real-Time Distributed Inventory Management System. It outlines the development process, the tools utilized, the folder structure, backend and frontend development, and the comprehensive testing strategies applied to ensure the system is production-ready.

## 3.2 Development Process
The system was developed using an iterative approach based on the Agile methodology. This allowed for continuous testing and refinement of core modules. The development was divided into sequential phases: Database Setup, User Authentication, Central Warehouse Inventory, Distributed Van Tracking, and finally, Reporting and Auditing.

### 3.2.1 Folder Structure
The application was organized into a modular structure to maintain clean, readable, and scalable code.

```text
maggie/
│
├── database/
│   └── schema.sql        # SQL queries for database creation and sample data
│
├── includes/
│   ├── config.php        # Database connection (PDO) and global functions
│   ├── auth.php          # Session management and role-based access control
│   ├── header.php        # HTML head, Bootstrap CSS, Sidebar navigation
│   └── footer.php        # Closing tags and JavaScript bundles
│
├── docs/                 # Academic documentation (Chapters 1-4, etc.)
│
├── login.php             # Authentication interface
├── logout.php            # Session destruction script
├── dashboard.php         # Main landing page with statistical overview
├── users.php             # CRUD for system administrators
├── categories.php        # Product category management
├── inventory.php         # Warehouse stock management
├── vans.php              # Delivery van assignment and inventory viewing
├── requisitions.php      # Digital request and stock transfer processing
├── sales.php             # Recording of supplies delivered to vessels
└── reports.php           # Analytics, Chart.js graphs, and CSV exports
```

## 3.3 Database Development
MySQL was chosen as the Database Management System (DBMS). The database `ship_chandling_db` was designed in a normalized format (3NF) to eliminate data redundancy.
- **Relational Integrity:** Foreign keys were implemented using `ON DELETE CASCADE` and `ON DELETE SET NULL` to ensure that if a user or category is deleted, related records are either safely removed or nullified, preventing orphan records.
- **Transactions:** Complex operations, such as approving a stock requisition (which involves deducting from the warehouse and adding to a van), were wrapped in PDO Transactions (`$pdo->beginTransaction()`). This guarantees ACID properties (Atomicity, Consistency, Isolation, Durability).

## 3.4 User Interface (UI) Development
The frontend was developed using HTML5, CSS3, and the **Bootstrap 5** framework. 
- **Responsiveness:** Bootstrap's grid system was utilized to ensure the application is fully responsive. Van drivers can seamlessly access the application using tablets or smartphones while at the port.
- **Navigation:** A persistent left-hand sidebar (`header.php`) was implemented for quick navigation. The links displayed in the sidebar are rendered dynamically based on the logged-in user's role (e.g., Drivers only see Requisitions and Sales).
- **Data Visualization:** The `Chart.js` library was integrated into the reporting module to provide dynamic, visual representations of sales data.

## 3.5 Backend Development
The backend logic was written in PHP 8 using a procedural approach heavily reliant on PDO for database interactions.
- **Security:** All user inputs are sanitized, and prepared statements (`$pdo->prepare()`) are used exclusively for database queries to prevent SQL Injection attacks.
- **Authentication:** Passwords are encrypted using PHP's native `password_hash()` utilizing the robust bcrypt algorithm.
- **Role-Based Access Control (RBAC):** The `auth.php` file contains a `require_role()` function that restricts access. If a Driver attempts to navigate to the Administrator's `users.php` page via URL manipulation, they are automatically blocked and the attempt is logged in the Audit Trail.

---

## 3.6 System Testing

Testing was conducted to verify that the system met both functional and non-functional requirements. The testing was broken down into Unit Testing, Integration Testing, and User Acceptance Testing (UAT).

### 3.6.1 Unit Testing
Unit testing focuses on verifying the smallest parts of the application independently.

| Test ID | Module / Feature | Test Case Description | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UT-01 | Authentication | Login with valid Admin credentials | User redirected to `dashboard.php` | Redirected to `dashboard.php` | **Pass** |
| UT-02 | Authentication | Login with invalid credentials | Display "Invalid username or password" | Displayed error message | **Pass** |
| UT-03 | User Management | Admin attempts to delete their own account | System rejects the deletion | Error: "Cannot delete your own account" | **Pass** |
| UT-04 | Inventory | Add product with empty name field | Form validation prevents submission | Submission prevented by browser | **Pass** |
| UT-05 | Inventory | Add product with valid inputs | Product saves to DB and lists on page | Product saved and displayed | **Pass** |

### 3.6.2 Integration Testing
Integration testing ensures that different modules interact correctly.

| Test ID | Modules Involved | Test Case Description | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| IT-01 | Requisition & DB | Driver submits a requisition for 10 Ropes | Requisition created with "Pending" status | Requisition is "Pending" | **Pass** |
| IT-02 | Approval & Stock | Admin approves requisition of 10 Ropes | Warehouse stock -10, Van stock +10, Status "Approved" | DB correctly balanced the stock | **Pass** |
| IT-03 | Approval & Stock | Admin approves requisition exceeding warehouse stock | System throws Exception and rolls back transaction | Error message displayed, no stock moved | **Pass** |
| IT-04 | Sales & Van Stock | Driver records sale of items from Van | Van stock reduced, Sale recorded, Amount calculated | Van stock updated, Sale logged | **Pass** |

### 3.6.3 User Acceptance Testing (UAT)
UAT was performed to ensure the system is intuitive and meets the end-users' expectations.

| Test ID | User Role | Test Case Description | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UAT-01 | Driver | Navigate the UI on a mobile device | Layout adjusts to screen size; buttons are tappable | Responsive layout worked perfectly | **Pass** |
| UAT-02 | Manager | Generate a CSV export of the inventory | Browser downloads a `.csv` file with current stock | CSV downloaded successfully | **Pass** |
| UAT-03 | Admin | View the Audit Trail | System displays recent logins and stock modifications | Logs displayed chronological actions | **Pass** |

## 3.7 System Deployment
*(This section outlines the standard deployment process).*
1. **Local Environment:** The system is run using XAMPP. The `maggie` folder is placed inside the `C:\xampp\htdocs\` directory.
2. **Database Import:** The `schema.sql` file is imported via phpMyAdmin to create the structure.
3. **Configuration:** The `includes/config.php` file is updated to reflect the production database credentials.
4. **Live Hosting:** For production, the files are uploaded via FTP/cPanel to a live Linux web server (Apache), and the MySQL database is imported into the hosting provider's database server.
