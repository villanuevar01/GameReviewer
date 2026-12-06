<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/components/star_rating.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get the authenticated user
$userID = isset($_SESSION['user_id'])
    ? (int)$_SESSION['user_id']
    : null;

// Get the selected game
$selectedGame = filter_input(
    INPUT_GET, 'game_id', FILTER_VALIDATE_INT
);

// Review search filters
$search = is_string($_GET['search'] ?? null)
    ? trim($_GET['search']) : '';

$filterGameID = filter_var(
    $_GET['filter_game_id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$sortOptions = [
    'newest' => 'r.ReviewDate DESC, r.ReviewID DESC',
    'oldest' => 'r.ReviewDate ASC, r.ReviewID ASC',
    'rating_desc' => 'r.Rating DESC, r.ReviewID DESC',
    'rating_asc' => 'r.Rating ASC, r.ReviewID DESC',
    'title_asc' => 'g.Title ASC, r.ReviewID DESC',
    'title_desc' => 'g.Title DESC, r.ReviewID DESC'
];

$sort = $_GET['sort'] ?? 'newest';

if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'newest';
}

// Retrieve only games purchased by the authenticated user
$games = [];

if ($userID !== null) {

    $stmt = $pdo->prepare(
        "SELECT DISTINCT Games.GameID, Games.Title
         FROM Games
         JOIN Purchases ON Games.GameID = Purchases.GameID
         WHERE Purchases.UserID = ?
         ORDER BY Games.Title ASC"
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

    $rating = $_POST['rating'] ?? '';
    $validRatings = ['0.5', '1', '1.0', '1.5', '2', '2.0',
                     '2.5', '3', '3.0', '3.5', '4', '4.0',
                     '4.5', '5', '5.0'];

    $reviewText = $_POST['review_text'] ?? '';

    if (!is_string($reviewText)) {
        http_response_code(400);
        exit('Invalid review text.');
    }

    $reviewText = trim($reviewText);
    $selectedGame = $gameID;

    // Verify game ownership
    $validGameIDs = array_map(
        'intval',
        array_column($games, 'GameID')
    );

    if (!$gameID || !in_array($gameID, $validGameIDs, true)) {
        $errors[] = 'You must purchase this game before reviewing it.';
    }

    if (!is_string($rating) || !in_array($rating, $validRatings, true)) {
        $errors[] = 'Rating must be between 0.5 and 5 in increments of 0.5.';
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

// Build public review filters
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = 'g.Title LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($filterGameID !== false) {
    $conditions[] = 'g.GameID = ?';
    $params[] = $filterGameID;
}

$where = $conditions
    ? ' WHERE ' . implode(' AND ', $conditions)
    : '';

// Retrieve filtered public reviews
$stmt = $pdo->prepare(
    "SELECT
        r.ReviewID,
        r.UserID,
        u.Username,
        g.GameID,
        g.Title,
        r.Rating,
        r.ReviewText,
        r.ReviewDate
     FROM Reviews r
     JOIN Users u ON r.UserID = u.UserID
     JOIN Games g ON r.GameID = g.GameID"
    . $where
    . " ORDER BY " . $sortOptions[$sort]
);

$stmt->execute($params);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sortLabels = [
    'newest' => 'Newest Reviews',
    'oldest' => 'Oldest Reviews',
    'rating_desc' => 'Highest Rating',
    'rating_asc' => 'Lowest Rating',
    'title_asc' => 'Game Title: A-Z',
    'title_desc' => 'Game Title: Z-A'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Reviews - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/star_rating.css">
    <script src="js/star_rating.js" defer></script>
</head>
<body>

<header>
    <h1><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></h1>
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

    <h2>Tell us what you thought!</h2>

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

            <p>Rating:</p>

            <?php renderStarRating(0, true); ?>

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

        <form method="GET" action="reviews.php">

            <label for="search">Search Game:</label>

            <input type="text"
                   name="search"
                   id="search"
                   placeholder="Game title"
                   value="<?= htmlspecialchars($search) ?>">

            <label for="filter_game_id">Game ID:</label>

            <input type="number"
                   name="filter_game_id"
                   id="filter_game_id"
                   min="1"
                   placeholder="Enter ID"
                   value="<?= htmlspecialchars((string)($filterGameID ?: '')) ?>">

            <label for="sort">Sort by:</label>

            <select name="sort" id="sort">

                <?php foreach ($sortLabels as $value => $label): ?>

                    <option value="<?= htmlspecialchars($value) ?>"
                        <?= $sort === $value ? 'selected' : '' ?>>

                        <?= htmlspecialchars($label) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">Apply Filters</button>

            <a href="reviews.php">Reset Filters</a>

        </form>

        <p>Reviews found: <?= count($reviews) ?></p>

        <?php if (empty($reviews)): ?>

            <p>No reviews found.</p>

        <?php else: ?>

            <?php foreach ($reviews as $review): ?>

                <article>

                    <h3>
                        <a href="game_details.php?id=<?= (int)$review['GameID'] ?>">
                            <?= htmlspecialchars($review['Title'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </h3>

                    <p>Game ID: <?= (int)$review['GameID'] ?></p>

                    <p>
                        Reviewed by:
                        <?= htmlspecialchars($review['Username'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php renderStarRating((float)$review['Rating']); ?>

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