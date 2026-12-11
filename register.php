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

    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_string($username) ||
        !is_string($email) ||
        !is_string($password) ||
        !is_string($confirmPassword)) {
        http_response_code(400);
        exit('Invalid input.');
    }

    $username = trim($username);
    $email = trim($email);

    if (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Username must contain 3–50 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
              strlen($email) > 100) {
        $error = 'Invalid email address.';

    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Password must contain 8–72 bytes.';

    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';

    } else {

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO Users (Username, Email, PasswordHash)
             VALUES (?, ?, ?)"
        );

        try {
            $stmt->execute([$username, $email, $passwordHash]);

            header('Location: login.php');
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $error = 'Username or email already exists.';
            } else {
                throw $e;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join us - GameReviewer</title>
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

    <h2>Join us</h2>

    <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="username">Username:</label>

        <input type="text"
               name="username"
               id="username"
               minlength="3"
               maxlength="50"
               required>

        <label for="email">Email:</label>

        <input type="email"
               name="email"
               id="email"
               maxlength="100"
               required>

        <label for="password">Password:</label>

        <input type="password"
               name="password"
               id="password"
               minlength="8"
               maxlength="72"
               autocomplete="new-password"
               required>

        <label for="confirm_password">Confirm Password:</label>

        <input type="password"
               name="confirm_password"
               id="confirm_password"
               minlength="8"
               maxlength="72"
               autocomplete="new-password"
               required>

        <button type="submit">Create account</button>

    </form>
<p>Already have an account? <a href="login.php">Log in</a></p>

</section></main>

</body>
</html>