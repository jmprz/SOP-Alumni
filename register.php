<?php
// Session must be initialized at the absolute top of the document
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$message = "";
$message_class = "";
$registration_success = false;
$generated_password = "";
$registered_username = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed. Unauthorized request.");
    }

    // Backend validation safeguarding compliance rules
    if (!isset($_POST['privacy_consent']) || $_POST['privacy_consent'] !== '1') {
        $message = "You must read and agree to the Data Privacy Policy terms to sign up.";
        $message_class = "alert-danger";
    } else {
        $first_name = trim($_POST['first_name']);
        $middle_name = trim($_POST['middle_name']);
        $last_name = trim($_POST['last_name']);
        $username = trim($_POST['username']);
        $birthday = $_POST['birthday'];
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $contact_number = trim($_POST['contact_number']);

        $employment_status = "Unemployed";

        // Generate Default Password: Last name, uppercase, removing all spaces
        $clean_last_name = str_replace(' ', '', $last_name);
        $raw_password = strtoupper($clean_last_name);
        $hashed_password = password_hash($raw_password, PASSWORD_BCRYPT);

        // Check if Email or Username already exists
        $check_user = $conn->prepare("SELECT id FROM alumni WHERE email = ? OR username = ?");
        $check_user->bind_param("ss", $email, $username);
        $check_user->execute();
        $check_user->store_result();

        if ($check_user->num_rows > 0) {
            $message = "This email address or username is already registered.";
            $message_class = "alert-danger";
        } else {
            $stmt = $conn->prepare("INSERT INTO alumni (first_name, middle_name, last_name, username, birthday, email, contact_number, password, employment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssss", $first_name, $middle_name, $last_name, $username, $birthday, $email, $contact_number, $hashed_password, $employment_status);

            if ($stmt->execute()) {
                $registration_success = true;
                $generated_password = $raw_password;
                $registered_username = $username;

                // Reset token safely
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $message = "Something went wrong. Please try again.";
                $message_class = "alert-danger";
            }
            $stmt->close();
        }
        $check_user->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EARIST - Alumni Account Creation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="styles.css">
</head>

<body class="bg-light">

    <div class="container mt-5 mb-5">
        <div class="registration-wrapper" style="max-width: 700px; margin: 0 auto;">

            <?php if (!empty($message)): ?>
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
            </div>

            <div class="card shadow-sm p-4 p-md-5 bg-white rounded-4 border-0">
                <form action="register.php" method="POST" id="alumniForm">
                    <h4 class="fw-bold mb-1">Create Account</h4>
                    <p class="text-muted mb-4">Register your personal profile details to setup your alumnus access
                        tracking account parameters.</p>

                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-medium">First Name</label>
                            <input type="text" name="first_name" class="form-control" required autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Middle Name (Optional)</label>
                            <input type="text" name="middle_name" class="form-control"
                                autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required autocomplete="off">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Desired Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" class="form-control" placeholder="e.g., juandelacruz"
                                required autocomplete="off">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Date of Birth</label>
                        <input type="date" name="birthday" class="form-control" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="name@example.com"
                                required autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Contact Number</label>
                            <input type="tel" name="contact_number" class="form-control" placeholder="e.g., 09123456789"
                                required autocomplete="off">
                        </div>
                    </div>

                    <!-- Mandatory Data Privacy Act Disclosure Box -->
                    <div class="card bg-light border p-3 mb-4 rounded-3">
                        <h6 class="fw-bold mb-2 small text-dark d-flex align-items-center">
                            <i class="bi bi-shield-lock-fill text-primary me-2"></i> Data Privacy Notice
                        </h6>
                        <div class="text-secondary small mb-2" style="font-size: 0.85rem; line-height: 1.5;">
                            In line with the Data Privacy Act, the EARIST - SOP Alumni Tracker protects your personal
                            data. By signing up, you agree to let the portal securely store and look at your profile and
                            employment updates. This info is used strictly for institutional records and tracking alumni
                            success.
                        </div>
                        <div class="form-check d-flex align-items-start gap-2 mt-2">
                            <input class="form-check-input flex-shrink-0" type="checkbox" name="privacy_consent"
                                value="1" id="privacyConsentCheck" required style="cursor: pointer;">
                            <label class="form-check-label small text-dark user-select-none" for="privacyConsentCheck"
                                style="cursor: pointer; font-size: 0.85rem; line-height: 1.4;">
                                I understand and agree to let EARIST collect and safely handle my profile and employment
                                information.
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="login.php" class="text-decoration-none text-muted small fw-medium"><i
                                class="bi bi-arrow-left me-1"></i> Return to Sign In</a>
                        <button type="submit" class="btn btn-primary btn-md px-4 fw-semibold">Register Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="successModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg animate-fade-in">
                <div class="modal-body text-center p-5">
                    <div class="mb-3">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">Account Created!</h3>
                    <p class="text-muted mb-4">Your registration request was compiled successfully. Use these
                        credentials to sign in:</p>

                    <div class="bg-light rounded p-3 mb-4 text-start border">
                        <div class="mb-2">
                            <span class="text-muted small d-block">Username:</span>
                            <strong
                                class="text-dark fs-5"><?php echo htmlspecialchars($registered_username); ?></strong>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Password:</span>
                            <code
                                class="text-danger fs-5 fw-bold bg-white px-2 py-1 rounded border border-danger-subtle"><?php echo htmlspecialchars($generated_password); ?></code>
                        </div>
                    </div>

                    <a href="login.php" class="btn btn-success w-100 btn-lg fs-6 fw-semibold shadow-sm">
                        Proceed to Login <i class="bi bi-box-arrow-in-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <?php if ($registration_success): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                var myModal = new bootstrap.Modal(document.getElementById('successModal'));
                myModal.show();
            });
        </script>
    <?php endif; ?>

</body>

</html>