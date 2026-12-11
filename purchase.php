<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = (int)$_SESSION['user_id'];

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Validate game ID
$gameID = filter_var(
    $_POST['game_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
}

// Retrieve an active game
$stmt = $pdo->prepare(
    "SELECT GameID, Price
     FROM Games
     WHERE GameID = ? AND DeletedAt IS NULL"
);

$stmt->execute([$gameID]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game) {
    http_response_code(404);
    exit('Game not found or no longer available.');
}

// Check whether the user already owns the game
$stmt = $pdo->prepare(
    "SELECT PurchaseID
     FROM Purchases
     WHERE UserID = ? AND GameID = ?"
);

$stmt->execute([$userID, $gameID]);

if ($stmt->fetch()) {
    header('Location: game_details.php?id=' . $gameID . '&owned=1');
    exit;
}

// Register the simulated purchase
try {

    $stmt = $pdo->prepare(
        "INSERT INTO Purchases
         (UserID, GameID, TotalPrice)
         SELECT ?, GameID, Price
         FROM Games
         WHERE GameID = ? AND DeletedAt IS NULL"
    );

    $stmt->execute([$userID, $gameID]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit('Game is no longer available.');
    }

} catch (PDOException $e) {

    // Handle duplicate purchases
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {

        header('Location: game_details.php?id=' . $gameID . '&owned=1');
        exit;
    }

    // Log unexpected database errors
    error_log('Purchase error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to complete the purchase. Please try again later.');
}

// Redirect after successful purchase
header('Location: game_details.php?id=' . $gameID . '&purchased=1');
exit;