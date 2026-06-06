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

$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM dashboard_settings LIMIT 1"));
$languages = getLanguages();
$currentLang = $_SESSION['user_language'];

if(isset($_POST['update_settings'])) {
    $logo_text = mysqli_real_escape_string($conn, $_POST['logo_text']);
    $theme = mysqli_real_escape_string($conn, $_POST['theme']);
    $timezone = mysqli_real_escape_string($conn, $_POST['timezone']);
    mysqli_query($conn, "UPDATE dashboard_settings SET logo_text='$logo_text', theme='$theme', timezone='$timezone'");
    echo "<script>alert('Settings Updated Successfully!');window.location.href='settings.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | BOSS DASHBOARD</title>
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

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .card-header {
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
            margin-bottom: 15px;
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
            margin-bottom: 5px;
            color: #475569;
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .info-text {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .info-text i {
            color: #667eea;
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
            <li><a href="attendance.php"><i class="fas fa-clock"></i> Attendance</a></li>
            <li><a href="notices.php"><i class="fas fa-bell"></i> Notices</a></li>
            <li class="active"><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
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
                <h1><i class="fas fa-cog"></i> System Settings</h1>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-sliders-h"></i> General Settings</h3>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Logo Text</label>
                        <input type="text" name="logo_text" value="<?php echo $settings['logo_text']; ?>">
                    </div>
                    <div class="form-group">
                        <label>Theme</label>
                        <select name="theme">
                            <option value="light" <?php echo ($settings['theme']=='light' ) ? 'selected' : '' ; ?>>Light
                            </option>
                            <option value="dark" <?php echo ($settings['theme']=='dark' ) ? 'selected' : '' ; ?>>Dark
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Timezone</label>
                        <select name="timezone">
                            <option value="Asia/Karachi" <?php echo ($settings['timezone']=='Asia/Karachi' )
                                ? 'selected' : '' ; ?>>Asia/Karachi (Pakistan)</option>
                            <option value="Asia/Dubai" <?php echo ($settings['timezone']=='Asia/Dubai' ) ? 'selected'
                                : '' ; ?>>Asia/Dubai (UAE)</option>
                            <option value="Asia/Riyadh" <?php echo ($settings['timezone']=='Asia/Riyadh' ) ? 'selected'
                                : '' ; ?>>Asia/Riyadh (Saudi)</option>
                            <option value="Asia/Kolkata" <?php echo ($settings['timezone']=='Asia/Kolkata' )
                                ? 'selected' : '' ; ?>>Asia/Kolkata (India)</option>
                        </select>
                    </div>
                    <button type="submit" name="update_settings" class="btn"><i class="fas fa-save"></i> Save
                        Settings</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> System Information</h3>
                </div>
                <div class="info-text">
                    <p><i class="fas fa-database"></i> <strong>Database:</strong> boss_dashboard</p>
                    <p><i class="fas fa-language"></i> <strong>Languages Available:</strong>
                        <?php echo count($languages); ?> Languages
                    </p>
                    <p><i class="fas fa-chart-line"></i> <strong>Dashboard Version:</strong> v2.0</p>
                    <p><i class="fas fa-user"></i> <strong>Logged In As:</strong>
                        <?php echo $_SESSION['boss_user']; ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="footer">
            <p><i class="fas fa-crown"></i> BOSS DASHBOARD | Settings Panel</p>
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