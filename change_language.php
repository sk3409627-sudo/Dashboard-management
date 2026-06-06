<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if(isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    setLanguage($lang);
}

$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
header("Location: " . $redirect);
exit();
?>