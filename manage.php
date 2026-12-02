<?php
// Start or resume the session and block unauthenticated access to the admin dashboard
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Load database configuration settings
require_once("settings.php");

// Connect to MySQL and stop execution with a safe message if connection fails
$conn = @mysqli_connect($host, $user, $pwd, $sql_db);
if (!$conn) {
    die("<p>Database connection failure: " . htmlspecialchars(mysqli_connect_error()) . "</p>");
}

$feedback_msg = "";
$error_msg = "";

// Whitelist allowed sort columns to prevent SQL injection in the ORDER BY clause
$allowed_sorts = [
    "eoi_number"   => "EOI Number",
    "job_ref_num"  => "Job Reference",
    "first_name"   => "First Name",
    "last_name"    => "Last Name",
    "status"       => "Status",
    "suburb_town"  => "Suburb/Town",
    "state"        => "State"
];

// Whitelist allowed EOI status values
$allowed_statuses = ["New", "Current", "Final"];

// Fall back to default sort field if the requested sort key is missing or invalid
$sort_field = (isset($_GET['sort']) && array_key_exists($_GET['sort'], $allowed_sorts))
    ? $_GET['sort']
    : "eoi_number";

// Read and sanitize GET filter inputs
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : "all";
$job_ref_filter = isset($_GET['job_ref']) ? trim($_GET['job_ref']) : "";
$first_name_filter = isset($_GET['first_name']) ? trim($_GET['first_name']) : "";
$last_name_filter = isset($_GET['last_name']) ? trim($_GET['last_name']) : "";

// Handle POST actions: delete EOIs by job reference or update a single EOI's status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = isset($_POST['action']) ? $_POST['action'] : "";

    if ($action === "delete_by_job") {
        $del_job_ref = isset($_POST['del_job_ref']) ? trim($_POST['del_job_ref']) : "";
        if ($del_job_ref === "") {
            $error_msg = "Please enter a Job Reference Number to delete EOIs.";
        } else {
            // Use a prepared statement to delete all EOIs matching the given job reference
            $del_stmt = mysqli_prepare($conn, "DELETE FROM `eoi` WHERE `job_ref_num` = ?");
            mysqli_stmt_bind_param($del_stmt, "s", $del_job_ref);
            if (mysqli_stmt_execute($del_stmt)) {
                $affected = mysqli_stmt_affected_rows($del_stmt);
                $feedback_msg = "Deleted {$affected} EOI record(s) with Job Reference: " . htmlspecialchars($del_job_ref) . ".";
            } else {
                $error_msg = "Failed to delete EOIs.";
            }
            mysqli_stmt_close($del_stmt);
        }
    } elseif ($action === "update_status") {
        $eoi_num = isset($_POST['eoi_number']) ? (int)$_POST['eoi_number'] : 0;
        $new_status = isset($_POST['status']) ? trim($_POST['status']) : "";

        // Validate EOI number and ensure status is one of the allowed values
        if ($eoi_num <= 0 || !in_array($new_status, $allowed_statuses, true)) {
            $error_msg = "Invalid EOI number or status value.";
        } else {
            // Update status for the specific EOI record using bound parameters
            $upd_stmt = mysqli_prepare($conn, "UPDATE `eoi` SET `status` = ? WHERE `eoi_number` = ?");
            mysqli_stmt_bind_param($upd_stmt, "si", $new_status, $eoi_num);
            if (mysqli_stmt_execute($upd_stmt)) {
                $feedback_msg = "Updated EOI #{$eoi_num} status to " . htmlspecialchars($new_status) . ".";
            } else {
                $error_msg = "Failed to update EOI status.";
            }
            mysqli_stmt_close($upd_stmt);
        }
    }
}

// Build SELECT query dynamically based on filter criteria while collecting bound parameters
$sql = "SELECT * FROM `eoi`";
$params = [];
$types = "";

if ($filter_type === "job_ref" && $job_ref_filter !== "") {
    $sql .= " WHERE `job_ref_num` LIKE ?";
    $params[] = "%" . $job_ref_filter . "%";
    $types .= "s";
} elseif ($filter_type === "applicant") {
    $conditions = [];
    if ($first_name_filter !== "") {
        $conditions[] = "`first_name` LIKE ?";
        $params[] = "%" . $first_name_filter . "%";
        $types .= "s";
    }
    if ($last_name_filter !== "") {
        $conditions[] = "`last_name` LIKE ?";
        $params[] = "%" . $last_name_filter . "%";
        $types .= "s";
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
}

// Append the whitelisted sort column safely
$sql .= " ORDER BY `" . $sort_field . "` ASC";

// Prepare and execute the query with bound parameters when filters are active
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Render shared page header and navigation
require_once("header.inc");
?>

<main>
    <h1>EOI Management Dashboard</h1>
    <p>
        Logged in as <strong><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'admin'); ?></strong> |
        <a href="logout.php">Logout</a>
    </p>

    <!-- Display feedback or error messages from POST actions -->
    <?php if ($feedback_msg !== ""): ?>
        <p style="color: #15803d; font-weight: bold;"><?php echo $feedback_msg; ?></p>
    <?php endif; ?>

    <?php if ($error_msg !== ""): ?>
        <p style="color: #b91c1c; font-weight: bold;"><?php echo htmlspecialchars($error_msg); ?></p>
    <?php endif; ?>

    <section>
        <h2>Query &amp; Filter EOIs</h2>

        <!-- 1. List all EOIs with sort field selection -->
        <form method="GET" action="manage.php">
            <input type="hidden" name="filter_type" value="all">
            <p>
                <label for="sort_all">Sort field:</label>
                <select id="sort_all" name="sort">
                    <?php foreach ($allowed_sorts as $col => $label): ?>
                        <option value="<?php echo htmlspecialchars($col); ?>" <?php echo ($sort_field === $col) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button_submit">List All EOIs</button>
            </p>
        </form>

        <!-- 2. Filter EOIs by Job Reference Number -->
        <form method="GET" action="manage.php">
            <input type="hidden" name="filter_type" value="job_ref">
            <p>
                <label for="job_ref">Job Reference Number:</label>
                <input type="text" id="job_ref" name="job_ref" value="<?php echo htmlspecialchars($job_ref_filter); ?>" placeholder="e.g. SCM01">
                <label for="sort_job">Sort by:</label>
                <select id="sort_job" name="sort">
                    <?php foreach ($allowed_sorts as $col => $label): ?>
                        <option value="<?php echo htmlspecialchars($col); ?>" <?php echo ($sort_field === $col) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button_submit">List by Job Reference</button>
            </p>
        </form>

        <!-- 3. Search EOIs by applicant first name, last name, or both -->
        <form method="GET" action="manage.php">
            <input type="hidden" name="filter_type" value="applicant">
            <p>
                <label for="first_name">First Name:</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name_filter); ?>">
                <label for="last_name">Last Name:</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name_filter); ?>">
                <label for="sort_name">Sort by:</label>
                <select id="sort_name" name="sort">
                    <?php foreach ($allowed_sorts as $col => $label): ?>
                        <option value="<?php echo htmlspecialchars($col); ?>" <?php echo ($sort_field === $col) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button_submit">Search by Applicant Name</button>
            </p>
        </form>

        <!-- 4. Delete all EOIs matching a given Job Reference Number -->
        <form method="POST" action="manage.php">
            <input type="hidden" name="action" value="delete_by_job">
            <p>
                <label for="del_job_ref">Delete All EOIs by Job Reference:</label>
                <input type="text" id="del_job_ref" name="del_job_ref" placeholder="e.g. SCM01">
                <button type="submit" class="button_submit">Delete EOIs</button>
            </p>
        </form>
    </section>

    <section>
        <h2>EOI Records</h2>
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>EOI #</th>
                        <th>Job Ref</th>
                        <th>Applicant</th>
                        <th>DOB</th>
                        <th>Gender</th>
                        <th>Address</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Skills</th>
                        <th>Status &amp; Update</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Render each matching EOI row and escape values to prevent XSS -->
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['eoi_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['job_ref_num']); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['dob']); ?></td>
                            <td><?php echo htmlspecialchars($row['gender']); ?></td>
                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row['street_address'] . ", " . $row['suburb_town'] . ", " . $row['state'] . " " . $row['postcode']
                                );
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['phone_num']); ?></td>
                            <td>
                                <?php
                                echo htmlspecialchars($row['skills']);
                                if (!empty($row['other_skills'])) {
                                    echo " (" . htmlspecialchars($row['other_skills']) . ")";
                                }
                                ?>
                            </td>
                            <td>
                                <!-- 5. Update status for an individual EOI record -->
                                <form method="POST" action="manage.php">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="eoi_number" value="<?php echo (int)$row['eoi_number']; ?>">
                                    <select name="status" aria-label="EOI Status">
                                        <?php foreach ($allowed_statuses as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo ($row['status'] === $st) ? "selected" : ""; ?>>
                                                <?php echo $st; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No EOI records found matching the current criteria.</p>
        <?php endif; ?>
    </section>
</main>

<?php
// Close prepared statement, database connection, and render shared footer
mysqli_stmt_close($stmt);
mysqli_close($conn);
require_once("footer.inc");
?>