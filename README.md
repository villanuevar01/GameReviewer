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
        DATETIME DeletedAt "Nullable - Soft Delete"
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

Project Overview

GameReviewer is a video game store and review website developed using PHP, MariaDB, HTML, CSS, and JavaScript. Users can create accounts, browse games, purchase games through a simulated checkout system, and write reviews for games they own. Administrators can also manage games through a separate admin panel.

Completed Features

User registration, login, and logout.

Session-based authentication and administrator permissions.

Game catalog containing 100 games.

Game search, filtering, sorting, and pagination.

Individual game details.

Simulated game purchases.

Personal game library.

Ability to remove games from the library.

Reviews with interactive star ratings.

Complete Reviews CRUD workflow.

Complete Games CRUD workflow for administrators.

Input validation, prepared SQL statements, and security checks.

Updated website styling and navigation.

Reviews CRUD: Users can create reviews for games they own, view submitted reviews, update their reviews, and delete their reviews.

Games CRUD: Administrators can add new games, view existing games, edit game information, and delete games.

For final testing, a new game was created through the administrator panel. The game appeared in the Game Management list, its information was successfully updated, and it was then deleted.

Running the Project Locally

GameReviewer was developed and tested using a Debian Linux environment with Apache, PHP, and MariaDB.

Clone or download the GameReviewer GitHub repository.

Place the project folder in the Apache web directory, such as /var/www/html/GameReviewer.

Start Apache and MariaDB.

Open phpMyAdmin and create the GameReviewer database.

Import database/schema.sql to create the database tables.

Import the available game seed data to populate the game catalog.

Configure the PHP database connection with the appropriate database username and password.

Ensure the application database account has the permissions required for its features.

Open the GameReviewer website through the local Apache server.

Register an account and log in to test the website.

The port may be different depending on the Apache configuration or port forwarding setup.

Administrator features require an account with the admin role.

Security and Validation

The application uses prepared SQL statements to help prevent SQL injection and password hashing to protect account passwords. Session-based authentication is used to manage logged-in users.

The website also includes input validation, CSRF protection, and role-based access restrictions. Users must own a game before submitting a review, and administrator-only features are restricted to authorized accounts.

Known Limitations

Purchases are simulated and do not involve real payment processing.

The website was tested using HTTP in a local development environment.

Some game descriptions, covers, and release dates may still need improvement.

Category Management CRUD is not fully implemented, but the project includes two complete CRUD workflows through Reviews and Games.

Final Summary

The GameReviewer project successfully implements a database-driven video game store and review website. Users can browse games, manage purchases, and submit reviews, while administrators can manage game records.

Both required CRUD workflows were completed and tested successfully. The project also demonstrates relational database design, PHP and MariaDB integration, input validation, authentication, and team collaboration using GitHub.

## Post-Capstone Update — December 10, 2026

The following improvements were completed individually by Daniel Tobar (venorant) after
the original group project for professional portfolio purposes.
These changes were originally developed in the `security-hardening` branch.

### Completed Improvements

- Redesigned the website with a consistent interface and improved navigation.
- Added game covers, descriptions, and release dates.
- Implemented public user profiles and reusable review components.
- Added game archiving and restoration without losing purchase or review records.
- Improved database constraints and initialization scripts.
- Containerized the application using Docker Compose.

### Security Improvements

- Centralized session management and security headers.
- Implemented Content Security Policy (CSP).
- Configured HttpOnly and SameSite session cookies.
- Restricted HTTP access to internal configuration files in Docker.
- Moved database credentials to environment variables.
- Isolated MariaDB within the Docker network.

### Security Testing

OWASP ZAP was used to perform passive security scans before and after
the security improvements.

| Scan | Passed | Warnings | Failed |
|---|---:|---:|---:|
| Initial | 53 | 15 | 0 |
| Intermediate | 55 | 13 | 0 |
| Final | 62 | 6 | 0 |

The number of warning rules was reduced by 60%.

Manual testing also covered unauthorized access, review ownership,
CSRF protection, and HTML output escaping.

These results are limited to passive scans and targeted manual tests.

### Docker Deployment

The application uses two containers:

- Apache with PHP 8.4
- MariaDB 11.8 with persistent storage

#### Installation

Requirements: Docker, Docker Compose, Git, and Bash.

1. Clone the repository:

```bash
git clone https://github.com/villanuevar01/GameReviewer.git
cd GameReviewer
```

2. Create the environment file:

```bash
cp .env.example .env
```

Replace the placeholder passwords in `.env` with your own secure passwords.

3. Start the containers:

```bash
docker compose up -d --build
```

4. Open the website:

http://localhost:8080/GameReviewer/

The database and game catalog are initialized automatically on the first run.

Use `docker-compose` instead of `docker compose` if required by your installation.
Linux users may need elevated permissions.

#### Administrator Access

1. Register a regular account on the website.
2. Run the following command from the project directory:

```bash
bash create-admin.sh
```

3. Enter the username of the registered account.
4. Log out and log back in with the same credentials.

The account will now have access to the Admin Panel.

#### Stop the Containers

```bash
docker compose down
```

Database records are preserved in a persistent Docker volume.

### Additional Technologies

- Docker and Docker Compose
- OWASP ZAP
- Bash
- RAWG API

### Limitations and Attribution

- Purchases are simulated.
- The application uses HTTP for local deployment.
- Game metadata and cover images obtained from RAWG and Steam
  are excluded from the public repository due to redistribution
  restrictions.
- The public version includes a sample game catalog and placeholder
  images. The enriched catalog is retained locally for demonstration
  purposes.

Sources:
- https://rawg.io/
- https://store.steampowered.com/