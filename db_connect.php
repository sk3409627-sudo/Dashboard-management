<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "boss_dashboard";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if(!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

if(!function_exists('getText')) {
    function getText($key, $page = 'common') {
        global $conn;
        $lang = isset($_SESSION['user_language']) ? $_SESSION['user_language'] : 'en';
        $query = mysqli_query($conn, "SELECT text_value FROM translations WHERE language_code='$lang' AND page_name='$page' AND text_key='$key' LIMIT 1");
        if(mysqli_num_rows($query) > 0) {
            $row = mysqli_fetch_assoc($query);
            return $row['text_value'];
        }
        $query2 = mysqli_query($conn, "SELECT text_value FROM translations WHERE language_code='en' AND page_name='$page' AND text_key='$key' LIMIT 1");
        if(mysqli_num_rows($query2) > 0) {
            $row2 = mysqli_fetch_assoc($query2);
            return $row2['text_value'];
        }
        return $key;
    }
}

if(!function_exists('getLanguages')) {
    function getLanguages() {
        global $conn;
        $languages = [];
        $result = mysqli_query($conn, "SELECT * FROM languages WHERE is_active = 'yes'");
        if($result) {
            while($row = mysqli_fetch_assoc($result)) {
                $languages[] = $row;
            }
        }
        return $languages;
    }
}

if(!function_exists('setLanguage')) {
    function setLanguage($langCode) {
        global $conn;
        if(isset($_SESSION['boss_user'])) {
            $email = $_SESSION['boss_user'];
            mysqli_query($conn, "UPDATE users SET preferred_language = '$langCode' WHERE email = '$email'");
        }
        $_SESSION['user_language'] = $langCode;
    }
}
?>