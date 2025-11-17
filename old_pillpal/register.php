<?php
    $appName = "PillPal";
    include 'config.php'; // DB connection

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $role = trim($_POST['role']);

        // Generate unique user_id
        $result = $conn->query("SELECT COUNT(*) AS total FROM users");
        $row = $result->fetch_assoc();
        $user_id = "USR" . str_pad($row['total'] + 1, 4, "0", STR_PAD_LEFT);

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            echo "<script>alert('Email already registered!'); window.location='register.php';</script>";
        } else {
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (user_id, fullname, email, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $user_id, $fullname, $email, $hashedPassword, $role);

            if ($stmt->execute()) {
                echo "<script>alert('Registration successful! Please login.'); window.location='login.php';</script>";
                exit();
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }
    $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $appName; ?> | Register</title>
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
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
    .register-container {
      position: relative;
      z-index: 2;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(15px);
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
    .register-container h2 {
      text-align: center;
      margin-bottom: 25px;
      font-weight: 700;
      font-size: 2rem;
      background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .form-control, .form-select {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: #fff;
    }
    .form-control:focus, .form-select:focus {
      background: rgba(255, 255, 255, 0.3);
      color: #fff;
      box-shadow: none;
    }
    .form-control::placeholder { color: #e0e0e0; }
    .form-select option { background: rgba(0, 0, 50, 0.9); color: #fff; }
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
    .btn-custom:hover { background: #0066cc; transform: scale(1.03); }
    .btn-cancel {
      background: #ff0707ff;
      border: none;
      color: #fff;
    }
    .btn-cancel:hover { background: #6b0307ff; transform: scale(1.03); }
    .links { text-align: center; margin-top: 15px; }
    .links a { text-decoration: none; transition: 0.3s; }
    .register-link { color: red !important; font-weight: 600; }
  </style>
</head>
<body>
  <div class="register-container" data-aos="fade-up">
    <div class="logo">
      <i class="fa-solid fa-pills"></i>
    </div>
    <h2>Create Account</h2>
    <form method="POST" action="">
      <div class="mb-3">
        <label class="form-label"><i class="fa-solid fa-user"></i> Full Name</label>
        <input type="text" name="fullname" class="form-control" placeholder="Enter your full name" required>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="fa-solid fa-envelope"></i> Email</label>
        <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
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
      <div class="mb-3">
        <label class="form-label"><i class="fa-solid fa-user-shield"></i> Role</label>
        <select id="role" name="role" class="form-select" required>
          <option value="" disabled selected>----Select your role----</option>
          <option value="admin">Caregiver</option>
          <option value="user">Patient</option>
        </select>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-custom flex-fill">Register</button>
        <a href="index.php" class="btn btn-cancel flex-fill">Cancel</a>
      </div>
    </form>
    <div class="links">
      <p>Already have an account? <a href="login.php" class="register-link">Login</a></p>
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
