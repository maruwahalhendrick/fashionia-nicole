
<?php
session_start();
require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] == "admin") {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }

            exit();

        } else {
            $error = "Incorrect password!";
        }

    } else {
        $error = "Email address not found!";
    }

    mysqli_stmt_close($stmt);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashionia - Login</title>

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

        .login-container {
            width: 100%;
            max-width: 1050px;
            min-height: 620px;
            display: flex;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(90, 0, 30, 0.15);
        }

        .login-left {
            width: 45%;
            background: #800020;
            color: white;
            padding: 65px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
.login-banner {
    width: 100%;
    max-width: 380px;
    height: 260px;
    object-fit: cover;
    object-position: center;
    border-radius: 15px;
    margin-bottom: 25px;
}
        .login-left h1 {
            font-size: 38px;
            margin-bottom: 45px;
        }

        .login-left h2 {
            font-size: 34px;
            margin-bottom: 20px;
            line-height: 1.3;
        }

        .login-left p {
            font-size: 17px;
            line-height: 1.8;
            color: #ffe5ec;
        }

        .login-right {
            width: 55%;
            padding: 65px 70px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right h2 {
            color: #800020;
            font-size: 32px;
            text-align: center;
            margin-bottom: 12px;
        }

        .subtitle {
            color: #777;
            text-align: center;
            line-height: 1.6;
            margin-bottom: 35px;
        }

        .error {
            background: #ffe1e7;
            color: #a00030;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            color: #444;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 9px;
            font-size: 15px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #800020;
            box-shadow: 0 0 5px rgba(128, 0, 32, 0.2);
        }

        .login-button {
            width: 100%;
            padding: 16px;
            background: #800020;
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }

        .login-button:hover {
            background: #600018;
        }

        .register-link {
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #800020;
            text-decoration: none;
            font-weight: bold;
        }

        .register-link:hover {
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            color: #999;
            font-size: 13px;
            margin-top: 45px;
        }

        @media (max-width: 750px) {
            .login-container {
                flex-direction: column;
            }

            .login-left,
            .login-right {
                width: 100%;
                padding: 40px 30px;
            }

            .login-left h1 {
                margin-bottom: 20px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="login-left">
    
    <h1>FASHIONIA.</h1>

    <img src="img/fashionia_welcome_banner.png"
         alt="Fashionia Boutique"
         class="login-banner">

    <h2>Welcome Back!</h2>
        <p>
            Discover your style with Fashionia.
            Explore our beautiful fashion collection
            and find something you love.
        </p>
    </div>

    <div class="login-right">

        <h2>Login to Your Account</h2>

        <p class="subtitle">
            Enter your details below to continue shopping with Fashionia.
        </p>

        <?php if (!empty($error)) { ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="Enter your email address" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Enter your password" required>
            </div>
<div style="text-align: right; margin-top: -10px; margin-bottom: 15px;">
    <a href="forgot_password.php"
       style="color: #800020; text-decoration: none; font-size: 14px; font-weight: bold;">
        Forgot Password?
    </a>
</div>
            <button type="submit" class="login-button">
                LOGIN
            </button>

        </form>

        <a href="register.php" class="register-link">
            Don't have an account? Create Account
        </a>

        <div class="footer">
            © 2026 Fashionia. All Rights Reserved.
        </div>

    </div>

</div>

</body>
</html>

