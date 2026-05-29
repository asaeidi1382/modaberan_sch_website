<?php
require_once 'auth.php';
requireLogin();
if ($_SESSION['role'] !== 'teacher') die('دسترسی محدود شده است.');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css" rel="stylesheet" type="text/css" />
  <?php include 'header_styles.php'; ?>
<meta charset="UTF-8">
<title>اطلاعات پرسنلی</title>
<style>body{font-family:Sahel,sans-serif; padding:20px;}</style>
</head>
<body>
    <h1>اطلاعات پرسنلی</h1>
    <p>این بخش در حال طراحی است.</p>
    <a href="dashboard.php">بازگشت به داشبورد</a>
</body>
</html>