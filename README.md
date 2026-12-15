
<!-- ROUTEMATE HEADER -->

<div align="center">

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&color=0:0A1929,100:0D9488&height=250&section=header&text=RouteMate&fontSize=65&fontColor=CCFBF1&fontAlignY=35&desc=Connecting%20people.%20Simplifying%20journeys.&descSize=18&descAlignY=55" />

<img src="https://readme-typing-svg.demolab.com?font=Fira+Code&size=18&pause=1500&color=5EEAD4&center=true&vCenter=true&width=700&lines=Find+your+route.+Find+your+people.;Making+everyday+commutes+better.;Powered+by+data.+Driven+by+connection." />

<br>

<img src="https://skillicons.dev/icons?i=php,mysql,html,css,js&theme=dark" />

<br><br>

<img src="https://img.shields.io/badge/Domain-Database_Management-0D9488?style=for-the-badge&labelColor=0A1929" />
<img src="https://img.shields.io/badge/Project-Academic-134E4A?style=for-the-badge&labelColor=0A1929" />
<img src="https://img.shields.io/badge/University-NSU-0F766E?style=for-the-badge&labelColor=0A1929" />

</div>

---

## 01 / The Vision

Every day, university students travel along similar routes,
at similar times, often without knowing that another student
is making the very same journey.

**RouteMate** is a database-driven commute-partner matching
platform designed for students of North South University.

It connects compatible commuters through route analysis,
departure-time preferences, transportation choices,
student verification and safety preferences.

The goal is to make everyday university commutes more
convenient, connected and collaborative.

> Your destination may be the same. Your journey doesn't
> have to be alone.

---

## 02 / Core Functionalities

| Feature | Description |
| :--- | :--- |
| User Authentication | Account registration, login and session management |
| Student Verification | University student verification and administrative approval |
| Commute Requests | Create and manage personalized travel requests |
| Partner Matching | Weighted compatibility scoring based on travel preferences |
| Partner Invitations | Send, accept and manage commute-partner requests |
| Journey Management | Create, start, track status and complete shared journeys |
| Integrated Messaging | AJAX-based communication between journey partners |
| Notifications | Updates related to requests, journeys and user activity |
| Safety Centre | Emergency contacts, blocking and reporting functionality |
| Ratings & Reviews | Post-journey feedback and partner ratings |
| Administration | User management, verification and report moderation |

---

## 03 / The Compatibility Engine

### The core of RouteMate

Rather than simply displaying users travelling to similar
destinations, RouteMate implements a weighted matching
algorithm that evaluates the compatibility of commute requests.

Each eligible pair receives a compatibility score between
**0 and 100**.

<div align="center">

<img src="https://img.shields.io/badge/Route_Compatibility-40%25-0D9488?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Time_Compatibility-25%25-14B8A6?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Transportation-15%25-0F766E?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Safety_Preferences-10%25-115E59?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Rating_and_Verification-10%25-134E4A?style=for-the-badge&labelColor=0A1929" />

</div>

### Weighted Scoring Formula

```text
Match Score =
    (Route Score          × 0.40)
  + (Time Score           × 0.25)
  + (Transportation Score × 0.15)
  + (Safety Score         × 0.10)
  + (Rating Score         × 0.10)
```

### Matching Parameters

| Parameter | Weight | Evaluation |
| :--- | :---: | :--- |
| Route | 40% | Pickup and destination compatibility |
| Time | 25% | Departure-time difference and flexibility |
| Transportation | 15% | Preferred transportation method |
| Safety | 10% | Verification and preference alignment |
| Rating | 10% | Previous partner ratings |

### Mandatory Filtering

Before calculating the compatibility score, the system
excludes invalid or incompatible requests based on:

- Account and commute-request status
- Duplicate user requests
- Blocked-user relationships
- Destination-city compatibility
- Student verification requirements
- Gender preferences
- Minimum partner-rating requirements

Only eligible requests proceed to weighted scoring.

### Matching Workflow

```mermaid
flowchart TD
    A[New Commute Request] --> B[Retrieve Active Requests]
    B --> C{Mandatory Filters}
    C -->|Failed| D[Exclude Candidate]
    C -->|Passed| E[Calculate Individual Scores]
    E --> F[Weighted Compatibility Calculation]
    F --> G[Generate Match Score]
    G --> H[Store in Route Matches]
    H --> I[Display Compatible Partners]

    classDef teal fill:#134E4A,stroke:#5EEAD4,color:#CCFBF1;
    classDef dark fill:#0A1929,stroke:#0D9488,color:#CCFBF1;
    classDef reject fill:#451A25,stroke:#FB7185,color:#FFE4E6;

    class A,B,E,F,G,H,I teal;
    class C dark;
    class D reject;
```

The matching logic is isolated in:

`includes/functions/matching.php`

---

## 04 / System Architecture

RouteMate follows a structured web-application architecture,
separating user interfaces, application logic, database access
and data storage.

```mermaid
flowchart TD
    A[Presentation Layer] --> B[PHP Application Layer]
    B --> C[Business Logic]
    C --> D[PDO Database Access]
    D --> E[(MySQL Database)]

    A1[HTML / CSS / JavaScript] --- A
    B1[Actions / API Endpoints] --- B
    C1[Matching / Authentication / Validation] --- C
    D1[Prepared Statements] --- D
    E1[Relational Tables / Constraints] --- E

    classDef primary fill:#134E4A,stroke:#5EEAD4,color:#CCFBF1;
    classDef secondary fill:#0A1929,stroke:#0D9488,color:#99F6E4;

    class A,B,C,D,E primary;
    class A1,B1,C1,D1,E1 secondary;
```

### Technology Stack

| Layer | Technologies |
| :--- | :--- |
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP 8 |
| Database | MySQL |
| Database Connectivity | PHP Data Objects - PDO |
| Asynchronous Communication | AJAX, Fetch API |
| Data Exchange | JSON |
| Local Development | Apache / PHP Development Server |

The application uses vanilla web technologies without
requiring a frontend or backend framework.

---

## 05 / Database Design

The relational database serves as the foundation of RouteMate.

It manages user information, commute requests, compatibility
scores, journeys, conversations, safety information and
administrative operations.

### Database Concepts Implemented

- Primary and foreign key relationships
- Relational integrity
- SQL joins and aggregate queries
- Database normalization
- Unique constraints
- CHECK constraints
- Generated columns
- Transaction-based operations
- Prepared SQL statements
- Database schema migrations

### Major Database Entities

```mermaid
flowchart TD
    U[Users] --> P[User Profile]
    U --> V[Student Verifications]
    U --> C[Commute Requests]
    C --> M[Route Matches]
    M -. Partner Acceptance .-> J[Journeys]
    J --> JP[Journey Participants]
    J --> R[Ratings]
    J -. Conversation Creation .-> CO[Conversations]
    CO --> MSG[Messages]
    U --> N[Notifications]
    U --> B[Blocked Users]

    classDef db fill:#134E4A,stroke:#5EEAD4,color:#CCFBF1;

    class U,P,V,C,M,J,JP,R,CO,MSG,N,B db;
```

*Conceptual overview of the major database entities,
not the complete physical ER diagram.*

### Database Files

| File | Purpose |
| :--- | :--- |
| `database/routemate.sql` | Core relational database schema |
| `database/migrations.sql` | Additional fields, constraints and schema improvements |
| `database/seed.php` | Demonstration data and matching scenarios |
| `database/seed.sql` | Supporting seed data |

---

## 06 / Security Implementation

Security considerations were incorporated into several
parts of the application.

| Security Mechanism | Implementation |
| :--- | :--- |
| Password Protection | PHP password hashing and verification |
| SQL Injection Prevention | PDO prepared statements |
| Session Management | Session regeneration and authentication checks |
| Authorization | Server-side ownership and administrator checks |
| CSRF Protection | Tokens for state-changing requests |
| XSS Mitigation | Escaping user-generated output |
| File Upload Validation | Image validation and generated filenames |
| Database Configuration | Environment-variable-based configuration |
| User Safety | Blocking, reporting and emergency-contact management |

These mechanisms are implemented for an academic
prototype and have not undergone a production security audit.

---

## 07 / Project Structure

```text
RouteMate/
│
├── actions/
│   └── Form handlers and application operations
│
├── admin/
│   └── Administrative dashboard and moderation
│
├── api/
│   └── JSON endpoints and messaging operations
│
├── assets/
│   ├── css/
│   └── js/
│
├── config/
│   └── database.php
│
├── database/
│   ├── routemate.sql
│   ├── migrations.sql
│   ├── seed.php
│   └── seed.sql
│
├── includes/
│   ├── functions/
│   │   └── matching.php
│   ├── auth.php
│   ├── csrf.php
│   └── helpers.php
│
├── uploads/
│   └── profiles/
│
├── index.php
├── dashboard.php
├── matches.php
├── journeys.php
├── messages.php
├── safety-centre.php
└── README.md
```

---

## 08 / Installation & Setup

### Prerequisites

- PHP 8.0 or above
- PDO MySQL extension
- MySQL 8.0.16 or above
- Apache, XAMPP or PHP development server
- Web browser
- Git

### Step 1 - Clone the Repository

```bash
git clone https://github.com/zariHub-7/RouteMate.git
cd RouteMate
```

### Step 2 - Initialize the Database

Import the following SQL files in order using MySQL
or phpMyAdmin:

```text
1. database/routemate.sql
2. database/migrations.sql
```

### Step 3 - Configure the Database Connection

The database configuration is located at:

```text
config/database.php
```

Configure the following environment variables
according to your local MySQL installation:

```text
DB_HOST
DB_NAME
DB_USER
DB_PASS
```

Do not commit real database credentials to version control.

### Step 4 - Optional Demo Data

```bash
php database/seed.php
```

Use the seed data only in a local development environment.

### Step 5 - Start the Application

```bash
php -S localhost:8000
```

Open the following address in your browser:

```text
http://localhost:8000/index.php
```

Alternatively, the application can be hosted through
Apache using XAMPP.

---

## 09 / Application Workflow

```mermaid
flowchart TD
    A[Register Account] --> B[Student Verification]
    B --> C[Complete Profile]
    C --> D[Create Commute Request]
    D --> E[Find Compatible Partners]
    E --> F[Send Partner Request]
    F --> G{Partner Accepts?}
    G -->|No| E
    G -->|Yes| H[Create Journey]
    H --> I[Communicate with Partner]
    I --> J[Start Journey]
    J --> K[Complete Journey]
    K --> L[Rate and Review]

    classDef primary fill:#134E4A,stroke:#5EEAD4,color:#CCFBF1;
    classDef decision fill:#0A1929,stroke:#14B8A6,color:#CCFBF1;

    class A,B,C,D,E,F,H,I,J,K,L primary;
    class G decision;
```

---

## 10 / Project Demonstration

The application includes interfaces for:

- Landing page and registration
- Student dashboard
- Commute-request creation
- Compatibility-based partner matching
- Partner invitations
- Journey management
- Messaging
- Safety centre
- Administrator dashboard

Application screenshots and demonstration materials
will be added after repository setup.

---

## 11 / Known Limitations

RouteMate was developed as an academic database-management
project, with certain features simplified for local demonstration.

- Messaging uses periodic AJAX polling instead of WebSockets.
- Unread-message tracking does not use individual read receipts.
- Emergency alerts are delivered through administrative
  notifications rather than external SMS services.
- Password-reset functionality is not connected to an email service.
- Platform-wide feedback is not implemented.
- Production deployment, scalability and security testing
  remain outside the scope of this prototype.

---

## 12 / Academic Learning Outcomes

This project provided practical experience in:

- Relational database design
- Full-stack web development
- Weighted matching algorithms
- SQL query implementation
- Database transaction management
- Authentication and authorization
- Asynchronous client-server communication
- Translating real-world requirements into software

<div align="center">

<img src="https://img.shields.io/badge/Architecture-Structured-0D9488?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Matching-Algorithm_Driven-0F766E?style=for-the-badge&labelColor=0A1929" />

<img src="https://img.shields.io/badge/Database-Relational-134E4A?style=for-the-badge&labelColor=0A1929" />

</div>

---

<!-- ROUTEMATE FOOTER -->

<div align="center">

### Every route has a story.

<i>Because every journey is better with the right company.</i>

<br><br>

<b>Connecting people. Simplifying journeys. RouteMate.</b>

<br><br>

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&color=0:0A1929,100:0D9488&height=130&section=footer" />

</div>
