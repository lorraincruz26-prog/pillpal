<?php
session_start();
include "config.php"; // db connection

$appName = "PillPal";

// kung submitted na yung form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, fullname, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];

            // redirect depende sa role
            if ($user['role'] == "admin") {
                header("Location: admindashboard.php");
                exit;
            } else {
                header("Location: userdashboard.php");
                exit;
            }
        } else {
            echo "<script>alert('Invalid password!'); window.location='login.php';</script>";
        }
    } else {
        echo "<script>alert('Email not found!'); window.location='login.php';</script>";
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $appName; ?> | Login</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- AOS -->
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: url('img/3.jpg') no-repeat center center/cover;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(to bottom right, rgba(0,80,255,0.7), rgba(0,0,0,0.6));
            z-index: 1;
        }
        .login-container {
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 420px;
            color: #fff;
        }
        .logo {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
            font-size: 60px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            margin-left: auto;
            margin-right: auto;
        }
        .login-container h2 {
            text-align: center;
            margin-bottom: 25px;
            font-weight: 700;
            font-size: 2rem;
            background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.3);
            box-shadow: none;
            color: #fff;
        }
        .form-control::placeholder {
            color: #e0e0e0;
        }
        .btn-custom, .btn-cancel {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-custom {
            background: #4facfe;
            border: none;
            color: #fff;
        }
        .btn-custom:hover {
            background: #0066cc;
            transform: scale(1.03);
        }
        .btn-cancel {
            background: #ff0707ff;
            border: none;
            color: #fff;
        }
        .btn-cancel:hover {
            background: #6b0307ff;
            transform: scale(1.03);
        }
        .links {
            text-align: center;
            margin-top: 15px;
        }
        .links a {
            color: #fff;
            text-decoration: none;
            transition: 0.3s;
        }
        .links a:hover {
            color: #d9f1ff;
        }
        .register-link {
            color: red !important;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-container" data-aos="fade-up">
        <div class="logo">
            <i class="fa-solid fa-pills"></i>
        </div>
        <h2>Login to <?php echo $appName; ?></h2>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-user"></i> Email</label>
                <input type="text" name="email" class="form-control" placeholder="Enter your email" required>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-lock"></i> Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                    <span class="input-group-text bg-transparent border-0 text-white" onclick="togglePassword()" style="cursor:pointer;">
                        <i class="fa-solid fa-eye" id="eye-icon"></i>
                    </span>
                </div>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-custom flex-fill">Login</button>
                <a href="index.php" class="btn btn-cancel flex-fill">Cancel</a>
            </div>
        </form>
        <div class="links">
            <p>Don't have an account? <a href="register.php" class="register-link">Register</a></p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AOS -->
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 1000, once: true });

        function togglePassword() {
            const password = document.getElementById("password");
            const eyeIcon = document.getElementById("eye-icon");
            if (password.type === "password") {
                password.type = "text";
                eyeIcon.classList.remove("fa-eye");
                eyeIcon.classList.add("fa-eye-slash");
            } else {
                password.type = "password";
                eyeIcon.classList.remove("fa-eye-slash");
                eyeIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>
