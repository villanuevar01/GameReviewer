<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve the user's purchased games
$stmt = $pdo->prepare(
    "SELECT
        Purchases.PurchaseID,
        Purchases.PurchaseDate,
        Purchases.TotalPrice,
        Games.GameID,
        Games.Title,
        Games.Description,
        Developers.DeveloperName,
        Categories.CategoryName
     FROM Purchases
     JOIN Games ON Purchases.GameID = Games.GameID
     JOIN Developers ON Games.DeveloperID = Developers.DeveloperID
     JOIN Categories ON Games.CategoryID = Categories.CategoryID
     WHERE Purchases.UserID = ?
     ORDER BY Purchases.PurchaseDate DESC"
);

$stmt->execute([$userID]);

$purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    <h1>GameReviewer</h1>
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

    <p>Total games owned: <?= count($purchases) ?></p>

    <?php if (empty($purchases)): ?>

        <p>You have not purchased any games yet.</p>

        <a href="index.php">Browse Games</a>

    <?php else: ?>

        <div class="game-grid">

            <?php foreach ($purchases as $purchase): ?>

                <article class="game-card">

                    <h3>
                        <a href="game_details.php?id=<?= (int)$purchase['GameID'] ?>">
                            <?= htmlspecialchars($purchase['Title']) ?>
                        </a>
                    </h3>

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
                        Purchase Price:
                        $<?= htmlspecialchars($purchase['TotalPrice']) ?>
                    </p>

                    <p>
                        Purchase Date:
                        <?= htmlspecialchars($purchase['PurchaseDate']) ?>
                    </p>

                    <p><strong>Owned</strong></p>

                    <a href="reviews.php?game_id=<?= (int)$purchase['GameID'] ?>">
                        Write a Review
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>