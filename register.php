
<?php
session_start();
include "db_conn.php";

$message = "";

if (isset($_POST['register'])) {

    $ewu_id = trim($_POST['ewu_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    if ($password != $confirm_password) {
        $message = "Passwords do not match!";
    }
    elseif (!in_array($role, ['Student', 'Faculty'])) {
        $message = "Invalid role!";
    }
    elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters!";
    }
    else {

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE ewu_id = ?"
        );

        $check->bind_param("s", $ewu_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "EWU ID already registered!";
        }
        else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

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
                $message = "Registration Successful! Please Login.";
            }
            else {
                $message = "Registration Failed!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>EWU Parking Registration</title>

    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            width: 350px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
            color: #174ea6;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #174ea6;
            color: white;
            border: none;
            cursor: pointer;
        }

        .message {
            text-align: center;
            color: red;
        }

        a {
            text-decoration: none;
            color: #174ea6;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Create Account</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <label>EWU ID</label>
        <input type="text" name="ewu_id" required>

        <label>Full Name</label>
        <input type="text" name="name" required>

        <label>Email</label>
        <input type="email" name="email">

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>

        <label>Select Role</label>

        <select name="role" required>
            <option value="">Select Role</option>
            <option value="Student">Student</option>
            <option value="Faculty">Faculty</option>
        </select>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <p style="text-align:center;">
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

</body>
</html>
