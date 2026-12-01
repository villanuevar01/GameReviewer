# GameReviewer
A video game store website where users can browse, purchase, and review video games.


## Data Model

```mermaid
erDiagram
    Users {
        INT UserID PK
        VARCHAR Username UK
        VARCHAR Email UK
        DATETIME DateJoined
    }
    Developers {
        INT DeveloperID PK
        VARCHAR DeveloperName
        VARCHAR Country
        VARCHAR DeveloperEmail
    }
    Categories {
        INT CategoryID PK
        VARCHAR CategoryName UK
    }
    Games {
        INT GameID PK
        VARCHAR Title
        TEXT Description
        DECIMAL Price
        DATE ReleaseDate
        INT DeveloperID FK
        INT CategoryID FK
    }
    Reviews {
        INT ReviewID PK
        INT UserID FK
        INT GameID FK
        INT Rating
        TEXT ReviewText
        DATETIME ReviewDate
    }
    Purchases {
        INT PurchaseID PK
        INT UserID FK
        INT GameID FK
        DATETIME PurchaseDate
        DECIMAL TotalPrice
    }

    Developers ||--o{ Games : develops
    Categories ||--o{ Games : categorizes
    Users ||--o{ Reviews : writes
    Games ||--o{ Reviews : receives
    Users ||--o{ Purchases : makes
    Games ||--o{ Purchases : purchased_in
```
  
## Project Check-In 1 — November 9, 2026

GameReviewer is a PHP and MariaDB website where users can browse, purchase, and review video games.

### Current Features
- Apache, PHP, and MariaDB are running.
- PHP connects to MariaDB using PDO.
- Homepage displays games from the database.
- Six database tables with primary and foreign keys.

### Database Schema
The database contains six tables: Users, Games, Developers, Categories, Reviews, and Purchases.

The Mermaid ERD above and [schema.sql](database/schema.sql) represent the current database structure. No structural changes since Week 9.

### Screenshots
- [Database Tables](screenshots/Database.png)
- [Game Records in MariaDB](screenshots/Database_Games.png)
- [Working Homepage and PDO Connection](screenshots/Homepage.png)

### Progress Summary

**Completed:**
- Database setup and PHP connection using PDO.
- Dynamic game display on the homepage.

**Incomplete:**
- User accounts, reviews, purchases, individual game pages, and styling.

**Known Issues / Blockers:**
- No known blockers. Additional CRUD features are needed.

**Next Steps:**
- Implement game pages, user accounts, reviews, purchases, and website styling.

## Project Check-In 2 — November 30, 2026

### Updated Application Screenshots

- [Homepage with 100 games](screenshots/CheckIn2_Homepage.png)
- [User Login](screenshots/CheckIn2_Login.png)
- [Authenticated User](screenshots/CheckIn2_Authenticated.png)
- [Simulated Purchase](screenshots/CheckIn2_Purchase.png)
- [Personal Game Library](screenshots/CheckIn2_MyLibrary.png)

### Database Records

- [Purchase Records in MariaDB](screenshots/CheckIn2_Database_Purchases.png)

### Working CRUD Workflow

The review system has been successfully tested through all four CRUD operations:

- [Create](screenshots/CheckIn2_CRUD_Create.png): Submit a new review.
- [Read](screenshots/CheckIn2_CRUD_Read.png): Display submitted reviews.
- [Update](screenshots/CheckIn2_CRUD_Update.png): Modify an existing review.
- [Delete](screenshots/CheckIn2_CRUD_Delete.png): Remove a review.

### Validation and Security

- Required fields, email validation, and password confirmation.
- Password hashing and session-based authentication.
- Prepared statements and HTML output escaping.
- CSRF protection for sensitive requests.
- Prevention of duplicate accounts and purchases.
- Only verified purchasers can submit reviews.
- Users can only modify or delete their own reviews.

**Evidence:**

- [Password Validation](screenshots/CheckIn2_Validation.png)
- [Duplicate Account Prevention](screenshots/CheckIn2_DuplicateAccount.png)
- [Review Restrictions](screenshots/CheckIn2_ReviewRestriction.png)

### Remaining Tasks

- Implement the second CRUD workflow.
- Improve website styling, navigation, and form layouts.
- Add password visibility toggles.
- Implement interactive star ratings with half-star support.
- Redesign reviews using a Steam-inspired interface.
- Replace default browser confirmation dialogs.
- Add game covers, accurate descriptions, and release dates.
- Implement search and category filters.
- Update the ER diagram.
- Complete final testing and prepare the presentation.

### Known Issues

- Some game descriptions and release dates are incomplete.
- Ratings currently support whole numbers only.
- Browser confirmation dialogs display the server IP address.
- Purchases are simulated without real payment processing.
- The application currently uses HTTP in a local development environment.