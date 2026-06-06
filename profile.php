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

$email = $_SESSION['boss_user'];
$user_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE email='$email'"));

if(isset($_POST['update_profile'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    mysqli_query($conn, "UPDATE users SET fullname='$fullname' WHERE email='$email'");
    echo "<script>alert('Profile Updated Successfully!');window.location.href='profile.php';</script>";
}

if(isset($_POST['change_password'])) {
    $old_password = md5($_POST['old_password']);
    $new_password = md5($_POST['new_password']);
    $confirm_password = md5($_POST['confirm_password']);
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND password='$old_password'");
    if(mysqli_num_rows($check) > 0) {
        if($new_password == $confirm_password) {
            mysqli_query($conn, "UPDATE users SET password='$new_password' WHERE email='$email'");
            echo "<script>alert('Password Changed Successfully!');</script>";
        } else {
            echo "<script>alert('New password and confirm password do not match!');</script>";
        }
    } else {
        echo "<script>alert('Old password is incorrect!');</script>";
    }
}

$languages = getLanguages();
$currentLang = $_SESSION['user_language'];
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | BOSS DASHBOARD</title>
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

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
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

        .profile-icon {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-icon i {
            font-size: 80px;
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
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li class="active"><a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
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
                <h1><i class="fas fa-user-circle"></i> My Profile</h1>
            </div>

            <div class="card">
                <div class="profile-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Update Profile Information</h3>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo $user_data['fullname']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" value="<?php echo $user_data['email']; ?>" disabled
                            style="background:#f1f5f9;">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" value="<?php echo ucfirst($user_data['role']); ?>" disabled
                            style="background:#f1f5f9;">
                    </div>
                    <button type="submit" name="update_profile" class="btn"><i class="fas fa-save"></i> Update
                        Profile</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-lock"></i> Change Password</h3>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Old Password</label>
                        <input type="password" name="old_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn"><i class="fas fa-key"></i> Change
                        Password</button>
                </form>
            </div>
        </div>

        <div class="footer">
            <p><i class="fas fa-crown"></i> BOSS DASHBOARD | Profile Settings</p>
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