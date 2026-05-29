




<?php
require_once 'auth.php';
$isLoggedIn = isLoggedIn();
$fullName = '';
$profile_image = null;

if ($isLoggedIn) {
    $fullName = $_SESSION['full_name'] ?? $_SESSION['username'];
    $db = getDB();
    $stmt = $db->prepare("SELECT profile_image FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $profile_image = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css" rel="stylesheet" type="text/css" />
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>دبیرستان دخترانه مدبران — </title>

      <!-- Preload Sahel Fonts -->







    <style>













    </style>

  <!-- Favicon برای نمایش در نتایج گوگل و تب مرورگر -->
  <link rel="icon" href="images/logo-T.png" type="image/png" sizes="48x48">
  <link rel="icon" href="images/logo-T.png" type="image/png" sizes="96x96">
  <link rel="icon" href="images/logo-T.png" type="image/png" sizes="192x192">
  <link rel="apple-touch-icon" href="images/logo-T.png">

  <!-- Structured Data برای لوگو در Knowledge Panel گوگل -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "EducationalOrganization",
    "name": "دبیرستان دخترانه مدبران",
    "alternateName": "مدرسه مدبران",
    "url": "https://modaberan-sch.ir",
    "logo": "https://modaberan-sch.ir/images/logo-T.png",
    "description": " - دبیرستان دخترانه مدبران زرند",
    "address": {
      "@type": "PostalAddress",
      "streetAddress": "زرند، شهرک زیتون، لاله ۳",
      "addressLocality": "زرند",
      "addressRegion": "کرمان",
      "addressCountry": "IR"
    },
    "telephone": "+983433401520",
    "email": "modaberanhs@gmail.com",
    "contactPoint": [
      {
        "@type": "ContactPoint",
        "telephone": "+989138441075",
        "contactType": "موسس - سرکار خانم میرزایی"
      },
      {
        "@type": "ContactPoint",
        "telephone": "+989132412696",
        "contactType": "مدیر - سرکار خانم سعیدی"
      }
    ],
    "sameAs": [
      "https://instagram.com/modaberan_highschool"
    ]
  }
  </script>

  <style>
    :root{
      --primary: #f5d55c;
      --primary-dark: #685B2D;
      --bg-dark: #1A170E;
      --bg-content: #2C2717;
      --text: #f5d55c;
      --text-muted: #A49978;
      --shadow-sm: 0 4px 15px rgba(0,0,0,0.3);
      --shadow-md: 0 12px 30px rgba(0,0,0,0.5);
      --shadow-lg: 0 20px 50px rgba(0,0,0,0.7);
      --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      --white: #1A170E;
    }

    *{ box-sizing: border-box; margin:0; padding:0; }
    html, body { overflow-x: hidden; width: 100%; position: relative; }
    body{
      background: var(--bg-dark);
      color: var(--text); font-family: "Sahel", "Sahel", sans-serif; line-height: 1.7;
    }

    /* هدر */
    .topbar{
      background: var(--bg-content); color: var(--primary); border-bottom: 1px solid var(--primary-dark); position:sticky; top:0; z-index:1000;
      box-shadow: var(--shadow-md);
    }
    .topbar-inner{
      max-width: 1400px; margin:0 auto; padding:14px 20px;
      display:flex; align-items:center; justify-content:space-between;
    }
    .brand{ display:flex; align-items:center; gap:16px; }
    .logo{
      width:72px; height:72px; border-radius:18px; overflow:hidden;
      background: rgba(245,213,92,0.1); box-shadow: 0 8px 25px rgba(0,0,0,0.4);
      transition: var(--transition);
    }
    .logo:hover{ transform: translateY(-4px); }
    .logo img{ width:100%; height:100%; object-fit:contain; }
    .site-title{ font-size:2rem; font-weight:800; }
    .page-subtitle{ font-size:1.1rem; opacity:0.95; }

    .topbar-left { display:flex; align-items:center; gap:12px; }
    .user-badge {
        background: rgba(245,213,92,.1);
        border: 1px solid var(--primary-dark);
        border-radius: 12px;
        padding: 5px 12px 5px 16px;
        font-size: .85rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        color: var(--primary);
        transition: var(--transition);
    }
    .user-badge:hover { background: rgba(245,213,92,.2); transform: translateY(-2px); }
    .user-img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        overflow: hidden;
        background: rgba(245,213,92,0.1);
        border: 2px solid var(--primary-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    .user-img img { width: 100%; height: 100%; object-fit: cover; }

    .hamburger{
      display:none; cursor:pointer; width:50px; height:50px; border-radius:16px;
      background: rgba(245,213,92,0.1); border:1px solid var(--primary-dark);
      align-items:center; justify-content:center;
      box-shadow: var(--shadow-sm); transition: var(--transition);
    }
    .hamburger:hover{ background: rgba(245,213,92,0.2); transform: translateY(-3px); }
    .hamburger .bar{ width:24px; height:3px; background:var(--primary); border-radius:3px; position:relative; }
    .hamburger .bar::before,.hamburger .bar::after{
      content:""; position:absolute; width:24px; height:3px; background:var(--primary); border-radius:3px;
    }
    .hamburger .bar::before{ top:-8px; }
    .hamburger .bar::after{ top:8px; }

    .layout{
      max-width: 1400px; margin:24px auto; padding:0 16px;
      display:grid; grid-template-columns:1fr; gap:28px;
    }

    /* سایدبار */
    aside.sidebar{
      background: var(--bg-content); color: var(--primary); border: 1px solid var(--primary-dark); border-radius:20px; padding:20px;
      box-shadow: var(--shadow-lg); position:relative; overflow:hidden;
    }
    aside.sidebar::before{
      content:""; position:absolute; inset:0;
      background: linear-gradient(135deg, rgba(245,213,92,0.05), transparent 70%);
      pointer-events:none;
    }
    .menu-title{ font-size:1.4rem; font-weight:800; text-align:center; margin-bottom:16px; color: var(--primary); }
    .menu > li { margin-bottom: 8px; }
    .menu a{
      display:flex; justify-content:space-between; align-items:center;
      padding:14px 18px; margin:4px 0; border-radius:16px;
      background: rgba(245,213,92,0.05); font-weight:600; text-decoration:none; color: var(--primary);
      transition: var(--transition); box-shadow: 0 4px 12px rgba(0,0,0,0.3);
      cursor: pointer; border: 1px solid transparent;
    }
    .menu a:hover{
      background: rgba(245,213,92,0.1);
      transform: translateY(-4px);
      box-shadow: 0 12px 25px rgba(0,0,0,0.5);
      border-color: var(--primary-dark);
    }
    .submenu{ display: none; background: rgba(0,0,0,0.2); border-radius: 12px; margin-top: 8px; overflow: hidden; }
    .submenu.open{ display: block; }
    .submenu a{ padding-right: 40px; font-weight: 500; background: transparent; box-shadow: none; border: none; }
    .submenu a:hover{ background: rgba(245,213,92,0.1); }
    .caret{
      width:0; height:0; border-right:6px solid transparent; border-left:6px solid transparent;
      border-top:8px solid var(--primary); transition: transform 0.3s ease;
    }
    .caret.open{ transform: rotate(180deg); }

    main.content{
      background: var(--bg-content); border: 1px solid var(--primary-dark); border-radius:20px; padding:24px;
      box-shadow: var(--shadow-lg);
    }

    /* اسلایدر */
    .slider {
      direction: ltr !important;
      position: relative;
      overflow: hidden;
      border-radius: 24px;
      box-shadow: var(--shadow-lg);
      aspect-ratio: 16 / 9;
      background: var(--white);
      max-width: 900px;
      margin: 0 auto;
    }

    .slides {
      display: flex;
      width: 100%;
      height: 100%;
      transition: transform 0.7s cubic-bezier(0.22, 0.61, 0.36, 1);
      direction: ltr;
    }

    .slide {
      flex: 0 0 100%;
      max-width: 100%;
      height: 100%;
      direction: ltr;
    }

    .slide img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .arrow{
      position:absolute; top:50%; transform:translateY(-50%);
      width:30px; height:30px; background: linear-gradient(135deg, #2C2717, #1A170E);
      border-radius:50%; display:flex; align-items:center; justify-content:center;
      font-size:20px; font-weight:bold; color:var(--primary);
      cursor:pointer; z-index:10;
      box-shadow: 0 12px 35px rgba(0,0,0,0.5), inset 0 4px 10px rgba(245,213,92,0.1);
      backdrop-filter: blur(12px);
      border: 2px solid var(--primary-dark);
      transition: var(--transition);
    }
    .arrow:hover{
      transform: translateY(-50%) scale(1.09);
      background: linear-gradient(90deg, #685B2D, #2C2717);
      box-shadow: 0 25px 55px rgba(0,0,0,0.7);
    }
    .arrow.prev{ left:5px; }
    .arrow.next{ right:5px; }

    .dots{
      position:absolute; bottom:10px; left:50%; transform:translateX(-50%);
      display:flex; gap:6px; background:rgba(255,255,255,0.9); padding:5px 10px; border-radius:10px;
      box-shadow: var(--shadow-md);
    }
    .dot{
      width:8px; height:8px; border-radius:50%; background:#ccc; cursor:pointer; transition: var(--transition);
    }
    .dot.active{ background:var(--primary); transform:scale(1.4); }

    .quick-links{
      display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-top:28px;
    }
    .quick-link{
      background: var(--bg-dark); color: var(--primary); text-align:center; padding:24px 16px;
      border: 1px solid var(--primary-dark);
      border-radius:20px; text-decoration:none; font-weight:700; font-size:1.15rem;
      box-shadow: var(--shadow-md); transition: var(--transition);
    }
    .quick-linkb{
      background: var(--primary-dark); color: var(--primary); text-align:center; padding:24px 16px;
      border-radius:20px; text-decoration:none; font-weight:700; font-size:1.15rem;
      box-shadow: var(--shadow-md); transition: var(--transition);
    }
    .quick-link:hover{
      transform: translateY(-8px);
      box-shadow: 0 25px 50px rgba(0,0,0,0.6);
      border-color: var(--primary);
    }
    .quick-linkb:hover{
      transform: translateY(-8px);
      box-shadow: 0 25px 50px rgba(0,0,0,0.6);
    }

    .btn-preregister {
      background: #685B2D !important;
      color: #f5d55c !important;
      border: 1px solid #f5d55c !important;
    }
    .btn-vlearning {
      background: #f5d55c !important;
      color: #1A170E !important;
    }

    .shining-btn {
      position: relative;
      overflow: hidden;
    }
    .shining-btn::after {
      content: "";
      position: absolute;
      top: -50%;
      left: -100%;
      width: 50%;
      height: 200%;
      background: linear-gradient(to right, transparent, rgba(255,255,255,0.4), transparent);
      transform: rotate(30deg);
      animation: shine 2s infinite;
    }
    @keyframes shine {
      0% { left: -100%; }
      20% { left: 100%; }
      100% { left: 100%; }
    }

    footer{
      margin-top:36px; background: var(--bg-dark); border: 1px solid var(--primary-dark); border-radius:22px; padding:32px;
      box-shadow: var(--shadow-lg);
    }
    .contact{
      display:grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap:20px;
    }
    .contact-item{
      background: var(--bg-content);
      padding:22px 28px;
      border-radius:20px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.3);
      border: 1px solid var(--primary-dark);
      transition: var(--transition);
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      font-weight: 500;
      color: var(--text);
      min-height: 70px;
      font-size: 1.05rem;
    }
    .contact-item:hover{
      transform: translateY(-8px);
      background: var(--bg-dark);
      box-shadow: 0 18px 40px rgba(0,0,0,0.5);
      border-color: var(--primary);
    }
    .contact-item strong{
      color: var(--primary);
      margin-left: 8px;
    }

    .stats-center{
      margin:44px auto; max-width:720px; padding:24px;
      background: linear-gradient(135deg, #2C2717, #1A170E);
      border-radius:24px; box-shadow: var(--shadow-lg);
      border:2px solid var(--primary-dark);
      display:flex; justify-content:center; gap:32px; flex-wrap:wrap;
    }
    .stat{
      background: var(--bg-content); color: var(--primary); padding:16px 32px; border-radius:18px;
      min-width:190px; text-align:center; font-weight:800; font-size:1.3rem;
      box-shadow: var(--shadow-md);
      border: 1px solid var(--primary-dark);
      transition: var(--transition);
    }
    .stat:hover{ transform: translateY(-3px) scale(1.05); }

    @media(max-width:991px){
      .topbar-inner { padding: 10px 15px; display: flex; flex-direction: row; align-items: center; justify-content: space-between; }
      .hamburger{ display:flex; }
      .topbar-left { gap: 8px; }
      .brand { display: flex; flex-direction: row; align-items: center; text-align: right; gap: 8px; }
      .titles { text-align: right; }
      .site-title { font-size: 1.1rem; }
      .page-subtitle { font-size: 0.7rem; }
      .logo { width: 45px; height: 45px; }
      .user-badge { padding: 4px 8px 4px 12px; font-size: 0.7rem; gap: 5px; }
      .user-img { width: 28px; height: 28px; font-size: 14px; }
      .quick-links{ grid-template-columns:repeat(2,1fr); gap: 8px; }
      .quick-link, .quick-linkb { padding: 18px 10px; font-size: 1rem; }
      .stat { min-width: 140px; font-size: 1.1rem; padding: 12px 20px; }
      .stats-center { gap: 15px; padding: 15px; }
      footer { padding: 20px; }
      aside.sidebar{
        position:fixed; top:0; left:0; bottom:0; width:80vw; max-width:340px;
        transform:translateX(-101%); transition:var(--transition); z-index:1100; border-radius:0;
        height: 100vh;
      }
      aside.sidebar.open{ transform:translateX(0); }
    }
    
    @media(max-width:480px){
        .site-title { font-size: 1rem; }
        .page-subtitle { font-size: 0.65rem; }
        .logo { width: 40px; height: 40px; border-radius: 10px; }
        .topbar-left { gap: 8px; }
        .user-badge { padding: 3px 6px 3px 10px; font-size: 0.65rem; }
        .user-img { width: 24px; height: 24px; font-size: 12px; }
        .hamburger { width: 40px; height: 40px; border-radius: 12px; }
        .hamburger .bar, .hamburger .bar::before, .hamburger .bar::after { width: 18px; height: 2px; }
        .hamburger .bar::before { top: -6px; }
        .hamburger .bar::after { top: 6px; }
    }
    @media(min-width:992px){
      .layout{ grid-template-columns: 310px 1fr; gap:26px; }
    }
  </style>
</head>
<body>

<!-- بقیه کد همان قبلی است، بدون تغییر -->

<header class="topbar">
  <div class="topbar-inner">
    <div class="brand">
      <div class="logo"><img src="images/logo-Tw.png" alt="لوگو مدبران"></div>
      <div class="titles">
        <div class="site-title">دبیرستان دخترانه مدبران</div>
        <div class="page-subtitle"></div>
      </div>
    </div>
    <div class="topbar-left">
        <a href="<?= $isLoggedIn ? 'dashboard.php' : 'login.php' ?>" class="user-badge">
            <div class="user-img">
                <?php if ($isLoggedIn && $profile_image): ?>
                    <img src="<?= htmlspecialchars($profile_image) ?>" alt="تصویر پروفایل">
                <?php elseif ($isLoggedIn): ?>
                    👤
                <?php else: ?>
                    🔑
                <?php endif; ?>
            </div>
            <?= $isLoggedIn ? to_persian_num(htmlspecialchars($fullName)) : 'ورود کاربران' ?>
        </a>
        <div class="hamburger" id="hamburgerBtn"><span class="bar"></span></div>
    </div>
  </div>
</header>

<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="menu-title">منوی اصلی</div>
    <ul class="menu">
      <li>
        <a href="#" data-toggle="submenu-1"><span>صفحه اصلی</span><span class="caret" id="caret-1"></span></a>
        <ul class="submenu" id="submenu-1">
          <li><a href="weekly.html">برنامه هفتگی</a></li>
          <li><a href="extra.html">کلاس‌های فوق‌برنامه</a></li>
          <li><a href="monthly.html">تقویم آزمون‌ها</a></li>
          <li><a href="tops.html">معرفی نفرات برتر</a></li>
        </ul>
      </li>
      <li>
        <a href="#" data-toggle="submenu-2"><span>معرفی مدرسه</span><span class="caret" id="caret-2"></span></a>
        <ul class="submenu" id="submenu-2">
          <li><a href="history.html">تاریخچه</a></li>
          <li><a href="staff.html">کادر اجرایی</a></li>
          <li><a href="teachers.html">کادر آموزشی</a></li>
          <li><a href="Consulters.html">گروه مشاوران</a></li>
          <li><a href="honors.html">تالار افتخارات</a></li>
        </ul>
      </li>
      <li><a href="gallery.html">گالری تصاویر</a></li>
      <li><a href="learning.html">محتواهای آموزشی</a></li>
      <li><a href="vlearning.html">مدرسه مجازی</a></li>
      <li><a href="services.html">خدمات به مدارس</a></li>
      <li><a href="login.php">ورود کاربران</a></li>
            <li><a href="news.php">اخبار مدبران</a></li>
      <li><a href="contactus.html">تماس با ما</a></li>
    </ul>
  </aside>

    <main class="content">
    <section class="slider" id="slider">
      <div class="slides" id="slides">
        <div class="slide"><img src="Images/slider/slide01.jpg" alt="اسلاید ۱"></div>

      </div>
      <button class="arrow prev" id="prevBtn">&lt;</button>
      <button class="arrow next" id="nextBtn">&gt;</button>
      <div class="dots" id="dots"></div>
    </section>

    <section class="quick-links">
      <a class="quick-link shining-btn btn-vlearning" href="vlearning.html">مدرسه مجازی</a>
      <a class="quick-link" href="news.php">اخبار مدبران</a>
      <a class="quick-link" href="learning.html">محتواهای آموزشی</a>
      <a class="quick-link shining-btn btn-preregister" href="pre-register.php">پیش ثبت نام</a>
    </section>

    <footer>
      <div class="contact">
        <div class="contact-item"><strong>نشانی:</strong> زرند شهرک زیتون لاله ۳</div>
        <div class="contact-item"><strong>تلفن:</strong> ۰۳۴۳۳۴۰۱۵۲۰</div>
        <div class="contact-item"><strong>ایمیل:</strong> modir@modaberan-sch.ir</div>
        <div class="contact-item">
          <p><strong>تماس با موسس:</strong> ۰۹۱۳۸۴۴۱۰۷۵</p>
          <p>&nbsp;(سرکار خانم میرزایی)</p>
        </div>
        <div class="contact-item">
          <p><strong>تماس با مدیر:</strong> ۰۹۱۳۲۴۱۲۶۹۶</p>
          <p>&nbsp;(سرکار خانم سعیدی)</p>
        </div>
      </div>
    </footer>

    <section class="stats-center">
      <div class="stat">بازدید امروز: <span id="visitsToday">در حال بارگذاری…</span></div>
      <div class="stat">کل بازدیدها: <span id="visitsTotal">در حال بارگذاری…</span></div>
    </section>
  </main>
</div>

<script>
  // اسکریپت قبلی بدون تغییر
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const sidebar = document.getElementById('sidebar');
  hamburgerBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', (e) => {
    if(window.innerWidth <= 991 && !sidebar.contains(e.target) && !hamburgerBtn.contains(e.target)){
      sidebar.classList.remove('open');
    }
  });

  document.querySelectorAll('[data-toggle]').forEach(item => {
    item.addEventListener('click', function(e) {
      e.preventDefault(); e.stopPropagation();
      const submenuId = this.getAttribute('data-toggle');
      const submenu = document.getElementById(submenuId);
      const caret = document.getElementById('caret-' + submenuId.split('-')[1]);
      submenu.classList.toggle('open');
      caret.classList.toggle('open');
    });
  });

  const slidesEl = document.getElementById('slides');
  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');
  const dotsEl = document.getElementById('dots');
  let current = 0;
  const totalSlides = slidesEl.children.length;
  let autoTimer = null;
  const AUTO_MS = 6000;

  dotsEl.innerHTML = '';
  for(let i=0;i<totalSlides;i++){
    const d = document.createElement('span');
    d.className = 'dot' + (i===0?' active':'');
    d.setAttribute('data-index', i);
    d.addEventListener('click', () => goTo(i));
    dotsEl.appendChild(d);
  }

  function update(){
    const isRTL = document.dir === 'rtl';
    const offset = current * 100;
    slidesEl.style.transform = isRTL ? `translateX(${offset}%)` : `translateX(-${offset}%)`;
    dotsEl.querySelectorAll('.dot').forEach((dot,idx)=>dot.classList.toggle('active', idx===current));
  }
  function goTo(idx){ current = (idx + totalSlides) % totalSlides; update(); restartAuto(); }
  function next(){ goTo(current + 1); }
  function prev(){ goTo(current - 1); }
  nextBtn.addEventListener('click', next);
  prevBtn.addEventListener('click', prev);

  function startAuto(){ stopAuto(); autoTimer = setInterval(next, AUTO_MS); }
  function stopAuto(){ if(autoTimer) clearInterval(autoTimer); }
  function restartAuto(){ startAuto(); }
  document.getElementById('slider').addEventListener('mouseenter', stopAuto);
  document.getElementById('slider').addEventListener('mouseleave', startAuto);

  update(); startAuto();

  function toFaDigits(str){
    const map = {'0':'۰','1':'۱','2':'۲','3':'۳','4':'۴','5':'۵','6':'۶','7':'۷','8':'۸','9':'۹'};
    return String(str).replace(/[0-9]/g, d => map[d] || d);
  }

  function loadVisits() {
    fetch('counter.php', { cache: 'no-store' })
      .then(res => res.json())
      .then(data => {
        if (!data) return;
        const total = data.total ?? 0;
        const today = data.today ?? 0;

        const totalEl = document.getElementById('visitsTotal');
        const todayEl = document.getElementById('visitsToday');
        if (totalEl) totalEl.textContent = toFaDigits(total.toLocaleString('fa-IR'));
        if (todayEl) todayEl.textContent = toFaDigits(today);
      })
      .catch(() => {
        const totalEl = document.getElementById('visitsTotal');
        const todayEl = document.getElementById('visitsToday');
        if (totalEl) totalEl.textContent = '—';
        if (todayEl) todayEl.textContent = '—';
      });
  }

  loadVisits();
  setInterval(loadVisits, 5 * 60 * 1000);

  document.addEventListener('keydown', e => {
    if(e.key === 'ArrowLeft') next();
    if(e.key === 'ArrowRight') prev();
  });
</script>
</body>
</html>
