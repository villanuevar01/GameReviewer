<?php
require_once __DIR__ . '/config/session.php';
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
$publicInput = array_intersect_key($_GET, array_flip([
    'search', 'category_id', 'developer', 'sort', 'page'
]));
$allowedSorts = ['title_asc', 'title_desc', 'price_asc', 'price_desc',
    'date_asc', 'date_desc'];
if (!in_array($publicInput['sort'] ?? '', $allowedSorts, true)) {
    $publicInput['sort'] = 'title_asc';
}
$publicInput['limit'] = '20';
$filters = getGameFilters($publicInput);

$limit = 20;
$page = $filters['page'];

// Retrieve available categories
$categories = $pdo->query(
    "SELECT CategoryID, CategoryName
     FROM Categories
     ORDER BY CategoryName ASC"
)->fetchAll(PDO::FETCH_ASSOC);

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

$totalPages = max(1, (int)ceil($totalGames / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Retrieve filtered games
$stmt = $pdo->prepare(
    "SELECT g.GameID, g.Title, g.Price,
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
    <title>GameReviewer</title>
    <link rel="stylesheet" href="css/style.css?v=136">
    <link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">
    <link rel="stylesheet" href="css/catalog-filters.css?v=1">
    <script src="js/lasers.js" defer></script>
</head>
<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a>
    <h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1>

    <p class="brand-slogan">Slogan coming soon...</p>

    <nav>
        <a href="index.php" class="nav-active" aria-current="page">Explore</a>
        <a href="reviews.php">Reviews</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <a href="my_purchases.php">My Library</a>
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

<section class="catalog-filter-panel" aria-label="Catalog filters">

        <form method="GET" action="index.php" class="catalog-filter-form">

            <div class="catalog-search-row">

                <div class="filter-field filter-search">

                    <label for="search">Search Game</label>

                    <input type="text" name="search" id="search"
                           placeholder="We MIGHT have it…"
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
                            <a href="index.php">Reset</a>
                            <button type="submit">Apply filters</button>
                        </div>
                    </div>
                </details>
            </div>
        </form>

    </section>



    <?php if (empty($games)): ?>

        <section class="catalog-empty">
            <h3>No games found</h3>
            <p>Try adjusting your search or filters.</p>
            <a href="index.php" class="btn">Browse All Games</a>
        </section>

    <?php else: ?>

        <div class="game-grid catalog-grid">

            <?php foreach ($games as $game): ?>

                <?php
                $gameID = (int)$game['GameID'];
                $cover = gameCover($gameID);
                ?>

                <article class="game-card catalog-card">

                    <a href="game_details.php?id=<?= $gameID ?>"
                       class="game-cover"
                       aria-label="View <?= htmlspecialchars($game['Title']) ?>">

                        <?php if ($cover !== null): ?>

                            <img src="<?= htmlspecialchars($cover) ?>"
                                 alt="<?= htmlspecialchars($game['Title']) ?>"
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

                        <span class="game-category">
                            <?= htmlspecialchars($game['CategoryName']) ?>
                        </span>

                        <h3>
                            <a href="game_details.php?id=<?= $gameID ?>">
                                <?= htmlspecialchars($game['Title']) ?>
                            </a>
                        </h3>

                        <p class="game-developer">
                            <?= htmlspecialchars($game['DeveloperName']) ?>
                        </p>

                        <div class="catalog-card-footer">

                            <span class="catalog-price">

                                <?php if ((float)$game['Price'] === 0.0): ?>

                                    Free

                                <?php else: ?>

                                    $<?= number_format((float)$game['Price'], 2) ?>

                                <?php endif; ?>

                            </span>

                            <a class="btn catalog-details-btn"
                               href="game_details.php?id=<?= $gameID ?>">
                                Buy
                            </a>

                        </div>

                        <a class="catalog-review-link"
                           href="reviews.php?game_id=<?= $gameID ?>">
                            Already played it?
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <nav class="pagination catalog-pagination" aria-label="Catalog pagination">

            <?php if ($page > 1): ?>

                <a href="<?= htmlspecialchars(pageUrl($page - 1, $filters)) ?>">
                    Previous
                </a>

            <?php endif; ?>

            <span>Page <?= $page ?> of <?= $totalPages ?></span>

            <?php if ($page < $totalPages): ?>

                <a href="<?= htmlspecialchars(pageUrl($page + 1, $filters)) ?>">
                    Next
                </a>

            <?php endif; ?>

        </nav>

    <?php endif; ?>

</main>

</body>
</html>