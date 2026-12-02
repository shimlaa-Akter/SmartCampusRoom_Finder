<?php
include 'db.php';
include 'mail_helper.php';

$msg = "";
$step = isset($_SESSION['reg_verify_email']) ? 2 : 1;

if (isset($_POST['register_btn'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $role     = $_POST['role'];
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if (!in_array($role, ['student', 'teacher', 'admin'])) {
        $msg = "<p class='error'>Invalid role selected!</p>";
    } elseif ($password !== $confirm) {
        $msg = "<p class='error'>Passwords do not match!</p>";
    } else {
        $check = $conn->prepare("SELECT id, is_verified FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {
            $existing = $res->fetch_assoc();
            if ($existing['is_verified'] == 1) {
                $msg = "<p class='error'>Email already registered! Please login.</p>";
            } else {
                $otp = strval(rand(100000, 999999));
                $expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));
                $upd = $conn->prepare("UPDATE users SET name=?, password=?, role=?, otp=?, otp_expiry=? WHERE email=?");
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $upd->bind_param("ssssss", $name, $hashed, $role, $otp, $expiry, $email);
                $upd->execute();

                sendOTP($email, $name, $otp, "Account Registration");
                $_SESSION['reg_verify_email'] = $email;
                $step = 2;
                $msg = "<p class='success'>OTP sent to <strong>$email</strong>. Please verify below.</p>";
            }
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $otp = strval(rand(100000, 999999));
            $expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));

            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, otp, otp_expiry, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("ssssss", $name, $email, $hashed, $role, $otp, $expiry);
            if ($stmt->execute()) {
                sendOTP($email, $name, $otp, "Account Registration");
                $_SESSION['reg_verify_email'] = $email;
                $step = 2;
                $msg = "<p class='success'>OTP sent to <strong>$email</strong>. Enter it below to complete registration.</p>";
            } else {
                $msg = "<p class='error'>Registration failed. Try again.</p>";
            }
        }
    }
}

if (isset($_POST['verify_reg_otp'])) {
    $email = $_SESSION['reg_verify_email'] ?? '';
    $entered_otp = trim($_POST['otp']);
    $now = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND otp = ? AND otp_expiry >= ?");
    $stmt->bind_param("sss", $email, $entered_otp, $now);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $upd = $conn->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE email = ?");
        $upd->bind_param("s", $email);
        $upd->execute();
        unset($_SESSION['reg_verify_email']);
        $step = 1;
        $msg = "<p class='success'>Account verified successfully! <a href='login.php'>Click here to Login</a></p>";
    } else {
        $msg = "<p class='error'>Invalid or expired OTP! Please try again.</p>";
    }
}

if (isset($_POST['cancel_reg'])) {
    unset($_SESSION['reg_verify_email']);
    header("Location: register.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - SmartCampus Room Finder</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>SmartCampus Registration</h2>
    <?= $msg ?>

    <?php if ($step == 1): ?>
        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Active Gmail Address" required>
            <select name="role" required>
                <option value="">-- Select Your Role --</option>
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
                <option value="admin">Admin</option>
            </select>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit" name="register_btn">Register & Send OTP</button>
        </form>
        <p>Already verified? <a href="login.php">Login Here</a></p>
    <?php else: ?>
        <form method="POST">
            <p style="font-size:13px; color:#94a3b8;">Enter the 6-digit OTP sent to <strong><?= htmlspecialchars($_SESSION['reg_verify_email']) ?></strong></p>
            <input type="text" name="otp" placeholder="Enter 6-Digit OTP" maxlength="6" required>
            <button type="submit" name="verify_reg_otp">Verify Account</button>
        </form>
        <form method="POST" style="margin-top:8px;">
            <button type="submit" name="cancel_reg" style="background:#475569;">Change Email / Back</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>