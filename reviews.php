<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get the authenticated user
$userID = isset($_SESSION['user_id'])
    ? (int)$_SESSION['user_id']
    : null;

// Get the selected game
$selectedGame = filter_input(INPUT_GET, 'game_id', FILTER_VALIDATE_INT);

// Retrieve only games purchased by the authenticated user
$games = [];

if ($userID !== null) {

    $stmt = $pdo->prepare(
        "SELECT DISTINCT Games.GameID, Games.Title
         FROM Games
         JOIN Purchases ON Games.GameID = Purchases.GameID
         WHERE Purchases.UserID = ?
         ORDER BY Games.Title"
    );

    $stmt->execute([$userID]);

    $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Require authentication
    if ($userID === null) {
        header('Location: login.php');
        exit;
    }

    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $gameID = filter_var(
        $_POST['game_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $rating = filter_var(
        $_POST['rating'] ?? null,
        FILTER_VALIDATE_INT
    );

    $reviewText = $_POST['review_text'] ?? '';

    if (!is_string($reviewText)) {
        http_response_code(400);
        exit('Invalid review text.');
    }

    $reviewText = trim($reviewText);
    $selectedGame = $gameID;

    // Verify that the user purchased the selected game
    $validGameIDs = array_map(
        'intval',
        array_column($games, 'GameID')
    );

    if (!$gameID || !in_array($gameID, $validGameIDs, true)) {
        $errors[] = 'You must purchase this game before reviewing it.';
    }

    if ($rating === false || $rating === null ||
        $rating < 1 || $rating > 5) {
        $errors[] = 'Rating must be between 1 and 5.';
    }

    if (strlen($reviewText) > 2000) {
        $errors[] = 'Review must be 2000 characters or fewer.';
    }

    if (!$errors) {

        $stmt = $pdo->prepare(
            "INSERT INTO Reviews
             (UserID, GameID, Rating, ReviewText)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $userID,
            $gameID,
            $rating,
            $reviewText
        ]);

        header('Location: reviews.php?success=1');
        exit;
    }
}

$success = isset($_GET['success']);

// Retrieve public reviews from MariaDB
$reviews = $pdo->query(
    "SELECT
        Reviews.ReviewID,
        Reviews.UserID,
        Users.Username,
        Games.Title,
        Reviews.Rating,
        Reviews.ReviewText,
        Reviews.ReviewDate
     FROM Reviews
     JOIN Users ON Reviews.UserID = Users.UserID
     JOIN Games ON Reviews.GameID = Games.GameID
     ORDER BY Reviews.ReviewDate DESC, Reviews.ReviewID DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Reviews - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>GameReviewer</h1>
    <p>Share your thoughts about your favorite games.</p>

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

    <h2>Write a Review</h2>

    <?php if ($success): ?>

        <p>Review submitted successfully!</p>

    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>

        <p>Review updated successfully!</p>

    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>

        <p>Review deleted successfully!</p>

    <?php endif; ?>

    <?php foreach ($errors as $error): ?>

        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>

    <?php endforeach; ?>

    <?php if ($userID !== null && !empty($games)): ?>

        <form method="POST" action="reviews.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label for="game_id">Choose a purchased game:</label>

            <select name="game_id" id="game_id" required>

                <option value="">Select a game</option>

                <?php foreach ($games as $game): ?>

                    <option value="<?= (int)$game['GameID'] ?>"
                        <?= $selectedGame == $game['GameID'] ? 'selected' : '' ?>>

                        <?= htmlspecialchars($game['Title'], ENT_QUOTES, 'UTF-8') ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label for="rating">Rating (1–5):</label>

            <input type="number"
                   name="rating"
                   id="rating"
                   min="1"
                   max="5"
                   required>

            <label for="review_text">Your Review:</label>

            <textarea name="review_text"
                      id="review_text"
                      maxlength="2000"
                      rows="5"></textarea>

            <button type="submit">Submit Review</button>

        </form>

    <?php elseif ($userID !== null): ?>

        <p>You must purchase a game before submitting a review.</p>

        <a href="index.php">Browse Games</a>

    <?php else: ?>

        <p>
            You must <a href="login.php">log in</a>
            and purchase a game before submitting a review.
        </p>

    <?php endif; ?>

    <section>

        <h2>Game Reviews</h2>

        <?php if (empty($reviews)): ?>

            <p>No reviews have been submitted yet.</p>

        <?php else: ?>

            <?php foreach ($reviews as $review): ?>

                <article>

                    <h3>
                        <?= htmlspecialchars($review['Title'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        Reviewed by:
                        <?= htmlspecialchars($review['Username'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        Rating: <?= (int)$review['Rating'] ?>/5
                    </p>

                    <p>
                        <?= nl2br(htmlspecialchars($review['ReviewText'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                    </p>

                    <p>
                        Date:
                        <?= htmlspecialchars($review['ReviewDate'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if ($userID !== null && $userID === (int)$review['UserID']): ?>

                        <p>
                            <a href="edit_review.php?id=<?= (int)$review['ReviewID'] ?>">
                                Edit Review
                            </a>
                        </p>

                        <form method="POST"
                              action="delete_review.php"
                              onsubmit="return confirm('Are you sure you want to delete this review?');">

                            <input type="hidden"
                                   name="review_id"
                                   value="<?= (int)$review['ReviewID'] ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <button type="submit">Delete Review</button>

                        </form>

                    <?php endif; ?>

                    <hr>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>
</html>