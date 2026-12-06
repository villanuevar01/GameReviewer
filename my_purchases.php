<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/game_filters.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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

// Count all games owned by the user
$ownedStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM Purchases WHERE UserID = ?"
);

$ownedStmt->execute([$userID]);

$totalOwned = (int)$ownedStmt->fetchColumn();

// Shared SQL structure
$from = "
    FROM Purchases p
    JOIN Games g ON p.GameID = g.GameID
    JOIN Developers d ON g.DeveloperID = d.DeveloperID
    JOIN Categories c ON g.CategoryID = c.CategoryID
";

// Restrict results to the authenticated user
$conditions = array_merge(
    ['p.UserID = ?'],
    $filters['conditions']
);

$params = array_merge(
    [$userID],
    $filters['params']
);

$where = ' WHERE ' . implode(' AND ', $conditions);

// Count matching purchased games
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) " . $from . $where
);

$countStmt->execute($params);

$totalGames = (int)$countStmt->fetchColumn();

// Calculate pagination
$totalPages = max(1, (int)ceil($totalGames / $limit));

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

// Sort by purchase price
$order = $filters['order'];

if ($filters['sort'] === 'price_asc') {
    $order = 'p.TotalPrice ASC, g.GameID ASC';

} elseif ($filters['sort'] === 'price_desc') {
    $order = 'p.TotalPrice DESC, g.GameID ASC';
}

// Retrieve filtered purchased games
$stmt = $pdo->prepare(
    "SELECT p.PurchaseID, p.PurchaseDate, p.TotalPrice,
            g.GameID, g.Title, g.Description, g.ReleaseDate,
            d.DeveloperName, c.CategoryName "
    . $from
    . $where
    . " ORDER BY " . $order
    . " LIMIT ? OFFSET ?"
);

$position = 1;

foreach ($params as $param) {
    $stmt->bindValue(
        $position++,
        $param,
        is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$stmt->bindValue($position++, $limit, PDO::PARAM_INT);
$stmt->bindValue($position, $offset, PDO::PARAM_INT);

$stmt->execute();

$purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Preserve filters during pagination
function pageUrl(int $page, array $filters): string
{
    return 'my_purchases.php?' . http_build_query([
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
    'price_asc' => 'Purchase Price: Low to High',
    'price_desc' => 'Purchase Price: High to Low',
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Library - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>

    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></h1>

    <p>Your personal game library.</p>

    <nav>

        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>
        <a href="my_purchases.php">My Library</a>

        <span>
            Welcome, <?= htmlspecialchars($_SESSION['username']) ?>
        </span>

        <form action="logout.php" method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <button type="submit">Logout</button>

        </form>

    </nav>

</header>

<main>

    <h2>My Library</h2>

    <?php if (($_GET['deleted'] ?? '') === '1'): ?>

        <div class="library-success" role="status">
            Game successfully removed from your library.
        </div>

    <?php endif; ?>

    <p>Total games owned: <?= $totalOwned ?></p>

    <form method="GET" action="my_purchases.php">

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

        <a href="my_purchases.php">Reset Filters</a>

    </form>

    <p>Games found: <?= $totalGames ?></p>

    <?php if ($totalOwned === 0): ?>

        <p>You have not purchased any games yet.</p>

        <a class="btn" href="index.php">Browse Games</a>

    <?php elseif (empty($purchases)): ?>

        <p>No games found matching your filters.</p>

    <?php else: ?>

        <div class="game-grid">

            <?php foreach ($purchases as $purchase): ?>

                <article class="game-card">

                    <h3>
                        <a href="game_details.php?id=<?= (int)$purchase['GameID'] ?>">
                            <?= htmlspecialchars($purchase['Title']) ?>
                        </a>
                    </h3>

                    <p>Game ID: <?= (int)$purchase['GameID'] ?></p>

                    <p>
                        <?= htmlspecialchars($purchase['Description'] ?? '') ?>
                    </p>

                    <p>
                        Developer:
                        <?= htmlspecialchars($purchase['DeveloperName']) ?>
                    </p>

                    <p>
                        Category:
                        <?= htmlspecialchars($purchase['CategoryName']) ?>
                    </p>

                    <p>
                        Purchase Date:
                        <?= htmlspecialchars($purchase['PurchaseDate']) ?>
                    </p>

                    <span class="owned-badge">Owned</span>

                    <p class="price" title="Purchase price">
                        $<?= htmlspecialchars($purchase['TotalPrice']) ?>
                    </p>

                    <div class="library-actions"
                         style="margin-top: 0;">

                        <a class="btn"
                           href="reviews.php?game_id=<?= (int)$purchase['GameID'] ?>">
                            Already played it?
                        </a>

                        <button type="button"
                                class="delete-btn"
                                onclick="document.getElementById('deleteDialog-<?= (int)$purchase['PurchaseID'] ?>').showModal()">

                            Delete from Library

                        </button>

                    </div>

                    <dialog
                        id="deleteDialog-<?= (int)$purchase['PurchaseID'] ?>"
                        aria-labelledby="deleteTitle-<?= (int)$purchase['PurchaseID'] ?>">

                        <h3 id="deleteTitle-<?= (int)$purchase['PurchaseID'] ?>">
                            Remove Game?
                        </h3>

                        <p>
                            Are you sure you want to remove
                            <strong>
                                <?= htmlspecialchars($purchase['Title']) ?>
                            </strong>
                            from your library?
                        </p>

                        <p>
                            You can purchase this game again at any time.
                        </p>

                        <form action="delete_purchase.php" method="POST">

                            <input type="hidden"
                                   name="purchase_id"
                                   value="<?= (int)$purchase['PurchaseID'] ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <div class="dialog-actions">

                                <button type="button"
                                        class="cancel-btn"
                                        autofocus
                                        onclick="this.closest('dialog').close()">

                                    Cancel

                                </button>

                                <button type="submit"
                                        class="delete-btn">

                                    Remove Game

                                </button>

                            </div>

                        </form>

                    </dialog>

                </article>

            <?php endforeach; ?>

        </div>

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

    <?php endif; ?>

</main>

</body>
</html>