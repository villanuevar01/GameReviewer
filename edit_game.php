<?php
require_once __DIR__ . '/config/auth.php';

requireAdmin($pdo);

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$gameID = filter_var(
    $_GET['id'] ?? '', FILTER_VALIDATE_INT
);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
}

// Retrieve game and current developer
$stmt = $pdo->prepare(
    "SELECT g.*, d.DeveloperName
     FROM Games g
     JOIN Developers d ON g.DeveloperID = d.DeveloperID
     WHERE g.GameID = ?"
);

$stmt->execute([$gameID]);

$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game) {
    http_response_code(404);
    exit('Game not found.');
}

$developers = $pdo->query(
    "SELECT DeveloperID, DeveloperName
     FROM Developers ORDER BY DeveloperName ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query(
    "SELECT CategoryID, CategoryName
     FROM Categories ORDER BY CategoryName ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    foreach (['title', 'description', 'price', 'release_date',
              'developer_name', 'category_id'] as $field) {

        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            http_response_code(400);
            exit('Invalid input.');
        }
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $releaseDate = trim($_POST['release_date']);
    $developerName = trim($_POST['developer_name']);

    $categoryID = filter_var(
        $_POST['category_id'], FILTER_VALIDATE_INT
    );

    $date = $releaseDate !== ''
        ? DateTime::createFromFormat('!Y-m-d', $releaseDate)
        : null;

    if ($title === '' || strlen($title) > 100) {
        $error = 'Invalid title.';

    } elseif (strlen($description) > 10000) {
        $error = 'Description is too long.';

    } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $price)) {
        $error = 'Invalid price.';

    } elseif ($releaseDate !== '' &&
        (!$date || $date->format('Y-m-d') !== $releaseDate ||
         $releaseDate < '1000-01-01')) {
        $error = 'Invalid release date.';

    } elseif ($developerName === '' ||
              strlen($developerName) > 100) {
        $error = 'Invalid developer name.';

    } elseif (!$categoryID || !in_array(
        $categoryID,
        array_map('intval', array_column($categories, 'CategoryID')),
        true
    )) {
        $error = 'Invalid category.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the game while updating it
            $stmt = $pdo->prepare(
                "SELECT GameID FROM Games
                 WHERE GameID = ? FOR UPDATE"
            );

            $stmt->execute([$gameID]);

            if (!$stmt->fetchColumn()) {
                $pdo->rollBack();
                http_response_code(404);
                exit('Game not found.');
            }

            // Register the developer if it does not exist
            $stmt = $pdo->prepare(
                "INSERT INTO Developers (DeveloperName)
                 VALUES (?)
                 ON DUPLICATE KEY UPDATE
                 DeveloperID = LAST_INSERT_ID(DeveloperID)"
            );

            $stmt->execute([$developerName]);

            // Retrieve existing or newly created developer ID
            $developerID = (int)$pdo->lastInsertId();

            // Update the game
            $stmt = $pdo->prepare(
                "UPDATE Games
                 SET Title = ?, Description = ?, Price = ?,
                     ReleaseDate = ?, DeveloperID = ?, CategoryID = ?
                 WHERE GameID = ?"
            );

            $stmt->execute([
                $title,
                $description,
                $price,
                $releaseDate !== '' ? $releaseDate : null,
                $developerID,
                $categoryID,
                $gameID
            ]);

            $pdo->commit();

            header('Location: admin_games.php');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'Unable to update the game.';
        }
    }

    // Preserve submitted values if validation fails
    $game['Title'] = $title;
    $game['Description'] = $description;
    $game['Price'] = $price;
    $game['ReleaseDate'] = $releaseDate;
    $game['DeveloperName'] = $developerName;
    $game['CategoryID'] = $categoryID;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Game - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css?v=136">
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
        <a href="admin_games.php">Admin Panel</a>
    </nav>
</header>

<main class="management-main">
    <section class="auth-card">

    <h2>Edit Game</h2>

    <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="title">Title:</label>

        <input type="text"
               name="title"
               id="title"
               maxlength="100"
               value="<?= htmlspecialchars($game['Title']) ?>"
               required>

        <label for="description">Description:</label>

        <textarea name="description"
                  id="description"
                  maxlength="10000"><?= htmlspecialchars($game['Description'] ?? '') ?></textarea>

        <label for="price">Price ($):</label>

        <input type="number"
               name="price"
               id="price"
               min="0"
               max="999999.99"
               step="0.01"
               value="<?= htmlspecialchars($game['Price']) ?>"
               required>

        <label for="release_date">Release Date:</label>

        <input type="date"
               name="release_date"
               id="release_date"
               value="<?= htmlspecialchars($game['ReleaseDate'] ?? '') ?>">

        <label for="developer_name">Developer:</label>

        <input type="text"
               name="developer_name"
               id="developer_name"
               list="developer_list"
               maxlength="100"
               placeholder="Search or enter a new developer"
               value="<?= htmlspecialchars($game['DeveloperName']) ?>"
               required>

        <datalist id="developer_list">

            <?php foreach ($developers as $developer): ?>

                <option value="<?= htmlspecialchars($developer['DeveloperName']) ?>"></option>

            <?php endforeach; ?>

        </datalist>

        <label for="category_id">Category:</label>

        <select name="category_id" id="category_id" required>

            <option value="">Select Category</option>

            <?php foreach ($categories as $category): ?>

                <option value="<?= (int)$category['CategoryID'] ?>"
                    <?= (string)$category['CategoryID'] ===
                        (string)$game['CategoryID']
                        ? 'selected' : '' ?>>

                    <?= htmlspecialchars($category['CategoryName']) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Save Changes</button>

    </form>
    </section>
</main>

</body>
</html>