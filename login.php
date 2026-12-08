

<?php
session_start();
include "db_conn.php";

$message = "";

if (isset($_POST['login'])) {

    $ewu_id = trim($_POST['ewu_id']);
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE ewu_id = ?"
    );

    $stmt->bind_param("s", $ewu_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Password check
        if ($password == $user['password']) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['ewu_id'] = $user['ewu_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            // All users go to the same dashboard
            header("Location: dashboard.php");
            exit();

        } else {
            $message = "Incorrect Password!";
        }

    } else {
        $message = "EWU ID not found!";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>EWU Parking Login</title>

    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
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

        input {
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

    <h2>EWU Parking Login</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <label>EWU ID</label>
        <input type="text" name="ewu_id" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" name="login">
            Login
        </button>

    </form>

    <p style="text-align:center;">
        Don't have an account?
        <a href="register.php">Register</a>
    </p>

</div>

</body>
</html>
