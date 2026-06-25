<?php
require_once 'db.php';

$message = "";
$message_class = "";

// Authentication Checks
if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}
if (!empty($_SESSION['alumni_logged_in'])) {
    header("Location: alumni_profile.php");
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

    // 1. First, check if the credentials belong to an Administrator
    $admin_stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $admin_stmt->bind_param("s", $username);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();

    if ($admin_result->num_rows === 1) {
        $admin = $admin_result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $admin['username'];
            header("Location: dashboard.php");
            exit;
        }
    }
    $admin_stmt->close();

    // 2. Second, check if the credentials belong to an Alumnus Account
    $alumni_stmt = $conn->prepare("SELECT id, username, password, first_name, last_name FROM alumni WHERE username = ?");
    $alumni_stmt->bind_param("s", $username);
    $alumni_stmt->execute();
    $alumni_result = $alumni_stmt->get_result();

    if ($alumni_result->num_rows === 1) {
        $alumni = $alumni_result->fetch_assoc();
        if (password_verify($password, $alumni['password'])) {
            session_regenerate_id(true);
            $_SESSION['alumni_logged_in'] = true;
            $_SESSION['alumni_id'] = $alumni['id'];
            $_SESSION['alumni_name'] = $alumni['first_name'] . ' ' . $alumni['last_name'];
            header("Location: alumni_profile.php");
            exit;
        }
    }
    $alumni_stmt->close();

    // If neither matching structure executes successfully:
    $message = "Invalid username or password.";
    $message_class = "alert-danger";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOP Portal - Sign In</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="container" style="max-width: 460px;">
        
        <?php if(!empty($message)): ?>
            <div class="alert <?php echo $message_class; ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="text-center mb-3">
            <div class="d-flex justify-content-center align-items-center gap-3 mb-3">
                <img src="img/earist.png" alt="earist-logo" style="height: 90px; width: auto; object-fit: contain;">
                <img src="img/sop.png" alt="sop-logo" style="height: 90px; width: auto; object-fit: contain;">
            </div>
            <h2 class="fw-bold tracking-tight" style="color: #0f172a;">EARIST - SOP Alumni Portal</h2>
              <p class="text-muted small">Sign in to manage track records and credentials.</p>
        </div>

        <div class="card shadow border-0 p-4 p-md-5 bg-white rounded-4">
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
                        <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" style="background-color: #f8fafc;">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 btn-lg fs-6 fw-bold shadow-sm mb-3">Sign In</button>

                <div class="text-center position-relative my-4">
                    <hr class="text-muted opacity-25">
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 small text-muted text-uppercase fw-semibold" style="font-size: 0.70rem; tracking-wider;">Are you an alumnus?</span>
                </div>

                <a href="register.php" class="btn btn-outline-secondary w-100 btn-md fs-6 fw-medium shadow-sm d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-person-plus"></i> Register
                </a>
            </form>
        </div>
    </div>

<script>
    const passwordInput = document.getElementById('passwordInput');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePasswordBtn.addEventListener('click', function () {
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>