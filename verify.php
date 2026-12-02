<?php
require_once 'config.php';
$conn = db();
expireBookings($conn, false);

$token = $_GET['token'] ?? '';
$ok = false;
$title = 'Verification failed';
$message = 'This verification link is invalid or has already been used.';

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
  $stmt = $conn->prepare("SELECT id, student_name, room_name, class_time, status, token_expires FROM room_bookings WHERE verify_token=?");
  $stmt->bind_param("s", $token);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();

  if ($row && $row['status'] === 'Unverified') {
    $id = (int) $row['id'];

    if (strtotime($row['token_expires']) < time()) {
      $u = $conn->prepare("UPDATE room_bookings SET status='Expired', verify_token=NULL WHERE id=?");
      $u->bind_param("i", $id);
      $u->execute();
      $title = 'Link expired';
      $message = 'This link has expired. Please submit your booking request again.';
    } else {
      // ইতিমধ্যে অন্য কেউ রুমটা নিয়ে ফেলেছে কিনা
      $c = $conn->prepare("SELECT id FROM room_bookings WHERE room_name=? AND status IN ('Pending','Approved') AND id<>?");
      $c->bind_param("si", $row['room_name'], $id);
      $c->execute();
      $c->store_result();

      if ($c->num_rows > 0) {
        $u = $conn->prepare("UPDATE room_bookings SET status='Cancelled', verify_token=NULL WHERE id=?");
        $u->bind_param("i", $id);
        $u->execute();
        $title = 'Room no longer free';
        $message = 'Sorry, this room was booked by someone else while you were verifying.';
      } else {
        $u = $conn->prepare("UPDATE room_bookings SET status='Pending', verify_token=NULL, token_expires=NULL WHERE id=?");
        $u->bind_param("i", $id);
        $u->execute();
        $ok = true;
        $title = 'Email verified!';
        $message = 'Thanks, ' . htmlspecialchars($row['student_name']) . '. Your request for <b>' . htmlspecialchars($row['room_name']) .
                   '</b> at <b>' . htmlspecialchars($row['class_time']) . '</b> is now waiting for Admin approval.';
      }
    }
  }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Email Verification</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="top-nav">
    <div class="nav-inner"><div class="brand"><h1>SmartCampusRoomFinder</h1><p>Email Verification</p></div></div>
  </header>
  <main class="wrapper">
    <section class="panel verify-card">
      <div class="verify-icon <?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo $ok ? '&#10003;' : '&#10007;'; ?></div>
      <h2><?php echo $title; ?></h2>
      <p><?php echo $message; ?></p>
      <p><a class="verify-btn" href="index.html">Back to Room Finder</a></p>
    </section>
  </main>
</body>
</html>
