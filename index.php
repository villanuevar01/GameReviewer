<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Display 20 games by default
$limit = (int)($_GET['limit'] ?? 20);

// Allow 20, 40, 60, 80, or 100 games per page
if (!in_array($limit, [20, 40, 60, 80, 100])) {
    $limit = 20;
}

// Get the current page number
$page = (int)($_GET['page'] ?? 1);

if ($page < 1) {
    $page = 1;
}

// Count the total number of games
$totalGames = $pdo->query(
    "SELECT COUNT(*) FROM Games"
)->fetchColumn();

// Calculate the number of pages
$totalPages = max(1, (int)ceil($totalGames / $limit));

// Make sure the page number is valid
if ($page > $totalPages) {
    $page = $totalPages;
}

// Calculate where the page starts
$offset = ($page - 1) * $limit;

// Retrieve only the games for this page
$stmt = $pdo->prepare(
    "SELECT GameID, Title, Description, Price
     FROM Games
     ORDER BY GameID
     LIMIT ? OFFSET ?"
);

$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();

$games = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <h1>GameReviewer</h1>
    <p>Discover, explore, and review your favorite video games.</p>

    <nav>
        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <a href="my_purchases.php">My Library</a>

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
    <label for="limit">Games per page:</label>

    <select name="limit" id="limit">
        <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>
            20
        </option>

        <option value="40" <?= $limit == 40 ? 'selected' : '' ?>>
            40
        </option>

        <option value="60" <?= $limit == 60 ? 'selected' : '' ?>>
            60
        </option>

        <option value="80" <?= $limit == 80 ? 'selected' : '' ?>>
            80
        </option>

        <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>
            100
        </option>
    </select>

    <button type="submit">Apply</button>
</form>

<div class="game-grid">

    <?php foreach ($games as $game): ?>

        <div class="game-card">
            <h3>
                <a href="game_details.php?id=<?= (int)$game['GameID'] ?>">
                    <?= htmlspecialchars($game['Title']) ?>
                </a>
            </h3>

            <p><?= htmlspecialchars($game['Description'] ?? '') ?></p>

            <p class="price">
                Price: $<?= htmlspecialchars($game['Price']) ?>
            </p>

            <p>
                <a href="reviews.php?game_id=<?= (int)$game['GameID'] ?>">
                    Write a Review
                </a>
            </p>
        </div>

    <?php endforeach; ?>

    <!-- Page navigation -->
    <div class="pagination">

        <?php if ($page > 1): ?>
            <a href="index.php?page=<?= $page - 1 ?>&amp;limit=<?= $limit ?>">
                Previous
            </a>
        <?php endif; ?>

        <span>
            Page <?= $page ?> of <?= $totalPages ?>
        </span>

        <?php if ($page < $totalPages): ?>
            <a href="index.php?page=<?= $page + 1 ?>&amp;limit=<?= $limit ?>">
                Next
            </a>
        <?php endif; ?>

    </div>

</div>

</body>
</html>