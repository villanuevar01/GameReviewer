<?php
require_once __DIR__ . '/config/session.php';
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

// Determine the original page
$source = $_GET['source'] ?? 'reviews';

if (!in_array($source, ['reviews', 'game_details', 'profile'], true)) {
    $source = 'reviews';
}

$gameID = (int)$review['GameID'];

$returnURL = match ($source) {
    'game_details' => "game_details.php?id={$gameID}#game-reviews",
    'profile' => "profile.php?id={$userID}#profile-reviews",
    default => 'reviews.php'
};

$successURL = match ($source) {
    'game_details' => "game_details.php?id={$gameID}&updated=1#game-reviews",
    'profile' => "profile.php?id={$userID}&updated=1#profile-reviews",
    default => 'reviews.php?updated=1'
};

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
        $errors[] = 'Please select a valid star rating.';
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

        header('Location: ' . $successURL);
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

    <link rel="stylesheet" href="css/style.css?v=136">
    <link rel="stylesheet" href="css/star_rating.css?v=3">

    <script src="js/star_rating.js?v=2" defer></script>
    <link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">
    <script src="js/lasers.js" defer></script>
</head>
<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a>
    <h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1>

    <p class="brand-slogan">Slogan coming soon...</p>

    <nav>
        <a href="index.php">Explore</a>
        <a href="reviews.php">Reviews</a>
        <a href="my_purchases.php">My Library</a>

        <a href="profile.php?id=<?= $userID ?>">
            My Profile
        </a>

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

<main class="management-main">
    <section class="auth-card">

    <h2>Edit Review</h2>

    <?php foreach ($errors as $error): ?>

        <p class="error-message">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php endforeach; ?>

    <form method="POST"
          action="edit_review.php?id=<?= $reviewID ?>&amp;source=<?= $source ?>">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <?php renderStarRating((float)$review['Rating'], true); ?>

        <textarea id="review_text"
                  name="review_text"
                  aria-label="Your review"
                  maxlength="2000"
                  rows="5"><?= htmlspecialchars($review['ReviewText'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit">Save Changes</button>

        <a class="btn cancel-btn"
           href="<?= htmlspecialchars($returnURL, ENT_QUOTES, 'UTF-8') ?>">
            Cancel
        </a>

    </form>

    </section>
</main>

</body>
</html>