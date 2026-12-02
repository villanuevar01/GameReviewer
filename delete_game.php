<?php
require_once __DIR__ . '/config/auth.php';

requireAdmin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$gameID = filter_var(
    $_POST['game_id'] ?? '', FILTER_VALIDATE_INT
);

if (!$gameID || $gameID < 1) {
    http_response_code(400);
    exit('Invalid game ID.');
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM Games WHERE GameID = ?"
    );

    $stmt->execute([$gameID]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit('Game not found.');
    }

    header('Location: admin_games.php');
    exit;

} catch (PDOException $e) {

    if ((int)($e->errorInfo[1] ?? 0) === 1451) {
        http_response_code(409);
        exit(
            'Cannot delete this game because it has associated ' .
            'purchases or reviews. ' .
            '<a href="admin_games.php">Return to Game Management</a>'
        );
    }

    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to delete the game.');
}