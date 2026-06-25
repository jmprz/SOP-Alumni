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
if ($filter_year !== '') {
    $where_clauses[] = "ap.year_graduated = ?";
    array_push($params, $filter_year);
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

$where_sql = implode(" AND ", $where_clauses);

// Query structure safely combining program logs via multi-track concatenation strings (including certificate files)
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

if ($alumni_list->num_rows > 0):
    while ($row = $alumni_list->fetch_assoc()): ?>
        <tr>
            <!-- 1. Full Name Profile with @username update -->
            <td class="ps-4 d-flex align-items-center gap-3">
                <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                    <img src="<?php echo htmlspecialchars($row['image_path']); ?>" class="rounded-circle object-fit-cover border"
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

            <!-- 2. Email / Contact Address -->
            <td>
                <span class="d-block small text-dark fw-medium"><?php echo htmlspecialchars($row['email']); ?></span>
                <span class="small text-muted"><i
                        class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($row['contact_number']); ?></span>
            </td>

            <!-- 3. SOP Testimonial Bio interactive button update -->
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

          <!-- 4. Programs Completed -->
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

            <!-- 5. Year(s) -->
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

            <!-- 6. TESDA Certification Verification Document update -->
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

            <!-- 7. Status -->
            <td>
                <span
                    class="badge px-3 py-2 rounded-pill <?php echo ($row['employment_status'] === 'Employed') ? 'badge-employed' : 'badge-unemployed'; ?>">
                    <?php echo $row['employment_status']; ?>
                </span>
            </td>

            <!-- 8. Form -->
            <td>
                <?php if ($row['employment_status'] === 'Employed'): ?>
                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($row['employment_form']); ?></span>
                <?php else: ?>
                    <span class="text-muted small">-</span>
                <?php endif; ?>
            </td>

            <!-- 9. Stage -->
            <td>
                <?php if ($row['employment_status'] === 'Employed'): ?>
                    <span
                        class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 rounded small fw-medium"><?php echo htmlspecialchars($row['employment_stage']); ?></span>
                <?php else: ?>
                    <span class="text-muted small">-</span>
                <?php endif; ?>
            </td>

            <!-- 10. Action -->
            <td class="text-center pe-4">
                <a href="dashboard.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm px-3"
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