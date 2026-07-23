# CHAPTER ONE: PROJECT PLANNING AND ANALYSIS

## 1.1 Background of Study
Mombasa serves as the primary seaport for East Africa, hosting hundreds of cargo ships, tankers, and passenger vessels every month. When vessels dock, they require immediate replenishment of stores, food, mechanical parts, and safety equipment. Ship chandling companies are responsible for supplying these provisions efficiently. The logistics of ship chandling involve storing bulk items in a central warehouse and dispatching them using mobile delivery vans directly to the docked vessels. Accurate, real-time inventory tracking is crucial because any delay in provisioning can lead to substantial financial losses for the shipping companies. Currently, many mid-sized ship chandlers in Mombasa rely on manual ledgers or standalone spreadsheets to manage stock, creating a disconnect between the warehouse and the delivery vans.

## 1.2 Statement of Problem
The existing manual and semi-automated systems used by ship chandlers result in inaccurate stock levels, poor tracking of goods loaded onto delivery vans, and delayed order fulfillment. When a delivery van reaches the port, the driver often lacks real-time knowledge of available warehouse stock, while warehouse managers cannot accurately track the stock currently held within the vans. Furthermore, requisition requests are processed manually via paper forms, leading to misplaced orders, lack of accountability, and an inability to track the movement of high-value items, thus increasing the risk of theft and stockouts.

## 1.3 Study Justification
Developing a Real-Time Distributed Inventory Management System will bridge the communication gap between the warehouse and mobile delivery teams. It will streamline operations by digitizing the requisition process, automating stock updates, and providing real-time alerts for low stock. This translates to faster vessel provisioning, reduced operational costs, minimized shrinkage (theft/loss), and enhanced decision-making for management through comprehensive reporting.

## 1.4 General Objective
To design, develop, and implement a Real-Time Distributed Inventory Management System that tracks stock movement between a central warehouse and mobile delivery vans for a ship chandling company in Mombasa.

## 1.5 Specific Objectives
1. To analyze the current manual inventory and requisition processes used by ship chandlers.
2. To design a distributed database architecture capable of synchronizing warehouse and delivery van inventories.
3. To develop a web-based portal for digital requisitioning, stock transfers, and automated low-stock alerting.
4. To implement role-based access control to ensure secure, audited transactions for administrators, warehouse staff, and van drivers.
5. To test and deploy the system to ensure it meets the operational requirements of the ship chandling company.

## 1.6 Scope
The project focuses on building a web-based inventory tracking application tailored for a ship chandling firm. It will cover user authentication, product categorization, central warehouse inventory management, van stock tracking, digital stock requisitions, and report generation. The system will be accessible via desktop computers in the warehouse/office and via tablets/smartphones for van drivers. It will not cover external accounting/payroll integration or GPS vehicle tracking.

## 1.7 Limitations
- **Internet Dependency**: The real-time synchronization requires a stable internet connection, which may occasionally fluctuate at the port.
- **Hardware Availability**: The system assumes that van drivers have access to smartphones or tablets with data plans.

## 1.8 Functional Requirements
- **User Authentication & Authorization**: The system must securely log in users and restrict access based on roles (Admin, Manager, Warehouse Staff, Driver).
- **Inventory Management**: Users must be able to add, update, view, and delete product categories and stock items.
- **Van Tracking**: The system must allow the creation of van profiles and track individual van inventories.
- **Requisition System**: Van drivers must be able to request stock; warehouse staff or managers must be able to approve or reject these requests.
- **Stock Transfer**: Upon approval, stock must automatically deduct from the warehouse and add to the van's inventory.
- **Alerts**: The system must notify users when a product's quantity falls below the defined reorder level.
- **Reporting**: The system must generate sales, stock, and audit reports that can be exported.

## 1.9 Non-Functional Requirements
- **Security**: Passwords must be hashed. The application must protect against SQL injection and Cross-Site Scripting (XSS).
- **Usability**: The user interface must be intuitive, responsive, and mobile-friendly for drivers.
- **Performance**: The system should load pages and process transactions in under 2 seconds on a standard connection.
- **Reliability**: The system must be available 99% of the time with scheduled backups.

## 1.10 Tools and Resources
- **Frontend**: HTML5, CSS3, JavaScript (AJAX), Bootstrap 5
- **Backend**: PHP 8
- **Database**: MySQL
- **Development Environment**: VS Code, XAMPP (Apache server)
- **Version Control**: Git

## 1.11 Budget
| Item | Description | Estimated Cost (Ksh) |
| :--- | :--- | :--- |
| **Hardware** | Laptop for development | 60,000 |
| **Software** | Web Hosting & Domain Name | 5,000 |
| **Internet** | Data bundles for 3 months | 6,000 |
| **Miscellaneous** | Printing, Binding, Transport | 4,000 |
| **Total** | | **75,000** |

## 1.12 Work Plan & Gantt Chart
**Work Plan Overview:**
1. **Week 1-2**: Requirement Gathering & Feasibility Study
2. **Week 3-4**: System Design (Diagrams, Database Schema)
3. **Week 5-7**: Backend Development (PHP, MySQL, Auth)
4. **Week 8-9**: Frontend Development (UI/UX, Bootstrap)
5. **Week 10**: System Integration & Testing
6. **Week 11-12**: Documentation, Final Review, and Deployment

**Gantt Chart Representation:**
```text
Task Name                  | W1 | W2 | W3 | W4 | W5 | W6 | W7 | W8 | W9 | W10| W11| W12|
-----------------------------------------------------------------------------------------
Requirement Gathering      |████|████|    |    |    |    |    |    |    |    |    |    |
System Design              |    |    |████|████|    |    |    |    |    |    |    |    |
Backend Development        |    |    |    |    |████|████|████|    |    |    |    |    |
Frontend Development       |    |    |    |    |    |    |    |████|████|    |    |    |
Testing & Integration      |    |    |    |    |    |    |    |    |    |████|    |    |
Documentation & Deployment |    |    |    |    |    |    |    |    |    |    |████|████|
```
