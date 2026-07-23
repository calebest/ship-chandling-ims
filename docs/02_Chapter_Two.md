# CHAPTER TWO: SYSTEM DESIGN AND MODELLING

This chapter outlines the architectural, structural, and behavioral design of the Real-Time Distributed Inventory Management System. It uses standard UML (Unified Modeling Language) and system modelling diagrams to represent how the system operates and interacts with users.

---

## 2.1 System Architecture Diagram
The System Architecture Diagram shows the high-level infrastructure of the application. It operates on a Client-Server architecture.

```mermaid
graph TD
    subgraph Client Layer
        A[Administrator PC]
        B[Warehouse Manager PC]
        C[Van Driver Mobile/Tablet]
    end

    subgraph Presentation Layer
        D[Web Browser Interface]
        E[Bootstrap 5 / UI]
    end

    subgraph Application Layer
        F[Apache Web Server - XAMPP]
        G[PHP 8 Application Logic]
        H[Authentication Module]
        I[Inventory & Transfer Module]
    end

    subgraph Data Layer
        J[(MySQL Database)]
    end

    A <--> D
    B <--> D
    C <--> D
    D <--> E
    E <--> F
    F <--> G
    G <--> H
    G <--> I
    H <--> J
    I <--> J
```
**Explanation:** 
Users interact with the system via web browsers on different devices (PCs for admins/warehouse, tablets for van drivers). The presentation layer, styled with Bootstrap, sends requests to the Apache Web Server. The PHP application logic processes these requests (authenticating users, handling inventory logic) and queries the MySQL Database.

---

## 2.2 Context Diagram
A Context Diagram represents the entire system as a single process, showing its interactions with external entities (users).

```mermaid
graph LR
    A[Administrator] -->|Manage Users, View Reports| System((Inventory Management System))
    System -->|System Status, Audit Logs| A
    
    B[Warehouse Staff] -->|Update Stock, Approve Requisitions| System
    System -->|Low Stock Alerts, Requisition Details| B
    
    C[Van Driver] -->|Request Stock, Record Sales| System
    System -->|Approval Status, Van Inventory| C
```
**Explanation:**
The system sits in the center. The Administrator configures users and views reports. The Warehouse Staff updates global stock and approves requests. The Van Driver creates stock requisitions and records sales/issues to vessels. The system responds with status updates, alerts, and reports.

---

## 2.3 Data Flow Diagrams (DFD)

### 2.3.1 Level 0 DFD
The Level 0 DFD breaks the context diagram down into major high-level processes.

```mermaid
graph TD
    User[User/Driver] -->|Login Credentials| P1(1.0 Authenticate User)
    P1 -->|Auth Token| DB1[(User DB)]
    
    Driver[Van Driver] -->|Requisition Request| P2(2.0 Process Requisition)
    P2 -->|Pending Requisition| DB2[(Requisition DB)]
    
    Staff[Warehouse Staff] -->|Approval/Rejection| P2
    P2 -->|Update Stock| DB3[(Inventory DB)]
    
    Admin[Administrator] -->|Request Report| P3(3.0 Generate Reports)
    DB3 -->|Inventory Data| P3
    P3 -->|Formatted Report| Admin
```
**Explanation:**
This shows the three primary processes: Authentication, Requisition Processing, and Report Generation, mapping the data flow to the respective data stores.

---

## 2.4 Use Case Diagram
The Use Case Diagram shows the specific actions different roles can perform.

```mermaid
usecaseDiagram
    actor Administrator as Admin
    actor WarehouseStaff as Staff
    actor VanDriver as Driver
    
    package System {
        usecase "Login" as UC1
        usecase "Manage Users" as UC2
        usecase "Manage Warehouse Stock" as UC3
        usecase "Make Requisition" as UC4
        usecase "Approve Requisition" as UC5
        usecase "View Van Inventory" as UC6
        usecase "Generate Reports" as UC7
    }
    
    Admin --> UC1
    Admin --> UC2
    Admin --> UC7
    
    Staff --> UC1
    Staff --> UC3
    Staff --> UC5
    Staff --> UC6
    
    Driver --> UC1
    Driver --> UC4
    Driver --> UC6
```
*(Note: Represented conceptually using Mermaid syntax logic. The arrows indicate which actor can perform which use case).*

---

## 2.5 Entity-Relationship Diagram (ERD)
The ERD shows the database structure and relationships between tables.

```mermaid
erDiagram
    USERS {
        int id PK
        string username
        string password
        string role
    }
    CATEGORIES {
        int id PK
        string name
    }
    PRODUCTS {
        int id PK
        string name
        int category_id FK
        int warehouse_qty
        int reorder_level
    }
    VANS {
        int id PK
        string plate_number
        int driver_id FK
    }
    VAN_INVENTORY {
        int id PK
        int van_id FK
        int product_id FK
        int quantity
    }
    REQUISITIONS {
        int id PK
        int van_id FK
        string status
        date request_date
    }
    REQUISITION_ITEMS {
        int id PK
        int requisition_id FK
        int product_id FK
        int quantity
    }
    
    USERS ||--o{ VANS : "drives"
    CATEGORIES ||--|{ PRODUCTS : "contains"
    VANS ||--o{ VAN_INVENTORY : "holds"
    PRODUCTS ||--o{ VAN_INVENTORY : "stocked in"
    VANS ||--o{ REQUISITIONS : "makes"
    REQUISITIONS ||--|{ REQUISITION_ITEMS : "includes"
    PRODUCTS ||--o{ REQUISITION_ITEMS : "requested in"
```
**Explanation:**
- Users can have specific roles. If a user is a driver, they are linked to a Van.
- Products belong to Categories. Products have a `warehouse_qty` representing the central stock.
- The `Van_Inventory` table resolves the many-to-many relationship between Vans and Products, tracking how much of each product is currently in a specific van.
- Requisitions are linked to Vans. A requisition can have multiple items (`Requisition_Items`).

---

## 2.6 Sequence Diagram
This diagram shows the sequence of messages exchanged for a specific action, specifically a stock requisition process.

```mermaid
sequenceDiagram
    participant Driver as Van Driver
    participant App as Web Application
    participant DB as Database
    participant Staff as Warehouse Staff

    Driver->>App: Submits Requisition Form
    App->>DB: INSERT into Requisitions & Items
    DB-->>App: Success Response
    App-->>Driver: "Requisition Pending Approval"
    
    Staff->>App: Views Pending Requisitions
    App->>DB: SELECT from Requisitions
    DB-->>App: Returns Data
    App-->>Staff: Displays Pending List
    
    Staff->>App: Clicks 'Approve'
    App->>DB: UPDATE Requisition Status to 'Approved'
    App->>DB: UPDATE Product warehouse_qty (Deduct)
    App->>DB: UPDATE/INSERT Van_Inventory qty (Add)
    DB-->>App: Success
    App-->>Staff: "Requisition Approved"
```
**Explanation:**
The driver requests items, which are stored in the database. The warehouse staff retrieves pending items, reviews them, and clicks approve. The system then deducts stock from the warehouse and adds it to the van's specific inventory.

---

## 2.7 Activity Diagram
The Activity Diagram shows the workflow of the stock transfer.

```mermaid
graph TD
    Start((Start)) --> Request[Driver requests Stock]
    Request --> Pending{Is Stock Available?}
    Pending -->|No| Reject[System Rejects / Staff Rejects]
    Reject --> End((End))
    
    Pending -->|Yes| Review[Staff Reviews Request]
    Review --> Approve{Approve?}
    Approve -->|No| Reject
    Approve -->|Yes| UpdateWarehouse[Deduct from Warehouse]
    UpdateWarehouse --> UpdateVan[Add to Van Inventory]
    UpdateVan --> Log[Create Audit Log]
    Log --> End
```

---

## 2.8 Deployment Diagram
Shows the physical deployment of the system artifacts.

```mermaid
graph TD
    node1((Client Device - Web Browser))
    node2((Web Server - Apache/XAMPP))
    node3((Database Server - MySQL))
    
    node1 -- HTTP/HTTPS --> node2
    node2 -- SQL/PDO --> node3
```
**Explanation:**
The client accesses the system via HTTP. The Apache server runs PHP, which uses PDO (PHP Data Objects) to execute SQL commands against the MySQL database. All components of the server can run on a single machine (XAMPP) for development, or a dedicated cloud server for production.
