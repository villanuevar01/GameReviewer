<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/game_filters.php';

requireAdmin($pdo);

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
    return 'admin_games.php?' . http_build_query([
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
    <title>Game Management - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span> - Administration</h1>

    <nav>
        <a href="index.php">Home</a>
        <a href="add_game.php">Add Game</a>
    </nav>
</header>

<main>

    <h2>Game Management</h2>

    <form method="GET" action="admin_games.php">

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

        <a href="admin_games.php">Reset Filters</a>

    </form>

    <p>Games found: <?= $totalGames ?></p>

    <?php if (empty($games)): ?>

        <p>No games found matching your filters.</p>

    <?php endif; ?>

    <table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Developer</th>
                <th>Category</th>
                <th>Price</th>
                <th>Release Date</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($games as $game): ?>

                <tr>

                    <td><?= (int)$game['GameID'] ?></td>

                    <td><?= htmlspecialchars($game['Title']) ?></td>

                    <td><?= htmlspecialchars($game['DeveloperName']) ?></td>

                    <td><?= htmlspecialchars($game['CategoryName']) ?></td>

                    <td>$<?= number_format((float)$game['Price'], 2) ?></td>

                    <td><?= htmlspecialchars($game['ReleaseDate'] ?? 'N/A') ?></td>

                    <td>

                        <a href="edit_game.php?id=<?= (int)$game['GameID'] ?>">
                            Edit
                        </a>

                        <form action="delete_game.php" method="POST">

                            <input type="hidden" name="game_id"
                                   value="<?= (int)$game['GameID'] ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <button type="submit">Delete</button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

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