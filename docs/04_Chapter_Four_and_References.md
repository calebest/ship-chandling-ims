# CHAPTER FOUR: CONCLUSION AND RECOMMENDATIONS

## 4.1 Introduction
This final chapter summarizes the outcomes of the project. It highlights the challenges encountered during the development of the Real-Time Distributed Inventory Management System, the lessons learned, and provides recommendations for future improvements.

## 4.2 Conclusion
The primary objective of this project was to design and develop a distributed inventory management system capable of tracking stock between a central warehouse and mobile delivery vans for a ship chandling company in Mombasa. This objective was successfully met. The implemented system has digitized the entire requisition process, enabling Van Drivers to request stock digitally and Warehouse Managers to approve these requests in real-time. By utilizing role-based access control and comprehensive audit logging, the system ensures accountability and security. The integration of dynamic dashboards and exportable reports provides management with the analytical tools necessary to make informed purchasing decisions and prevent stockouts. Ultimately, the system bridges the communication gap between the warehouse and the delivery teams at the port, improving the speed and accuracy of vessel provisioning.

## 4.3 Challenges Faced
During the development lifecycle, several challenges were encountered:
1. **Concurrency and Data Integrity:** Ensuring that two managers approving a stock transfer simultaneously did not result in negative warehouse stock. This was resolved by implementing strict PDO Database Transactions (`FOR UPDATE` row locking).
2. **Dynamic User Interface:** Creating a seamless experience for adding multiple products to a single requisition. This required writing custom JavaScript to dynamically append form rows without refreshing the page.
3. **Session Security:** Handling role-based access control to prevent unauthorized users (e.g., drivers) from accessing administrative pages via direct URL manipulation.

## 4.4 Lessons Learned
- **Database Normalization:** Properly structuring the database early in the design phase (Chapter 2) significantly simplified the writing of complex SQL `JOIN` queries for the reporting and sales modules.
- **Security Best Practices:** Learning to use PHP's `password_hash()` and `password_verify()` rather than outdated algorithms like MD5, and understanding the importance of prepared statements to prevent SQL Injection.
- **Agile Development:** Breaking the project down into smaller, manageable modules (Authentication -> Inventory -> Vans -> Sales -> Reports) made debugging easier and ensured steady progress.

## 4.5 Future Improvements
While the current system meets the core requirements, future iterations could include:
- **GPS Tracking Integration:** Integrating with a third-party API (like Google Maps) to track the real-time physical location of the delivery vans.
- **Barcode/QR Code Scanning:** Allowing warehouse staff and drivers to scan items using a tablet camera during stock transfers to speed up the process and reduce manual data entry errors.
- **Automated Supplier Ordering:** Automatically generating and emailing purchase orders to suppliers when warehouse stock reaches the reorder level.

## 4.6 Recommendations
It is recommended that the ship chandling company provides adequate training to all Van Drivers and Warehouse Staff on how to use the new system. Furthermore, the company should ensure that delivery vans are equipped with reliable tablets and a stable cellular data connection to maintain real-time synchronization with the central database. Finally, regular automated backups of the MySQL database should be configured to prevent data loss.

---

# SYSTEM DEPLOYMENT GUIDE

To run the Real-Time Distributed Inventory Management System locally or host it online, follow these steps:

### 1. Installing XAMPP
- Download the latest version of XAMPP for Windows from the Apache Friends website.
- Run the installer and ensure that **Apache** and **MySQL** are selected.
- Open the XAMPP Control Panel and click "Start" next to both Apache and MySQL.

### 2. Importing the Database
- Open a web browser and navigate to `http://localhost/phpmyadmin`.
- Click on "New" in the left sidebar and create a database named `ship_chandling_db`.
- Click on the newly created database, navigate to the "Import" tab at the top.
- Click "Choose File", select the `database/schema.sql` file provided in the project folder, and click "Go" at the bottom. This will create all the necessary tables and insert the default Admin user (`username: admin`, `password: admin123`).

### 3. Running the System Locally
- Copy the entire project folder (`maggie`) into the XAMPP web directory, located at `C:\xampp\htdocs\`.
- Open a web browser and navigate to `http://localhost/maggie/login.php`.
- You can now log in using the default Admin credentials.

### 4. Hosting Online (Deployment Process)
- Purchase a domain name and a Linux-based Shared Hosting plan (e.g., cPanel).
- In the hosting control panel, navigate to **MySQL Databases** and create a new database and user. Grant the user all privileges.
- Open **phpMyAdmin** in the control panel and import the `schema.sql` file into the new live database.
- Open the `includes/config.php` file in a text editor and update the `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` constants to match the live database credentials.
- Use an FTP client (like FileZilla) or the cPanel File Manager to upload all the project files into the `public_html` directory of the web server.
- The system is now live and accessible via the domain name.

---

# REFERENCES

Bootstrap Core Team. (2023). *Bootstrap 5 Documentation*. Retrieved from https://getbootstrap.com/docs/5.3/

Chart.js Contributors. (2023). *Chart.js Documentation: Simple HTML5 Charts*. Retrieved from https://www.chartjs.org/docs/latest/

Nixon, R. (2021). *Learning PHP, MySQL & JavaScript: With jQuery, CSS & HTML5* (6th ed.). O'Reilly Media.

Oracle Corporation. (2023). *MySQL 8.0 Reference Manual*. Retrieved from https://dev.mysql.com/doc/refman/8.0/en/

PHP Group. (2023). *PHP: The Right Way - Security and PDO*. Retrieved from https://phptherightway.com/

Sommerville, I. (2015). *Software Engineering* (10th ed.). Pearson.

*(Note: These references follow the APA 7th Edition format and cover the core technologies and theoretical foundations used in the development of this project).*
