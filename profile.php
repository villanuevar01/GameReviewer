<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/components/review_card.php';
require_once __DIR__ . '/components/star_rating.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$userID = (int)($_SESSION['user_id'] ?? 0);

$isAdmin = false;

if ($userID) {
    $roleStmt = $pdo->prepare(
        "SELECT Role FROM Users WHERE UserID = ?"
    );
    $roleStmt->execute([$userID]);
    $isAdmin = strtolower((string)$roleStmt->fetchColumn()) === 'admin';
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); exit('Invalid user ID.'); }
$stmt = $pdo->prepare('SELECT UserID, Username, DateJoined FROM Users WHERE UserID = ?');
$stmt->execute([$id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) { http_response_code(404); exit('User not found.'); }
$stmt = $pdo->prepare('SELECT COUNT(*) AS total, AVG(Rating) AS average FROM Reviews WHERE UserID = ?');
$stmt->execute([$id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT r.ReviewID, r.GameID, r.UserID, r.Rating, r.ReviewText, r.ReviewDate, u.Username, g.Title FROM Reviews r JOIN Users u ON u.UserID=r.UserID JOIN Games g ON g.GameID=r.GameID WHERE r.UserID=? ORDER BY r.ReviewDate DESC, r.ReviewID DESC');
$stmt->execute([$id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Profile - GameReviewer</title><link rel="stylesheet" href="css/style.css?v=136"><link rel="stylesheet" href="css/star_rating.css?v=3"><link rel="icon" href="images/dinosaur.svg" type="image/svg+xml"><script src="js/lasers.js" defer></script><script src="js/dialogs.js" defer></script></head><body>
<header><a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a><h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1><p class="brand-slogan">Slogan coming soon...</p><nav><a href="index.php">Explore</a><a href="reviews.php">Reviews</a><?php if ($userID): ?><a href="my_purchases.php">My Library</a><a href="profile.php?id=<?= $userID ?>">My Profile</a>
        <?php if ($isAdmin): ?>
            <a href="admin_games.php">Admin Panel</a>
        <?php endif; ?><span>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span><form action="logout.php" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><button type="submit">Logout</button></form><?php else: ?><a href="login.php">Log in</a><?php endif; ?></nav></header>
<main class="catalog-main"><section class="profile-card"><div class="profile-header"><div class="profile-avatar"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/></svg></div><div class="profile-identity"><h2>@<?= htmlspecialchars($profile['Username']) ?></h2><p>Joined <?= htmlspecialchars(date('F Y', strtotime($profile['DateJoined']))) ?></p></div></div><div class="profile-stats"><div class="profile-stat"><strong><?= (int)$stats['total'] ?></strong> Reviews</div><div class="profile-stat">Average rating <?php if ($stats['total']): renderStarRating((float)$stats['average']); else: ?>N/A<?php endif; ?></div></div></section><section id="profile-reviews" class="profile-reviews"><h2>Reviews</h2><?php if (!$reviews): ?><p>No reviews yet.</p><?php endif; ?><?php foreach ($reviews as $review): renderReviewCard($review, $userID, true, 'profile'); endforeach; ?></section></main></body></html>
