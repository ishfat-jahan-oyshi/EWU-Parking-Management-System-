
<?php
session_start();
include "db_conn.php";

$message = "";
$success = "";

if (isset($_POST['register'])) {

    // Collect form data
    $ewu_id = trim($_POST['ewu_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // 1. Validate role
    if ($role != "Student" && $role != "Faculty") {
        $message = "Invalid user role!";
    }

    // 2. Validate EWU ID format
    elseif (!preg_match('/^\d{4}-\d-\d{2}-\d{3}$/', $ewu_id)) {
        $message = "Invalid EWU ID format! Example: 2024-3-60-493";
    }

    // 3. Validate name
    elseif ($name == "") {
        $message = "Name is required!";
    }

    // 4. Validate Student email
    elseif ($role == "Student" &&
            $email !== $ewu_id . "@std.ewubd.edu") {

        $message = "Student email must be " .
                   $ewu_id . "@std.ewubd.edu";
    }

    // 5. Validate Faculty email
    elseif ($role == "Faculty" &&
            !preg_match('/^[a-zA-Z][a-zA-Z0-9._-]*@ewubd\.edu$/i', $email)) {

        $message = "Invalid Faculty email! Example: nawab@ewubd.edu";
    }

    // 6. Password length validation
    elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long!";
    }

    // 7. Uppercase validation
    elseif (!preg_match('/[A-Z]/', $password)) {
        $message = "Password must contain at least one uppercase letter!";
    }

    // 8. Lowercase validation
    elseif (!preg_match('/[a-z]/', $password)) {
        $message = "Password must contain at least one lowercase letter!";
    }

    // 9. Number validation
    elseif (!preg_match('/[0-9]/', $password)) {
        $message = "Password must contain at least one number!";
    }

    // 10. Confirm password validation
    elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    }

    else {

        // 11. Check duplicate EWU ID or Email
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE ewu_id = ? OR email = ?"
        );

        $check->bind_param("ss", $ewu_id, $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "EWU ID or Email already exists!";

        } else {

            // 12. Securely hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // 13. Insert user into database
            $stmt = $conn->prepare(
                "INSERT INTO users
                (ewu_id, name, email, password, role)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $ewu_id,
                $name,
                $email,
                $hashed_password,
                $role
            );

            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
            } else {
                $message = "Registration failed! Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>EWU Parking System - Registration</title>
</head>

<body>

    <h2>User Registration</h2>

    <?php if ($message != ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <?php if ($success != ""): ?>
        <p style="color:green;">
            <?php echo htmlspecialchars($success); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <label>EWU ID:</label><br>
        <input
            type="text"
            name="ewu_id"
            placeholder="2024-3-60-493"
            pattern="[0-9]{4}-[0-9]-[0-9]{2}-[0-9]{3}"
            title="Example: 2024-3-60-493"
            required
        >
        <br><br>

        <label>Name:</label><br>
        <input
            type="text"
            name="name"
            required
        >
        <br><br>

        <label>Email:</label><br>
        <input
            type="email"
            name="email"
            placeholder="Your EWU email"
            required
        >
        <br><br>

        <label>Password:</label><br>
        <input
            type="password"
            name="password"
            minlength="8"
            required
        >
        <br>
        <small>
            Minimum 8 characters, including uppercase,
            lowercase and number.
        </small>
        <br><br>

        <label>Confirm Password:</label><br>
        <input
            type="password"
            name="confirm_password"
            minlength="8"
            required
        >
        <br><br>

        <label>Role:</label><br>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="Student">Student</option>
            <option value="Faculty">Faculty</option>
        </select>
        <br><br>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login Here</a>
    </p>

</body>
</html>
