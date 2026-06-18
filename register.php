<?php
// CRITICAL FIX: Session must be explicitly initialized at the absolute top of the document
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$message = "";
$message_class = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed. Unauthorized request.");
    }

    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $birthday = $_POST['birthday'];
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $contact_number = trim($_POST['contact_number']);
    $program_taken = $_POST['program_taken'];
    $tesda_certification = trim($_POST['tesda_certification']); 
    $year_graduated = intval($_POST['year_graduated']);
    $employment_status = $_POST['employment_status'];
    $employment_form = ($employment_status === 'Employed') ? $_POST['employment_form'] : null;
    $employment_stage = ($employment_status === 'Employed') ? $_POST['employment_stage'] : null;

    $check_email = $conn->prepare("SELECT email FROM alumni WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $check_email->store_result();

    if ($check_email->num_rows > 0) {
        $message = "This email address is already registered.";
        $message_class = "alert-danger";
    } else {
        $stmt = $conn->prepare("INSERT INTO alumni (first_name, middle_name, last_name, birthday, email, contact_number, program_taken, tesda_certification, year_graduated, employment_status, employment_form, employment_stage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssisss", $first_name, $middle_name, $last_name, $birthday, $email, $contact_number, $program_taken, $tesda_certification, $year_graduated, $employment_status, $employment_form, $employment_stage);

        if ($stmt->execute()) {
            $message = "Registration successful! Thank you for updating your records.";
            $message_class = "alert-success";
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $message = "Something went wrong. Please try again.";
            $message_class = "alert-danger";
        }
        $stmt->close();
    }
    $check_email->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EARIST - SOP Alumni Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container mt-5">
    <div class="registration-wrapper">
        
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
            <h2 class="fw-bold tracking-tight" style="color: #0f172a;">EARIST - SOP Alumni Tracker</h2>
        </div>

        <div class="card shadow-sm p-4 p-md-5">
            <form action="register.php" method="POST" id="alumniForm">
                <h4>Registration</h4>
                <p class="text-muted">Please keep your academic and employment data profile up to date.</p>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <ul class="nav nav-pills mb-5 justify-content-start" id="formTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="personal-tab" data-bs-toggle="pill" data-bs-target="#personal-section" type="button" role="tab">1. Profile Details</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="work-tab" data-bs-toggle="pill" data-bs-target="#work-section" type="button" role="tab">2. Employment Profile</button>
                    </li>
                </ul>

                <div class="tab-content" id="formTabsContent">
                    
                    <div class="tab-pane fade show active" id="personal-section" role="tabpanel">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="first_name" class="form-label fw-medium">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label for="middle_name" class="form-label fw-medium">Middle Name</label>
                                <input type="text" id="middle_name" name="middle_name" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-4">
                                <label for="last_name" class="form-label fw-medium">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="birthday" class="form-label fw-medium">Date of Birth</label>
                            <input type="date" id="birthday" name="birthday" class="form-control" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-medium">Email Address</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contact_number" class="form-label fw-medium">Contact Number</label>
                                <input type="tel" id="contact_number" name="contact_number" class="form-control" placeholder="e.g., 09123456789" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="program_taken" class="form-label fw-medium">SOP Program Completed</label>
                            <select id="program_taken" name="program_taken" class="form-select" required>
                                <option value="" disabled selected>-- Select completed track --</option>
                                <option value="ADVANCE BAKING">ADVANCE BAKING</option>
                                <option value="AUTOMOTIVE SERVICING">AUTOMOTIVE SERVICING</option>
                                <option value="BARTENDING">BARTENDING</option>
                                <option value="BASIC COMPUTER">BASIC COMPUTER</option>
                                <option value="BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)">BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)</option>
                                <option value="BOOKKEEPING (Section 1)">BOOKKEEPING (Section 1)</option>
                                <option value="BREAD AND PASTRY PRODUCTION">BREAD AND PASTRY PRODUCTION</option>
                                <option value="COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)">COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)</option>
                                <option value="COMPUTER PROGRAMMING">COMPUTER PROGRAMMING</option>
                                <option value="COMPUTER SYSTEM SERVICING">COMPUTER SYSTEM SERVICING</option>
                                <option value="COOKERY">COOKERY</option>
                                <option value="ELECTRICAL INSTALLATION AND MAINTENANCE">ELECTRICAL INSTALLATION AND MAINTENANCE</option>
                                <option value="EMERGENCY SERVICES">EMERGENCY SERVICES</option>
                                <option value="EVENTS MANAGEMENT">EVENTS MANAGEMENT</option>
                                <option value="FOOD AND BEVERAGE SERVICES">FOOD AND BEVERAGE SERVICES</option>
                                <option value="FOOD PROCESSING">FOOD PROCESSING</option>
                                <option value="GARMENTS AND FASHION DESIGN">GARMENTS AND FASHION DESIGN</option>
                                <option value="HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION">HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION</option>
                                <option value="MOTOR AND MOTOR CONTROL">MOTOR AND MOTOR CONTROL</option>
                                <option value="MOTORCYCLE AND SMALL ENGINE SERVICING">MOTORCYCLE AND SMALL ENGINE SERVICING</option>
                                <option value="REFLEXOLOGY / MASSAGE">REFLEXOLOGY / MASSAGE</option>
                                <option value="REFRIGERATION AND AIRCONDITIONING SERVICING">REFRIGERATION AND AIRCONDITIONING SERVICING</option>
                                <option value="SHIELDED METAL ARC WELDING">SHIELDED METAL ARC WELDING</option>
                                <option value="WEB PAGE DEVELOPMENT">WEB PAGE DEVELOPMENT</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="tesda_certification" class="form-label fw-medium">TESDA Certification Attained</label>
                            <input type="text" id="tesda_certification" name="tesda_certification" class="form-control" placeholder="e.g., NCII, NCIII, or leave empty if none">
                        </div>

                        <div class="mb-5">
                            <label for="year_graduated" class="form-label fw-medium">Year Graduated</label>
                            <input type="number" id="year_graduated" name="year_graduated" class="form-control" min="1950" max="2026" placeholder="e.g., 2024" required>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-primary btn-md" onclick="switchTab('work-tab')">Continue &rarr;</button>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="work-section" role="tabpanel">
                        
                        <div class="mb-4">
                            <label for="employment_status" class="form-label fw-medium">Current Status</label>
                            <select id="employment_status" name="employment_status" class="form-select" onchange="toggleEmploymentFields()" required>
                                <option value="" disabled selected>-- Choose Answer --</option>
                                <option value="Employed">Employed</option>
                                <option value="Unemployed">Unemployed</option>
                            </select>
                        </div>

                        <div id="conditional-work-fields" style="display: none;">
                            
                            <div class="mb-4">
                                <label for="employment_form" class="form-label fw-medium">Form of Employment</label>
                                <select id="employment_form" name="employment_form" class="form-select">
                                    <option value="" disabled selected>-- Select Type --</option>
                                    <option value="Government">Government</option>
                                    <option value="Private">Private</option>
                                    <option value="Freelancer">Freelancer</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="employment_stage" class="form-label fw-medium">Operational Arena Scope</label>
                                <select id="employment_stage" name="employment_stage" class="form-select">
                                    <option value="" disabled selected>-- Select Location --</option>
                                    <option value="Local">Local</option>
                                    <option value="Abroad">Abroad</option>
                                </select>
                            </div>

                        </div>

                        <div class="d-flex justify-content-between mt-5 pt-3 border-top">
                            <button type="button" class="btn btn-secondary btn-md" onclick="switchTab('personal-tab')">&larr; Back</button>
                            <button type="submit" class="btn btn-success btn-md px-4">Submit</button>
                        </div>
                    </div>

                </div>
            </form>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function switchTab(tabId) {
        var triggerEl = document.querySelector('#' + tabId);
        // FIX: Explicitly create a new instance using the constructor if one doesn't exist
        var tabInstance = bootstrap.Tab.getInstance(triggerEl) || new bootstrap.Tab(triggerEl);
        tabInstance.show();
    }

    function toggleEmploymentFields() {
        const status = document.getElementById('employment_status').value;
        const workContainer = document.getElementById('conditional-work-fields');
        const formInput = document.getElementById('employment_form');
        const stageInput = document.getElementById('employment_stage');

        if (status === 'Employed') {
            workContainer.style.display = 'block';
            formInput.setAttribute('required', 'required');
            stageInput.setAttribute('required', 'required');
        } else {
            workContainer.style.display = 'none';
            formInput.removeAttribute('required');
            stageInput.removeAttribute('required');
            formInput.selectedIndex = 0;
            stageInput.selectedIndex = 0;
        }
    }
</script>
</body>
</html>