<?php
require_once __DIR__ . '/config/session.php';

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
$input = array_intersect_key($_GET, array_flip(['search','category_id','developer','sort','page']));
$input['limit'] = '20';
$filters = getGameFilters($input);

// Include archived games in the owner's library
$filters['conditions'] = array_values(array_filter(
    $filters['conditions'],
    static fn($condition) => $condition !== 'g.DeletedAt IS NULL'
));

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
            g.GameID, g.Title, g.Description, g.ReleaseDate, g.DeletedAt,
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
        'category_id' => $filters['category_id'],
        'developer' => $filters['developer'],
        'sort' => $filters['sort'],
        'page' => $page
    ]);
}

// Locate locally stored game covers
function gameCover(int $gameID): ?string
{
    foreach (['webp', 'jpg', 'png'] as $extension) {
        $path = "images/covers/{$gameID}.{$extension}";

        if (is_file(__DIR__ . '/' . $path)) {
            return $path;
        }
    }

    return null;
}

$sortOptions = [
    'title_asc' => 'Title: A-Z',
    'title_desc' => 'Title: Z-A',
    'price_asc' => 'Price: Low to High',
    'price_desc' => 'Price: High to Low',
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
    <link rel="stylesheet" href="css/style.css?v=136">
    <script src="js/dialogs.js" defer></script>
    <link rel="stylesheet" href="css/catalog-filters.css?v=2">
    <link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">
    <script src="js/lasers.js" defer></script>
</head>

<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a>
    <h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1>

    <p class="brand-slogan">Slogan coming soon...</p>

    <nav>
        <a href="index.php">Explore</a>
        <a href="reviews.php">Reviews</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <a href="my_purchases.php" class="nav-active" aria-current="page">My Library</a>
            <a href="profile.php?id=<?= (int)$_SESSION['user_id'] ?>">My Profile</a>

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

            <a href="login.php">Log in</a>


        <?php endif; ?>
    </nav>
</header>

<main class="catalog-main">

    <h2>My Library</h2>

    <?php if (($_GET['deleted'] ?? '') === '1'): ?>

        <div class="library-success" role="status">
            Game successfully removed from your library.
        </div>

    <?php endif; ?>

    <p>Total games owned: <?= $totalOwned ?></p>

<section class="catalog-filter-panel" aria-label="Catalog filters">

        <form method="GET" action="my_purchases.php" class="catalog-filter-form">

            <div class="catalog-search-row">

                <div class="filter-field filter-search">

                    <label for="search">Search Game</label>

                    <input type="text" name="search" id="search"
                           placeholder="Search your library…"
                           value="<?= htmlspecialchars($filters['search']) ?>">

                    <button type="submit"
                            class="catalog-search-btn"
                            aria-label="Search and apply filters">

                        <svg viewBox="0 0 24 24"
                             width="22" height="22"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path d="m16 16 5 5"/>
                        </svg>

                    </button>

                </div>

                <details class="catalog-filter-menu" <?= (!empty($filters['category_id']) || !empty($filters['developer']) || $filters['sort'] !== 'title_asc') ? 'open' : '' ?>>
                    <summary> <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2" fill="#171717"/><circle cx="15" cy="12" r="2" fill="#171717"/><circle cx="10" cy="17" r="2" fill="#171717"/></svg> Filters</summary>
                    <div class="catalog-filter-popover">
                <div class="filter-field">

                    <label for="category_id">Category</label>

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

                </div>

                <div class="filter-field">

                    <label for="developer">Developer</label>

                    <input type="text" name="developer" id="developer"
                           placeholder="Developer name"
                           value="<?= htmlspecialchars($filters['developer']) ?>">

                </div>

                <div class="filter-field">

                    <label for="sort">Sort by</label>

                    <select name="sort" id="sort">

                        <?php foreach ($sortOptions as $value => $label): ?>

                            <option value="<?= htmlspecialchars($value) ?>"
                                <?= $filters['sort'] === $value
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($label) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                        <div class="catalog-menu-actions">
                            <a href="my_purchases.php">Reset</a>
                            <button type="submit">Apply filters</button>
                        </div>
                    </div>
                </details>
            </div>
        </form>

    </section>



    <?php if ($totalOwned === 0): ?>

        <p>You have not purchased any games yet.</p>

        <a class="btn" href="index.php">Browse Games</a>

    <?php elseif (empty($purchases)): ?>

        <p>No games found matching your filters.</p>

    <?php else: ?>

        <div class="game-grid catalog-grid">

            <?php foreach ($purchases as $purchase): ?>

                <?php $gameID = (int)$purchase['GameID']; $cover = gameCover($gameID); ?>
                <article class="game-card catalog-card">

                    <a href="game_details.php?id=<?= $gameID ?>"
                       class="game-cover"
                       aria-label="View <?= htmlspecialchars($purchase['Title']) ?>">

                        <?php if ($cover !== null): ?>

                            <img src="<?= htmlspecialchars($cover) ?>"
                                 alt="<?= htmlspecialchars($purchase['Title']) ?>"
                                 loading="lazy"
                                 width="640"
                                 height="360">

                        <?php else: ?>

                            <div class="cover-placeholder">

                                <svg viewBox="0 0 24 24"
                                     width="48"
                                     height="48"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     aria-hidden="true">

                                    <path d="M6 6h12c2 0 3 2 4 6l.5 3c.5 3-2 4-4 2l-3-3h-7l-3 3c-2 2-4.5 1-4-2L2 12c1-4 2-6 4-6Z"/>
                                    <path d="M7 8v6M4 11h6"/>
                                    <circle cx="16" cy="10" r="1"/>
                                    <circle cx="19" cy="12" r="1"/>

                                </svg>

                                <span>GAMEREVIEWER</span>

                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="catalog-card-content">
                        <span class="game-category"><?= htmlspecialchars($purchase['CategoryName']) ?></span>
                        <h3><a href="game_details.php?id=<?= $gameID ?>"><?= htmlspecialchars($purchase['Title']) ?></a></h3>
                        <p class="game-developer"><?= htmlspecialchars($purchase['DeveloperName']) ?></p>
                        <span class="owned-badge">Owned</span>
                        <?php if ($purchase['DeletedAt'] !== null): ?><p>Archived</p><?php endif; ?>
                        <div class="catalog-card-footer">
                            <a class="btn catalog-details-btn" href="game_details.php?id=<?= $gameID ?>">View Game</a>
                            <button type="button" class="delete-btn" data-dialog-open="deleteDialog-<?= (int)$purchase['PurchaseID'] ?>">Remove</button>
                        </div>
                        <a class="catalog-review-link" href="reviews.php?game_id=<?= $gameID ?>">Already played it?</a>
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
                            <?php if ($purchase['DeletedAt'] !== null): ?>
                                You cannot purchase this game again unless it is restored to the catalog.
                            <?php else: ?>
                                You can purchase this game again while it remains available.
                            <?php endif; ?>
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
                                        data-dialog-close>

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