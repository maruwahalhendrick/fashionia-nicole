<?php
session_start();
require_once "config/database.php";

$message = "";
$reset_link = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);

    $sql = "SELECT user_id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        $token = bin2hex(random_bytes(32));
        $token_hash = hash("sha256", $token);

        $expires = date("Y-m-d H:i:s", time() + 1800);

        $_SESSION["password_reset_user"] = $user["user_id"];
        $_SESSION["password_reset_token"] = $token;
        $_SESSION["password_reset_expires"] = $expires;

        $message = "Your password reset link has been generated.";

        $reset_link = "reset_password.php?token=" . urlencode($token);

    } else {
        $message = "Email address not found.";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia - Forgot Password</title>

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
            box-shadow: 0 15px 40px rgba(90, 0, 30, 0.15);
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
            margin-bottom: 30px;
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

        .message {
            background: #fce9ee;
            color: #800020;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .reset-link {
            display: block;
            margin-top: 15px;
            color: #800020;
            font-weight: bold;
            overflow-wrap: anywhere;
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

        <h2>Forgot Your Password?</h2>

        <p>
            Don't worry! We'll help you regain access
            to your Fashionia account.
        </p>
    </div>

    <div class="right">

        <h2>Reset Your Password</h2>

        <p class="subtitle">
            Enter your registered email address to generate
            a password reset link.
        </p>

        <?php if (!empty($message)) { ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="form-group">
                <label>Email Address</label>

                <input type="email"
                       name="email"
                       placeholder="Enter your registered email"
                       required>
            </div>

            <button type="submit" class="button">
                Generate Reset Link
            </button>

        </form>

        <?php if (!empty($reset_link)) { ?>
            <a class="reset-link"
               href="<?php echo htmlspecialchars($reset_link); ?>">
                Open Your Password Reset Link
            </a>
        <?php } ?>

        <a href="login.php" class="back-link">
            Back to Login
        </a>

    </div>

</div>

</body>
</html>
