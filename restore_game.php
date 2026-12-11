<?php
require_once __DIR__ . '/config/auth.php';

requireAdmin($pdo);

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Validate game ID
$gameID = filter_var(
    $_POST['game_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
}

// Restore the archived game
try {

    $stmt = $pdo->prepare(
        "UPDATE Games
         SET DeletedAt = NULL
         WHERE GameID = ? AND DeletedAt IS NOT NULL"
    );

    $stmt->execute([$gameID]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit('Game not found or already active.');
    }

    header('Location: admin_games.php');
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to restore the game.');
}