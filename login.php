<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($email) || !is_string($password)) {
        http_response_code(400);
        exit('Invalid input.');
    }

    $email = trim($email);

    $stmt = $pdo->prepare(
        "SELECT UserID, Username, PasswordHash, Role
         FROM Users WHERE Email = ?"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && !empty($user['PasswordHash']) &&
        password_verify($password, $user['PasswordHash'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$user['UserID'];
        $_SESSION['username'] = $user['Username'];
        $_SESSION['role'] = $user['Role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: index.php');
        exit;

    } else {
        $error = 'Invalid email or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in - GameReviewer</title>
    <link rel="stylesheet" href="css/style.css?v=136">
<link rel="icon" type="image/svg+xml" href="images/dinosaur.svg">
    <script src="js/lasers.js" defer></script>
    <script src="js/password_toggle.js" defer></script>
</head>
<body>

<header>
    <a href="index.php" class="mascot-link" aria-label="GameReviewer home"><img src="images/dinosaur.svg" class="brand-dinosaur" alt=""></a>
    <h1><a href="index.php" class="brand-link"><span class="brand-game">GAME</span><span class="brand-reviewer">REVIEWER</span></a></h1>
    <p class="brand-slogan">Slogan coming soon...</p>
<nav><a href="index.php">Explore</a><a href="reviews.php">Reviews</a><a href="login.php">Log in</a></nav>
</header>

<main class="auth-main"><section class="auth-card">
    <h2>Log in</h2>

    <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="email">Email</label>
        <input type="email" name="email" id="email" autocomplete="email" required>

        <label for="password">Password</label>
        <input type="password" name="password" id="password" autocomplete="current-password" required>

        <button type="submit">Log in</button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Join us</a>
    </p>
</section></main>

</body>
</html>