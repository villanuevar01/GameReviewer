# GameReviewer
A video game store website where users can browse, purchase, and review video games.

## Data Model

```mermaid
erDiagram
    Users {
        INT UserID PK
        VARCHAR(50) Username UK
        VARCHAR(100) Email UK
        VARCHAR(255) PasswordHash
        ENUM Role "user or admin"
        DATETIME DateJoined
    }
    Developers {
        INT DeveloperID PK
        VARCHAR(100) DeveloperName UK
        VARCHAR(50) Country
        VARCHAR(100) DeveloperEmail
    }
    Categories {
        INT CategoryID PK
        VARCHAR(50) CategoryName UK
    }
    Games {
        INT GameID PK
        VARCHAR(100) Title
        TEXT Description
        DECIMAL(8,2) Price
        DATE ReleaseDate
        INT DeveloperID FK
        INT CategoryID FK
    }
    Reviews {
        INT ReviewID PK
        INT UserID FK
        INT GameID FK
        DECIMAL(2,1) Rating "0.5 to 5.0"
        TEXT ReviewText
        DATETIME ReviewDate
    }
    Purchases {
        INT PurchaseID PK
        INT UserID FK
        INT GameID FK
        DATETIME PurchaseDate
        DECIMAL(8,2) TotalPrice
    }

    Developers ||--o{ Games : develops
    Categories ||--o{ Games : categorizes
    Users ||--o{ Reviews : writes
    Games ||--o{ Reviews : receives
    Users ||--o{ Purchases : makes
    Games ||--o{ Purchases : purchased_in
```

### Database Constraints

- Usernames and email addresses must be unique.
- Developer and category names must be unique.
- Users have either a user or admin role.
- Ratings range from 0.5 to 5.0 in increments of 0.5.
- Game prices and purchase totals cannot be negative.
- Each user can purchase the same game only once, enforced by a composite UNIQUE constraint on UserID and GameID.
- Users must own a game before reviewing it, enforced by the application.
  
## Project Check-In 1 — November 9, 2026

GameReviewer is a PHP and MariaDB website where users can browse, purchase, and review video games.

### Current Features
- Apache, PHP, and MariaDB are running.
- PHP connects to MariaDB using PDO.
- Homepage displays games from the database.
- Six database tables with primary and foreign keys.

### Database Schema
The database contains six tables: Users, Games, Developers, Categories, Reviews, and Purchases.

The Mermaid ERD above and [schema.sql](database/schema.sql) represent the current database structure.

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

## Project Update — December 2, 2026

### Completed Features

- Role-based access control with user and admin permissions.
- Admin Panel with full game management (CRUD).
- Automatic developer registration and duplicate prevention.
- Game search by title, ID, developer, and category.
- Sorting and pagination for the game catalog and personal library.
- Public review search and sorting.
- Interactive five-star rating system with half-star support.
- Reusable star rating component using PHP, CSS, and JavaScript.
- Custom confirmation dialog for simulated purchases.
- Updated database schema and ER diagram.

### Screenshots

- [Admin Panel and Game Management](screenshots/AdminPanel.png)
- [Interactive Star Rating System](screenshots/StarRating.png)
- [Unauthorized Admin Access Prevention](screenshots/AdminAccessDenied.png)

### CRUD Operations

| Entity | Create | Read | Update | Delete |
|---|---|---|---|---|
| Reviews | Yes | Yes | Yes | Yes |
| Games | Yes | Yes | Yes | Yes |
| Categories | Pending | Yes | Pending | Pending |

### Security and Functional Testing

| Test | Result |
|---|---|
| Unauthorized Admin Panel access | Passed |
| Unauthorized review modification | Passed |
| Reviews without game ownership | Passed |
| Manipulated review requests | Passed |
| Invalid CSRF tokens | Passed |
| Stored XSS test | Passed |
| Invalid rating values | Passed |
| Purchase price manipulation | Passed |
| Duplicate purchase prevention | Passed |
| Search and filtering | Passed |
| Database schema verification | Passed |

### Technologies Used

- PHP
- MariaDB
- Apache
- HTML
- CSS
- JavaScript
- PDO
- Git and GitHub
- Debian Linux

### Remaining Tasks

- Complete Category Management CRUD.
- Improve website styling and form layouts.
- Add password visibility toggles.
- Improve the review interface.
- Replace remaining default browser confirmation dialogs.
- Add game covers, accurate descriptions, and release dates.
- Prepare the final project presentation.

### Current Limitations

- Some game descriptions and release dates are incomplete.
- Purchases are simulated without real payment processing.
- The application uses HTTP in a local development environment.