<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

// Authentication Guard
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Handle Record Deletion Action Safely
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // First remove associated program logs to prevent foreign key issues
    $del_prog = $conn->prepare("DELETE FROM alumni_programs WHERE alumni_id = ?");
    $del_prog->bind_param("i", $delete_id);
    $del_prog->execute();
    $del_prog->close();

    $del_stmt = $conn->prepare("DELETE FROM alumni WHERE id = ?");
    $del_stmt->bind_param("i", $delete_id);
    $del_stmt->execute();
    $del_stmt->close();
    header("Location: dashboard.php?msg=deleted");
    exit;
}

// Capture Filter Parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_program = isset($_GET['filter_program']) ? trim($_GET['filter_program']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$filter_form = isset($_GET['filter_form']) ? trim($_GET['filter_form']) : '';
$filter_stage = isset($_GET['filter_stage']) ? trim($_GET['filter_stage']) : '';
$filter_year = isset($_GET['filter_year']) ? trim($_GET['filter_year']) : '';

// FETCH: Fetch distinct years from the correct table (alumni_programs)
$years_query = $conn->query("SELECT DISTINCT year_graduated FROM alumni_programs WHERE year_graduated IS NOT NULL AND year_graduated != '' ORDER BY year_graduated DESC");
$distinct_years = [];
while ($y_row = $years_query->fetch_assoc()) {
    $distinct_years[] = $y_row['year_graduated'];
}

// Assemble filter logic dynamically
$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(a.first_name LIKE ? OR a.last_name LIKE ? OR a.username LIKE ? OR a.email LIKE ? OR a.contact_number LIKE ?)";
    $search_param = "%" . $search . "%";
    array_push($params, $search_param, $search_param, $search_param, $search_param, $search_param);
    $types .= "sssss";
}
if ($filter_program !== '') {
    $where_clauses[] = "ap.program_taken = ?";
    array_push($params, $filter_program);
    $types .= "s";
}
if ($filter_status !== '') {
    $where_clauses[] = "a.employment_status = ?";
    array_push($params, $filter_status);
    $types .= "s";
}
if ($filter_form !== '') {
    $where_clauses[] = "a.employment_form = ?";
    array_push($params, $filter_form);
    $types .= "s";
}
if ($filter_stage !== '') {
    $where_clauses[] = "a.employment_stage = ?";
    array_push($params, $filter_stage);
    $types .= "s";
}
if ($filter_year !== '') {
    $where_clauses[] = "ap.year_graduated = ?";
    array_push($params, $filter_year);
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Dynamic Filter-Aware Counters (Using JOINs)
$stmt_total = $conn->prepare("SELECT COUNT(DISTINCT a.id) as count FROM alumni a LEFT JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE $where_sql");
if (!empty($params)) {
    $stmt_total->bind_param($types, ...$params);
}
$stmt_total->execute();
$total_alumni = $stmt_total->get_result()->fetch_assoc()['count'];

$stmt_emp = $conn->prepare("SELECT COUNT(DISTINCT a.id) as count FROM alumni a LEFT JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE a.employment_status = 'Employed' AND $where_sql");
if (!empty($params)) {
    $stmt_emp->bind_param($types, ...$params);
}
$stmt_emp->execute();
$total_employed = $stmt_emp->get_result()->fetch_assoc()['count'];

$stmt_unemp = $conn->prepare("SELECT COUNT(DISTINCT a.id) as count FROM alumni a LEFT JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE a.employment_status = 'Unemployed' AND $where_sql");
if (!empty($params)) {
    $stmt_unemp->bind_param($types, ...$params);
}
$stmt_unemp->execute();
$total_unemployed = $stmt_unemp->get_result()->fetch_assoc()['count'];

// Primary Table SQL Query Execution (Added structural selection logic for explicit columns)
$sql = "SELECT a.*, 
        GROUP_CONCAT(ap.program_taken SEPARATOR '||') as programs, 
        GROUP_CONCAT(COALESCE(ap.year_graduated, '-') SEPARATOR '||') as years, 
        GROUP_CONCAT(COALESCE(ap.tesda_certification, 'None') SEPARATOR '||') as certifications,
        GROUP_CONCAT(COALESCE(ap.certificate_path, '') SEPARATOR '||') as certificate_files
        FROM alumni a 
        LEFT JOIN alumni_programs ap ON a.id = ap.alumni_id 
        WHERE $where_sql 
        GROUP BY a.id 
        ORDER BY a.registration_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$alumni_list = $stmt->get_result();

// Prepare Chart Data: Registration Metrics by Programs
$chart_programs = [];
$chart_program_counts = [];
$stmt_p_chart = $conn->prepare("SELECT ap.program_taken, COUNT(DISTINCT a.id) as count FROM alumni a INNER JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE $where_sql GROUP BY ap.program_taken LIMIT 8");
if (!empty($params)) {
    $stmt_p_chart->bind_param($types, ...$params);
}
$stmt_p_chart->execute();
$program_chart_query = $stmt_p_chart->get_result();
while ($p_row = $program_chart_query->fetch_assoc()) {
    if (!empty($p_row['program_taken'])) {
        $chart_programs[] = $p_row['program_taken'];
        $chart_program_counts[] = $p_row['count'];
    }
}

// Prepare Chart Data: Graduate Volume over consecutive active timeline years
$timeline_years = [];
$timeline_counts = [];
$stmt_t_chart = $conn->prepare("SELECT ap.year_graduated, COUNT(DISTINCT a.id) as count FROM alumni a INNER JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE ap.year_graduated IS NOT NULL AND ap.year_graduated != '' AND $where_sql GROUP BY ap.year_graduated ORDER BY ap.year_graduated ASC");
if (!empty($params)) {
    $stmt_t_chart->bind_param($types, ...$params);
}
$stmt_t_chart->execute();
$timeline_chart_query = $stmt_t_chart->get_result();
while ($t_row = $timeline_chart_query->fetch_assoc()) {
    $timeline_years[] = $t_row['year_graduated'];
    $timeline_counts[] = $t_row['count'];
}

// Prepare Chart Data: TESDA Certification Ratios
$stmt_tesda = $conn->prepare("SELECT SUM(CASE WHEN ap.tesda_certification IS NOT NULL AND ap.tesda_certification != '' AND ap.tesda_certification != 'None' THEN 1 ELSE 0 END) as certified, SUM(CASE WHEN ap.tesda_certification IS NULL OR ap.tesda_certification = '' OR ap.tesda_certification = 'None' THEN 1 ELSE 0 END) as uncertified FROM alumni a LEFT JOIN alumni_programs ap ON a.id = ap.alumni_id WHERE $where_sql");
if (!empty($params)) {
    $stmt_tesda->bind_param($types, ...$params);
}
$stmt_tesda->execute();
$tesda_data = $stmt_tesda->get_result()->fetch_assoc();
$tesda_certified = $tesda_data['certified'] ?? 0;
$tesda_uncertified = $tesda_data['uncertified'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOP Tracking Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .badge-employed {
            background-color: #dcfce7;
            color: #166534;
        }

        .badge-unemployed {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .metric-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
        }

        .metric-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
        }
        
        .bg-crimson-header {
            background-color: #991b1b !important;
        }

        .hover-opacity:hover {
            opacity: 0.85;
            transition: opacity 0.2s;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-crimson-header shadow-sm py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="#">
                <img src="img/earist.png" alt="earist-logo" style="height: 40px; width: auto;"
                    class="d-inline-block align-top">
                <img src="img/sop.png" alt="sop-logo" style="height: 40px; width: auto;"
                    class="d-inline-block align-top me-1">
                EARIST - SOP Alumni Tracker
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="navbar-text text-white d-none d-md-inline">Welcome,
                    <strong><?php echo htmlspecialchars($_SESSION['admin_user'] ?? 'Admin'); ?></strong></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm fw-bold px-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid p-4">

        <ul class="nav nav-tabs dashboard-tabs border-bottom mb-4" id="dashboardTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link text-secondary <?php echo empty($_GET) || (isset($_GET['analytics_view'])) ? 'active' : ''; ?>"
                    id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview-content" type="button" role="tab">
                    <i class="bi bi-graph-up-arrow me-2"></i>Analytics & Overview
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link text-secondary <?php echo (!empty($_GET) && !isset($_GET['analytics_view'])) ? 'active' : ''; ?>"
                    id="records-tab" data-bs-toggle="tab" data-bs-target="#records-content" type="button" role="tab">
                    <i class="bi bi-table me-2"></i>Alumni Registry (<?php echo $alumni_list->num_rows; ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="dashboardTabsContent">

            <div class="tab-pane fade <?php echo empty($_GET) || (isset($_GET['analytics_view'])) ? 'show active' : ''; ?>"
                id="overview-content" role="tabpanel">

                <div class="card table-card shadow-sm border-0 mb-4 bg-white p-3">
                    <form method="GET" action="dashboard.php" class="row g-2 align-items-end">
                        <input type="hidden" name="analytics_view" value="1">
                        <div class="col-xl-5 col-md-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Filter Program Metrics</label>
                            <select name="filter_program" class="form-select form-select-sm filter-select"
                                onchange="this.form.submit()">
                                <option value="">-- All Program Tracks --</option>
                                <option value="ADVANCE BAKING" <?php if ($filter_program == 'ADVANCE BAKING') echo 'selected'; ?>>ADVANCE BAKING</option>
                                <option value="AUTOMOTIVE SERVICING" <?php if ($filter_program == 'AUTOMOTIVE SERVICING') echo 'selected'; ?>>AUTOMOTIVE SERVICING</option>
                                <option value="BARTENDING" <?php if ($filter_program == 'BARTENDING') echo 'selected'; ?>>BARTENDING</option>
                                <option value="BASIC COMPUTER" <?php if ($filter_program == 'BASIC COMPUTER') echo 'selected'; ?>>BASIC COMPUTER</option>
                                <option value="BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)" <?php if ($filter_program == 'BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)') echo 'selected'; ?>>BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)</option>
                                <option value="BOOKKEEPING (Section 1)" <?php if ($filter_program == 'BOOKKEEPING (Section 1)') echo 'selected'; ?>>BOOKKEEPING (Section 1)</option>
                                <option value="BREAD AND PASTRY PRODUCTION" <?php if ($filter_program == 'BREAD AND PASTRY PRODUCTION') echo 'selected'; ?>>BREAD AND PASTRY PRODUCTION</option>
                                <option value="COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)" <?php if ($filter_program == 'COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)') echo 'selected'; ?>>COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)</option>
                                <option value="COMPUTER PROGRAMMING" <?php if ($filter_program == 'COMPUTER PROGRAMMING') echo 'selected'; ?>>COMPUTER PROGRAMMING</option>
                                <option value="COMPUTER SYSTEM SERVICING" <?php if ($filter_program == 'COMPUTER SYSTEM SERVICING') echo 'selected'; ?>>COMPUTER SYSTEM SERVICING</option>
                                <option value="COOKERY" <?php if ($filter_program == 'COOKERY') echo 'selected'; ?>>COOKERY</option>
                                <option value="ELECTRICAL INSTALLATION AND MAINTENANCE" <?php if ($filter_program == 'ELECTRICAL INSTALLATION AND MAINTENANCE') echo 'selected'; ?>>ELECTRICAL INSTALLATION AND MAINTENANCE</option>
                                <option value="EMERGENCY SERVICES" <?php if ($filter_program == 'EMERGENCY SERVICES') echo 'selected'; ?>>EMERGENCY SERVICES</option>
                                <option value="EVENTS MANAGEMENT" <?php if ($filter_program == 'EVENTS MANAGEMENT') echo 'selected'; ?>>EVENTS MANAGEMENT</option>
                                <option value="FOOD AND BEVERAGE SERVICES" <?php if ($filter_program == 'FOOD AND BEVERAGE SERVICES') echo 'selected'; ?>>FOOD AND BEVERAGE SERVICES</option>
                                <option value="FOOD PROCESSING" <?php if ($filter_program == 'FOOD PROCESSING') echo 'selected'; ?>>FOOD PROCESSING</option>
                                <option value="GARMENTS AND fASHION DESIGN" <?php if ($filter_program == 'GARMENTS AND FASHION DESIGN') echo 'selected'; ?>>GARMENTS AND FASHION DESIGN</option>
                                <option value="HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION" <?php if ($filter_program == 'HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION') echo 'selected'; ?>>HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION</option>
                                <option value="MOTOR AND MOTOR CONTROL" <?php if ($filter_program == 'MOTOR AND MOTOR CONTROL') echo 'selected'; ?>>MOTOR AND MOTOR CONTROL</option>
                                <option value="MOTORCYCLE AND SMALL ENGINE SERVICING" <?php if ($filter_program == 'MOTORCYCLE AND SMALL ENGINE SERVICING') echo 'selected'; ?>>MOTORCYCLE AND SMALL ENGINE SERVICING</option>
                                <option value="REFLEXOLOGY / MASSAGE" <?php if ($filter_program == 'REFLEXOLOGY / MASSAGE') echo 'selected'; ?>>REFLEXOLOGY / MASSAGE</option>
                                <option value="REFRIGERATION AND AIRCONDITIONING SERVICING" <?php if ($filter_program == 'REFRIGERATION AND AIRCONDITIONING SERVICING') echo 'selected'; ?>>REFRIGERATION AND AIRCONDITIONING SERVICING</option>
                                <option value="SHIELDED METAL ARC WELDING" <?php if ($filter_program == 'SHIELDED METAL ARC WELDING') echo 'selected'; ?>>SHIELDED METAL ARC WELDING</option>
                                <option value="WEB PAGE DEVELOPMENT" <?php if ($filter_program == 'WEB PAGE DEVELOPMENT') echo 'selected'; ?>>WEB PAGE DEVELOPMENT</option>
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-8">
                            <label class="form-label small fw-semibold text-muted mb-1">Filter Batch Year</label>
                            <select name="filter_year" class="form-select form-select-sm filter-select"
                                onchange="this.form.submit()">
                                <option value="">-- All Graduation Years --</option>
                                <?php foreach ($distinct_years as $year): ?>
                                    <option value="<?php echo htmlspecialchars($year); ?>" <?php if ($filter_year == $year) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($year); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-xl-4 col-md-2 col-sm-4 d-flex justify-content-end">
                            <a href="dashboard.php?analytics_view=1"
                                class="btn btn-sm btn-outline-danger w-100 fw-medium"><i
                                    class="bi bi-trash3 me-1"></i>Reset Analytical Filters</a>
                        </div>
                    </form>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card metric-card shadow-sm p-4 position-relative overflow-hidden">
                            <div class="small text-uppercase tracking-wider text-muted fw-semibold">Filtered Registry Focus Count</div>
                            <div class="metric-value mt-2"><?php echo $total_alumni; ?></div>
                            <i class="bi bi-people position-absolute text-light opacity-25"
                                style="font-size: 4rem; right: 1.5rem; bottom: 0.5rem;"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card metric-card shadow-sm p-4 position-relative overflow-hidden">
                            <div class="small text-uppercase tracking-wider text-muted fw-semibold"
                                style="color: #166534 !important;">Employed Graduates</div>
                            <div class="metric-value mt-2 text-success"><?php echo $total_employed; ?></div>
                            <i class="bi bi-briefcase position-absolute text-light opacity-25"
                                style="font-size: 4rem; right: 1.5rem; bottom: 0.5rem;"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card metric-card shadow-sm p-4 position-relative overflow-hidden">
                            <div class="small text-uppercase tracking-wider text-muted fw-semibold"
                                style="color: #991b1b !important;">Unemployed Graduates</div>
                            <div class="metric-value mt-2 text-danger"><?php echo $total_unemployed; ?></div>
                            <i class="bi bi-exclamation-circle position-absolute text-light opacity-25"
                                style="font-size: 4rem; right: 1.5rem; bottom: 0.5rem;"></i>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-xl-8">
                        <div class="card metric-card shadow-sm p-4">
                            <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-bar-chart-steps me-2"></i>Registration Metrics by SOP Program Tracks</h6>
                            <div style="height: 320px; position: relative;">
                                <canvas id="programBarChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4">
                        <div class="card metric-card shadow-sm p-4">
                            <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-pie-chart me-2"></i>Employment Ratio</h6>
                            <div style="height: 320px; position: relative;">
                                <canvas id="employmentPieChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-7">
                        <div class="card metric-card shadow-sm p-4">
                            <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-graph-up me-2"></i>Graduation Density Production Timeline Trend</h6>
                            <div style="height: 300px; position: relative;">
                                <canvas id="gradTimelineChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-5">
                        <div class="card metric-card shadow-sm p-4">
                            <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-award me-2"></i>TESDA Certification Status Distribution</h6>
                            <div style="height: 300px; position: relative;">
                                <canvas id="tesdaBarChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade <?php echo (!empty($_GET) && !isset($_GET['analytics_view'])) ? 'show active' : ''; ?>"
                id="records-content" role="tabpanel">

                <div class="card table-card shadow-sm border-0 mb-3 bg-white p-3">
                    <form id="filterForm" class="row g-2 align-items-end">
                        <div class="col-xl-2 col-md-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Search Identity</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                                    class="form-control filter-select" placeholder="Name, Email, Username...">
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Academic Track</label>
                            <select name="filter_program" class="form-select form-select-sm filter-select">
                                <option value="">-- All Programs Tracks --</option>
                                <option value="ADVANCE BAKING" <?php if ($filter_program == 'ADVANCE BAKING') echo 'selected'; ?>>ADVANCE BAKING</option>
                                <option value="AUTOMOTIVE SERVICING" <?php if ($filter_program == 'AUTOMOTIVE SERVICING') echo 'selected'; ?>>AUTOMOTIVE SERVICING</option>
                                <option value="BARTENDING" <?php if ($filter_program == 'BARTENDING') echo 'selected'; ?>>BARTENDING</option>
                                <option value="BASIC COMPUTER" <?php if ($filter_program == 'BASIC COMPUTER') echo 'selected'; ?>>BASIC COMPUTER</option>
                                <option value="BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)" <?php if ($filter_program == 'BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)') echo 'selected'; ?>>BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)</option>
                                <option value="BOOKKEEPING (Section 1)" <?php if ($filter_program == 'BOOKKEEPING (Section 1)') echo 'selected'; ?>>BOOKKEEPING (Section 1)</option>
                                <option value="BREAD AND PASTRY PRODUCTION" <?php if ($filter_program == 'BREAD AND PASTRY PRODUCTION') echo 'selected'; ?>>BREAD AND PASTRY PRODUCTION</option>
                                <option value="COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)" <?php if ($filter_program == 'COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)') echo 'selected'; ?>>COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)</option>
                                <option value="COMPUTER PROGRAMMING" <?php if ($filter_program == 'COMPUTER PROGRAMMING') echo 'selected'; ?>>COMPUTER PROGRAMMING</option>
                                <option value="COMPUTER SYSTEM SERVICING" <?php if ($filter_program == 'COMPUTER SYSTEM SERVICING') echo 'selected'; ?>>COMPUTER SYSTEM SERVICING</option>
                                <option value="COOKERY" <?php if ($filter_program == 'COOKERY') echo 'selected'; ?>>COOKERY</option>
                                <option value="ELECTRICAL INSTALLATION AND MAINTENANCE" <?php if ($filter_program == 'ELECTRICAL INSTALLATION AND MAINTENANCE') echo 'selected'; ?>>ELECTRICAL INSTALLATION AND MAINTENANCE</option>
                                <option value="EMERGENCY SERVICES" <?php if ($filter_program == 'EMERGENCY SERVICES') echo 'selected'; ?>>EMERGENCY SERVICES</option>
                                <option value="EVENTS MANAGEMENT" <?php if ($filter_program == 'EVENTS MANAGEMENT') echo 'selected'; ?>>EVENTS MANAGEMENT</option>
                                <option value="FOOD AND BEVERAGE SERVICES" <?php if ($filter_program == 'FOOD AND BEVERAGE SERVICES') echo 'selected'; ?>>FOOD AND BEVERAGE SERVICES</option>
                                <option value="FOOD PROCESSING" <?php if ($filter_program == 'FOOD PROCESSING') echo 'selected'; ?>>FOOD PROCESSING</option>
                                <option value="GARMENTS AND FASHION DESIGN" <?php if ($filter_program == 'GARMENTS AND FASHION DESIGN') echo 'selected'; ?>>GARMENTS AND FASHION DESIGN</option>
                                <option value="HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION" <?php if ($filter_program == 'HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION') echo 'selected'; ?>>HOUSEHOLD SERVICES / HOUSEKEEPING W/ HOTEL OPERATION</option>
                                <option value="MOTOR AND MOTOR CONTROL" <?php if ($filter_program == 'MOTOR AND MOTOR CONTROL') echo 'selected'; ?>>MOTOR AND MOTOR CONTROL</option>
                                <option value="MOTORCYCLE AND SMALL ENGINE SERVICING" <?php if ($filter_program == 'MOTORCYCLE AND SMALL ENGINE SERVICING') echo 'selected'; ?>>MOTORCYCLE AND SMALL ENGINE SERVICING</option>
                                <option value="REFLEXOLOGY / MASSAGE" <?php if ($filter_program == 'REFLEXOLOGY / MASSAGE') echo 'selected'; ?>>REFLEXOLOGY / MASSAGE</option>
                                <option value="REFRIGERATION AND AIRCONDITIONING SERVICING" <?php if ($filter_program == 'REFRIGERATION AND AIRCONDITIONING SERVICING') echo 'selected'; ?>>REFRIGERATION AND AIRCONDITIONING SERVICING</option>
                                <option value="SHIELDED METAL ARC WELDING" <?php if ($filter_program == 'SHIELDED METAL ARC WELDING') echo 'selected'; ?>>SHIELDED METAL ARC WELDING</option>
                                <option value="WEB PAGE DEVELOPMENT" <?php if ($filter_program == 'WEB PAGE DEVELOPMENT') echo 'selected'; ?>>WEB PAGE DEVELOPMENT</option>
                            </select>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Graduation Year</label>
                            <select name="filter_year" class="form-select form-select-sm filter-select">
                                <option value="">-- All Years --</option>
                                <?php foreach ($distinct_years as $year): ?>
                                    <option value="<?php echo htmlspecialchars($year); ?>" <?php if ($filter_year == $year) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($year); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                            <select name="filter_status" class="form-select form-select-sm filter-select">
                                <option value="">-- All Status --</option>
                                <option value="Employed" <?php if ($filter_status == 'Employed') echo 'selected'; ?>>Employed</option>
                                <option value="Unemployed" <?php if ($filter_status == 'Unemployed') echo 'selected'; ?>>Unemployed</option>
                            </select>
                        </div>
                        <div class="col-xl-1 col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Form</label>
                            <select name="filter_form" class="form-select form-select-sm filter-select">
                                <option value="">-- All --</option>
                                <option value="Government" <?php if ($filter_form == 'Government') echo 'selected'; ?>>Government</option>
                                <option value="Private" <?php if ($filter_form == 'Private') echo 'selected'; ?>>Private</option>
                                <option value="Freelancer" <?php if ($filter_form == 'Freelancer') echo 'selected'; ?>>Freelance</option>
                            </select>
                        </div>
                        <div class="col-xl-1 col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Stage</label>
                            <select name="filter_stage" class="form-select form-select-sm filter-select">
                                <option value="">-- All --</option>
                                <option value="Local" <?php if ($filter_stage == 'Local') echo 'selected'; ?>>Local</option>
                                <option value="Abroad" <?php if ($filter_stage == 'Abroad') echo 'selected'; ?>>Abroad</option>
                            </select>
                        </div>
                        <div class="col-xl-1 col-12 d-flex gap-1 justify-content-end">
                            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary flex-fill"
                                title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                            <button type="button" id="filterBtn" class="d-none">Filter</button>
                        </div>
                    </form>
                </div>

                <div class="card table-card shadow-sm border-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-4">Full Name Profile</th>
                                    <th>Email / Contact Address</th>
                                    <th>Testimonial</th>
                                    <th>Program(s) Completed</th>
                                    <th>Year(s)</th>
                                    <th>TESDA</th>
                                    <th>Status</th>
                                    <th>Form</th>
                                    <th>Stage</th>
                                    <th class="text-center pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody id="alumniTableBody">
                                <?php if ($alumni_list->num_rows > 0): ?>
                                    <?php while ($row = $alumni_list->fetch_assoc()): ?>
                                        <tr>
                                            <td class="ps-4 d-flex align-items-center gap-3">
                                                <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                                    <img src="<?php echo htmlspecialchars($row['image_path']); ?>"
                                                        class="rounded-circle object-fit-cover border"
                                                        style="width: 40px; height: 40px;" alt="avatar">
                                                <?php else: ?>
                                                    <div class="bg-light border text-secondary rounded-circle d-flex align-items-center justify-content-center"
                                                        style="width: 40px; height: 40px;">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <span class="fw-bold text-dark d-block">
                                                        <?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name'] . ' ' . $row['middle_name']); ?>
                                                    </span>
                                                    <small class="text-muted fw-medium">@<?php echo htmlspecialchars($row['username'] ?? 'username'); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="d-block small text-dark fw-medium"><?php echo htmlspecialchars($row['email']); ?></span>
                                                <span class="small text-muted"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($row['contact_number']); ?></span>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['testimonial'])): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-primary px-2 py-1 rounded view-testimonial-btn"
                                                            data-alumni-name="<?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>"
                                                            data-testimonial="<?php echo htmlspecialchars($row['testimonial']); ?>"
                                                            style="font-size: 0.8rem;">
                                                        View Message
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted small fst-italic">No statement</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-2" style="max-width: 250px;">
                                                    <?php
                                                    if (!empty($row['programs'])):
                                                        $programs_array = explode('||', $row['programs']);
                                                        foreach ($programs_array as $prog): ?>
                                                            <div style="height: 28px;" class="d-flex align-items-center">
                                                                <span class="text-truncate text-dark fw-medium small bg-light border rounded px-2 py-0.5 w-100"
                                                                    title="<?php echo htmlspecialchars($prog); ?>">
                                                                    <?php echo htmlspecialchars($prog); ?>
                                                                </span>
                                                            </div>
                                                        <?php endforeach;
                                                    else: ?>
                                                        <span class="text-muted small">No tracks logged</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-2">
                                                    <?php
                                                    if (!empty($row['years'])):
                                                        $years_array = explode('||', $row['years']);
                                                        foreach ($years_array as $yr): ?>
                                                            <div style="height: 28px;" class="d-flex align-items-center">
                                                                <span class="badge bg-light text-dark border fw-bold px-2 py-1"><?php echo htmlspecialchars($yr); ?></span>
                                                            </div>
                                                        <?php endforeach;
                                                    else: ?>
                                                        <div style="height: 28px;" class="d-flex align-items-center">
                                                            <span class="text-muted small">-</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-2">
                                                    <?php
                                                    if (!empty($row['certifications'])):
                                                        $cert_array = explode('||', $row['certifications']);
                                                        $files_array = !empty($row['certificate_files']) ? explode('||', $row['certificate_files']) : [];
                                                        
                                                        foreach ($cert_array as $index => $cert):
                                                            $cert = trim($cert);
                                                            $associated_file = isset($files_array[$index]) ? trim($files_array[$index]) : '';
                                                            ?>
                                                            <div style="height: 28px;" class="d-flex align-items-center">
                                                                <?php if (!empty($cert) && $cert !== 'None' && $cert !== '-'): ?>
                                                                    <?php if (!empty($associated_file) && file_exists($associated_file)): ?>
                                                                        <button type="button" 
                                                                                class="btn p-0 border-0 align-baseline view-cert-btn"
                                                                                data-cert-url="<?php echo htmlspecialchars($associated_file); ?>"
                                                                                data-cert-title="<?php echo htmlspecialchars($cert); ?>">
                                                                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 small hover-opacity" style="cursor: pointer;">
                                                                                <?php echo htmlspecialchars($cert); ?>
                                                                            </span>
                                                                        </button>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary text-white rounded-pill px-2 py-1 small">
                                                                            <?php echo htmlspecialchars($cert); ?>
                                                                        </span>
                                                                    <?php endif; ?>
                                                                <?php else: ?>
                                                                    <span class="text-muted small opacity-50 ps-2">—</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endforeach;
                                                    else: ?>
                                                        <div style="height: 28px;" class="d-flex align-items-center">
                                                            <span class="text-muted small">None</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge px-3 py-2 rounded-pill <?php echo ($row['employment_status'] === 'Employed') ? 'badge-employed' : 'badge-unemployed'; ?>">
                                                    <?php echo $row['employment_status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['employment_status'] === 'Employed'): ?>
                                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($row['employment_form']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['employment_status'] === 'Employed'): ?>
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 rounded small fw-medium"><?php echo htmlspecialchars($row['employment_stage']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center pe-4">
                                                <a href="dashboard.php?delete_id=<?php echo $row['id']; ?>"
                                                    class="btn btn-outline-danger btn-sm px-3"
                                                    onclick="return confirm('Purge this record completely from structural memory databases?')"><i
                                                        class="bi bi-trash3 me-1"></i>Delete</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-5 text-muted">
                                            <i class="bi bi-folder-x display-5 d-block text-muted opacity-50 mb-3"></i>
                                            No structural alumni tracking entries matched your criteria constraints.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL FRAMEWORK: ALUMNI TESTIMONIAL VIEWER -->
    <div class="modal fade" id="testimonialViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark" id="testimonialModalLabel"><i class="bi bi-chat-quote text-danger me-2"></i>Alumni Testimonial Statement</h5>
                </div>
                <div class="modal-body p-4">
                    <p id="testimonialModalContent" class="text-secondary lh-lg fs-6 border-start border-3 border-danger ps-3 fst-italic" style="white-space: pre-wrap;"></p>
                </div>
                <div class="modal-footer bg-light border-top-0 py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL FRAMEWORK: TESDA CERTIFICATE ARCHIVE DOCUMENT PREVIEWER -->
    <div class="modal fade" id="certificatePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark" id="certModalLabel"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Attached Certificate Verification Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center bg-dark d-flex align-items-center justify-content-center" style="min-height: 500px;">
                    <div id="certModalViewport" class="w-100 h-100"></div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <a id="certModalExternalLink" href="#" target="_blank" class="btn btn-outline-dark btn-sm fw-medium">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open in New Tab
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctxBar = document.getElementById('programBarChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_programs); ?>,
                datasets: [{
                    label: 'Enrolled Records Count',
                    data: <?php echo json_encode($chart_program_counts); ?>,
                    backgroundColor: '#991B1B',
                    borderRadius: 6,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { display: false } }
            }
        });

        const ctxPie = document.getElementById('employmentPieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['Employed', 'Unemployed'],
                datasets: [{
                    data: [<?php echo $total_employed; ?>, <?php echo $total_unemployed; ?>],
                    backgroundColor: ['#166534', '#991B1B'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        const ctxLine = document.getElementById('gradTimelineChart').getContext('2d');
        new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($timeline_years); ?>,
                datasets: [{
                    label: 'Total Graduates Tracked',
                    data: <?php echo json_encode($timeline_counts); ?>,
                    borderColor: '#0f172a',
                    backgroundColor: 'rgba(15, 23, 42, 0.08)',
                    fill: true,
                    tension: 0.25,
                    borderWidth: 3,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        const ctxTesda = document.getElementById('tesdaBarChart').getContext('2d');
        new Chart(ctxTesda, {
            type: 'bar',
            data: {
                labels: ['Certified TESDA Certificate Holder', 'No TESDA Record'],
                datasets: [{
                    data: [<?php echo $tesda_certified; ?>, <?php echo $tesda_uncertified; ?>],
                    backgroundColor: ['#0284c7', '#64748b'],
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const filterForm = document.getElementById("filterForm");
            const filterBtn = document.getElementById("filterBtn");
            const tableBody = document.getElementById("alumniTableBody");

            function processFilters() {
                const formData = new FormData(filterForm);
                const searchParams = new URLSearchParams(formData).toString();

                tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-5">
                    <div class="spinner-border text-danger spinner-border-sm me-2" role="status"></div>
                    <span class="text-muted">Filtering record sets...</span>
                </td>
            </tr>`;

                fetch("fetch_alumni.php?" + searchParams)
                    .then(response => response.text())
                    .then(htmlOutput => {
                        tableBody.innerHTML = htmlOutput;
                    })
                    .catch(error => {
                        console.error("Data pipeline mismatch Error:", error);
                        tableBody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-4">Failed to process live filters. Please retry.</td></tr>`;
                    });
            }

            if (filterForm) {
                const selectFilters = filterForm.querySelectorAll("select");
                selectFilters.forEach(selectElement => {
                    selectElement.addEventListener("change", processFilters);
                });

                const inputSearch = filterForm.querySelector('input[name="search"]');
                let typingTimer;
                inputSearch.addEventListener("input", function () {
                    clearTimeout(typingTimer);
                    typingTimer = setTimeout(processFilters, 300);
                });

                filterForm.querySelector('a[href="dashboard.php"]').addEventListener("click", function (e) {
                    e.preventDefault();
                    filterForm.reset();
                    processFilters();
                });
            }

            // --- Dynamic Delegation Modal Binding Handlers ---
            const textModal = new bootstrap.Modal(document.getElementById('testimonialViewModal'));
            const previewModal = new bootstrap.Modal(document.getElementById('certificatePreviewModal'));

            document.body.addEventListener('click', function (event) {
                // Handle testimonial button triggers
                const tBtn = event.target.closest('.view-testimonial-btn');
                if (tBtn) {
                    const alumniName = tBtn.getAttribute('data-alumni-name');
                    const messageText = tBtn.getAttribute('data-testimonial');
                    
                    document.getElementById('testimonialModalLabel').innerHTML = `From: ${alumniName}`;
                    document.getElementById('testimonialModalContent').textContent = messageText;
                    textModal.show();
                    return;
                }

                // Handle certificate attachment preview triggers
                const cBtn = event.target.closest('.view-cert-btn');
                if (cBtn) {
                    const fileUrl = cBtn.getAttribute('data-cert-url');
                    const certTitle = cBtn.getAttribute('data-cert-title');
                    const fileExtension = fileUrl.split('.').pop().toLowerCase();
                    
                    document.getElementById('certModalLabel').innerHTML = `<i class="bi bi-file-earmark-check text-danger me-2"></i>Validation Proof: ${certTitle}`;
                    document.getElementById('certModalExternalLink').setAttribute('href', fileUrl);
                    
                    const viewport = document.getElementById('certModalViewport');
                    viewport.innerHTML = '';
                    
                    if (fileExtension === 'pdf') {
                        viewport.innerHTML = `<iframe src="${fileUrl}" class="w-100 border-0" style="height: 500px;"></iframe>`;
                    } else {
                        viewport.innerHTML = `<img src="${fileUrl}" alt="TESDA Certificate View" class="img-fluid object-fit-contain p-2" style="max-height: 500px;">`;
                    }
                    previewModal.show();
                }
            });
        });
    </script>
</body>

</html>