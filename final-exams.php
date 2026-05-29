<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css" rel="stylesheet" type="text/css" />
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title> امتحانات نهایی — دبیرستان دخترانه مدبران</title>
  
  <style>
    :root {
      --primary: #f5d55c;
      --primary-dark: #685B2D;
      --bg-dark: #1A170E;
      --bg-content: #2C2717;
      --text: #f5d55c;
      --shadow-sm: 0 4px 15px rgba(0,0,0,0.08);
      --shadow-md: 0 12px 30px rgba(0,0,0,0.12);
      --shadow-lg: 0 20px 50px rgba(0,0,0,0.18);
      --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Sahel", Tahoma, sans-serif;
      background: linear-gradient(to bottom, var(--turquoise-lighter), #1A170E);
      color: var(--text);
      line-height: 1.6;
      padding: 0;
    }

    .top-actions {
      background: var(--turquoise);
      padding: 16px;
      text-align: center;
      box-shadow: var(--shadow-md);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .top-actions a {
      display: inline-block;
      margin: 0 10px;
      padding: 10px 24px;
      background: #1A170E;
      color: var(--turquoise);
      text-decoration: none;
      border-radius: 14px;
      font-weight: 700;
      font-size: 1.1rem;
      box-shadow: 0 6px 18px rgba(0,0,0,0.15);
      transition: var(--transition);
    }

    .top-actions a:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.25);
      background: var(--turquoise-light);
    }

    header {
      text-align: center;
      padding: 32px 20px 24px;
      background: var(--turquoise-lighter);
      margin: 20px auto;
      max-width: 900px;
      border-radius: 20px;
      box-shadow: var(--shadow-md);
      border: 2px solid var(--turquoise-light);
    }

    header h1 {
      font-size: 2.2rem;
      font-weight: 800;
      color: var(--turquoise-dark);
    }

    header h2 {
      font-size: 1.4rem;
      font-weight: 600;
      margin-top: 8px;
      color: var(--text);
      opacity: 0.9;
    }

    .coming-soon {
      text-align: center;
      max-width: 700px;
      margin: 40px auto 60px;
      padding: 40px 24px;
      background: #1A170E;
      border-radius: 20px;
      box-shadow: var(--shadow-md);
      border: 2px solid var(--turquoise-light);
    }

    .coming-soon h3 {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--turquoise-dark);
      margin-bottom: 20px;
    }

    .coming-soon p {
      font-size: 1.2rem;
      line-height: 1.8;
      color: var(--text);
      opacity: 0.85;
    }

    @media (max-width: 600px) {
      .top-actions a {
        display: block;
        margin: 8px auto;
        max-width: 280px;
      }
      header h1 { font-size: 1.8rem; }
      header h2 { font-size: 1.2rem; }
      .coming-soon h3 { font-size: 1.5rem; }
      .coming-soon p { font-size: 1.1rem; }
    }
  </style>
  <?php include 'header_styles.php'; ?>
</head>
<body>
<?php include 'topbar.php'; ?>
<div class="layout">
<?php include 'sidebar.php'; ?>
<main class="content">

















  <div class="top-actions">
    <a href="index.php">🏠 برگشت به صفحه اصلی</a>
    <a href="learning.php">📚 برگشت به محتواهای آموزشی</a>
  </div>

  

  <div class="coming-soon">
    <h3>⏳ محتوا در دست تهیه است</h3>
    <p>ویدیوهای آموزشی مربوطه به‌زودی در این بخش بارگذاری خواهند شد.<br>لطفاً پس از مدتی دوباره بازدید کنید.</p>
  </div>







</main>
</div>
</body>
</html>