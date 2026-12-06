<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/components/star_rating.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get authenticated user
$userID = isset($_SESSION['user_id'])
    ? (int)$_SESSION['user_id']
    : null;

// Get the GameID from the website URL
$gameID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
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

if (!$game) {
    http_response_code(404);
    exit('Game not found.');
}

// Check whether the user owns the game
$ownsGame = false;

if ($userID !== null) {

    $stmt = $pdo->prepare(
        "SELECT PurchaseID
         FROM Purchases
         WHERE UserID = ? AND GameID = ?"
    );

    $stmt->execute([$userID, $gameID]);

    $ownsGame = (bool)$stmt->fetch();
}

// Get reviews for this game
$sql = "SELECT Reviews.*, Users.Username
        FROM Reviews
        JOIN Users ON Reviews.UserID = Users.UserID
        WHERE Reviews.GameID = ?
        ORDER BY Reviews.ReviewDate DESC";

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
    <link rel="stylesheet" href="css/star_rating.css">
</head>

<body>

<header>
    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></h1>
    <p>Learn more about your favorite games!</p>

    <nav>
        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>

        <?php if ($userID !== null): ?>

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

        <?php else: ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php endif; ?>

    </nav>
</header>

<main>

    <h2><?= htmlspecialchars($game['Title']) ?></h2>

    <p><?= htmlspecialchars($game['Description'] ?? '') ?></p>

    <p>$<?= htmlspecialchars($game['Price']) ?></p>

    <p>Developer: <?= htmlspecialchars($game['DeveloperName']) ?></p>

    <p>Category: <?= htmlspecialchars($game['CategoryName']) ?></p>

    <p>Release Date:
        <?= htmlspecialchars($game['ReleaseDate'] ?? 'Not available') ?>
    </p>

    <!-- Purchase section -->

    <?php if ($ownsGame && isset($_GET['purchased'])): ?>

        <p>Game purchased successfully!</p>

    <?php endif; ?>

    <?php if ($userID === null): ?>

        <a href="login.php">Login to Purchase</a>

    <?php elseif ($ownsGame): ?>

        <p><strong>Already Owned</strong></p>

    <?php else: ?>

        <form method="POST"
              action="purchase.php"
              id="purchaseForm">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden"
                   name="game_id"
                   value="<?= (int)$gameID ?>">

            <button type="button"
                    onclick="document.getElementById('purchaseDialog').showModal()">

                Buy Game - $<?= htmlspecialchars($game['Price']) ?>

            </button>

            <!-- Custom purchase confirmation -->

            <dialog id="purchaseDialog"
                    aria-labelledby="purchaseDialogTitle">

                <h2 id="purchaseDialogTitle">Confirm Purchase</h2>

                <p>
                    Do you want to purchase
                    <strong><?= htmlspecialchars($game['Title']) ?></strong>?
                </p>

                <p>
                    Total: $<?= htmlspecialchars($game['Price']) ?>
                </p>

                <p>
                    This is a simulated purchase.
                    No real payment is required.
                </p>

                <button type="submit">
                    Confirm Purchase
                </button>

                <button type="button"
                        autofocus
                        onclick="document.getElementById('purchaseDialog').close()">

                    Cancel

                </button>

            </dialog>

        </form>

        <p>This is a simulated purchase. No real payment is required.</p>

    <?php endif; ?>

    <hr>

    <h2>Game Reviews</h2>

    <!-- Review permissions -->

    <?php if ($ownsGame): ?>

        <a href="reviews.php?game_id=<?= (int)$gameID ?>">
            Already played it?
        </a>

    <?php elseif ($userID === null): ?>

        <p>Log in and purchase this game to write a review.</p>

    <?php else: ?>

        <p>You must purchase this game before writing a review.</p>

    <?php endif; ?>

    <hr>

    <!-- Public reviews -->

    <?php if (empty($reviews)): ?>

        <p>No reviews for this game yet.</p>

    <?php else: ?>

        <?php foreach ($reviews as $review): ?>

            <h3><?= htmlspecialchars($review['Username']) ?></h3>

            <?php renderStarRating((float)$review['Rating']); ?>

            <p>
                <?= nl2br(htmlspecialchars($review['ReviewText'] ?? '')) ?>
            </p>

            <p>Date: <?= htmlspecialchars($review['ReviewDate']) ?></p>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>