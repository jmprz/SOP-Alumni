<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

// Authentication Guard
if (empty($_SESSION['alumni_logged_in'])) {
    header("Location: login.php");
    exit;
}

$alumni_id = $_SESSION['alumni_id'];
$message = "";
$message_class = "";

// Fetch current account info first to have access to clean naming parameters
$profile_stmt = $conn->prepare("SELECT * FROM alumni WHERE id = ?");
$profile_stmt->bind_param("i", $alumni_id);
$profile_stmt->execute();
$user_profile = $profile_stmt->get_result()->fetch_assoc();
$profile_stmt->close();

// 1. Process Profile Updates (Employment Details & Profile Picture Modals)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {

    // ACTION: General Employment Update
    if ($_POST['action'] === 'update_employment') {
        $status = $_POST['employment_status'];
        $form = ($status === 'Employed') ? $_POST['employment_form'] : null;
        $stage = ($status === 'Employed') ? $_POST['employment_stage'] : null;

        $stmt = $conn->prepare("UPDATE alumni SET employment_status = ?, employment_form = ?, employment_stage = ? WHERE id = ?");
        $stmt->bind_param("sssi", $status, $form, $stage, $alumni_id);
        if ($stmt->execute()) {
            $message = "Employment profile updated successfully!";
            $message_class = "alert-success";
        } else {
            $message = "Failed to update employment details.";
            $message_class = "alert-danger";
        }
        $stmt->close();

        // Refresh local details view
        header("Location: alumni_profile.php?msg=updated");
        exit;
    }

    // ACTION: Update Testimonial Text Entry
    if ($_POST['action'] === 'update_testimonial') {
        $testimonial = isset($_POST['testimonial']) ? trim($_POST['testimonial']) : null;

        $stmt = $conn->prepare("UPDATE alumni SET testimonial = ? WHERE id = ?");
        $stmt->bind_param("si", $testimonial, $alumni_id);
        if ($stmt->execute()) {
            header("Location: alumni_profile.php?msg=testimonial_saved");
        } else {
            header("Location: alumni_profile.php?err=testimonial_failed");
        }
        $stmt->close();
        exit;
    }

    // ACTION: Upload Image Profile Modal Form
    if ($_POST['action'] === 'upload_photo') {
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_image']['tmp_name'];
            $file_name = $_FILES['profile_image']['name'];
            $file_size = $_FILES['profile_image']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_extensions = ['jpg', 'jpeg', 'png'];

            if (!in_array($file_ext, $allowed_extensions)) {
                header("Location: alumni_profile.php?err=invalid_type");
                exit;
            } elseif ($file_size > 2 * 1024 * 1024) { // 2MB Limit
                header("Location: alumni_profile.php?err=large_file");
                exit;
            } else {
                // 1. Sanitize both Last Name and First Name (Uppercase, alphanumeric only)
                $clean_last = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $user_profile['last_name']));
                $clean_first = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $user_profile['first_name']));

                // 2. Combine to build your exact folder structure rule (e.g., "1_CRUZ_JAMES")
                $user_folder = $alumni_id . "_" . $clean_last . "_" . $clean_first;

                // 3. Point to the dedicated profile subfolder path
                $target_dir = "uploads/profile/" . $user_folder . "/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                // 4. Construct the unique profile image file name using a timestamp
                $new_filename = "profile_" . time() . "." . $file_ext;
                $target_file = $target_dir . $new_filename;

                // 5. Move the uploaded file and clear up stale profile assets
                if (move_uploaded_file($file_tmp, $target_file)) {
                    // Delete old image from server if it exists to keep storage clean
                    if (!empty($user_profile['image_path']) && file_exists($user_profile['image_path'])) {
                        unlink($user_profile['image_path']);
                    }

                    $stmt = $conn->prepare("UPDATE alumni SET image_path = ? WHERE id = ?");
                    $stmt->bind_param("si", $target_file, $alumni_id);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: alumni_profile.php?msg=photo_saved");
                    exit;
                }
            }
        }
        header("Location: alumni_profile.php?err=upload_failed");
        exit;
    }

    // ACTION: Delete Existing Avatar Picture
    if ($_POST['action'] === 'delete_photo') {
        if (!empty($user_profile['image_path']) && file_exists($user_profile['image_path'])) {
            unlink($user_profile['image_path']);
        }
        $stmt = $conn->prepare("UPDATE alumni SET image_path = NULL WHERE id = ?");
        $stmt->bind_param("i", $alumni_id);
        $stmt->execute();
        $stmt->close();
        header("Location: alumni_profile.php?msg=photo_deleted");
        exit;
    }

    // ACTION: Add a New Program Record Entry WITH Certificate Upload Proof
    if ($_POST['action'] === 'add_program') {
        $program = $_POST['program_taken'];
        $tesda = trim($_POST['tesda_certification']);
        $year = intval($_POST['year_graduated']);
        $cert_path = null;

        // Process Certificate Upload if provided
        if (isset($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['certificate_file']['tmp_name'];
            $file_name = $_FILES['certificate_file']['name'];
            $file_size = $_FILES['certificate_file']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

            if (!in_array($file_ext, $allowed_extensions)) {
                header("Location: alumni_profile.php?err=invalid_cert_type");
                exit;
            } elseif ($file_size > 5 * 1024 * 1024) { // 5MB limit
                header("Location: alumni_profile.php?err=large_cert_file");
                exit;
            } else {
                // 1. Sanitize name parts (Uppercase, alphanumeric only)
                $clean_last = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $user_profile['last_name']));
                $clean_first = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $user_profile['first_name']));

                // 2. Base Unique Folder (e.g., "24_CRUZ_JAMES")
                $user_folder = $alumni_id . "_" . $clean_last . "_" . $clean_first;

                // 3. Year Folder
                $clean_year = intval($_POST['year_graduated']);

                // 4. Program Folder (Converts spaces/special characters to underscores)
                $clean_program = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', str_replace(' ', '_', $program)));
                $clean_program = preg_replace('/__+/', '_', trim($clean_program, '_'));

                // 5. Build the complete nested path: uploads/certificates/24_CRUZ_JAMES/2026/COMPUTER_SYSTEM_SERVICING/
                $target_dir = "uploads/certificates/" . $user_folder . "/" . $clean_year . "/" . $clean_program . "/";

                // Recursively construct all folders down the tree branch if they don't exist
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                // 6. Give the certificate file a clean, standardized, unique file name
                $new_filename = "CERT_" . $clean_last . "_" . time() . "." . $file_ext;
                $target_file = $target_dir . $new_filename;

                // 7. Move file and save final path destination string
                if (move_uploaded_file($file_tmp, $target_file)) {
                    $cert_path = $target_file;
                }
            }
        }

        if (!empty($program) && $year > 0) {
            // Note: Ensure your 'alumni_programs' table has a 'certificate_path' column (VARCHAR)
            $stmt = $conn->prepare("INSERT INTO alumni_programs (alumni_id, program_taken, tesda_certification, year_graduated, certificate_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issis", $alumni_id, $program, $tesda, $year, $cert_path);
            $stmt->execute();
            $stmt->close();
            header("Location: alumni_profile.php?msg=program_added");
            exit;
        }
    }
}

// Handle GET program deletes (Deletes file attachments safely too)
if (isset($_GET['delete_program_id'])) {
    $prog_id = intval($_GET['delete_program_id']);

    // Fetch certificate path first to clear file space
    $file_stmt = $conn->prepare("SELECT certificate_path FROM alumni_programs WHERE id = ? AND alumni_id = ?");
    $file_stmt->bind_param("ii", $prog_id, $alumni_id);
    $file_stmt->execute();
    $file_row = $file_stmt->get_result()->fetch_assoc();
    $file_stmt->close();

    if (!empty($file_row['certificate_path']) && file_exists($file_row['certificate_path'])) {
        unlink($file_row['certificate_path']);
    }

    $del_stmt = $conn->prepare("DELETE FROM alumni_programs WHERE id = ? AND alumni_id = ?");
    $del_stmt->bind_param("ii", $prog_id, $alumni_id);
    $del_stmt->execute();
    $del_stmt->close();
    header("Location: alumni_profile.php?msg=program_deleted");
    exit;
}

// Alerts URL Handler
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'updated') {
        $message = "Employment profile updated successfully!";
        $message_class = "alert-success";
    }
    if ($_GET['msg'] === 'photo_saved') {
        $message = "Profile picture updated successfully!";
        $message_class = "alert-success";
    }
    if ($_GET['msg'] === 'photo_deleted') {
        $message = "Profile picture removed successfully.";
        $message_class = "alert-success";
    }
    if ($_GET['msg'] === 'program_added') {
        $message = "Academic record track added successfully.";
        $message_class = "alert-success";
    }
    if ($_GET['msg'] === 'program_deleted') {
        $message = "Academic record track removed.";
        $message_class = "alert-success";
    }
    if ($_GET['msg'] === 'testimonial_saved') {
        $message = "Your testimonial was updated successfully!";
        $message_class = "alert-success";
    }
}
if (isset($_GET['err'])) {
    if ($_GET['err'] === 'invalid_type') {
        $message = "Invalid file type. Use JPG or PNG only.";
        $message_class = "alert-danger";
    }
    if ($_GET['err'] === 'large_file') {
        $message = "File is too large. Maximum size limit is 2MB.";
        $message_class = "alert-danger";
    }
    if ($_GET['err'] === 'upload_failed') {
        $message = "File failed to process. Try again.";
        $message_class = "alert-danger";
    }
    if ($_GET['err'] === 'invalid_cert_type') {
        $message = "Invalid file attachment. Certificates must be JPG, PNG, or PDF.";
        $message_class = "alert-danger";
    }
    if ($_GET['err'] === 'large_cert_file') {
        $message = "Certificate document is too large. Max allowed threshold size is 5MB.";
        $message_class = "alert-danger";
    }
}

// Fetch up-to-date query states again if values changed
$profile_stmt = $conn->prepare("SELECT * FROM alumni WHERE id = ?");
$profile_stmt->bind_param("i", $alumni_id);
$profile_stmt->execute();
$user_profile = $profile_stmt->get_result()->fetch_assoc();
$profile_stmt->close();

// Fetch courses
$programs_stmt = $conn->prepare("SELECT * FROM alumni_programs WHERE alumni_id = ? ORDER BY year_graduated DESC");
$programs_stmt->bind_param("i", $alumni_id);
$programs_stmt->execute();
$programs_history = $programs_stmt->get_result();
$programs_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumnus Profile Settings</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .avatar-container {
            position: relative;
            width: 130px;
            height: 130px;
            margin: 0 auto;
            cursor: pointer;
        }

        .avatar-hover-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 130px;
            height: 130px;
            background: rgba(15, 23, 42, 0.7);
            border-radius: 50%;
            opacity: 0;
            transition: opacity 0.2s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .avatar-container:hover .avatar-hover-overlay {
            opacity: 1;
        }

        .bg-crimson-header {
            background-color: var(--primary-color, #800000) !important;
        }

        .card {
            border: none;
            border-radius: 12px;
        }

        .btn-edit-pill {
            padding: 0.35rem 0.85rem;
            font-size: 0.8rem;
            border-radius: 50rem;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-crimson-header shadow-sm py-3 mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="#">
                <img src="img/earist.png" alt="logo" style="height: 35px; width: auto;">
                <img src="img/sop.png" alt="logo" style="height: 35px; width: auto;">
                Alumni Dashboard
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="navbar-text text-white d-none d-md-inline">Welcome,
                    <strong><?php echo htmlspecialchars($_SESSION['alumni_name']); ?></strong></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm fw-bold px-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $message_class; ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- LEFT COLUMN: ACCOUNT PROFILE SUMMARY -->
            <div class="col-lg-4">
                <div class="card shadow-sm p-4 mb-4 bg-white text-center">
                    <div class="avatar-container mb-3" data-bs-toggle="modal" data-bs-target="#photoUploadModal"
                        title="Click to change profile picture">
                        <?php if (!empty($user_profile['image_path']) && file_exists($user_profile['image_path'])): ?>
                            <img src="<?php echo htmlspecialchars($user_profile['image_path']); ?>" alt="Profile Picture"
                                class="rounded-circle object-fit-cover border shadow-sm"
                                style="width: 130px; height: 130px;">
                        <?php else: ?>
                            <div class="bg-light text-secondary rounded-circle d-flex align-items-center justify-content-center border shadow-sm mx-auto"
                                style="width: 130px; height: 130px;">
                                <i class="bi bi-person-fill" style="font-size: 4.5rem; color: #cbd5e1;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="avatar-hover-overlay">
                            <div class="text-center">
                                <i class="bi bi-camera-fill fs-5 d-block mb-1"></i>
                                <span>Change Photo</span>
                            </div>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark mb-1">
                        <?php echo htmlspecialchars($user_profile['first_name'] . ' ' . $user_profile['middle_name'] . ' ' . $user_profile['last_name']); ?>
                    </h5>
                    <p class="text-muted small mb-3">@<?php echo htmlspecialchars($user_profile['username']); ?></p>

                    <div class="text-start border-top pt-3 mt-2">
                        <div class="mb-2 small"><strong>Email:</strong> <span
                                class="text-muted"><?php echo htmlspecialchars($user_profile['email']); ?></span></div>
                        <div class="mb-2 small"><strong>Contact:</strong> <span
                                class="text-muted"><?php echo htmlspecialchars($user_profile['contact_number']); ?></span>
                        </div>
                        <div class="mb-3 small"><strong>Birth Date:</strong> <span
                                class="text-muted"><?php echo htmlspecialchars($user_profile['birthday']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- INTEGRATED BIO: DYNAMIC TESTIMONIAL CONFIGURATION -->
                <div class="card shadow-sm p-4 bg-white mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark m-0"><i class="bi bi-star text-danger me-2"></i>Testimonial</h6>
                        <?php if (empty($user_profile['testimonial'])): ?>
                            <button class="btn btn-success btn-edit-pill" style="font-size: 0.8rem;" data-bs-toggle="modal"
                                data-bs-target="#testimonialModal">
                                <i class="bi bi-plus-circle me-1"></i>Add
                            </button>
                        <?php else: ?>
                            <button class="btn btn-outline-danger btn-edit-pill" style="font-size: 0.8rem;"
                                data-bs-toggle="modal" data-bs-target="#testimonialModal">
                                <i class="bi bi-pencil-square me-1"></i>Edit
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="text-start border-top pt-3 mt-2">
                        <?php if (!empty($user_profile['testimonial'])): ?>
                            <p class="text-dark small fst-italic mb-0 bg-light p-2 rounded" style="line-height: 1.4;">
                                "<?php echo htmlspecialchars($user_profile['testimonial']); ?>"
                            </p>
                        <?php else: ?>
                            <p
                                class="text-muted small mb-0 fst-italic text-center py-2 bg-light rounded border border-dashed">
                                No testimonial shared yet. Click add to display yours!
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- EMPLOYMENT DISPLAY CARD -->
                <div class="card shadow-sm p-4 bg-white mb-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <h6 class="fw-bold text-dark m-0"><i class="bi bi-briefcase text-danger me-2"></i>Employment
                            Status</h6>
                        <button class="btn btn-outline-danger btn-edit-pill" data-bs-toggle="modal"
                            data-bs-target="#employmentModal">
                            <i class="bi bi-pencil-square me-1"></i>Edit
                        </button>
                    </div>
                    <div class="mb-2 small"><strong>Status:</strong>
                        <span
                            class="badge <?php echo ($user_profile['employment_status'] === 'Employed') ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo htmlspecialchars($user_profile['employment_status'] ?? 'Unspecified'); ?>
                        </span>
                    </div>
                    <?php if ($user_profile['employment_status'] === 'Employed'): ?>
                        <div class="mb-2 small"><strong>Sector Type:</strong> <span
                                class="text-muted"><?php echo htmlspecialchars($user_profile['employment_form']); ?></span>
                        </div>
                        <div class="mb-0 small"><strong>Scope Arena:</strong> <span
                                class="text-muted"><?php echo htmlspecialchars($user_profile['employment_stage']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT COLUMN: ACADEMIC HISTORY REGISTRY -->
            <div class="col-lg-8">
                <div class="card shadow-sm p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <h5 class="fw-bold text-dark m-0"><i class="bi bi-award text-danger me-2"></i>Registered
                            Programs</h5>
                        <button class="btn btn-primary btn-sm fw-semibold rounded-3 px-3" data-bs-toggle="modal"
                            data-bs-target="#addProgramModal">
                            <i class="bi bi-plus-circle me-1"></i>Add SOP Program
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Program Course Track</th>
                                    <th>TESDA Certification</th>
                                    <th>Year Graduated</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($programs_history->num_rows > 0): ?>
                                    <?php while ($row = $programs_history->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark small">
                                                <?php echo htmlspecialchars($row['program_taken']); ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['tesda_certification']) && $row['tesda_certification'] !== 'None'): ?>
                                                    <?php if (!empty($row['certificate_path']) && file_exists($row['certificate_path'])): ?>
                                                        <!-- Clickable Badge Button that triggers the dynamic Modal Viewer -->
                                                        <button type="button" class="btn p-0 border-0 align-baseline view-cert-btn"
                                                            data-cert-url="<?php echo htmlspecialchars($row['certificate_path']); ?>"
                                                            data-program-title="<?php echo htmlspecialchars($row['program_taken']); ?>"
                                                            title="Click to view certificate document">
                                                            <span
                                                                class="badge bg-primary hover-opacity"><?php echo htmlspecialchars($row['tesda_certification']); ?></span>
                                                        </button>
                                                    <?php else: ?>
                                                        <!-- Fallback plain badge if no document path exists yet -->
                                                        <span
                                                            class="badge bg-secondary"><?php echo htmlspecialchars($row['tesda_certification']); ?></span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong
                                                    class="text-secondary small"><?php echo $row['year_graduated']; ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <a href="alumni_profile.php?delete_program_id=<?php echo $row['id']; ?>"
                                                    class="btn btn-link link-danger btn-sm p-0 text-decoration-none fw-semibold"
                                                    onclick="return confirm('Remove this program log entries permanently?');">
                                                    <i class="bi bi-trash me-1"></i>Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4 small">No completed program
                                            courses added yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>


    <!-- ================= MODALS WORKBENCH LAYOUT ================= -->

    <!-- MODAL 1: EMPLOYMENT FORM ENTRY -->
    <div class="modal fade" id="employmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="fw-bold text-dark m-0">Update Employment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="alumni_profile.php" method="POST">
                    <div class="modal-body py-4">
                        <input type="hidden" name="action" value="update_employment">
                        <div class="mb-3">
                            <label class="form-label small fw-medium">Current Work Condition</label>
                            <select id="employment_status" name="employment_status" class="form-select text-dark"
                                onchange="toggleEmploymentFields()" required>
                                <option value="Employed" <?php echo ($user_profile['employment_status'] === 'Employed') ? 'selected' : ''; ?>>Employed</option>
                                <option value="Unemployed" <?php echo ($user_profile['employment_status'] === 'Unemployed') ? 'selected' : ''; ?>>Unemployed
                                </option>
                            </select>
                        </div>

                        <div id="conditional-work-fields"
                            style="display: <?php echo ($user_profile['employment_status'] === 'Employed') ? 'block' : 'none'; ?>;">
                            <div class="mb-3">
                                <label class="form-label small fw-medium">Form of Employment</label>
                                <select id="employment_form" name="employment_form" class="form-select text-dark">
                                    <option value="Government" <?php echo ($user_profile['employment_form'] === 'Government') ? 'selected' : ''; ?>>
                                        Government</option>
                                    <option value="Private" <?php echo ($user_profile['employment_form'] === 'Private') ? 'selected' : ''; ?>>Private</option>
                                    <option value="Freelancer" <?php echo ($user_profile['employment_form'] === 'Freelancer') ? 'selected' : ''; ?>>
                                        Freelancer</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-medium">Operational Arena Scope</label>
                                <select id="employment_stage" name="employment_stage" class="form-select text-dark">
                                    <option value="Local" <?php echo ($user_profile['employment_stage'] === 'Local') ? 'selected' : ''; ?>>Local</option>
                                    <option value="Abroad" <?php echo ($user_profile['employment_stage'] === 'Abroad') ? 'selected' : ''; ?>>Abroad</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light text-secondary btn-sm fw-medium px-3"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 shadow-sm">Save
                            Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: TESTIMONIAL FORM ENTRY -->
    <div class="modal fade" id="testimonialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="fw-bold text-dark m-0">SOP Impact Statement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="alumni_profile.php" method="POST">
                    <div class="modal-body py-4">
                        <input type="hidden" name="action" value="update_testimonial">
                        <div class="mb-0">
                            <label class="form-label small fw-semibold text-secondary mb-2" style="line-height: 1.4;">
                                How does SOP help you in your current job?
                            </label>
                            <textarea id="testimonial_input" name="testimonial" class="form-control text-dark small"
                                rows="4" maxlength="300"
                                placeholder="Share a short reflection on how your training translated into workplace success..."
                                style="resize: none; font-size: 0.9rem;"><?php echo htmlspecialchars($user_profile['testimonial'] ?? ''); ?></textarea>
                            <div class="text-end text-muted mt-1" style="font-size: 0.75rem;">
                                <span id="char_counter">0</span>/300 characters
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light text-secondary btn-sm fw-medium px-3"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 shadow-sm">Update
                            Statement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: ADD NEW PROGRAM COURSE RECORD WITH UPLOAD ATTACHMENT -->
    <div class="modal fade" id="addProgramModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="fw-bold text-dark m-0">Add SOP Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="alumni_profile.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body py-4 row g-3">
                        <input type="hidden" name="action" value="add_program">

                        <div class="col-12">
                            <label class="form-label small fw-medium">SOP Track / Program Course Title</label>
                            <select name="program_taken" class="form-select text-dark" required>
                                <option value="" disabled selected>-- Choose completed track option --</option>
                                <option value="ADV. BREAD AND PASTRY PRODUCTION">ADV. BREAD AND
                                    PASTRY PRODUCTION</option>
                                <option value="ADV. CULINARY ARTS">ADV. CULINARY ARTS</option>
                                <option value="ADVANCE BAKING">ADVANCE BAKING</option>
                                <option value="ADVANCE MOTOR CONTROL">ADVANCE MOTOR CONTROL</option>
                                <option value="AUTOMOTIVE GAS/DIESEL ENGINE REPAIR">AUTOMOTIVE GAS/DIESEL ENGINE REPAIR
                                </option>
                                <option value="AUTOMOTIVE SERVICING">AUTOMOTIVE SERVICING</option>
                                <option value="BAKING">BAKING</option>
                                <option value="BAKING AND FOOD PROCESSING">BAKING AND FOOD PROCESSING</option>
                                <option value="BARTENDING">BARTENDING</option>
                                <option value="BASIC ACCOUNTING AND ENTREPRENEURSHIP">BASIC ACCOUNTING AND
                                    ENTREPRENEURSHIP</option>
                                <option value="BASIC COMPUTER">BASIC COMPUTER</option>
                                <option value="BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)">BASIC
                                    COMPUTER-AIDED DESIGN & DRAFTING (Introduction)</option>
                                <option value="BOOKKEEPING">BOOKKEEPING</option>
                                <option value="BREAD AND PASTRY PRODUCTION">BREAD AND PASTRY PRODUCTION</option>
                                <option value="COMPUTER HARDWARE">COMPUTER HARDWARE</option>
                                <option value="COMPUTER PROGRAMMING">COMPUTER PROGRAMMING</option>
                                <option value="COMPUTER SYSTEM SERVICING">COMPUTER SYSTEM SERVICING</option>
                                <option value="COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)">COMPUTER-AIDED DESIGN w/
                                    APPLICATION (Advanced)</option>
                                <option value="COOKERY">COOKERY</option>
                                <option value="COSMETOLOGY">COSMETOLOGY</option>
                                <option value="CULINARY">CULINARY</option>
                                <option value="CULINARY ARTS">CULINARY ARTS</option>
                                <option value="DRAFTING WITH BASIC CAD">DRAFTING WITH BASIC CAD</option>
                                <option value="ELECTRICAL INSTALLATION AND MAINTENANCE">ELECTRICAL INSTALLATION AND
                                    MAINTENANCE</option>
                                <option value="ELECTRONICS TECHNOLOGY">ELECTRONICS TECHNOLOGY</option>
                                <option value="EMERGENCY SERVICES">EMERGENCY SERVICES</option>
                                <option value="EVENTS MANAGEMENT">EVENTS MANAGEMENT</option>
                                <option value="FOOD AND BEVERAGE SERVICES">FOOD AND BEVERAGE SERVICES</option>
                                <option value="FOOD PROCESSING">FOOD PROCESSING</option>
                                <option value="FOOD PROCESSING AND PRESERVATION">FOOD PROCESSING AND PRESERVATION
                                </option>
                                <option value="GARMENTS AND FASHION DESIGN">GARMENTS AND FASHION DESIGN</option>
                                <option value="HOUSEHOLD SERVICES/HOUSEKEEPING WITH HOTEL OPERATION">HOUSEHOLD
                                    SERVICES/HOUSEKEEPING WITH HOTEL OPERATION</option>
                                <option value="MACHINE SHOP PRACTICE">MACHINE SHOP PRACTICE</option>
                                <option value="MOTOR AND MOTOR CONTROL">MOTOR AND MOTOR CONTROL</option>
                                <option value="MOTORCYCLE AND SMALL ENGINE SERVICING">MOTORCYCLE AND SMALL ENGINE
                                    SERVICING</option>
                                <option value="REFLEXOLOGY / MASSAGE">REFLEXOLOGY / MASSAGE</option>
                                <option value="REFRIGERATION AND AIRCONDITIONING SERVICING">REFRIGERATION AND
                                    AIRCONDITIONING SERVICING</option>
                                <option value="SHIELDED METAL ARC WELDING">SHIELDED METAL ARC WELDING</option>
                                <option value="WER PAGE DEVELOPMENT">WER PAGE DEVELOPMENT</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-medium">TESDA Certification Earned</label>
                            <select id="tesdaCertSelect" name="tesda_certification" class="form-select text-dark"
                                required>
                                <option value="None" selected>None</option>
                                <option value="NCI">National Certificate I (NCI)</option>
                                <option value="NCII">National Certificate II (NCII)</option>
                                <option value="NCIII">National Certificate III (NCIII)</option>
                                <option value="NCIV">National Certificate IV (NCIV)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Year Graduated</label>
                            <input type="number" name="year_graduated" class="form-control" min="2000" max="2026"
                                placeholder="2024" required>
                        </div>

                        <div id="certUploadWrapper" class="col-12 mt-3" style="display: none;">
                            <label class="form-label small fw-semibold text-dark">Upload TESDA Certificate
                                (Proof Document)</label>
                            <input type="file" id="certFileInput" name="certificate_file"
                                class="form-control form-control-sm" accept=".jpg, .jpeg, .png, .pdf">
                            <div class="text-muted" style="font-size: 0.72rem; margin-top:3px;">Supported file variants:
                                JPG, PNG, or PDF format documents (Max size threshold: 5MB).</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light text-secondary btn-sm fw-medium px-3"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 shadow-sm">Add
                            Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 4: PROFILE PICTURE MANAGEMENT OVERLAY -->
    <div class="modal fade" id="photoUploadModal" tabindex="-1" aria-labelledby="photoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <h6 class="modal-title fw-bold text-dark" id="photoModalLabel">Profile Photo Settings</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center pt-3">
                    <div class="mb-4" id="previewContainer">
                        <?php if (!empty($user_profile['image_path']) && file_exists($user_profile['image_path'])): ?>
                            <img src="<?php echo htmlspecialchars($user_profile['image_path']); ?>" id="modalPreviewImg"
                                class="rounded-circle object-fit-cover border" style="width: 100px; height: 100px;"
                                alt="preview">
                        <?php else: ?>
                            <div id="modalDefaultAvatar"
                                class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto border"
                                style="width: 100px; height: 100px;">
                                <i class="bi bi-person text-muted fs-1"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form action="alumni_profile.php" method="POST" enctype="multipart/form-data" class="mb-2">
                        <input type="hidden" name="action" value="upload_photo">
                        <div class="mb-3">
                            <input type="file" id="profileImageInput" name="profile_image"
                                class="form-control form-control-sm" accept=".jpg, .jpeg, .png" required>
                            <div class="text-muted text-start mt-1" style="font-size: 0.7rem;">Allowed formats: JPG, PNG
                                (Max 2MB).</div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold shadow-sm"><i
                                class="bi bi-upload me-1"></i> Save Photo</button>
                    </form>

                    <?php if (!empty($user_profile['image_path']) && file_exists($user_profile['image_path'])): ?>
                        <form action="alumni_profile.php" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete your current photo?');">
                            <input type="hidden" name="action" value="delete_photo">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 mt-1 fw-medium"><i
                                    class="bi bi-trash3"></i> Delete Existing Photo</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- DYNAMIC CERTIFICATE VIEWER MODAL -->
    <div class="modal fade" id="viewCertificateModal" tabindex="-1" aria-labelledby="viewCertModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-dark" id="viewCertModalLabel">Certificate Viewer</h6>
                </div>
                <div class="modal-body p-0 text-center bg-light d-flex align-items-center justify-content-center"
                    style="min-height: 450px;">
                    <!-- Frame Wrapper container to switch between elements dynamically -->
                    <div id="canvasDocumentViewport" class="w-100 h-100"></div>
                </div>
                <div class="modal-footer py-2">
                    <a id="downloadCertExternalBtn" href="#" target="_blank"
                        class="btn btn-outline-dark btn-sm fw-medium">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open in New Tab
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEmploymentFields() {
            const status = document.getElementById('employment_status').value;
            const container = document.getElementById('conditional-work-fields');
            const formSelect = document.getElementById('employment_form');
            const stageSelect = document.getElementById('employment_stage');

            if (status === 'Employed') {
                container.style.display = 'block';
                formSelect.setAttribute('required', 'required');
                stageSelect.setAttribute('required', 'required');
            } else {
                container.style.display = 'none';
                formSelect.removeAttribute('required');
                stageSelect.removeAttribute('required');
            }
        }

        document.getElementById('profileImageInput').addEventListener('change', function (event) {
            const file = event.target.files[0];
            if (file) {
                if (!file.type.match('image.*')) {
                    alert('Please select an image file (JPG or PNG).');
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    const previewContainer = document.getElementById('previewContainer');
                    previewContainer.innerHTML = '';
                    const newImg = document.createElement('img');
                    newImg.src = e.target.result;
                    newImg.className = 'rounded-circle object-fit-cover border';
                    newImg.style.width = '100px';
                    newImg.style.height = '100px';
                    previewContainer.appendChild(newImg);
                };
                reader.readAsDataURL(file);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const testimonialInput = document.getElementById('testimonial_input');
            const charCounter = document.getElementById('char_counter');

            if (testimonialInput) {
                charCounter.textContent = testimonialInput.value.length;
                testimonialInput.addEventListener('input', function () {
                    charCounter.textContent = this.value.length;
                });
            }
            if (window.history.replaceState && window.location.search) {
                // Creates a clean URL version without the query variables (?msg=...)
                const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const tesdaSelect = document.getElementById('tesdaCertSelect');
            const uploadWrapper = document.getElementById('certUploadWrapper');
            const certInput = document.getElementById('certFileInput');

            if (tesdaSelect) {
                tesdaSelect.addEventListener('change', function () {
                    if (this.value !== 'None') {
                        // Show file selection and make it required since they selected a tier
                        uploadWrapper.style.display = 'block';
                        certInput.setAttribute('required', 'required');
                    } else {
                        // Hide file field and wipe out stale inputs if they change back to 'None'
                        uploadWrapper.style.display = 'none';
                        certInput.removeAttribute('required');
                        certInput.value = '';
                    }
                });
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const certButtons = document.querySelectorAll('.view-cert-btn');
            const certModalEl = document.getElementById('viewCertificateModal');

            if (certButtons.length > 0 && certModalEl) {
                const bsCertModal = new bootstrap.Modal(certModalEl);
                const viewport = document.getElementById('canvasDocumentViewport');
                const modalLabel = document.getElementById('viewCertModalLabel');
                const externalLink = document.getElementById('downloadCertExternalBtn');

                certButtons.forEach(button => {
                    button.addEventListener('click', function () {
                        const fileUrl = this.getAttribute('data-cert-url');
                        const trackTitle = this.getAttribute('data-program-title');
                        const fileExtension = fileUrl.split('.').pop().toLowerCase();

                        // Set dynamic descriptive text headers inside the modal 
                        modalLabel.textContent = `${trackTitle}`;
                        externalLink.setAttribute('href', fileUrl);

                        // Wipe any lingering file preview from the canvas container
                        viewport.innerHTML = '';

                        if (fileExtension === 'pdf') {
                            // Inject responsive PDF element wrapper context
                            viewport.innerHTML = `<iframe src="${fileUrl}" class="w-100 border-0" style="height: 500px;"></iframe>`;
                        } else {
                            // Inject responsive image element wrapper context
                            viewport.innerHTML = `<img src="${fileUrl}" alt="Certificate Proof" class="img-fluid object-fit-contain p-3" style="max-height: 500px;">`;
                        }

                        // Programmatically pop up the file viewer
                        bsCertModal.show();
                    });
                });
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>