<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('Asia/Dhaka');

// .env ফাইল থেকে গোপন তথ্য পড়ার সহজ লোডার (Composer লাগে না)
function loadEnv($path) {
  if (!file_exists($path)) return;
  foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
    list($key, $value) = explode('=', $line, 2);
    $_ENV[trim($key)] = trim(trim($value), "\"'");
  }
}
function env($key, $default = '') {
  return $_ENV[$key] ?? $default;
}
loadEnv(__DIR__ . '/.env');

// ডাটাবেস কানেকশন
function db() {
  mysqli_report(MYSQLI_REPORT_OFF);
  $conn = @new mysqli(env('DB_HOST', 'localhost'), env('DB_USER', 'root'), env('DB_PASS', ''), env('DB_NAME', 'campus_db'));
  if ($conn->connect_error) {
    die("<div class='msg-error'>Database connection failed!</div>");
  }
  $conn->set_charset('utf8mb4');
  return $conn;
}

// সাইটের বেস URL (ভেরিফিকেশন লিংকের জন্য)
function baseUrl() {
  $fixed = rtrim(env('APP_URL'), '/');
  if ($fixed !== '') return $fixed . '/';
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
  return $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/';
}

// SMTP দিয়ে মেইল পাঠানো: সফল হলে true, ব্যর্থ হলে এরর লেখা ফেরত দেয়
function sendMail($toEmail, $toName, $subject, $htmlBody, $fromName = '') {
  foreach (['Exception', 'PHPMailer', 'SMTP'] as $f) {
    $p = __DIR__ . "/PHPMailer/src/$f.php";
    if (!file_exists($p)) return "PHPMailer/src/$f.php ফাইল পাওয়া যায়নি";
    require_once $p;
  }
  if (env('SMTP_USER') === '' || env('SMTP_PASS') === '') {
    return ".env ফাইলে SMTP_USER ও SMTP_PASS দেওয়া হয়নি";
  }

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host       = env('SMTP_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth   = true;
    $mail->Username   = env('SMTP_USER');
    $mail->Password   = str_replace(' ', '', env('SMTP_PASS'));
    $mail->Port       = (int) env('SMTP_PORT', 587);
    $mail->SMTPSecure = (env('SMTP_ENCRYPTION', 'tls') === 'ssl')
                        ? PHPMailer::ENCRYPTION_SMTPS
                        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = 15;

    $mail->setFrom(env('MAIL_FROM', env('SMTP_USER')), $fromName !== '' ? $fromName : env('MAIL_FROM_NAME', 'SmartCampusRoomFinder'));
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $htmlBody;
    $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $htmlBody));
    $mail->send();
    return true;
  } catch (Exception $e) {
    error_log("SMTP error: " . $mail->ErrorInfo);
    return $mail->ErrorInfo;
  }
}

// পুরনো বুকিং নিজে থেকে বন্ধ করা (ক্লাস শেষ হলে রুম আবার Free হবে)
function expireBookings($conn, $includeUnverified = true) {
  $mins  = (int) env('CLASS_MINUTES', 60);          // ক্লাস শুরুর কত মিনিট পর রুম Free হবে
  $limit = date('Y-m-d H:i:s', time() - $mins * 60);
  $now   = date('Y-m-d H:i:s');

  $sql = "UPDATE room_bookings SET status=? WHERE status=?
          AND (booking_date IS NULL OR TIMESTAMP(booking_date, CONCAT(class_time, ':00')) < ?)";
  foreach ([['Completed', 'Approved'], ['Expired', 'Pending']] as $pair) {
    $stmt = @$conn->prepare($sql);
    if (!$stmt) return;                              // booking_date কলাম না থাকলে চুপচাপ থামো
    $stmt->bind_param("sss", $pair[0], $pair[1], $limit);
    $stmt->execute();
  }
  if ($includeUnverified) {
    $stmt = $conn->prepare("UPDATE room_bookings SET status='Expired', verify_token=NULL WHERE status='Unverified' AND token_expires < ?");
    if ($stmt) { $stmt->bind_param("s", $now); $stmt->execute(); }
  }
}
