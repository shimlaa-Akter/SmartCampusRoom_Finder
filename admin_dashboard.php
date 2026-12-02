<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$msg = "";

if (isset($_POST['approve_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    $room_id    = intval($_POST['room_id']);
    $b_date     = $_POST['booking_date'];
    $s_time     = $_POST['start_time'];
    $e_time     = $_POST['end_time'];

    $stmt = $conn->prepare("UPDATE bookings SET room_id = ?, booking_date = ?, start_time = ?, end_time = ?, status = 'approved' WHERE id = ?");
    $stmt->bind_param("isssi", $room_id, $b_date, $s_time, $e_time, $booking_id);
    if ($stmt->execute()) {
        $msg = "<p class='success'>Booking updated and approved! Teacher can now start the class.</p>";
    }
}

if (isset($_POST['reject_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    $slot_id    = intval($_POST['slot_id']);

    $stmt = $conn->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    if ($stmt->execute()) {
        $s_upd = $conn->prepare("UPDATE teacher_slots SET status = 'available' WHERE id = ?");
        $s_upd->bind_param("i", $slot_id);
        $s_upd->execute();
        $msg = "<p class='error'>Booking rejected and teacher slot freed.</p>";
    }
}

if (isset($_POST['add_room'])) {
    $r_num   = trim($_POST['room_number']);
    $bldg    = trim($_POST['building']);
    $cap     = intval($_POST['capacity']);
    $r_type  = trim($_POST['room_type']);

    $stmt = $conn->prepare("INSERT INTO rooms (room_number, building, capacity, room_type, status) VALUES (?, ?, ?, ?, 'vacant')");
    $stmt->bind_param("ssis", $r_num, $bldg, $cap, $r_type);
    if ($stmt->execute()) {
        $msg = "<p class='success'>New room added successfully!</p>";
    } else {
        $msg = "<p class='error'>Room number already exists!</p>";
    }
}

if (isset($_POST['update_room_status'])) {
    $room_id = intval($_POST['room_id']);
    $status  = $_POST['status'];
    $stmt = $conn->prepare("UPDATE rooms SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $room_id);
    $stmt->execute();
    $msg = "<p class='success'>Room status updated!</p>";
}

$bookings = $conn->query("SELECT b.*, s.name AS student_name, t.name AS teacher_name, r.room_number 
                          FROM bookings b 
                          JOIN users s ON b.student_id = s.id 
                          JOIN users t ON b.teacher_id = t.id 
                          JOIN rooms r ON b.room_id = r.id 
                          ORDER BY FIELD(b.status, 'pending', 'approved', 'ongoing', 'completed', 'rejected'), b.created_at DESC");

$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_number ASC");
$room_list = [];
while ($row = $rooms->fetch_assoc()) {
    $room_list[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - SmartCampus</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="navbar">
    <div>
        <h2 style="display:inline;">SmartCampus</h2>
        <span class="badge-role">Admin Panel</span>
    </div>
    <div>
        <span>Admin: <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="container">
    <?= $msg ?>

    <div class="card">
        <h3>Class Booking Requests (Update Timing & Approve)</h3>
        <table>
            <thead>
                <tr>
                    <th>Course & Student</th>
                    <th>Teacher</th>
                    <th>Room</th>
                    <th>Date & Timing (Editable)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings->num_rows > 0): ?>
                    <?php while ($b = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($b['course_name']) ?></strong><br>
                                <small>By: <?= htmlspecialchars($b['student_name']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($b['teacher_name']) ?></td>
                            <?php if ($b['status'] === 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <input type="hidden" name="slot_id" value="<?= $b['slot_id'] ?>">
                                    <td>
                                        <select name="room_id" style="width:auto; padding:5px;">
                                            <?php foreach ($room_list as $rl): ?>
                                                <option value="<?= $rl['id'] ?>" <?= $rl['id'] == $b['room_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($rl['room_number']) ?> (<?= $rl['status'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="date" name="booking_date" value="<?= $b['booking_date'] ?>" style="width:auto; padding:4px;">
                                        <input type="time" name="start_time" value="<?= $b['start_time'] ?>" style="width:auto; padding:4px;">
                                        <input type="time" name="end_time" value="<?= $b['end_time'] ?>" style="width:auto; padding:4px;">
                                    </td>
                                    <td class="status-pending">PENDING</td>
                                    <td>
                                        <button type="submit" name="approve_booking" class="btn-sm">Update & Approve</button>
                                        <button type="submit" name="reject_booking" class="btn-sm btn-red">Reject</button>
                                    </td>
                                </form>
                            <?php else: ?>
                                <td><?= htmlspecialchars($b['room_number']) ?></td>
                                <td><?= $b['booking_date'] ?> | <?= date("h:i A", strtotime($b['start_time'])) ?> - <?= date("h:i A", strtotime($b['end_time'])) ?></td>
                                <td class="status-<?= $b['status'] ?>"><?= strtoupper($b['status']) ?></td>
                                <td><span style="font-size:12px; color:#94a3b8;">Processed</span></td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">No booking requests found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>Add New Campus Room</h3>
            <form method="POST">
                <input type="text" name="room_number" placeholder="Room Number (e.g. Room 601)" required>
                <input type="text" name="building" placeholder="Building Name" required>
                <input type="number" name="capacity" placeholder="Seat Capacity (e.g. 45)" required>
                <select name="room_type">
                    <option value="Classroom">Classroom</option>
                    <option value="Computer Lab">Computer Lab</option>
                    <option value="Seminar Room">Seminar Room</option>
                </select>
                <button type="submit" name="add_room">Add Room</button>
            </form>
        </div>

        <div class="card">
            <h3>Manage Campus Rooms</h3>
            <table>
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Building</th>
                        <th>Current Status</th>
                        <th>Change Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($room_list as $rm): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($rm['room_number']) ?></strong> (Cap: <?= $rm['capacity'] ?>)</td>
                            <td><?= htmlspecialchars($rm['building']) ?></td>
                            <td class="status-<?= $rm['status'] ?>"><?= strtoupper($rm['status']) ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:5px;">
                                    <input type="hidden" name="room_id" value="<?= $rm['id'] ?>">
                                    <select name="status" style="margin:0; padding:4px;">
                                        <option value="vacant" <?= $rm['status'] === 'vacant' ? 'selected' : '' ?>>Vacant</option>
                                        <option value="occupied" <?= $rm['status'] === 'occupied' ? 'selected' : '' ?>>Occupied</option>
                                        <option value="maintenance" <?= $rm['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                    </select>
                                    <button type="submit" name="update_room_status" class="btn-sm btn-blue" style="margin:0;">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>