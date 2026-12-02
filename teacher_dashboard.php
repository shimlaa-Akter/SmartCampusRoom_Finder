<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$msg = "";

if (isset($_POST['add_slot'])) {
    $slot_date  = $_POST['slot_date'];
    $start_time = $_POST['start_time'];
    $end_time   = $_POST['end_time'];

    if ($end_time <= $start_time) {
        $msg = "<p class='error'>End time must be after start time!</p>";
    } else {
        $stmt = $conn->prepare("INSERT INTO teacher_slots (teacher_id, slot_date, start_time, end_time, status) VALUES (?, ?, ?, ?, 'available')");
        $stmt->bind_param("isss", $teacher_id, $slot_date, $start_time, $end_time);
        if ($stmt->execute()) {
            $msg = "<p class='success'>Free time slot added successfully!</p>";
        }
    }
}

if (isset($_POST['delete_slot'])) {
    $slot_id = intval($_POST['slot_id']);
    $stmt = $conn->prepare("DELETE FROM teacher_slots WHERE id = ? AND teacher_id = ? AND status = 'available'");
    $stmt->bind_param("ii", $slot_id, $teacher_id);
    $stmt->execute();
    $msg = "<p class='success'>Free slot removed.</p>";
}

if (isset($_POST['start_class'])) {
    $booking_id = intval($_POST['booking_id']);
    $room_id    = intval($_POST['room_id']);
    $now        = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("UPDATE bookings SET status = 'ongoing', actual_start = ? WHERE id = ? AND teacher_id = ? AND status = 'approved'");
    $stmt->bind_param("sii", $now, $booking_id, $teacher_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $r_upd = $conn->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
        $r_upd->bind_param("i", $room_id);
        $r_upd->execute();
        $msg = "<p class='success'>Class started! Room is now marked as Occupied.</p>";
    }
}

if (isset($_POST['end_class'])) {
    $booking_id = intval($_POST['booking_id']);
    $room_id    = intval($_POST['room_id']);
    $now        = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("UPDATE bookings SET status = 'completed', actual_end = ? WHERE id = ? AND teacher_id = ? AND status = 'ongoing'");
    $stmt->bind_param("sii", $now, $booking_id, $teacher_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $r_upd = $conn->prepare("UPDATE rooms SET status = 'vacant' WHERE id = ?");
        $r_upd->bind_param("i", $room_id);
        $r_upd->execute();
        $msg = "<p class='success'>Class ended! Room is now Vacant again.</p>";
    }
}

$slots = $conn->prepare("SELECT * FROM teacher_slots WHERE teacher_id = ? ORDER BY slot_date DESC, start_time ASC");
$slots->bind_param("i", $teacher_id);
$slots->execute();
$slot_res = $slots->get_result();

$bookings = $conn->prepare("SELECT b.*, u.name AS student_name, r.room_number, r.building 
                            FROM bookings b 
                            JOIN users u ON b.student_id = u.id 
                            JOIN rooms r ON b.room_id = r.id 
                            WHERE b.teacher_id = ? 
                            ORDER BY b.booking_date DESC, b.start_time ASC");
$bookings->bind_param("i", $teacher_id);
$bookings->execute();
$book_res = $bookings->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Teacher Dashboard - SmartCampus</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="navbar">
    <div>
        <h2 style="display:inline;">SmartCampus</h2>
        <span class="badge-role">Teacher Panel</span>
    </div>
    <div>
        <span>Welcome, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="container">
    <?= $msg ?>

    <div class="card">
        <h3>Set Your Free Timing</h3>
        <form method="POST" class="grid-form">
            <div>
                <label style="font-size:12px; color:#94a3b8;">Date</label>
                <input type="date" name="slot_date" required>
            </div>
            <div>
                <label style="font-size:12px; color:#94a3b8;">Start Time</label>
                <input type="time" name="start_time" required>
            </div>
            <div>
                <label style="font-size:12px; color:#94a3b8;">End Time</label>
                <input type="time" name="end_time" required>
            </div>
            <div>
                <button type="submit" name="add_slot" style="margin:8px 0;">Add Free Slot</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Scheduled Classes & Live Class Control</h3>
        <table>
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Requested By</th>
                    <th>Room</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Class Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($book_res->num_rows > 0): ?>
                    <?php while ($b = $book_res->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($b['course_name']) ?></strong></td>
                            <td><?= htmlspecialchars($b['student_name']) ?></td>
                            <td><?= htmlspecialchars($b['room_number']) ?> (<?= htmlspecialchars($b['building']) ?>)</td>
                            <td><?= $b['booking_date'] ?><br><?= date("h:i A", strtotime($b['start_time'])) ?> - <?= date("h:i A", strtotime($b['end_time'])) ?></td>
                            <td class="status-<?= $b['status'] ?>"><?= strtoupper($b['status']) ?></td>
                            <td>
                                <?php if ($b['status'] === 'approved'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                        <input type="hidden" name="room_id" value="<?= $b['room_id'] ?>">
                                        <button type="submit" name="start_class" class="btn-sm">Start Class</button>
                                    </form>
                                <?php elseif ($b['status'] === 'ongoing'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                        <input type="hidden" name="room_id" value="<?= $b['room_id'] ?>">
                                        <button type="submit" name="end_class" class="btn-sm btn-red">End Class</button>
                                    </form>
                                <?php elseif ($b['status'] === 'completed'): ?>
                                    <span style="font-size:12px; color:#94a3b8;">Ended at <?= date("h:i A", strtotime($b['actual_end'])) ?></span>
                                <?php else: ?>
                                    <span style="font-size:12px; color:#94a3b8;">Waiting for Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">No class bookings assigned yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>My Free Time Slots</h3>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($slot_res->num_rows > 0): ?>
                    <?php while ($s = $slot_res->fetch_assoc()): ?>
                        <tr>
                            <td><?= $s['slot_date'] ?></td>
                            <td><?= date("h:i A", strtotime($s['start_time'])) ?></td>
                            <td><?= date("h:i A", strtotime($s['end_time'])) ?></td>
                            <td class="status-<?= $s['status'] ?>"><?= strtoupper($s['status']) ?></td>
                            <td>
                                <?php if ($s['status'] === 'available'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
                                        <button type="submit" name="delete_slot" class="btn-sm btn-red">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No free time slots added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>