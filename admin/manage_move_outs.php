<?php
session_start();
require_once '../connect.php'; // เชื่อมต่อฐานข้อมูล

// 1. เช็คสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

// --- 2. Logic: อัปเดตสถานะการโอนเงิน (Refund Status) ---
if (isset($_GET['update_refund']) && isset($_GET['id'])) {
    $id = $conn->real_escape_string($_GET['id']);
    $new_refund_status = $conn->real_escape_string($_GET['update_refund']);
    $conn->query("UPDATE move_out_requests SET refund_status = '$new_refund_status' WHERE id = '$id'");
    header("Location: manage_move_outs.php");
    exit();
}

// --- 3. Logic: เปลี่ยนสถานะพื้นฐาน (รับเรื่อง / ปฏิเสธ) ---
if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $conn->real_escape_string($_GET['id']);
    $status = $conn->real_escape_string($_GET['status']);
    $conn->query("UPDATE move_out_requests SET status = '$status' WHERE id = '$id'");
    header("Location: manage_move_outs.php");
    exit();
}

// --- 4. Logic: Checkout (ย้ายออกเสร็จสิ้น + คืนห้องว่าง) ---
if (isset($_GET['action']) && $_GET['action'] == 'checkout' && isset($_GET['req_id'])) {
    $req_id = $conn->real_escape_string($_GET['req_id']);
    $room_id = $conn->real_escape_string($_GET['room_id']);
    
    // อัปเดตสถานะคำร้องเป็น 'completed'
    $conn->query("UPDATE move_out_requests SET status = 'completed' WHERE id = '$req_id'");
    
    // คืนสถานะห้องเป็น 'available' (ว่าง)
    $conn->query("UPDATE rooms SET status = 'available' WHERE id = '$room_id'");
    
    // ตัดจบสัญญาเช่า (เปลี่ยนสถานะ Booking เป็น checked_out)
    $conn->query("UPDATE bookings SET status = 'checked_out' WHERE room_id = '$room_id' AND status = 'confirmed'");
    
    echo "<script>alert('ดำเนินการคืนห้องและตัดสัญญาเช่าเรียบร้อยแล้ว!'); window.location='manage_move_outs.php';</script>";
}

// 5. ดึงข้อมูลแจ้งย้ายออกทั้งหมด
$sql = "SELECT m.*, u.firstname, u.lastname, u.phone, r.room_number 
        FROM move_out_requests m
        JOIN users u ON m.user_id = u.id
        JOIN rooms r ON m.room_id = r.id
        ORDER BY m.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการรายการแจ้งย้ายออก - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Prompt', sans-serif; background-color: #f8f9fa; } 
        .table-card { border-radius: 15px; border: none; box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075); }
        .badge { font-weight: 500; }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-light bg-white shadow-sm mb-4">
        <div class="container-fluid px-4">
            <span class="navbar-brand mb-0 h1 text-primary fw-bold"><i class="bi bi-box-arrow-right me-2"></i>จัดการรายการแจ้งย้ายออก</span>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <div class="row">
            <div class="col-md-3 col-lg-2 mb-4">
                <?php include 'sidebar.php'; ?>
            </div>

            <div class="col-md-9 col-lg-10">
                <div class="card table-card">
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light text-nowrap">
                                    <tr>
                                        <th>วันที่แจ้ง/ย้าย</th>
                                        <th>ห้อง</th>
                                        <th>ผู้เช่า</th>
                                        <th>บัญชีรับเงินคืน</th>
                                        <th style="min-width: 180px;">สถานะเงินประกัน</th>
                                        <th>สถานะรวม</th>
                                        <th>จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted d-block">แจ้ง: <?php echo date('d/m/Y', strtotime($row['created_at'])); ?></small>
                                            <span class="fw-bold text-danger">ย้าย: <?php echo date('d/m/Y', strtotime($row['move_out_date'])); ?></span>
                                        </td>
                                        <td><span class="badge bg-danger px-3"><?php echo $row['room_number']; ?></span></td>
                                        <td>
                                            <?php echo $row['firstname'].' '.$row['lastname']; ?>
                                            <div class="small text-muted"><i class="bi bi-telephone"></i> <?php echo $row['phone']; ?></div>
                                        </td>
                                        <td>
                                            <?php if(!empty($row['bank_account'])): ?>
                                                <small class="fw-bold text-primary"><?php echo $row['bank_name']; ?></small><br>
                                                <small><?php echo $row['bank_account']; ?></small><br>
                                                <small class="text-muted">(<?php echo $row['bank_owner']; ?>)</small>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <form action="" method="GET">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <select name="update_refund" class="form-select form-select-sm" onchange="this.form.submit()" 
                                                    <?php echo ($row['status'] == 'completed' || $row['status'] == 'rejected') ? 'disabled' : ''; ?>>
                                                    <option value="pending" <?php if($row['refund_status'] == 'pending') echo 'selected'; ?>>🔴 ยังไม่ได้โอน</option>
                                                    <option value="processing" <?php if($row['refund_status'] == 'processing') echo 'selected'; ?>>🟡 กำลังดำเนินการ</option>
                                                    <option value="success" <?php if($row['refund_status'] == 'success') echo 'selected'; ?>>🟢 โอนสำเร็จแล้ว</option>
                                                </select>
                                            </form>
                                        </td>

                                        <td>
                                            <?php 
                                                $status = trim($row['status']); // ลบช่องว่างออก
                                                $refund = $row['refund_status'];

                                                if($status == 'pending') {
                                                    echo '<span class="badge bg-warning text-dark px-3 rounded-pill">รออนุมัติ</span>';
                                                } 
                                                elseif($status == 'approved') {
                                                    // ถ้าโอนเงินสำเร็จแล้ว ให้เปลี่ยนป้ายเป็น "รอคืนห้อง" เพื่อให้แอดมินรู้
                                                    if($refund == 'success') {
                                                        echo '<span class="badge bg-info text-white px-3 rounded-pill fw-bold">รอคืนห้องพัก</span>';
                                                    } else {
                                                        echo '<span class="badge bg-info text-dark px-3 rounded-pill">รับเรื่องแล้ว</span>';
                                                    }
                                                } 
                                                elseif($status == 'completed') {
                                                    echo '<span class="badge bg-success px-3 rounded-pill"><i class="bi bi-check-all"></i> ย้ายออกสำเร็จ</span>';
                                                } 
                                                elseif($status == 'rejected') {
                                                    echo '<span class="badge bg-secondary px-3 rounded-pill">ยกเลิก</span>';
                                                }
                                                else {
                                                    // กรณีสถานะหลุดโผ ให้แสดงสถานะดิบจาก DB
                                                    echo '<span class="badge bg-dark px-3 rounded-pill">'.$status.'</span>';
                                                }
                                            ?>
                                        </td>

                                        <td>
                                            <div class="btn-group-vertical w-100">
                                            <?php if($row['status'] == 'pending'): ?>
                                                <a href="?id=<?php echo $row['id']; ?>&status=approved" class="btn btn-sm btn-outline-primary mb-1 rounded-pill" onclick="return confirm('ยืนยันรับเรื่อง?');">รับเรื่อง</a>
                                                <a href="?id=<?php echo $row['id']; ?>&status=rejected" class="btn btn-sm btn-outline-secondary rounded-pill">ปฏิเสธ</a>

                                            <?php elseif($row['status'] == 'approved'): ?>
                                                <a href="?action=checkout&req_id=<?php echo $row['id']; ?>&room_id=<?php echo $row['room_id']; ?>" 
                                                   class="btn btn-sm btn-danger rounded-pill <?php echo ($row['refund_status'] != 'success') ? 'disabled' : ''; ?>" 
                                                   onclick="return confirm('ยืนยันการคืนห้องพัก? \n- สถานะห้องจะกลับเป็น ว่าง \n- สัญญาเช่าจะสิ้นสุดลง');">
                                                   <i class="bi bi-box-arrow-right"></i> คืนห้องพัก
                                                </a>
                                                <?php if($row['refund_status'] != 'success'): ?>
                                                    <small class="text-danger text-center mt-1" style="font-size: 0.7rem;">*ต้องโอนเงินก่อนคืนห้อง</small>
                                                <?php endif; ?>

                                            <?php else: ?>
                                                <span class="text-muted small text-center">- เรียบร้อย -</span>
                                            <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>