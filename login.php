<?php
session_start();
require_once("settings.php");

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: manage.php");
    exit();
}

$conn = @mysqli_connect($host, $user, $pwd, $sql_db);
if (!$conn) {
    die("<p>Database connection failure: " . htmlspecialchars(mysqli_connect_error()) . "</p>");
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `user` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$check_admin = mysqli_query($conn, "SELECT user_id, password FROM `user` WHERE username = 'admin' LIMIT 1");
if ($check_admin && mysqli_num_rows($check_admin) === 0) {
    $hashed_admin = password_hash("admin", PASSWORD_DEFAULT);
    $ins_stmt = mysqli_prepare($conn, "INSERT INTO `user` (`username`, `password`) VALUES ('admin', ?)");
    mysqli_stmt_bind_param($ins_stmt, "s", $hashed_admin);
    mysqli_stmt_execute($ins_stmt);
    mysqli_stmt_close($ins_stmt);
} elseif ($check_admin && $admin_row = mysqli_fetch_assoc($check_admin)) {
    if (!password_verify("admin", $admin_row['password'])) {
        $hashed_admin = password_hash("admin", PASSWORD_DEFAULT);
        $upd_stmt = mysqli_prepare($conn, "UPDATE `user` SET `password` = ? WHERE username = 'admin'");
        mysqli_stmt_bind_param($upd_stmt, "s", $hashed_admin);
        mysqli_stmt_execute($upd_stmt);
        mysqli_stmt_close($upd_stmt);
    }
}

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = isset($_POST['username']) ? trim($_POST['username']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    if ($username === "" || $password === "") {
        $error_msg = "Please enter both username and password.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, username, password FROM `user` WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $row['username'];
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                header("Location: manage.php");
                exit();
            }
        }
        $error_msg = "Invalid username or password.";
        mysqli_stmt_close($stmt);
    }
}

mysqli_close($conn);
require_once("header.inc");
?>

<main>
    <h1>HR Manager Login</h1>
    <section>
        <h2>Sign In</h2>
        <p>Enter your HR manager credentials to access the EOI management dashboard.</p>

        <?php if ($error_msg !== ""): ?>
            <p style="color: #b91c1c; font-weight: bold;"><?php echo htmlspecialchars($error_msg); ?></p>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <fieldset>
                <legend>Credentials</legend>
                <p>
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </p>
                <p>
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </p>
            </fieldset>
            <p>
                <button type="submit" class="button_submit">Login</button>
            </p>
        </form>
    </section>
</main>

<?php require_once("footer.inc"); ?>