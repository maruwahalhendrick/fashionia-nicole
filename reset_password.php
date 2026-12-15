
<?php
session_start();
require_once "config/database.php";

$error = "";
$success = "";

$token = $_GET["token"] ?? "";

$valid_token = (
    !empty($token) &&
    isset($_SESSION["password_reset_token"]) &&
    isset($_SESSION["password_reset_user"]) &&
    isset($_SESSION["password_reset_expires"]) &&
    hash_equals($_SESSION["password_reset_token"], $token) &&
    time() <= strtotime($_SESSION["password_reset_expires"])
);

if (!$valid_token) {
    $error = "This password reset link is invalid or has expired.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $valid_token) {

    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $user_id = $_SESSION["password_reset_user"];

        $sql = "UPDATE users SET password = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);

        if (mysqli_stmt_execute($stmt)) {

            unset($_SESSION["password_reset_user"]);
            unset($_SESSION["password_reset_token"]);
            unset($_SESSION["password_reset_expires"]);

            $success = "Your password has been changed successfully!";
            $valid_token = false;

        } else {
            $error = "Unable to update your password. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia - Reset Password</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #fce9ee;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .container {
            width: 100%;
            max-width: 950px;
            min-height: 520px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(90,0,30,0.15);
        }

        .left {
            background: #800020;
            color: white;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .left h1 {
            font-size: 32px;
            margin-bottom: 25px;
        }

        .left img {
            width: 100%;
            max-width: 350px;
            height: 230px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .left h2 {
            font-size: 26px;
            margin-bottom: 15px;
        }

        .left p {
            line-height: 1.7;
            color: #ffe5ec;
        }

        .right {
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .right h2 {
            color: #800020;
            font-size: 30px;
            margin-bottom: 15px;
        }

        .subtitle {
            color: #777;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .message {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .error {
            background: #ffe1e7;
            color: #a00030;
        }

        .success {
            background: #e4f5e9;
            color: #176b35;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            color: #444;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #800020;
        }

        .button {
            width: 100%;
            padding: 15px;
            background: #800020;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .button:hover {
            background: #600018;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #800020;
            font-weight: bold;
            text-decoration: none;
        }

        @media (max-width: 750px) {
            .container {
                grid-template-columns: 1fr;
            }

            .left, .right {
                padding: 35px 25px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="left">
        <h1>FASHIONIA.</h1>

        <img src="img/fashionia_welcome_banner.png"
             alt="Fashionia Boutique">

        <h2>New Password, New Beginning</h2>

        <p>
            Create a new password and continue
            enjoying your Fashionia shopping experience.
        </p>
    </div>

    <div class="right">

        <h2>Reset Your Password</h2>

        <p class="subtitle">
            Enter your new password below.
        </p>

        <?php if (!empty($error)) { ?>
            <div class="message error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <?php if (!empty($success)) { ?>

            <div class="message success">
                <?php echo htmlspecialchars($success); ?>
            </div>

            <a href="login.php" class="back-link">
                Go to Login
            </a>

        <?php } elseif ($valid_token) { ?>

            <form method="POST" action="">

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password"
                           name="password"
                           placeholder="Enter new password"
                           minlength="8"
                           required>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password"
                           name="confirm_password"
                           placeholder="Confirm your password"
                           minlength="8"
                           required>
                </div>

                <button type="submit" class="button">
                    Change Password
                </button>

            </form>

        <?php } else { ?>

            <a href="forgot_password.php" class="back-link">
                Request Another Reset Link
            </a>

        <?php } ?>

        <a href="login.php" class="back-link">
            Back to Login
        </a>

    </div>

</div>

</body>
</html>
