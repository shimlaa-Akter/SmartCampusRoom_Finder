<?php
require_once 'config.php';
$conn = db();

$action = $_POST['action'] ?? '';

if ($action === 'add') {
  $name = trim($_POST['room_name'] ?? '');
  if ($name === '' || mb_strlen($name) > 60) {
    die("<div class='msg-error'>Room name must be 1-60 characters.</div>");
  }
  $stmt = @$conn->prepare("INSERT INTO rooms (room_name) VALUES (?)");
  if (!$stmt) { die("<div class='msg-error'>Rooms table missing! database_update2.sql রান করো।</div>"); }
  $stmt->bind_param("s", $name);
  if ($stmt->execute()) {
    echo "<div class='msg-success'>Room added: " . htmlspecialchars($name) . "</div>";
  } elseif ($conn->errno == 1062) {
    echo "<div class='msg-error'>This room already exists!</div>";
  } else {
    echo "<div class='msg-error'>Could not add the room.</div>";
  }

} elseif ($action === 'delete') {
  $id = (int) ($_POST['id'] ?? 0);
  $s = $conn->prepare("SELECT room_name FROM rooms WHERE id=?");
  $s->bind_param("i", $id);
  $s->execute();
  $room = $s->get_result()->fetch_assoc();
  if (!$room) { die("<div class='msg-error'>Room not found!</div>"); }

  expireBookings($conn);
  $c = $conn->prepare("SELECT id FROM room_bookings WHERE room_name=? AND status IN ('Pending','Approved')");
  $c->bind_param("s", $room['room_name']);
  $c->execute();
  $c->store_result();
  if ($c->num_rows > 0) {
    die("<div class='msg-error'>Can't remove: this room has an active booking.</div>");
  }

  $d = $conn->prepare("DELETE FROM rooms WHERE id=?");
  $d->bind_param("i", $id);
  $d->execute();
  echo "<div class='msg-success'>Room removed: " . htmlspecialchars($room['room_name']) . "</div>";

} else {
  echo "<div class='msg-error'>Invalid request!</div>";
}
$conn->close();
?>
