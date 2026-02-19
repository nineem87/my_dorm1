<?php
$servername = "localhost";
$username = "root";
$password = ""; // ถ้าใช้ XAMPP ปกติรหัสผ่านจะว่าง
$dbname = "my_dorm"; // ชื่อฐานข้อมูลที่ตั้งไว้

// สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password, $dbname);

// เช็คการเชื่อมต่อ
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
// ตั้งค่าภาษาไทย
$conn->set_charset("utf8");
?>