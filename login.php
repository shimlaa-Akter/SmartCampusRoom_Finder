<?php
include 'db.php';
include 'mail_helper.php';

$msg = "";
$step = isset($_SESSION['pending_login_id']) ? 2 : 1;

if (isset($_POST['login_btn'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            if ($user['is_verified'] == 0) {
                $_SESSION['reg_verify_email'] = $email;
                header("Location: register.php");
                exit();
            }

            $otp = strval(rand(100000, 999999));
            $expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));

            $upd = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE id = ?");
            $upd->bind_param("ssi", $otp, $expiry, $user['id']);
            $upd->execute();

            sendOTP($user['email'], $user['name'], $otp, "Login Verification");
            $_SESSION['pending_login_id'] = $user['id'];
            $_SESSION['pending_login_email'] = $user['email'];
            $step = 2;
            $msg = "<p class='success'>Login OTP sent to <strong>{$user['email']}</strong>!</p>";
        } else {
            $msg = "<p class='error'>Incorrect password!</p>";
        }
    } else {
        $msg = "<p class='error'>No account found with this email!</p>";
    }
}

if (isset($_POST['verify_login_otp'])) {
    $uid = $_SESSION['pending_login_id'] ?? 0;
    $entered_otp = trim($_POST['otp']);
    $now = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND otp = ? AND otp_expiry >= ?");
    $stmt->bind_param("iss", $uid, $entered_otp, $now);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        $clear = $conn->prepare("UPDATE users SET otp = NULL, otp_expiry = NULL WHERE id = ?");
        $clear->bind_param("i", $uid);
        $clear->execute();

        unset($_SESSION['pending_login_id'], $_SESSION['pending_login_email']);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin_dashboard.php");
        } elseif ($user['role'] === 'teacher') {
            header("Location: teacher_dashboard.php");
        } else {
            header("Location: student_dashboard.php");
        }
        exit();
    } else {
        $msg = "<p class='error'>Invalid or expired Login OTP!</p>";
    }
}

if (isset($_POST['cancel_login'])) {
    unset($_SESSION['pending_login_id'], $_SESSION['pending_login_email']);
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - SmartCampus Room Finder</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>SmartCampus Login</h2>
    <?= $msg ?>

    <?php if ($step == 1): ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Registered Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login_btn">Send Login OTP</button>
        </form>
        <p>First time here? <a href="register.php">Create Account</a></p>
    <?php else: ?>
        <form method="POST">
            <p style="font-size:13px; color:#94a3b8;">Enter the 6-digit Login OTP sent to <strong><?= htmlspecialchars($_SESSION['pending_login_email']) ?></strong></p>
            <input type="text" name="otp" placeholder="Enter 6-Digit Login OTP" maxlength="6" required>
            <button type="submit" name="verify_login_otp">Verify & Enter Dashboard</button>
        </form>
        <form method="POST" style="margin-top:8px;">
            <button type="submit" name="cancel_login" style="background:#475569;">Back to Login</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>