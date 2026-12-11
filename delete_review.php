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

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Validate review ID
$reviewID = filter_var(
    $_POST['review_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$reviewID || $reviewID < 1) {
    http_response_code(400);
    exit('Invalid review ID.');
}

// Determine the original page
$source = $_POST['source'] ?? 'reviews';

if (!in_array($source, ['reviews', 'game_details', 'profile'], true)) {
    $source = 'reviews';
}

// Retrieve the associated game and verify ownership
$stmt = $pdo->prepare(
    "SELECT GameID
     FROM Reviews
     WHERE ReviewID = ? AND UserID = ?"
);

$stmt->execute([$reviewID, $userID]);

$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    http_response_code(404);
    exit('Review not found.');
}

$gameID = (int)$review['GameID'];

// Only delete reviews belonging to the authenticated user
$stmt = $pdo->prepare(
    "DELETE FROM Reviews
     WHERE ReviewID = ? AND UserID = ?"
);

$stmt->execute([$reviewID, $userID]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit('Review not found.');
}

// Return to the original page
$returnURL = match ($source) {
    'game_details' => "game_details.php?id={$gameID}&deleted=1#game-reviews",
    'profile' => "profile.php?id={$userID}&deleted=1#profile-reviews",
    default => 'reviews.php?deleted=1'
};

header('Location: ' . $returnURL);
exit;