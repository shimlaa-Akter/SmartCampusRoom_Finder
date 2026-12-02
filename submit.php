<?php
require_once 'config.php';
$conn = db();
expireBookings($conn);

$student_name = trim($_POST['student_name'] ?? '');
$email        = trim($_POST['email'] ?? '');
$room_name    = trim($_POST['room_name'] ?? '');
$class_time   = trim($_POST['class_time'] ?? '');

if ($student_name === '' || $room_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{2}:\d{2}$/', $class_time)) {
  die("<div class='msg-error'>Please fill in all fields correctly!</div>");
}

// রুমটা তালিকায় আছে কিনা
$rc = $conn->prepare("SELECT id FROM rooms WHERE room_name=?");
if (!$rc) { die("<div class='msg-error'>Rooms table missing! database_update2.sql রান করো।</div>"); }
$rc->bind_param("s", $room_name);
$rc->execute();
$rc->store_result();
if ($rc->num_rows === 0) {
  die("<div class='msg-error'>This room is not available anymore. Please refresh the page.</div>");
}

// Check 10-minute rule
$now = time();
$target_time = strtotime(date('Y-m-d') . ' ' . $class_time);
$diff_minutes = ($target_time - $now) / 60;

if ($diff_minutes > 10) {
  die("<div class='msg-error'>Booking rejected! You can only book within 10 minutes before class starts.</div>");
}
if ($diff_minutes < -5) {
  die("<div class='msg-error'>Invalid time! Selected class time has already passed.</div>");
}

// Check if room is already Pending or Approved
$check = $conn->prepare("SELECT id FROM room_bookings WHERE room_name=? AND status IN ('Pending', 'Approved')");
$check->bind_param("s", $room_name);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
  die("<div class='msg-error'>This room is already booked or pending approval!</div>");
}

// ভেরিফিকেশন টোকেন
$minutes = (int) env('TOKEN_MINUTES', 30);
$token   = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + $minutes * 60);
$today   = date('Y-m-d');

$stmt = $conn->prepare("INSERT INTO room_bookings (student_name, email, room_name, class_time, status, verify_token, token_expires, booking_date)
                        VALUES (?, ?, ?, ?, 'Unverified', ?, ?, ?)");
if (!$stmt) { die("<div class='msg-error'>Database update missing! database_update2.sql রান করো।</div>"); }
$stmt->bind_param("sssssss", $student_name, $email, $room_name, $class_time, $token, $expires, $today);

if (!$stmt->execute()) {
  die("<div class='msg-error'>Error saving request!</div>");
}
$newId = $conn->insert_id;

// ভেরিফিকেশন ইমেইল (SMTP)
$link = baseUrl() . 'verify.php?token=' . $token;
$n = htmlspecialchars($student_name);
$r = htmlspecialchars($room_name);
$t = htmlspecialchars($class_time);

$body = "<h2>Welcome to SmartCampusRoomFinder!</h2>
  <p>Hello $n,</p>
  <p>You requested <b>$r</b> at <b>$t</b>. Please verify your email address:</p>
  <p><a href=\"$link\" style=\"background:#1e3a8a;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;\">Verify My Email</a></p>
  <p>This link expires in $minutes minutes.</p>
  <p style=\"color:#64748b;font-size:12px;\">If the button doesn't work, copy this link:<br>$link</p>";

$result = sendMail($email, $student_name, 'Verify Your SmartCampusRoomFinder Booking', $body);

if ($result === true) {
  echo "<div class='msg-success'>Almost done! We sent a verification link to " . htmlspecialchars($email) . ". Verify within $minutes minutes to send your request to Admin.</div>";
} else {
  $del = $conn->prepare("DELETE FROM room_bookings WHERE id=?");
  $del->bind_param("i", $newId);
  $del->execute();
  echo "<div class='msg-error'>Couldn't send the verification email. Reason: " . htmlspecialchars($result) . "</div>";
}

$conn->close();
?>
