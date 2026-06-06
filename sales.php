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

if(isset($_POST['add_sale'])) {
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $employee_name = mysqli_real_escape_string($conn, $_POST['employee_name']);
    mysqli_query($conn, "INSERT INTO sales (product_name, amount, employee_name) VALUES ('$product_name', '$amount', '$employee_name')");
    mysqli_query($conn, "UPDATE realtime_data SET total_sales = total_sales + $amount, total_orders = total_orders + 1, today_sales = today_sales + $amount");
    echo "<script>window.location.href='sales.php';</script>";
}

if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sale = mysqli_fetch_assoc(mysqli_query($conn, "SELECT amount FROM sales WHERE id=$id"));
    mysqli_query($conn, "DELETE FROM sales WHERE id=$id");
    mysqli_query($conn, "UPDATE realtime_data SET total_sales = total_sales - ".$sale['amount'].", total_orders = total_orders - 1, today_sales = today_sales - ".$sale['amount']."");
    echo "<script>window.location.href = 'sales.php';</script>";
}

if(isset($_POST['edit_sale'])) {
    $id = $_POST['sale_id'];
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $amount = mysqli_real_escape_string($conn, $_POST['amount']);
    $employee_name = mysqli_real_escape_string($conn, $_POST['employee_name']);
    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT amount FROM sales WHERE id=$id"));
    $diff = $amount - $old['amount'];
    mysqli_query($conn, "UPDATE sales SET product_name='$product_name', amount='$amount', employee_name='$employee_name' WHERE id=$id");
    mysqli_query($conn, "UPDATE realtime_data SET total_sales = total_sales + $diff");
    echo "<script>window.location.href = 'sales.php';</script>";
}

$all_sales = mysqli_query($conn, "SELECT * FROM sales ORDER BY sale_time DESC");
$total_sales_amount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM sales"))['total'];
$employees_list = mysqli_query($conn, "SELECT name FROM employees");
$languages = getLanguages();
$currentLang = $_SESSION['user_language'];
$edit_sale = null;
if(isset($_GET['edit'])) {
    $edit_sale = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM sales WHERE id=".$_GET['edit']));
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management | BOSS DASHBOARD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: #f0f2f5;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0f172a, #1e293b);
            color: #fff;
            position: fixed;
            height: 100%;
            left: 0;
            top: 0;
            transition: 0.3s;
            z-index: 100;
        }

        .sidebar-brand {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-brand i {
            font-size: 40px;
            color: #ffd700;
        }

        .sidebar-brand h3 {
            margin-top: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 15px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 10px;
            gap: 12px;
            margin-bottom: 5px;
        }

        .sidebar-menu li a:hover {
            background: rgba(102, 126, 234, 0.2);
            color: #fff;
        }

        .sidebar-menu li.active a {
            background: rgba(102, 126, 234, 0.2);
            color: #fff;
        }

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }

        .topbar {
            background: #fff;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .datetime {
            display: flex;
            gap: 15px;
            background: #f1f5f9;
            padding: 8px 20px;
            border-radius: 40px;
        }

        .datetime i {
            color: #667eea;
        }

        .language-dropdown select {
            padding: 8px 15px;
            border-radius: 40px;
            border: 1px solid #e2e8f0;
            background: #f1f5f9;
            cursor: pointer;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f1f5f9;
            padding: 8px 18px;
            border-radius: 40px;
        }

        .user-info i {
            font-size: 28px;
            color: #667eea;
        }

        .content-area {
            padding: 25px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 28px;
            color: #1e293b;
        }

        .stats-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stats-card h3 {
            font-size: 14px;
            opacity: 0.9;
        }

        .stats-card .value {
            font-size: 36px;
            font-weight: bold;
        }

        .card {
            background: #fff;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .card-header {
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 18px;
            color: #1e293b;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-danger {
            background: #e74c3c;
        }

        .btn-warning {
            background: #f39c12;
        }

        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 12px 10px;
            background: #f8fafc;
            color: #475569;
        }

        .data-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .footer {
            background: #fff;
            padding: 15px 25px;
            text-align: center;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }

        @media(max-width:768px) {
            .sidebar {
                left: -260px;
            }

            .main-content {
                margin-left: 0;
            }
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
            <li class="active"><a href="sales.php"><i class="fas fa-chart-bar"></i> Sales</a></li>
            <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
            <li><a href="attendance.php"><i class="fas fa-clock"></i> Attendance</a></li>
            <li><a href="notices.php"><i class="fas fa-bell"></i> Notices</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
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
                    <option value="<?php echo $lang['language_code']; ?>" <?php echo
                        ($currentLang==$lang['language_code']) ? 'selected' : '' ; ?>>
                        <?php echo $lang['language_name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>
                    <?php echo $_SESSION['boss_user']; ?>
                </span>
            </div>
        </div>

        <div class="content-area">
            <div class="page-header">
                <h1><i class="fas fa-chart-bar"></i> Sales Management</h1>
            </div>

            <div class="stats-card">
                <div>
                    <h3>TOTAL SALES REVENUE</h3>
                    <div class="value">PKR
                        <?php echo number_format($total_sales_amount); ?>
                    </div>
                </div>
                <i class="fas fa-dollar-sign" style="font-size:50px;opacity:0.5;"></i>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-plus"></i>
                        <?php echo $edit_sale ? 'Edit Sale' : 'Add New Sale'; ?>
                    </h3>
                </div>
                <form method="POST">
                    <?php if($edit_sale): ?>
                    <input type="hidden" name="sale_id" value="<?php echo $edit_sale['id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="product_name"
                            value="<?php echo $edit_sale ? $edit_sale['product_name'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Amount (PKR)</label>
                        <input type="number" name="amount" value="<?php echo $edit_sale ? $edit_sale['amount'] : ''; ?>"
                            required>
                    </div>
                    <div class="form-group">
                        <label>Employee Name</label>
                        <select name="employee_name" required>
                            <option value="">Select Employee</option>
                            <?php 
                        mysqli_data_seek($employees_list, 0);
                        while($emp = mysqli_fetch_assoc($employees_list)): ?>
                            <option value="<?php echo $emp['name']; ?>" <?php echo ($edit_sale &&
                                $edit_sale['employee_name']==$emp['name']) ? 'selected' : '' ; ?>>
                                <?php echo $emp['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" name="<?php echo $edit_sale ? 'edit_sale' : 'add_sale'; ?>" class="btn">
                        <i class="fas fa-save"></i>
                        <?php echo $edit_sale ? 'Update Sale' : 'Add Sale'; ?>
                    </button>
                    <?php if($edit_sale): ?>
                    <a href="sales.php" class="btn" style="background:#94a3b8;"><i class="fas fa-times"></i> Cancel</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> All Sales Transactions</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Amount</th>
                            <th>Employee</th>
                            <th>Date & Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($all_sales)) { ?>
                        <tr>
                            <td>
                                <?php echo $row['id']; ?>
                            </td>
                            <td>
                                <?php echo $row['product_name']; ?>
                            </td>
                            <td>PKR
                                <?php echo number_format($row['amount']); ?>
                            </td>
                            <td>
                                <?php echo $row['employee_name']; ?>
                            </td>
                            <td>
                                <?php echo date('d M Y, h:i A', strtotime($row['sale_time'])); ?>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm"
                                    style="background:#f39c12;color:#fff;">Edit</a>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this sale?')">Delete</a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="footer">
            <p><i class="fas fa-crown"></i> BOSS DASHBOARD | Sales Management System</p>
        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            document.getElementById('currentDate').innerText = now.toLocaleDateString('en-PK', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            document.getElementById('currentTime').innerText = now.toLocaleTimeString('en-PK');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
        function changeLanguage(lang) {
            window.location.href = 'change_language.php?lang=' + lang;
        }
    </script>
</body>

</html>