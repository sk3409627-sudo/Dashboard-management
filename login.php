<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if(isset($_SESSION['boss_user'])) {
    header("Location: index.php");
    exit();
}

$languages = getLanguages();
$currentLang = isset($_SESSION['user_language']) ? $_SESSION['user_language'] : 'en';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BOSS LOGIN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
        body{background:linear-gradient(135deg,#667eea,#764ba2);min-height:100vh;display:flex;align-items:center;justify-content:center;}
        .login-container{width:100%;max-width:420px;padding:20px;}
        .language-selector{position:fixed;top:20px;right:20px;background:rgba(255,255,255,0.2);padding:8px 15px;border-radius:30px;}
        .language-selector select{background:transparent;border:1px solid #fff;color:#fff;padding:5px 10px;border-radius:20px;cursor:pointer;}
        .language-selector select option{color:#333;}
        .login-box{background:#fff;border-radius:20px;padding:45px 35px;box-shadow:0 20px 50px rgba(0,0,0,0.3);text-align:center;}
        .login-icon{font-size:65px;color:#667eea;margin-bottom:15px;}
        .login-box h2{color:#333;margin-bottom:5px;}
        .login-box p{color:#888;margin-bottom:30px;}
        .input-group{position:relative;margin-bottom:20px;}
        .input-group i{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#999;}
        .input-group input{width:100%;padding:14px 15px 14px 45px;border:1px solid #ddd;border-radius:12px;font-size:15px;}
        .input-group input:focus{outline:none;border-color:#667eea;}
        .login-btn{width:100%;padding:14px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:12px;font-size:16px;font-weight:bold;cursor:pointer;}
        .login-btn:hover{transform:translateY(-2px);}
        .error-msg{color:#e74c3c;margin-top:15px;font-size:13px;}
    </style>
</head>
<body>
    <div class="language-selector">
        <select id="langSelect" onchange="changeLanguage(this.value)">
            <?php foreach($languages as $lang): ?>
            <option value="<?php echo $lang['language_code']; ?>" <?php echo ($currentLang == $lang['language_code']) ? 'selected' : ''; ?>>
                <?php echo $lang['language_name']; ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="login-container">
        <div class="login-box">
            <div class="login-icon"><i class="fas fa-crown"></i></div>
            <h2>BOSS DASHBOARD</h2>
            <p>Enter your credentials to access</p>
            <form method="POST" action="">
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="login-btn">LOGIN</button>
            </form>
            <?php
            if(isset($_POST['login'])) {
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $pass = md5($_POST['password']);
                $query = "SELECT * FROM users WHERE email='$email' AND password='$pass' AND role='boss'";
                $result = mysqli_query($conn, $query);
                if(mysqli_num_rows($result) > 0) {
                    $user = mysqli_fetch_assoc($result);
                    $_SESSION['boss_user'] = $email;
                    $_SESSION['user_language'] = $user['preferred_language'] ? $user['preferred_language'] : 'en';
                    echo "<script>window.location.href='index.php';</script>";
                } else {
                    echo "<p class='error-msg'><i class='fas fa-exclamation-triangle'></i> Invalid email or password</p>";
                }
            }
            ?>
        </div>
    </div>
    <script>
        function changeLanguage(lang) {
            window.location.href = 'change_language.php?lang=' + lang;
        }
    </script>
</body>
</html>