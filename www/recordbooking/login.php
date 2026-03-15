<?php
    session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book</title>
    <style>
        :root {
            --bg: #0f1416;
            --bg-light: #1a1d1f;
            --surface: #121416;
            --card-bg: rgba(15, 20, 22, 0.8);
            --muted: #9fb3b6;
            --accent: #3399cc;
            --accent-2: #7ad0e6;
            --text: #eaf6f8;
            --text-secondary: #b8c8cd;
            --border: rgba(255, 255, 255, 0.08);
            --border-light: rgba(255, 255, 255, 0.12);
            --success: #22c55e;
            --error: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', Roboto, sans-serif;
            background: linear-gradient(135deg, var(--bg) 0%, #0a0e11 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 440px;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 40px;
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .header {
            margin-bottom: 36px;
            text-align: center;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .subtitle {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 400;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group:last-of-type {
            margin-bottom: 24px;
        }

        label {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 8px;
            display: block;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="text"],
        input[type="password"],
        input[type="username"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            color: var(--text);
            font-size: 15px;
            transition: all 0.25s ease;
            font-family: inherit;
        }

        input[type="text"]:hover,
        input[type="password"]:hover,
        input[type="username"]:hover {
            border-color: var(--border);
            background: rgba(255, 255, 255, 0.03);
        }

        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="username"]:focus {
            outline: none;
            border-color: var(--accent);
            background: rgba(255, 255, 255, 0.04);
            box-shadow: 0 0 0 3px rgba(51, 153, 204, 0.15);
        }

        input::placeholder {
            color: var(--muted);
            opacity: 0.6;
        }

        .button-wrapper {
            display: grid;
            gap: 12px;
        }

        input[type="submit"],
        input[type="button"] {
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
            text-transform: capitalize;
            letter-spacing: 0.3px;
        }

        input[type="submit"] {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(51, 153, 204, 0.25);
        }

        input[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(51, 153, 204, 0.35);
            filter: brightness(1.08);
        }

        input[type="submit"]:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(51, 153, 204, 0.25);
        }

        input[type="button"] {
            background: transparent;
            border: 1.5px solid var(--accent);
            color: var(--accent);
        }

        input[type="button"]:hover {
            background: rgba(51, 153, 204, 0.08);
            border-color: var(--accent-2);
            color: var(--accent-2);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(51, 153, 204, 0.15);
        }

        input[type="button"]:active {
            transform: translateY(0);
        }

        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--border);
        }

        .divider span {
            background: var(--card-bg);
            padding: 0 12px;
            font-size: 13px;
            color: var(--text-secondary);
            position: relative;
            font-weight: 500;
        }

        .help-text {
            margin-top: 20px;
            text-align: center;
        }

        .help-text a {
            color: var(--accent);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .help-text a:hover {
            color: var(--accent-2);
            text-decoration: underline;
        }

        .message {
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
            margin: 16px 0;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.success {
            background: rgba(34, 197, 94, 0.15);
            color: var(--success);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .message.error {
            background: rgba(239, 68, 68, 0.15);
            color: var(--error);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 30px;
            }

            .logo-text {
                font-size: 24px;
            }

            input[type="submit"],
            input[type="button"] {
                padding: 11px 16px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-card">
            <div class="header">
                <div class="logo-text">The Crew Car Wash</div>
                <div class="subtitle">Admin Portal</div>
            </div>

            <form method="post" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="username" id="username" name="username" placeholder="Enter your username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>

                <div class="button-wrapper">
                    <input type="submit" name="submit_login" value="Login">
                </div>
            </form>

            <?php
                include("db_connect.php");

                if(isset($_POST['submit_login'])) {
                    $username = htmlentities(trim($_POST['username'] ?? ''));
                    $password = trim($_POST['password'] ?? '');

                    if(empty($username) || empty($password)) {
                        echo "<p class='message error'>Username and password are required.</p>";
                    } else {
                        $sql = "SELECT * FROM `admin` WHERE username = '" . mysqli_real_escape_string($conn, $username) . "'";
                        $query = mysqli_query($conn, $sql);
                        if(mysqli_num_rows($query) == 1) {
                            $result = mysqli_fetch_assoc($query);
                            if(password_verify($password, $result['password_hash'])) {
                            $_SESSION['username'] = $result['username'];
                            $_SESSION['role'] = $result['role'];

                            if($_SESSION['role'] == 'admin') {
                                echo "<script>window.location='dashboard.php'; </script>";
                            } elseif($_SESSION['role'] == 'manager') {
                                echo "<script>window.location='client.php'; </script>";
                            } 
                            
                        } else {
                                echo "<p class='message error'>Invalid username or password. Please try again.</p>";
                            }
                        } else {
                            echo "<p class='message error'>Invalid username or password. Please try again.</p>";
                        }
                    }
                }
            ?>
        </div>
    </div>
</body>
</html>
