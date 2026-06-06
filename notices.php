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

$all_notices = mysqli_query($conn, "SELECT * FROM notices ORDER BY created_at DESC");
$languages = getLanguages();
$currentLang = $_SESSION['user_language'];

if(isset($_POST['add_notice'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    $created_by = $_SESSION['boss_user'];
    mysqli_query($conn, "INSERT INTO notices (title, message, priority, created_by) VALUES ('$title', '$message', '$priority', '$created_by')");
    echo "<script>window.location.href='notices.php';</script>";
}

if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM notices WHERE id=$id");
    echo "<script>window.location.href = 'notices.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices Management | BOSS DASHBOARD</title>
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

        .sidebar-menu li a:hover,
        .sidebar-menu li.active a {
            background: rgba(102, 126, 234, 0.2);
            color: #fff;
        }

        .main-content {
            margin-left: 260px;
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

        .form-card,
        .list-card {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #475569;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-danger {
            background: #e74c3c;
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
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .priority-high {
            color: #e74c3c;
            font-weight: bold;
        }

        .priority-medium {
            color: #f39c12;
            font-weight: bold;
        }

        .priority-low {
            color: #27ae60;
            font-weight: bold;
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
            <li><a href="sales.php"><i class="fas fa-chart-bar"></i> Sales</a></li>
            <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
            <li class="active"><a href="notices.php"><i class="fas fa-bell"></i> Notices</a></li>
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
                <h1><i class="fas fa-bell"></i> Notices Management</h1>
            </div>

            <div class="form-card">
                <h3><i class="fas fa-plus"></i> Add New Notice</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <button type="submit" name="add_notice" class="btn"><i class="fas fa-save"></i> Add Notice</button>
                </form>
            </div>

            <div class="list-card">
                <h3><i class="fas fa-list"></i> All Notices</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Message</th>
                            <th>Priority</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($notice = mysqli_fetch_assoc($all_notices)) { 
                        $priorityClass = '';
                        if($notice['priority'] == 'high') $priorityClass = 'priority-high';
                        elseif($notice['priority'] == 'medium') $priorityClass = 'priority-medium';
                        else $priorityClass = 'priority-low';
                    ?>
                        <tr>
                            <td>
                                <?php echo $notice['id']; ?>
                            </td>
                            <td>
                                <?php echo $notice['title']; ?>
                            </td>
                            <td>
                                <?php echo substr($notice['message'], 0, 50); ?>...
                            </td>
                            <td class="<?php echo $priorityClass; ?>">
                                <?php echo ucfirst($notice['priority']); ?>
                            </td>
                            <td>
                                <?php echo $notice['created_by']; ?>
                            </td>
                            <td>
                                <?php echo date('d M Y', strtotime($notice['created_at'])); ?>
                            </td>
                            <td><a href="?delete=<?php echo $notice['id']; ?>" class="btn-danger"
                                    style="padding:5px 10px;border-radius:5px;color:#fff;text-decoration:none;"
                                    onclick="return confirm('Delete this notice?')">Delete</a></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="footer">
            <p><i class="fas fa-crown"></i> BOSS DASHBOARD | Notices Management System</p>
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