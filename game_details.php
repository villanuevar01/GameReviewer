<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/components/review_card.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userID = isset($_SESSION['user_id'])
    ? (int)$_SESSION['user_id']
    : null;

$gameID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
}

$stmt = $pdo->prepare(
    "SELECT Games.*, Developers.DeveloperName,
            Categories.CategoryName
     FROM Games
     JOIN Developers ON Games.DeveloperID = Developers.DeveloperID
     JOIN Categories ON Games.CategoryID = Categories.CategoryID
     WHERE Games.GameID = ?"
);

$stmt->execute([$gameID]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game) {
    http_response_code(404);
    exit('Game not found.');
}

$isArchived = $game['DeletedAt'] !== null;
$ownsGame = false;
$isAdmin = false;

if ($userID !== null) {
    $stmt = $pdo->prepare(
        "SELECT PurchaseID FROM Purchases
         WHERE UserID = ? AND GameID = ?"
    );

    $stmt->execute([$userID, $gameID]);
    $ownsGame = (bool)$stmt->fetch();

    $stmt = $pdo->prepare(
        "SELECT Role FROM Users WHERE UserID = ?"
    );

    $stmt->execute([$userID]);
    $isAdmin = strtolower((string)$stmt->fetchColumn()) === 'admin';
}

$stmt = $pdo->prepare(
    "SELECT Reviews.*, Users.Username
     FROM Reviews
     JOIN Users ON Reviews.UserID = Users.UserID
     WHERE Reviews.GameID = ?
     ORDER BY Reviews.ReviewDate DESC"
);

$stmt->execute([$gameID]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cover = null;

foreach (['webp', 'jpg', 'png'] as $extension) {
    $path = "images/covers/{$gameID}.{$extension}";

    if (is_file(__DIR__ . '/' . $path)) {
        $cover = $path;
        break;
    }
}

$price = (float)$game['Price'] === 0.0
    ? 'Free'
    : '$' . number_format((float)$game['Price'], 2);

$releaseDate = !empty($game['ReleaseDate'])
    ? date('F j, Y', strtotime($game['ReleaseDate']))
    : null;

$description = trim($game['Description'] ?? '');
$description = preg_replace('/\s+/u', ' ', $description) ?? $description;

$words = preg_split('/\s+/u', $description, -1, PREG_SPLIT_NO_EMPTY);
$hasLongDescription = count($words) > 65;

$shortDescription = $hasLongDescription
    ? implode(' ', array_slice($words, 0, 65)) . '…'
    : $description;

$remainingDescription = $hasLongDescription
    ? implode(' ', array_slice($words, 65))
    : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($game['Title']) ?> - GameReviewer</title>

    <link rel="stylesheet" href="css/style.css?v=136">
    <link rel="stylesheet" href="css/star_rating.css?v=3">
    <link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">

    <script src="js/dialogs.js" defer></script>
    <script src="js/lasers.js" defer></script>
</head>

<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home">
        <img src="images/dinosaur.svg" class="brand-dinosaur" alt="">
    </a>

    <h1>
        <a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a>
    </h1>

    <p class="brand-slogan">Slogan coming soon...</p>

    <nav>
        <a href="index.php" class="nav-active">Explore</a>
        <a href="reviews.php">Reviews</a>

        <?php if ($userID !== null): ?>

            <a href="my_purchases.php">My Library</a>
            <a href="profile.php?id=<?= $userID ?>">My Profile</a>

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

<main class="game-details-main">


    <?php if ($ownsGame && isset($_GET['purchased'])): ?>
        <p class="success-message">Game purchased successfully!</p>
    <?php endif; ?>

    <article class="game-details-panel">

        <div class="game-details-layout">

            <div class="game-details-cover">

                <?php if ($cover !== null): ?>

                    <img src="<?= htmlspecialchars($cover) ?>"
                         alt="<?= htmlspecialchars($game['Title']) ?>">

                <?php else: ?>

                    <div class="cover-placeholder">
                        <span>GAMEREVIEWER</span>
                    </div>

                <?php endif; ?>

            </div>

            <div class="game-details-info">

                <span class="game-category">
                    <?= htmlspecialchars($game['CategoryName']) ?>
                </span>

                <h2><?= htmlspecialchars($game['Title']) ?></h2>

                <div class="game-details-meta">

                    <p><?= htmlspecialchars($game['DeveloperName']) ?></p>

                    <?php if ($releaseDate !== null): ?>
                        <p>Released <?= htmlspecialchars($releaseDate) ?></p>
                    <?php endif; ?>

                </div>

                <?php if ($ownsGame): ?>

                    <span class="owned-badge">Already Owned</span>

                    <?php if ($isArchived): ?>
                        <p class="game-details-note">
                            No longer available for purchase.
                        </p>
                    <?php endif; ?>

                    <p>
                        <a href="my_purchases.php">Go to my library</a>
                    </p>

                <?php elseif ($isArchived): ?>

                    <p>No longer available for purchase.</p>

                <?php else: ?>

                    <p class="game-details-price">
                        <?= htmlspecialchars($price) ?>
                    </p>

                    <?php if ($userID === null): ?>

                        <a href="login.php" class="btn purchase-btn">
                            Log in to Purchase
                        </a>

                    <?php else: ?>

                        <form method="POST" action="purchase.php"
                              id="purchaseForm">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="game_id"
                                   value="<?= $gameID ?>">

                            <button type="button"
                                    class="purchase-btn"
                                    data-dialog-open="purchaseDialog">
                                <?= $price === 'Free' ? 'Get Game' : 'Buy Game' ?>
                            </button>

                            <dialog id="purchaseDialog"
                                    aria-labelledby="purchaseDialogTitle">

                                <h2 id="purchaseDialogTitle">
                                    Confirm Purchase
                                </h2>

                                <p>
                                    Do you want to purchase
                                    <strong><?= htmlspecialchars($game['Title']) ?></strong>?
                                </p>

                                <p>Total: <?= htmlspecialchars($price) ?></p>

                                <p>This is a simulated purchase.</p>

                                <div class="dialog-actions">

                                    <button type="button"
                                            class="cancel-btn"
                                            autofocus
                                            data-dialog-close>
                                        Cancel
                                    </button>

                                    <button type="submit">
                                        Confirm Purchase
                                    </button>

                                </div>

                            </dialog>

                        </form>

                    <?php endif; ?>

                    <p class="game-details-note">
                        Simulated purchase. No real payment required.
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <?php if ($description !== ''): ?>

            <section class="game-about">

                <h3>About the game</h3>

                <p class="description-preview"><?= htmlspecialchars($shortDescription) ?></p>

                <?php if ($hasLongDescription): ?>

                    <details>
                        <summary><span class="read-more">+++</span><span class="read-less">⤴</span></summary>
                        <p><?= htmlspecialchars($description) ?></p>
                    </details>

                <?php endif; ?>

                <p class="game-details-note">
                    Game information provided by
                    <a href="https://rawg.io/"
                       target="_blank"
                       rel="noopener noreferrer">RAWG</a>.
                </p>

            </section>

        <?php endif; ?>

    </article>

    <section id="game-reviews">

        <div class="game-reviews-heading">

            <h2>Game Reviews (<?= count($reviews) ?>)</h2>

            <?php if ($ownsGame): ?>

                <a class="btn"
                   href="reviews.php?game_id=<?= $gameID ?>">
                    Write a Review
                </a>

            <?php endif; ?>

        </div>

        <?php if (!$ownsGame): ?>

            <p class="game-details-note">
                <?php if ($isArchived): ?>
                    Only existing owners can write reviews.
                <?php else: ?>
                    Own this game to write a review.
                <?php endif; ?>
            </p>

        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <p class="success-message">Review updated successfully!</p>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <p class="success-message">Review deleted successfully!</p>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>

            <p class="game-empty-state">
                No reviews yet.
            </p>

        <?php else: ?>

            <?php foreach ($reviews as $review): ?>

                <?php renderReviewCard(
                    $review,
                    $userID,
                    false,
                    'game_details'
                ); ?>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>
</html>