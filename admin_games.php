<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/game_filters.php';

requireAdmin($pdo);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Load filters with administrative access
$filters = getGameFilters($_GET, true);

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
    "SELECT g.GameID, g.Title, g.Price, g.ReleaseDate,
            g.DeletedAt, d.DeveloperName, c.CategoryName "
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
    return 'admin_games.php?' . http_build_query([
        'search' => $filters['search'],
        'game_id' => $filters['game_id'],
        'category_id' => $filters['category_id'],
        'developer' => $filters['developer'],
        'status' => $filters['status'],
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

$statusOptions = [
    'all' => 'All Games',
    'active' => 'Active Games',
    'archived' => 'Archived Games'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Game Management - GameReviewer</title>

    <link rel="stylesheet" href="css/style.css?v=136">

    <script src="js/dialogs.js" defer></script>
    <link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">
    <script src="js/lasers.js" defer></script>
<link rel="stylesheet" href="css/catalog-filters.css?v=136">
</head>
<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a>
    <h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1>

    <p class="brand-slogan">Slogan coming soon...</p>
    <nav>
    <a href="index.php">Explore</a>
    <a href="reviews.php">Reviews</a>
    <a href="my_purchases.php">My Library</a>
    <a href="profile.php?id=<?= (int)$_SESSION['user_id'] ?>">My Profile</a>
    <a href="admin_games.php" class="nav-active">Admin Panel</a>
    <span>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
    <form action="logout.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <button type="submit">Logout</button>
    </form>
</nav>
</header>

<main class="catalog-main admin-main">

    <div class="admin-toolbar"><h2>Game Management</h2><a class="admin-add-button" href="add_game.php">+ Add Game</a></div>

    <form method="GET" action="admin_games.php"
                  class="catalog-filter-panel admin-catalog-filters">

        <div class="catalog-search-row">

            <div class="filter-search">
                <label for="search">Search Game</label>

                <input type="text" name="search" id="search"
                       placeholder="Search games..."
                       value="<?= htmlspecialchars($filters['search']) ?>">

                <button type="submit" class="catalog-search-btn"
                        aria-label="Search">
                    <svg width="22" height="22" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path d="M16 16l5 5"/>
                    </svg>
                </button>
            </div>

            <details class="catalog-filter-menu">
                <summary>
                    <svg width="18" height="18" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                        <circle cx="8" cy="6" r="2" fill="#171717"/>
                        <circle cx="16" cy="12" r="2" fill="#171717"/>
                        <circle cx="10" cy="18" r="2" fill="#171717"/>
                    </svg>
                    Filters
                </summary>

                <div class="catalog-filter-popover">
<div class="filter-field"><label for="game_id">Game ID:</label>
        <input type="number" name="game_id" id="game_id"
               min="1" placeholder="Enter ID"
               value="<?= htmlspecialchars((string)$filters['game_id']) ?></div>">

        <div class="filter-field"><label for="category_id">Category:</label>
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

        </select></div>

        <div class="filter-field"><label for="developer">Developer:</label>
        <input type="text" name="developer" id="developer"
               placeholder="Developer name"
               value="<?= htmlspecialchars($filters['developer']) ?></div>">

        <div class="filter-field"><label for="status">Status:</label>
        <select name="status" id="status">

            <?php foreach ($statusOptions as $value => $label): ?>

                <option value="<?= htmlspecialchars($value) ?>"
                    <?= $filters['status'] === $value
                        ? 'selected' : '' ?>>

                    <?= htmlspecialchars($label) ?>

                </option>

            <?php endforeach; ?>

        </select></div>

        <div class="filter-field"><label for="sort">Sort by:</label>
        <select name="sort" id="sort">

            <?php foreach ($sortOptions as $value => $label): ?>

                <option value="<?= htmlspecialchars($value) ?>"
                    <?= $filters['sort'] === $value
                        ? 'selected' : '' ?>>

                    <?= htmlspecialchars($label) ?>

                </option>

            <?php endforeach; ?>

        </select></div>

        <div class="filter-field"><label for="limit">Games per page:</label>
        <select name="limit" id="limit">

            <?php foreach ([20, 40, 60, 80, 100] as $option): ?>

                <option value="<?= $option ?>"
                    <?= $limit === $option ? 'selected' : '' ?>>

                    <?= $option ?>

                </option>

            <?php endforeach; ?>

        </select></div>


                    <div class="catalog-menu-actions">
                        <a href="admin_games.php">Reset</a>
                        <button type="submit">Apply filters</button>
                    </div>
                </div>
            </details>

        </div>
    </form>

    <p>Games found: <?= $totalGames ?></p>

    <?php if (empty($games)): ?>

        <p>No games found matching your filters.</p>

    <?php endif; ?>

    <div class="admin-table-panel"><table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Developer</th>
                <th>Category</th>
                <th>Price</th>
                <th>Release Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($games as $game): ?>

                <?php $isArchived = $game['DeletedAt'] !== null; ?>

                <tr>

                    <td><?= (int)$game['GameID'] ?></td>

                    <td><?= htmlspecialchars($game['Title']) ?></td>

                    <td><?= htmlspecialchars($game['DeveloperName']) ?></td>

                    <td><?= htmlspecialchars($game['CategoryName']) ?></td>

                    <td>$<?= number_format((float)$game['Price'], 2) ?></td>

                    <td><?= htmlspecialchars($game['ReleaseDate'] ?? 'N/A') ?></td>

                    <td>

                        <span class="<?= $isArchived
                            ? 'status-archived' : 'status-active' ?>">

                            <?= $isArchived ? 'Archived' : 'Active' ?>

                        </span>

                    </td>

                    <td>

                        <a href="edit_game.php?id=<?= (int)$game['GameID'] ?>">
                            Edit
                        </a>

                        <?php if ($isArchived): ?>

                            <form action="restore_game.php" method="POST">

                                <input type="hidden" name="game_id"
                                       value="<?= (int)$game['GameID'] ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <button type="button"
                                        data-dialog-open="restoreDialog-<?= (int)$game['GameID'] ?>">

                                    Restore

                                </button>

                                <dialog id="restoreDialog-<?= (int)$game['GameID'] ?>">

                                    <h2>Restore Game</h2>

                                    <p>
                                        Restore
                                        <strong><?= htmlspecialchars($game['Title']) ?></strong>
                                        to the public catalog?
                                    </p>

                                    <p>
                                        Users will be able to purchase this game again.
                                    </p>

                                    <button type="submit">
                                        Confirm Restore
                                    </button>

                                    <button type="button"
                                            autofocus
                                            data-dialog-close>

                                        Cancel

                                    </button>

                                </dialog>

                            </form>

                        <?php else: ?>

                            <form action="delete_game.php" method="POST">

                                <input type="hidden" name="game_id"
                                       value="<?= (int)$game['GameID'] ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <button type="button"
                                        data-dialog-open="archiveDialog-<?= (int)$game['GameID'] ?>">

                                    Archive

                                </button>

                                <dialog id="archiveDialog-<?= (int)$game['GameID'] ?>">

                                    <h2>Archive Game</h2>

                                    <p>
                                        Archive
                                        <strong><?= htmlspecialchars($game['Title']) ?></strong>?
                                    </p>

                                    <p>
                                        This game will be removed from the public
                                        catalog and will no longer be available
                                        for purchase.
                                    </p>

                                    <p>
                                        Existing purchases and reviews will be preserved.
                                    </p>

                                    <button type="submit">
                                        Confirm Archive
                                    </button>

                                    <button type="button"
                                            autofocus
                                            data-dialog-close>

                                        Cancel

                                    </button>

                                </dialog>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table></div>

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

</main>

</body>
</html>