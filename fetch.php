<?php
require_once 'config.php';
$conn = db();
expireBookings($conn);
$type = $_GET['type'] ?? 'rooms';

function h($s) { return htmlspecialchars($s, ENT_QUOTES); }

$roomsRes = $conn->query("SELECT id, room_name FROM rooms ORDER BY id");
$noTable  = ($roomsRes === false);

if ($type === 'rooms') {
    if ($noTable) { echo "<p class='msg-error'>Rooms table missing! database_update2.sql রান করো।</p>"; }
    elseif ($roomsRes->num_rows === 0) { echo "<p style='color:#64748b;'>No rooms added yet. Admin Panel থেকে রুম যোগ করো।</p>"; }
    else {
        $stmt = $conn->prepare("SELECT status, class_time FROM room_bookings WHERE room_name=? AND status IN ('Pending', 'Approved') ORDER BY id DESC LIMIT 1");
        while ($r = $roomsRes->fetch_assoc()) {
            $room = $r['room_name'];
            $stmt->bind_param("s", $room);
            $stmt->execute();
            $res = $stmt->get_result();
            $name = h($room);
            if ($res->num_rows > 0) {
                $row = $res->fetch_assoc();
                if ($row['status'] === 'Approved') {
                    echo "<div class='room-card'><h3>$name</h3><span class='badge-booked'>Booked (" . h($row['class_time']) . ")</span></div>";
                } else {
                    echo "<div class='room-card'><h3>$name</h3><span class='badge-pending'>Pending Approval</span></div>";
                }
            } else {
                echo "<div class='room-card'><h3>$name</h3><span class='badge-free'>Available (Free)</span></div>";
            }
        }
    }

} elseif ($type === 'options') {
    echo "<option value=''>-- Choose Room --</option>";
    if (!$noTable) {
        while ($r = $roomsRes->fetch_assoc()) {
            echo "<option value='" . h($r['room_name']) . "'>" . h($r['room_name']) . "</option>";
        }
    }

} elseif ($type === 'roomlist') {
    if ($noTable) { echo "<p class='msg-error'>Rooms table missing! database_update2.sql রান করো।</p>"; }
    elseif ($roomsRes->num_rows === 0) { echo "<p style='color:#64748b;'>No rooms yet.</p>"; }
    else {
        while ($r = $roomsRes->fetch_assoc()) {
            $id = (int) $r['id'];
            echo "<div class='room-item'><span>" . h($r['room_name']) . "</span>
                  <button type='button' class='btn-cancel' onclick='deleteRoom($id)'>Remove</button></div>";
        }
    }

} else {
    $res = $conn->query("SELECT * FROM room_bookings ORDER BY id DESC");
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $status = $row['status'];

            if ($status === 'Approved') {
                $badge = 'badge-booked'; $label = 'Approved';
            } elseif ($status === 'Pending') {
                $badge = 'badge-pending'; $label = 'Pending';
            } elseif ($status === 'Unverified') {
                $badge = 'badge-unverified'; $label = 'Email not verified';
            } elseif ($status === 'Expired') {
                $badge = 'badge-unverified'; $label = 'Expired';
            } elseif ($status === 'Completed') {
                $badge = 'badge-done'; $label = 'Completed';
            } else {
                $badge = 'badge-free'; $label = h($status);
            }

            if ($status === 'Pending') {
                $actions = "<button class='btn-approve' onclick='adminAction($id, \"Approved\")'>Approve</button>
                            <button class='btn-cancel' onclick='adminAction($id, \"Cancelled\")'>Cancel</button>";
            } elseif ($status === 'Approved') {
                $actions = "<button class='btn-cancel' onclick='adminAction($id, \"Cancelled\")'>Cancel (No-Show)</button>";
            } elseif ($status === 'Unverified') {
                $actions = "<span style='color:#64748b; font-size:12px;'>Waiting for email verification</span>";
            } else {
                $actions = "<span style='color:#64748b; font-size:12px;'>Closed</span>";
            }

            echo "<tr>
                    <td>" . h($row['student_name']) . "<br><small style='color:#64748b;'>" . h($row['email']) . "</small></td>
                    <td>" . h($row['room_name']) . "</td>
                    <td>" . h($row['class_time']) . "</td>
                    <td><span class='$badge'>$label</span></td>
                    <td>$actions</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='5' style='text-align:center; color:#64748b;'>No booking requests yet</td></tr>";
    }
}
$conn->close();
?>
