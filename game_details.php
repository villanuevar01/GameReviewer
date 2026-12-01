
<?php
// Connect to our database
require_once 'config/database.php';

// Get the GameID from the website URL
$gameID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Check if the GameID is valid
if (!$gameID || $gameID < 1) {
    exit("Invalid game ID.");
}

// Find the selected game
$sql = "SELECT Games.*, Developers.DeveloperName,
        Categories.CategoryName
        FROM Games
        JOIN Developers ON Games.DeveloperID = Developers.DeveloperID
        JOIN Categories ON Games.CategoryID = Categories.CategoryID
        WHERE Games.GameID = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$gameID]);

$game = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if the game exists
if (!$game) {
    exit("Game not found.");
}

// Get reviews for this game
$sql = "SELECT Reviews.*, Users.Username
        FROM Reviews
        JOIN Users ON Reviews.UserID = Users.UserID
        WHERE Reviews.GameID = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$gameID]);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Details - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>GameReviewer</h1>
    <p>Learn more about your favorite games!</p>

    <nav>
        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>
    </nav>
</header>

<main>

    <h2><?= htmlspecialchars($game['Title']) ?></h2>

    <p><?= htmlspecialchars($game['Description'] ?? '') ?></p>

    <p>Price: $<?= htmlspecialchars($game['Price']) ?></p>

    <p>Developer: <?= htmlspecialchars($game['DeveloperName']) ?></p>

    <p>Category: <?= htmlspecialchars($game['CategoryName']) ?></p>

    <p>Release Date:
        <?= htmlspecialchars($game['ReleaseDate'] ?? 'Not available') ?>
    </p>

    <hr>

    <h2>Game Reviews</h2>

    <?php if (count($reviews) == 0): ?>

        <p>No reviews for this game yet.</p>

    <?php else: ?>

        <?php foreach ($reviews as $review): ?>

            <h3><?= htmlspecialchars($review['Username']) ?></h3>

            <p>Rating: <?= (int)$review['Rating'] ?>/5</p>

            <p><?= nl2br(htmlspecialchars($review['ReviewText'] ?? '')) ?></p>

            <p>Date: <?= htmlspecialchars($review['ReviewDate']) ?></p>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

    <a href="reviews.php">Write a Review</a>

</main>

</body>
</html>
