
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Fashionia</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #fff0f3, #f8dce3);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            min-height: 550px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
            box-shadow: 0 10px 35px rgba(0,0,0,0.12);
        }

        .left {
            background: #800020;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 55px;
        }

        .logo {
            font-size: 38px;
            font-weight: bold;
            margin-bottom: 25px;
        }
.welcome-banner {
    width: 100%;
    max-width: 380px;
    height: 260px;
    object-fit: cover;
    object-position: center;
    border-radius: 15px;
    margin-bottom: 25px;
}
        .left h1 {
            font-size: 38px;
            margin-bottom: 18px;
        }

        .left p {
            font-size: 16px;
            line-height: 1.7;
            color: #ffe6ed;
        }

        .right {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 45px;
            text-align: center;
        }

        .right h2 {
            color: #800020;
            font-size: 30px;
            margin-bottom: 12px;
        }

        .right p {
            color: #777;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .btn {
            display: block;
            width: 100%;
            max-width: 280px;
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .login {
            background: #800020;
            color: white;
        }

        .register {
            border: 2px solid #800020;
            color: #800020;
        }

        .btn:hover {
            transform: translateY(-3px);
            opacity: 0.9;
        }

        .footer {
            margin-top: 35px;
            color: #999;
            font-size: 12px;
        }

        @media (max-width: 700px) {
            .container {
                grid-template-columns: 1fr;
            }

            .left {
                padding: 35px;
            }

            .left h1 {
                font-size: 30px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="left">
    <img src="img/fashionia_welcome_banner.png"
         alt="Fashionia Boutique"
         class="welcome-banner">
        <h1>Discover Your Style.</h1>
        <p>
            Welcome to Fashionia, your destination for fashion,
            elegance and everyday style. Explore our collection
            and find something you love.
        </p>
    </div>

    <div class="right">
        <h2>Welcome Back!</h2>
        <p>Sign in to your account or create a new account<br>
        to start shopping with Fashionia.</p>

        <a href="login.php" class="btn login">LOGIN</a>

        <a href="register.php" class="btn register">CREATE ACCOUNT</a>

        <div class="footer">
            © 2026 Fashionia. All Rights Reserved.
        </div>
    </div>

</div>

</body>
</html>
