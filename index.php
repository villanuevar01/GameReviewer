<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/game_filters.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Verify administrator privileges
$isAdmin = false;

if (isset($_SESSION['user_id'])) {
    $roleStmt = $pdo->prepare(
        "SELECT Role FROM Users WHERE UserID = ?"
    );

    $roleStmt->execute([$_SESSION['user_id']]);
    $isAdmin = $roleStmt->fetchColumn() === 'admin';
}

// Load filters
$filters = getGameFilters($_GET);

$limit = $filters['limit'];
$page = $filters['page'];

// Retrieve available categories
$categories = $pdo->query(
    "SELECT CategoryID, CategoryName
     FROM Categories
     ORDER BY CategoryName ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Shared SQL structure
$from = "
    FROM Games g
    JOIN Developers d ON g.DeveloperID = d.DeveloperID
    JOIN Categories c ON g.CategoryID = c.CategoryID
";

// Count matching games
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) " . $from . $filters['where']
);

$countStmt->execute($filters['params']);

$totalGames = (int)$countStmt->fetchColumn();

// Calculate pagination
$totalPages = max(1, (int)ceil($totalGames / $limit));

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

// Retrieve filtered games
$stmt = $pdo->prepare(
    "SELECT g.GameID, g.Title, g.Description,
            g.Price, g.ReleaseDate,
            d.DeveloperName, c.CategoryName "
    . $from
    . $filters['where']
    . " ORDER BY " . $filters['order']
    . " LIMIT ? OFFSET ?"
);

$position = 1;

foreach ($filters['params'] as $param) {
    $stmt->bindValue(
        $position++,
        $param,
        is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$stmt->bindValue($position++, $limit, PDO::PARAM_INT);
$stmt->bindValue($position, $offset, PDO::PARAM_INT);

$stmt->execute();

$games = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Preserve filters during pagination
function pageUrl(int $page, array $filters): string
{
    return 'index.php?' . http_build_query([
        'search' => $filters['search'],
        'game_id' => $filters['game_id'],
        'category_id' => $filters['category_id'],
        'developer' => $filters['developer'],
        'sort' => $filters['sort'],
        'limit' => $filters['limit'],
        'page' => $page
    ]);
}

$sortOptions = [
    'title_asc' => 'Title: A-Z',
    'title_desc' => 'Title: Z-A',
    'price_asc' => 'Price: Low to High',
    'price_desc' => 'Price: High to Low',
    'id_asc' => 'ID: Ascending',
    'id_desc' => 'ID: Descending',
    'date_asc' => 'Release Date: Oldest First',
    'date_desc' => 'Release Date: Newest First',
    'category_asc' => 'Category: A-Z'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></h1>
    <p>Discover, explore, and review your favorite video games.</p>

    <nav>
        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <a href="my_purchases.php">My Library</a>

            <?php if ($isAdmin): ?>
                <a href="admin_games.php">Admin Panel</a>
            <?php endif; ?>

            <span>
                Welcome, <?= htmlspecialchars($_SESSION['username']) ?>
            </span>

            <form action="logout.php" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <button type="submit">Logout</button>
            </form>

        <?php else: ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php endif; ?>
    </nav>
</header>

<h2>Available Games</h2>

<form method="GET" action="index.php">

    <label for="search">Search Game:</label>
    <input type="text" name="search" id="search"
           placeholder="Game title"
           value="<?= htmlspecialchars($filters['search']) ?>">

    <label for="game_id">Game ID:</label>
    <input type="number" name="game_id" id="game_id"
           min="1" placeholder="Enter ID"
           value="<?= htmlspecialchars((string)$filters['game_id']) ?>">

    <label for="category_id">Category:</label>
    <select name="category_id" id="category_id">

        <option value="">All Categories</option>

        <?php foreach ($categories as $category): ?>

            <option value="<?= (int)$category['CategoryID'] ?>"
                <?= (string)$filters['category_id'] ===
                    (string)$category['CategoryID']
                    ? 'selected' : '' ?>>

                <?= htmlspecialchars($category['CategoryName']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <label for="developer">Developer:</label>
    <input type="text" name="developer" id="developer"
           placeholder="Developer name"
           value="<?= htmlspecialchars($filters['developer']) ?>">

    <label for="sort">Sort by:</label>
    <select name="sort" id="sort">

        <?php foreach ($sortOptions as $value => $label): ?>

            <option value="<?= htmlspecialchars($value) ?>"
                <?= $filters['sort'] === $value
                    ? 'selected' : '' ?>>

                <?= htmlspecialchars($label) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <label for="limit">Games per page:</label>
    <select name="limit" id="limit">

        <?php foreach ([20, 40, 60, 80, 100] as $option): ?>

            <option value="<?= $option ?>"
                <?= $limit === $option ? 'selected' : '' ?>>

                <?= $option ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">Apply Filters</button>

    <a href="index.php">Reset Filters</a>

</form>

<p>Games found: <?= $totalGames ?></p>

<?php if (empty($games)): ?>

    <p>No games found matching your filters.</p>

<?php endif; ?>

<div class="game-grid">

    <?php foreach ($games as $game): ?>

        <div class="game-card">

            <h3>
                <a href="game_details.php?id=<?= (int)$game['GameID'] ?>">
                    <?= htmlspecialchars($game['Title']) ?>
                </a>
            </h3>

            <p>Game ID: <?= (int)$game['GameID'] ?></p>

            <p>
                <?= htmlspecialchars($game['Description'] ?? '') ?>
            </p>

            <p>
                Developer:
                <?= htmlspecialchars($game['DeveloperName']) ?>
            </p>

            <p>
                Category:
                <?= htmlspecialchars($game['CategoryName']) ?>
            </p>

            <p class="price">
                $<?= htmlspecialchars($game['Price']) ?>
            </p>

            <p>
                <a href="reviews.php?game_id=<?= (int)$game['GameID'] ?>">
                    Already played it?
                </a>
            </p>

        </div>

    <?php endforeach; ?>

    <div class="pagination">

        <?php if ($page > 1): ?>

            <a href="<?= htmlspecialchars(pageUrl($page - 1, $filters)) ?>">
                Previous
            </a>

        <?php endif; ?>

        <span>
            Page <?= $page ?> of <?= $totalPages ?>
        </span>

        <?php if ($page < $totalPages): ?>

            <a href="<?= htmlspecialchars(pageUrl($page + 1, $filters)) ?>">
                Next
            </a>

        <?php endif; ?>

    </div>

</div>

</body>
</html>