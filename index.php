<?php
require_once __DIR__ . '/config/database.php';

$stmt = $pdo->query(
    "SELECT GameID, Title, Description, Price FROM Games"
);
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
</nav>
</header>
    <h2>Available Games</h2>

    <div class="game-grid">
    <?php foreach ($games as $game): ?>
    <div class="game-card">
       <h3>
            <a href="game_details.php?id=<?= (int)$game['GameID'] ?>">
               <?= htmlspecialchars($game['Title']) ?>
            </a>
        </h3>
        <p><?= htmlspecialchars($game['Description'] ?? '') ?></p>
        <p class="price">Price: $<?= htmlspecialchars($game['Price']) ?></p>
        <p>
    <a href="reviews.php?game_id=<?= (int)$game['GameID'] ?>">
        Write a Review
    </a>
</p>
    </div>
    <?php endforeach; ?>
    </div>
</body>
</html>
