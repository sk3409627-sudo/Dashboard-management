<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if(!isset($_SESSION['boss_user'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_SESSION['user_language'])) {
    $email = $_SESSION['boss_user'];
    $result = mysqli_query($conn, "SELECT preferred_language FROM users WHERE email='$email'");
    $user = mysqli_fetch_assoc($result);
    $_SESSION['user_language'] = $user['preferred_language'] ? $user['preferred_language'] : 'en';
}

date_default_timezone_set('Asia/Karachi');
$today = date('Y-m-d');
$current_datetime = date('Y-m-d H:i:s');
$check_out_limit = '17:00:00';

if(isset($_GET['check_in_on_time'])) {
    $emp_id = (int)$_GET['check_in_on_time'];
    $existing = mysqli_query($conn, "SELECT * FROM attendance WHERE employee_id=$emp_id AND date='$today'");
    if(mysqli_num_rows($existing) == 0) {
        mysqli_query($conn, "INSERT INTO attendance (employee_id, check_in_time, status, date) VALUES ($emp_id, '$current_datetime', 'on_time', '$today')");
        echo "<script>alert('✓ On Time Check-in successful! Employee came on time.');window.location.href='attendance.php';</script>";
    } else {
        echo "<script>alert('Already checked in today!');window.location.href='attendance.php';</script>";
    }
}

if(isset($_GET['check_in_late'])) {
    $emp_id = (int)$_GET['check_in_late'];
    $existing = mysqli_query($conn, "SELECT * FROM attendance WHERE employee_id=$emp_id AND date='$today'");
    if(mysqli_num_rows($existing) == 0) {
        mysqli_query($conn, "INSERT INTO attendance (employee_id, check_in_time, status, date) VALUES ($emp_id, '$current_datetime', 'late', '$today')");
        echo "<script>alert('⚠ Late Check-in successful! Employee came late.');window.location.href='attendance.php';</script>";
    } else {
        echo "<script>alert('Already checked in today!');window.location.href='attendance.php';</script>";
    }
}

if(isset($_GET['check_out'])) {
    $emp_id = (int)$_GET['check_out'];
    $attendance = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM attendance WHERE employee_id=$emp_id AND date='$today'"));
    if($attendance && empty($attendance['check_out_time'])) {
        $check_in = strtotime($attendance['check_in_time']);
        $check_out = strtotime($current_datetime);
        $hours = round(($check_out - $check_in) / 3600, 2);
        
        $current_time = date('H:i:s');
        $final_status = $attendance['status'];
        if($current_time < $check_out_limit) {
            $final_status = 'early_leave';
        }
        
        mysqli_query($conn, "UPDATE attendance SET check_out_time='$current_datetime', working_hours=$hours, status='$final_status' WHERE employee_id=$emp_id AND date='$today'");
        echo "<script>alert('Check-out successful! Working hours: $hours hours');window.location.href='attendance.php';</script>";
    } else {
        echo "<script>alert('No check-in found for today!');window.location.href='attendance.php';</script>";
    }
}

if(isset($_POST['update_attendance'])) {
    $id = (int)$_POST['att_id'];
    $check_in_time = $_POST['check_in_time'];
    $check_out_time = $_POST['check_out_time'];
    $status = $_POST['status'];
    
    if(!empty($check_in_time) && !empty($check_out_time)) {
        $check_in_sec = strtotime($check_in_time);
        $check_out_sec = strtotime($check_out_time);
        $hours = round(($check_out_sec - $check_in_sec) / 3600, 2);
        mysqli_query($conn, "UPDATE attendance SET check_in_time='$check_in_time', check_out_time='$check_out_time', working_hours=$hours, status='$status' WHERE id=$id");
    } elseif(!empty($check_in_time)) {
        mysqli_query($conn, "UPDATE attendance SET check_in_time='$check_in_time', status='$status' WHERE id=$id");
    } elseif(!empty($check_out_time)) {
        mysqli_query($conn, "UPDATE attendance SET check_out_time='$check_out_time', status='$status' WHERE id=$id");
    }
    echo "<script>alert('Attendance updated successfully!');window.location.href='attendance.php';</script>";
}

if(isset($_GET['delete_attendance'])) {
    $id = (int)$_GET['delete_attendance'];
    mysqli_query($conn, "DELETE FROM attendance WHERE id=$id");
    echo "<script>alert('Attendance record deleted!');window.location.href='attendance.php';</script>";
}

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$selected_date = isset($_GET['date']) ? $_GET['date'] : $today;

$employees = mysqli_query($conn, "SELECT * FROM employees ORDER BY name ASC");
$attendance_records = mysqli_query($conn, "SELECT a.*, e.name FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE DATE_FORMAT(a.date, '%Y-%m') = '$month' ORDER BY a.date DESC");

$languages = getLanguages();
$currentLang = $_SESSION['user_language'];
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Attendance System | BOSS DASHBOARD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
        body{background:#f0f2f5;}
        
        .sidebar{width:260px;background:linear-gradient(180deg,#0f172a,#1e293b);color:#fff;position:fixed;height:100%;left:0;top:0;transition:0.3s;z-index:100;overflow-y:auto;}
        .sidebar-brand{padding:25px 20px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.1);}
        .sidebar-brand i{font-size:40px;color:#ffd700;}
        .sidebar-brand h3{margin-top:10px;}
        .sidebar-menu{list-style:none;padding:20px 15px;}
        .sidebar-menu li a{display:flex;align-items:center;padding:12px 18px;color:#cbd5e1;text-decoration:none;border-radius:10px;gap:12px;margin-bottom:5px;transition:0.3s;}
        .sidebar-menu li a:hover{background:rgba(102,126,234,0.2);color:#fff;}
        .sidebar-menu li.active a{background:rgba(102,126,234,0.2);color:#fff;}
        
        .main-content{margin-left:260px;min-height:100vh;}
        .topbar{background:#fff;padding:15px 25px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;box-shadow:0 2px 10px rgba(0,0,0,0.05);position:sticky;top:0;z-index:99;}
        .datetime{display:flex;gap:15px;background:#f1f5f9;padding:8px 20px;border-radius:40px;}
        .datetime i{color:#667eea;}
        .language-dropdown select{padding:8px 15px;border-radius:40px;border:1px solid #e2e8f0;background:#f1f5f9;cursor:pointer;}
        .user-info{display:flex;align-items:center;gap:10px;background:#f1f5f9;padding:8px 18px;border-radius:40px;}
        .user-info i{font-size:28px;color:#667eea;}
        
        .content-area{padding:25px;}
        .page-header{margin-bottom:25px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;}
        .page-header h1{font-size:28px;color:#1e293b;}
        
        .live-clock{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;padding:25px;border-radius:20px;margin-bottom:25px;text-align:center;}
        .live-clock h2{font-size:52px;margin-bottom:10px;letter-spacing:3px;}
        .live-clock p{font-size:18px;opacity:0.9;}
        .live-clock small{display:block;margin-top:10px;opacity:0.7;}
        
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:15px;margin-bottom:25px;}
        .stat-card{background:#fff;border-radius:16px;padding:20px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,0.05);transition:0.3s;}
        .stat-card:hover{transform:translateY(-3px);}
        .stat-card .number{font-size:32px;font-weight:bold;}
        .stat-card .label{color:#64748b;margin-top:5px;font-size:13px;}
        .stat-card.on_time .number{color:#27ae60;}
        .stat-card.late .number{color:#e67e22;}
        .stat-card.absent .number{color:#e74c3c;}
        .stat-card.early .number{color:#f1c40f;}
        
        .date-selector{background:#fff;border-radius:16px;padding:15px 20px;margin-bottom:25px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;}
        .date-selector input{padding:10px 15px;border:1px solid #e2e8f0;border-radius:10px;}
        .btn{display:inline-block;padding:8px 16px;border:none;border-radius:8px;cursor:pointer;font-weight:bold;text-decoration:none;font-size:13px;}
        .btn-primary{background:#667eea;color:#fff;}
        .btn-on-time{background:#27ae60;color:#fff;}
        .btn-late{background:#e67e22;color:#fff;}
        .btn-danger{background:#e74c3c;color:#fff;}
        .btn-warning{background:#f39c12;color:#fff;}
        .btn-sm{padding:5px 10px;font-size:11px;}
        
        .attendance-table{background:#fff;border-radius:16px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.05);margin-bottom:25px;overflow-x:auto;}
        .attendance-table h3{margin-bottom:15px;color:#1e293b;padding-bottom:10px;border-bottom:2px solid #f1f5f9;}
        .data-table{width:100%;border-collapse:collapse;min-width:500px;}
        .data-table th{text-align:left;padding:12px 10px;background:#f8fafc;color:#475569;font-weight:600;font-size:13px;}
        .data-table td{padding:12px 10px;border-bottom:1px solid #e2e8f0;font-size:13px;}
        .data-table tr:hover td{background:#f8fafc;}
        
        .badge{padding:5px 12px;border-radius:30px;font-size:11px;font-weight:bold;display:inline-block;}
        .badge-on_time{background:#dcfce7;color:#15803d;}
        .badge-late{background:#fed7aa;color:#9a3412;}
        .badge-absent{background:#fee2e2;color:#b91c1c;}
        .badge-early_leave{background:#fef9c3;color:#854d0e;}
        
        .action-buttons{display:flex;gap:5px;flex-wrap:wrap;}
        
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;justify-content:center;align-items:center;}
        .modal-content{background:#fff;border-radius:20px;padding:25px;max-width:500px;width:90%;}
        .modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:10px;border-bottom:2px solid #f1f5f9;}
        .modal-header h3{color:#1e293b;}
        .close{cursor:pointer;font-size:28px;color:#94a3b8;}
        .form-group{margin-bottom:15px;}
        .form-group label{display:block;margin-bottom:8px;color:#475569;font-weight:500;}
        .form-group input,.form-group select{width:100%;padding:10px;border:1px solid #e2e8f0;border-radius:8px;}
        
        .footer{background:#fff;padding:15px 25px;text-align:center;color:#94a3b8;border-top:1px solid #e2e8f0;font-size:12px;}
        
        @media(max-width:992px){
            .sidebar{left:-260px;}
            .main-content{margin-left:0;}
            .stats-grid{grid-template-columns:repeat(2,1fr);}
        }
        @media(max-width:768px){
            .content-area{padding:15px;}
            .live-clock h2{font-size:32px;}
            .stats-grid{grid-template-columns:repeat(2,1fr);}
            .stat-card .number{font-size:24px;}
            .date-selector{flex-direction:column;align-items:stretch;}
            .action-buttons{flex-direction:column;}
            .btn{text-align:center;}
        }
        @media(max-width:480px){
            .stats-grid{grid-template-columns:1fr;}
            .topbar{flex-direction:column;}
            .datetime{justify-content:center;}
            .user-info{justify-content:center;}
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-chart-line"></i>
        <h3>BOSS PANEL</h3>
    </div>
    <ul class="sidebar-menu">
        <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="sales.php"><i class="fas fa-chart-bar"></i> Sales</a></li>
        <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
        <li class="active"><a href="attendance.php"><i class="fas fa-clock"></i> Attendance</a></li>
        <li><a href="notices.php"><i class="fas fa-bell"></i> Notices</a></li>
        <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        <li><a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="topbar">
        <div class="datetime">
            <div><i class="fas fa-calendar-alt"></i> <span id="currentDate"></span></div>
            <div><i class="fas fa-clock"></i> <span id="currentTime"></span></div>
        </div>
        <div class="language-dropdown">
            <select id="langSelect" onchange="changeLanguage(this.value)">
                <?php foreach($languages as $lang): ?>
                <option value="<?php echo $lang['language_code']; ?>" <?php echo ($currentLang == $lang['language_code']) ? 'selected' : ''; ?>>
                    <?php echo $lang['language_name']; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?php echo $_SESSION['boss_user']; ?></span>
        </div>
    </div>

    <div class="content-area">
        <div class="page-header">
            <h1><i class="fas fa-clock"></i> Attendance Management System</h1>
        </div>

        <div class="live-clock">
            <h2 id="liveTime">--:--:--</h2>
            <p id="liveDate">--</p>
            <small><i class="fas fa-info-circle"></i> <span style="background:#27ae60;padding:2px 8px;border-radius:20px;">🟢 On Time Button</span> - Employee came on time &nbsp;&nbsp; <span style="background:#e67e22;padding:2px 8px;border-radius:20px;">🟠 Late Button</span> - Employee came late</small>
        </div>

        <?php
        $total_on_time = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM attendance WHERE date='$today' AND status='on_time'"));
        $total_late = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM attendance WHERE date='$today' AND status='late'"));
        $total_absent = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM employees WHERE id NOT IN (SELECT employee_id FROM attendance WHERE date='$today')"));
        $total_early = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM attendance WHERE date='$today' AND status='early_leave'"));
        ?>
        
        <div class="stats-grid">
            <div class="stat-card on_time"><div class="number"><?php echo $total_on_time; ?></div><div class="label"><i class="fas fa-check-circle"></i> On Time</div></div>
            <div class="stat-card late"><div class="number"><?php echo $total_late; ?></div><div class="label"><i class="fas fa-clock"></i> Late</div></div>
            <div class="stat-card absent"><div class="number"><?php echo $total_absent; ?></div><div class="label"><i class="fas fa-times-circle"></i> Absent</div></div>
            <div class="stat-card early"><div class="number"><?php echo $total_early; ?></div><div class="label"><i class="fas fa-sign-out-alt"></i> Early Leave</div></div>
        </div>

        <div class="date-selector">
            <div>
                <label><i class="fas fa-calendar"></i> Select Date: </label>
                <input type="date" id="datePicker" value="<?php echo $selected_date; ?>" onchange="window.location.href='?date='+this.value">
            </div>
            <div>
                <label><i class="fas fa-chart-line"></i> Monthly Report: </label>
                <input type="month" id="monthPicker" value="<?php echo $month; ?>" onchange="window.location.href='?month='+this.value">
                <a href="attendance.php" class="btn btn-primary btn-sm"><i class="fas fa-sync"></i> Reset</a>
            </div>
        </div>

        <div class="attendance-table">
            <h3><i class="fas fa-users"></i> Attendance (<?php echo date('d M Y', strtotime($selected_date)); ?>)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee Name</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Hours</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $count = 1;
                    $emp_query = mysqli_query($conn, "SELECT * FROM employees ORDER BY name ASC");
                    while($emp = mysqli_fetch_assoc($emp_query)):
                        $att = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM attendance WHERE employee_id=".$emp['id']." AND date='$selected_date'"));
                        
                        $check_in = $att ? $att['check_in_time'] : null;
                        $check_out = $att ? $att['check_out_time'] : null;
                        $hours = $att ? $att['working_hours'] : null;
                        $status = $att ? $att['status'] : 'absent';
                        $att_id = $att ? $att['id'] : 0;
                        
                        $badgeClass = '';
                        $statusText = '';
                        if($status == 'on_time') { $badgeClass = 'badge-on_time'; $statusText = 'On Time'; }
                        elseif($status == 'late') { $badgeClass = 'badge-late'; $statusText = 'Late'; }
                        elseif($status == 'early_leave') { $badgeClass = 'badge-early_leave'; $statusText = 'Early Leave'; }
                        else { $badgeClass = 'badge-absent'; $statusText = 'Absent'; }
                    ?>
                    <tr>
                        <td><?php echo $count++; ?></td>
                        <td><i class="fas fa-user-circle" style="color:#667eea;"></i> <?php echo htmlspecialchars($emp['name']); ?></td>
                        <td><?php echo $check_in ? date('h:i A', strtotime($check_in)) : '<span style="color:#94a3b8;">--:--</span>'; ?></td>
                        <td><?php echo $check_out ? date('h:i A', strtotime($check_out)) : '<span style="color:#94a3b8;">--:--</span>'; ?></td>
                        <td><?php echo $hours ? $hours . ' hrs' : '-'; ?></td>
                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span></td>
                        <td class="action-buttons">
                            <?php if(!$att_id || !$check_in): ?>
                            <a href="?check_in_on_time=<?php echo $emp['id']; ?>" class="btn btn-on-time btn-sm"><i class="fas fa-check-circle"></i> On Time</a>
                            <a href="?check_in_late=<?php echo $emp['id']; ?>" class="btn btn-late btn-sm"><i class="fas fa-clock"></i> Late</a>
                            <?php endif; ?>
                            <?php if($att_id && $check_in && !$check_out): ?>
                            <a href="?check_out=<?php echo $emp['id']; ?>" class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Check Out</a>
                            <?php endif; ?>
                            <?php if($att_id): ?>
                            <button onclick="editAttendance(<?php echo $att_id; ?>, '<?php echo htmlspecialchars($emp['name']); ?>', '<?php echo $check_in; ?>', '<?php echo $check_out; ?>', '<?php echo $status; ?>')" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</button>
                            <a href="?delete_attendance=<?php echo $att_id; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i> Del</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="attendance-table">
            <h3><i class="fas fa-history"></i> Attendance History (<?php echo $month; ?>)</h3>
            <table class="data-table">
                <thead>
                    <tr><th>Employee</th><th>Date</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($attendance_records) > 0): ?>
                        <?php while($hist = mysqli_fetch_assoc($attendance_records)): 
                            $badgeClass = '';
                            if($hist['status'] == 'on_time') $badgeClass = 'badge-on_time';
                            elseif($hist['status'] == 'late') $badgeClass = 'badge-late';
                            elseif($hist['status'] == 'early_leave') $badgeClass = 'badge-early_leave';
                            else $badgeClass = 'badge-absent';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($hist['name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($hist['date'])); ?></td>
                            <td><?php echo $hist['check_in_time'] ? date('h:i A', strtotime($hist['check_in_time'])) : '-'; ?></td>
                            <td><?php echo $hist['check_out_time'] ? date('h:i A', strtotime($hist['check_out_time'])) : '-'; ?></td>
                            <td><?php echo $hist['working_hours'] ? $hist['working_hours'] . ' hrs' : '-'; ?></td>
                            <td><span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $hist['status'])); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">No attendance records found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="footer">
        <p><i class="fas fa-crown"></i> BOSS DASHBOARD | Attendance Management System</p>
    </div>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Attendance</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="att_id" id="att_id">
            <div class="form-group">
                <label>Employee Name</label>
                <input type="text" id="emp_name" disabled style="background:#f1f5f9;">
            </div>
            <div class="form-group">
                <label>Check In Time</label>
                <input type="datetime-local" name="check_in_time" id="check_in_time">
            </div>
            <div class="form-group">
                <label>Check Out Time</label>
                <input type="datetime-local" name="check_out_time" id="check_out_time">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="status">
                    <option value="on_time">On Time</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="early_leave">Early Leave</option>
                </select>
            </div>
            <button type="submit" name="update_attendance" class="btn btn-primary" style="width:100%;"><i class="fas fa-save"></i> Update Attendance</button>
        </form>
    </div>
</div>

<script>
    function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('currentDate').innerText = now.toLocaleDateString('en-PK', dateOptions);
        document.getElementById('currentTime').innerText = now.toLocaleTimeString('en-PK');
        document.getElementById('liveTime').innerText = now.toLocaleTimeString('en-PK');
        document.getElementById('liveDate').innerHTML = now.toLocaleDateString('en-PK', dateOptions);
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    function changeLanguage(lang) {
        window.location.href = 'change_language.php?lang=' + lang;
    }
    
    function editAttendance(id, name, check_in, check_out, status) {
        document.getElementById('att_id').value = id;
        document.getElementById('emp_name').value = name;
        if(check_in && check_in != '') document.getElementById('check_in_time').value = check_in.replace(' ', 'T');
        if(check_out && check_out != '') document.getElementById('check_out_time').value = check_out.replace(' ', 'T');
        document.getElementById('status').value = status;
        document.getElementById('editModal').style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        if(event.target == document.getElementById('editModal')) {
            closeModal();
        }
    }
</script>
</body>
</html>