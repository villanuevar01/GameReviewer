<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/components/star_rating.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$reviewID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$reviewID || $reviewID < 1) {
    http_response_code(400);
    exit('Invalid review ID.');
}

// Only retrieve reviews belonging to the authenticated user
$stmt = $pdo->prepare(
    "SELECT ReviewID, GameID, Rating, ReviewText
     FROM Reviews
     WHERE ReviewID = ? AND UserID = ?"
);

$stmt->execute([$reviewID, $userID]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    http_response_code(404);
    exit('Review not found.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $rating = $_POST['rating'] ?? '';

    $validRatings = [
        '0.5', '1', '1.0', '1.5', '2', '2.0',
        '2.5', '3', '3.0', '3.5', '4', '4.0',
        '4.5', '5', '5.0'
    ];

    $reviewText = $_POST['review_text'] ?? '';

    if (!is_string($reviewText)) {
        http_response_code(400);
        exit('Invalid review text.');
    }

    $reviewText = trim($reviewText);

    // Validate half-star increments
    $validRating = is_string($rating) &&
        in_array($rating, $validRatings, true);

    if (!$validRating) {
        $errors[] = 'Rating must be between 0.5 and 5 in increments of 0.5.';
    }

    if (strlen($reviewText) > 2000) {
        $errors[] = 'Review must be 2000 characters or fewer.';
    }

    if (!$errors) {

        $stmt = $pdo->prepare(
            "UPDATE Reviews
             SET Rating = ?, ReviewText = ?
             WHERE ReviewID = ? AND UserID = ?"
        );

        $stmt->execute([
            $rating,
            $reviewText,
            $reviewID,
            $userID
        ]);

        header('Location: reviews.php?updated=1');
        exit;
    }

    if ($validRating) {
        $review['Rating'] = $rating;
    }

    $review['ReviewText'] = $reviewText;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Review - GameReviewer</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/star_rating.css">

    <script src="js/star_rating.js" defer></script>
</head>
<body>

<header>
    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></h1>
    <p>Edit your game review.</p>

    <nav>
        <a href="index.php">Home</a>
        <a href="reviews.php">Reviews</a>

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

    <h2>Edit Review</h2>

    <?php foreach ($errors as $error): ?>

        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>

    <?php endforeach; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <div>
            <p>Rating:</p>

            <?php renderStarRating((float)$review['Rating'], true); ?>
        </div>

        <div>
            <label for="review_text">Review:</label>

            <textarea id="review_text"
                      name="review_text"
                      maxlength="2000"
                      rows="5"><?= htmlspecialchars($review['ReviewText'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <button type="submit">Save Changes</button>

        <a href="reviews.php">Cancel</a>

    </form>

</main>

</body>
</html>