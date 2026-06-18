<?php
require_once 'db.php';

// Capture Filter Parameters via GET
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_program = isset($_GET['filter_program']) ? trim($_GET['filter_program']) : '';
$filter_year = isset($_GET['filter_year']) ? trim($_GET['filter_year']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$filter_form = isset($_GET['filter_form']) ? trim($_GET['filter_form']) : '';
$filter_stage = isset($_GET['filter_stage']) ? trim($_GET['filter_stage']) : '';

// Assemble filter logic dynamically
$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)";
    $search_param = "%" . $search . "%";
    array_push($params, $search_param, $search_param, $search_param, $search_param);
    $types .= "ssss";
}
if ($filter_program !== '') {
    $where_clauses[] = "program_taken = ?";
    array_push($params, $filter_program);
    $types .= "s";
}
if ($filter_year !== '') {
    $where_clauses[] = "year_graduated = ?";
    array_push($params, $filter_year);
    $types .= "s";
}
if ($filter_status !== '') {
    $where_clauses[] = "employment_status = ?";
    array_push($params, $filter_status);
    $types .= "s";
}
if ($filter_form !== '') {
    $where_clauses[] = "employment_form = ?";
    array_push($params, $filter_form);
    $types .= "s";
}
if ($filter_stage !== '') {
    $where_clauses[] = "employment_stage = ?";
    array_push($params, $filter_stage);
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

$sql = "SELECT * FROM alumni WHERE $where_sql ORDER BY registration_date DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$alumni_list = $stmt->get_result();

if ($alumni_list->num_rows > 0): 
    while ($row = $alumni_list->fetch_assoc()): ?>
        <tr>
            <td class="ps-4 fw-bold text-dark">
                <?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name'] . ' ' . $row['middle_name']); ?>
            </td>
            <td>
                <span class="d-block small text-dark fw-medium"><?php echo htmlspecialchars($row['email']); ?></span>
                <span class="small text-muted"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($row['contact_number']); ?></span>
            </td>
            <td>
                <span class="fw-semibold text-secondary text-truncate d-inline-block" style="max-width:240px;" title="<?php echo htmlspecialchars($row['program_taken']); ?>">
                    <?php echo htmlspecialchars($row['program_taken']); ?>
                </span>
            </td>
            <td>
                <span class="badge bg-light text-dark border fw-bold px-2.5 py-1.5"><?php echo htmlspecialchars($row['year_graduated']); ?></span>
            </td>
            <td>
                <?php echo !empty($row['tesda_certification']) ? '<span class="badge bg-dark text-white rounded-pill px-2">' . htmlspecialchars($row['tesda_certification']) . '</span>' : '<span class="text-muted small">None</span>'; ?>
            </td>
            <td>
                <span class="badge px-3 py-2 rounded-pill <?php echo ($row['employment_status'] === 'Employed') ? 'badge-employed' : 'badge-unemployed'; ?>">
                    <?php echo $row['employment_status']; ?>
                </span>
            </td>
            <!-- Separated Column 1: Employment Form -->
            <td>
                <?php if ($row['employment_status'] === 'Employed'): ?>
                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($row['employment_form']); ?></span>
                <?php else: ?>
                    <span class="text-muted small">-</span>
                <?php endif; ?>
            </td>
            <!-- Separated Column 2: Employment Arena Scope -->
            <td>
                <?php if ($row['employment_status'] === 'Employed'): ?>
                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 rounded small fw-medium"><?php echo htmlspecialchars($row['employment_stage']); ?></span>
                <?php else: ?>
                    <span class="text-muted small">-</span>
                <?php endif; ?>
            </td>
            <td class="text-center pe-4">
                <a href="dashboard.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm px-3" onclick="return confirm('Purge this record completely from structural memory databases?')"><i class="bi bi-trash3 me-1"></i>Delete</a>
            </td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="9" class="text-center py-5 text-muted">
            <i class="bi bi-folder-x display-5 d-block text-muted opacity-50 mb-3"></i>
            No structural alumni tracking entries matched your criteria constraints.
        </td>
    </tr>
<?php endif; ?>