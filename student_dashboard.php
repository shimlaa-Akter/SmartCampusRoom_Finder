<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$msg = "";

if (isset($_POST['request_booking'])) {
    $slot_id     = intval($_POST['slot_id']);
    $room_id     = intval($_POST['room_id']);
    $course_name = trim($_POST['course_name']);

    $s_stmt = $conn->prepare("SELECT * FROM teacher_slots WHERE id = ? AND status = 'available'");
    $s_stmt->bind_param("i", $slot_id);
    $s_stmt->execute();
    $slot_res = $s_stmt->get_result();

    $r_stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? AND status = 'vacant'");
    $r_stmt->bind_param("i", $room_id);
    $r_stmt->execute();
    $room_res = $r_stmt->get_result();

    if ($slot_res->num_rows === 1 && $room_res->num_rows === 1) {
        $slot = $slot_res->fetch_assoc();
        $ins = $conn->prepare("INSERT INTO bookings (student_id, teacher_id, slot_id, room_id, course_name, booking_date, start_time, end_time, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $ins->bind_param("iiiissss", $student_id, $slot['teacher_id'], $slot_id, $room_id, $course_name, $slot['slot_date'], $slot['start_time'], $slot['end_time']);
        if ($ins->execute()) {
            $upd = $conn->prepare("UPDATE teacher_slots SET status = 'booked' WHERE id = ?");
            $upd->bind_param("i", $slot_id);
            $upd->execute();
            $msg = "<p class='success'>Class booking request sent to Admin for approval!</p>";
        }
    } else {
        $msg = "<p class='error'>Selected slot or room is no longer available!</p>";
    }
}

$all_rooms = $conn->query("SELECT r.*, 
    (SELECT CONCAT(b.course_name, ' (', u.name, ')') FROM bookings b JOIN users u ON b.teacher_id = u.id WHERE b.room_id = r.id AND b.status = 'ongoing' LIMIT 1) AS active_class
    FROM rooms r ORDER BY r.room_number ASC");

$vacant_rooms = $conn->query("SELECT * FROM rooms WHERE status = 'vacant' ORDER BY room_number ASC");

$free_slots = $conn->query("SELECT ts.*, u.name AS teacher_name 
                            FROM teacher_slots ts 
                            JOIN users u ON ts.teacher_id = u.id 
                            WHERE ts.status = 'available' 
                            ORDER BY ts.slot_date ASC, ts.start_time ASC");

$my_bookings = $conn->prepare("SELECT b.*, u.name AS teacher_name, r.room_number 
                               FROM bookings b 
                               JOIN users u ON b.teacher_id = u.id 
                               JOIN rooms r ON b.room_id = r.id 
                               WHERE b.student_id = ? 
                               ORDER BY b.created_at DESC");
$my_bookings->bind_param("i", $student_id);
$my_bookings->execute();
$my_res = $my_bookings->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard - SmartCampus</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="navbar">
    <div>
        <h2 style="display:inline;">SmartCampus</h2>
        <span class="badge-role">Student Portal</span>
    </div>
    <div>
        <span>Hello, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="container">
    <?= $msg ?>

    <div class="card">
        <h3>Request Class Booking (Using Teacher Free Time & Vacant Room)</h3>
        <form method="POST" class="grid-form">
            <div>
                <label style="font-size:12px; color:#94a3b8;">Select Teacher & Free Slot</label>
                <select name="slot_id" required>
                    <option value="">-- Choose Teacher Free Time --</option>
                    <?php while ($ts = $free_slots->fetch_assoc()): ?>
                        <option value="<?= $ts['id'] ?>">
                            <?= htmlspecialchars($ts['teacher_name']) ?> | <?= $ts['slot_date'] ?> (<?= date("h:i A", strtotime($ts['start_time'])) ?> - <?= date("h:i A", strtotime($ts['end_time'])) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label style="font-size:12px; color:#94a3b8;">Select Vacant Room</label>
                <select name="room_id" required>
                    <option value="">-- Choose Vacant Room --</option>
                    <?php while ($vr = $vacant_rooms->fetch_assoc()): ?>
                        <option value="<?= $vr['id'] ?>">
                            <?= htmlspecialchars($vr['room_number']) ?> - <?= htmlspecialchars($vr['building']) ?> (Cap: <?= $vr['capacity'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label style="font-size:12px; color:#94a3b8;">Course / Subject Name</label>
                <input type="text" name="course_name" placeholder="e.g. CSE 3102 Web Programming" required>
            </div>
            <div>
                <button type="submit" name="request_booking" style="margin:8px 0;">Send Booking Request</button>
            </div>
        </form>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>Live Campus Room Status</h3>
            <table>
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Building & Type</th>
                        <th>Capacity</th>
                        <th>Live Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $all_rooms->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['room_number']) ?></strong></td>
                            <td><?= htmlspecialchars($r['building']) ?> (<?= htmlspecialchars($r['room_type']) ?>)</td>
                            <td><?= $r['capacity'] ?></td>
                            <td class="status-<?= $r['status'] ?>">
                                <?= strtoupper($r['status']) ?>
                                <?php if ($r['active_class']): ?>
                                    <br><small style="color:#cbd5e1;"><?= htmlspecialchars($r['active_class']) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>My Class Booking Requests</h3>
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Teacher</th>
                        <th>Room & Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($my_res->num_rows > 0): ?>
                        <?php while ($mb = $my_res->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($mb['course_name']) ?></strong></td>
                                <td><?= htmlspecialchars($mb['teacher_name']) ?></td>
                                <td><?= htmlspecialchars($mb['room_number']) ?><br><small><?= $mb['booking_date'] ?> (<?= date("h:i A", strtotime($mb['start_time'])) ?>)</small></td>
                                <td class="status-<?= $mb['status'] ?>"><?= strtoupper($mb['status']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No booking requests submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>