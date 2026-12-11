<?php
require_once __DIR__ . '/config/auth.php';

requireAdmin($pdo);

$error = '';

$title = '';
$description = '';
$price = '';
$releaseDate = '';
$developerName = '';
$categoryID = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
        $error = 'Title must contain between 1 and 100 bytes.';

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

            // Register the developer if it does not exist
            $stmt = $pdo->prepare(
                "INSERT INTO Developers (DeveloperName)
                 VALUES (?)
                 ON DUPLICATE KEY UPDATE
                 DeveloperID = LAST_INSERT_ID(DeveloperID)"
            );

            $stmt->execute([$developerName]);

            // Retrieve the existing or newly created developer ID
            $developerID = (int)$pdo->lastInsertId();

            // Register the game
            $stmt = $pdo->prepare(
                "INSERT INTO Games
                 (Title, Description, Price, ReleaseDate,
                  DeveloperID, CategoryID)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $title,
                $description,
                $price,
                $releaseDate !== '' ? $releaseDate : null,
                $developerID,
                $categoryID
            ]);

            $pdo->commit();

            header('Location: admin_games.php');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'Unable to add the game.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Game - GameReviewer</title>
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

    <h2>Add Game</h2>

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
               value="<?= htmlspecialchars($title) ?>"
               required>

        <label for="description">Description:</label>

        <textarea name="description"
                  id="description"
                  maxlength="10000"><?= htmlspecialchars($description) ?></textarea>

        <label for="price">Price ($):</label>

        <input type="number"
               name="price"
               id="price"
               min="0"
               max="999999.99"
               step="0.01"
               value="<?= htmlspecialchars($price) ?>"
               required>

        <label for="release_date">Release Date:</label>

        <input type="date"
               name="release_date"
               id="release_date"
               value="<?= htmlspecialchars($releaseDate) ?>">

        <label for="developer_name">Developer:</label>

        <input type="text"
               name="developer_name"
               id="developer_name"
               list="developer_list"
               maxlength="100"
               placeholder="Search or enter a new developer"
               value="<?= htmlspecialchars($developerName) ?>"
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
                    <?= (string)$categoryID ===
                        (string)$category['CategoryID']
                        ? 'selected' : '' ?>>

                    <?= htmlspecialchars($category['CategoryName']) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Add Game</button>

    </form>

    </section>
</main>

</body>
</html>