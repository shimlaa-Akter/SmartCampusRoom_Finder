<?php
require_once 'config.php';
$conn = db();
expireBookings($conn);

$id     = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!in_array($action, ['Approved', 'Cancelled'], true) || $id <= 0) {
  die("<div class='msg-error'>Invalid request!</div>");
}

$stmt = $conn->prepare("SELECT * FROM room_bookings WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
  die("<div class='msg-error'>Booking not found!</div>");
}

$allowed = ($action === 'Approved')
  ? ($booking['status'] === 'Pending')
  : in_array($booking['status'], ['Pending', 'Approved'], true);
if (!$allowed) {
  die("<div class='msg-error'>This booking is " . htmlspecialchars($booking['status']) . " — action not possible.</div>");
}

$up = $conn->prepare("UPDATE room_bookings SET status=? WHERE id=?");
$up->bind_param("si", $action, $id);
$up->execute();

$name = htmlspecialchars($booking['student_name']);
$room = htmlspecialchars($booking['room_name']);
$time = htmlspecialchars($booking['class_time']);

if ($action === 'Approved') {
  $subject = 'Room Booking Approved - ' . $booking['room_name'];
  $body = "Hello <b>$name</b>,<br>Admin has <b>APPROVED</b> your booking for <b>$room</b> at <b>$time</b>. Please start your class on time.";
} else {
  $subject = 'Room Booking Cancelled - ' . $booking['room_name'];
  $body = "Hello <b>$name</b>,<br>Your booking for <b>$room</b> was <b>CANCELLED</b> by Admin (No-Show / Unavailable).";
}

$result = sendMail($booking['email'], $booking['student_name'], $subject, $body, 'SmartCampusRoomFinder Admin');

if ($result === true) {
  echo "<div class='msg-success'>Booking marked as $action & email sent!</div>";
} else {
  echo "<div class='msg-success'>Booking marked as $action (Email failed: " . htmlspecialchars($result) . ")</div>";
}

$conn->close();
?>
