<?php
// শুধু localhost থেকে চলবে: localhost/SmartCampusRoomFinder/test_mail.php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'])) { http_response_code(403); die("Forbidden"); }
require_once 'config.php';
$r = sendMail(env('SMTP_USER'), 'Test', 'SMTP Test - SmartCampusRoomFinder', '<h3>SMTP কাজ করছে ✅</h3>');
echo ($r === true) ? "✅ টেস্ট মেইল পাঠানো হয়েছে: " . htmlspecialchars(env('SMTP_USER')) . " (ইনবক্স/Spam দেখো)" : "❌ ব্যর্থ: " . htmlspecialchars($r);
