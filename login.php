<?php
require_once 'db.php';

$message = "";
$message_class = "";

if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed.");
    }

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $admin['username'];
            header("Location: dashboard.php");
            exit;
        }
    }

    $message = "Invalid username or password.";
    $message_class = "alert-danger";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOP Portal - Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .login-wrapper {
            max-width: 420px;
            margin: 8rem auto 2rem auto;
        }

        /* Overriding specific card requirements for the compact login view */
        .card {
            border: 1px solid var(--border-color);
        }
    </style>
</head>

<body>
    <div class="container px-3">
        <div class="login-wrapper">

            <div class="text-center mb-3">
                <div class="d-flex justify-content-center align-items-center gap-3 mb-3">
                    <img src="img/earist.png" alt="earist-logo" style="height: 90px; width: auto; object-fit: contain;">
                    <img src="img/sop.png" alt="sop-logo" style="height: 90px; width: auto; object-fit: contain;">
                </div>
                <h3 class="fw-bold tracking-tight" style="color: #0f172a;">EARIST - SOP Alumni Tracker</h3>
                <p class="text-muted small">Sign in to access dashboard.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $message_class; ?> shadow-sm text-center py-2 mb-3"><?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm p-4">
                <form action="login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-medium">Username</label>
                        <input type="text" name="username" class="form-control" required autocomplete="off">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-medium">Password</label>
                        <div class="input-group">
                            <input type="password" id="passwordInput" name="password" class="form-control" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn"
                                style="border-color: var(--border-color); background-color: #f8fafc;">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg fs-6 fw-bold shadow-sm mb-3">Sign
                        In</button>

                    <div class="text-center position-relative my-4">
                        <hr class="text-muted opacity-25">
                        <span
                            class="position-absolute top-50 start-50 translate-middle bg-white px-3 small text-muted text-uppercase fw-semibold"
                            style="font-size: 0.75rem; tracking-wider;">Are you an alumnus?</span>
                    </div>

                    <a href="register.php"
                        class="btn btn-outline-secondary w-100 btn-md fs-6 fw-medium shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-person-plus"></i> Register
                    </a>
                </form>
            </div>
        </div>
    </div>
</body>
<script>
    const passwordInput = document.getElementById('passwordInput');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePasswordBtn.addEventListener('click', function () {
        // Toggle the input type attribute values
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            // Switch icon class to eye-slash
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            // Switch icon class back to regular eye
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');
        }
    });
</script>

</html>