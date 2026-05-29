<?php
require_once 'auth.php';
requireLogin();

// بررسی دسترسی
if ($_SESSION['role'] !== 'admin') {
    $db = getDB();
    $stmt = $db->prepare("SELECT position FROM staff_profiles WHERE national_id = ? ORDER BY academic_year DESC LIMIT 1");
    $stmt->execute([$_SESSION['username']]);
    $pos = $stmt->fetchColumn() ?: '';
    if (strpos($pos, 'ادمین فیش حقوقی') === false) {
        die('دسترسی غیرمجاز');
    }
}

$active_year = $_SESSION['active_year'];
$msgs = [];

// ─── منطق مدیریت فیش‌های حقوقی (کپی شده از admin.php) ───

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_paystubs'])) {
    $db = getDB();
    $title = trim($_POST['paystub_title'] ?? '');
    if (!$title) {
        $msgs[] = ['type'=>'error', 'text'=>'❌ عنوان فیش حقوقی الزامی است.'];
    } else {
        if (!is_dir('uploads/paystubs')) {
            mkdir('uploads/paystubs', 0777, true);
        }
        $count = 0;
        foreach ($_FILES['paystub_files']['tmp_name'] as $nid => $tmp_name) {
            if ($tmp_name && is_uploaded_file($tmp_name)) {
                $ext = pathinfo($_FILES['paystub_files']['name'][$nid], PATHINFO_EXTENSION);
                $filename = "paystub_{$nid}_" . time() . ".$ext";
                $target = "uploads/paystubs/" . $filename;
                if (move_uploaded_file($tmp_name, $target)) {
                    $stmt = $db->prepare("INSERT INTO paystubs (national_id, academic_year, title, file_path) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$nid, $active_year, $title, $target]);
                    $count++;
                }
            }
        }
        $msgs[] = ['type'=>'success', 'text'=>"✅ تعداد $count فیش حقوقی با عنوان '{$title}' آپلود شد."];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_paystub_title'])) {
    $db = getDB();
    $id = (int)$_POST['paystub_id'];
    $title = trim($_POST['new_title']);
    if ($title) {
        $stmt = $db->prepare("UPDATE paystubs SET title=? WHERE id=?");
        $stmt->execute([$title, $id]);
        $msgs[] = ['type'=>'success', 'text'=>'✅ عنوان فیش حقوقی بروزرسانی شد.'];
    }
}

if (isset($_GET['delete_paystub'])) {
    $db = getDB();
    $id = (int)$_GET['delete_paystub'];
    $stmt = $db->prepare("SELECT file_path FROM paystubs WHERE id=?");
    $stmt->execute([$id]);
    $ps = $stmt->fetch();
    if ($ps) {
        if (file_exists($ps['file_path'])) {
            unlink($ps['file_path']);
        }
        $db->prepare("DELETE FROM paystubs WHERE id=?")->execute([$id]);
        $msgs[] = ['type'=>'success', 'text'=>'✅ فیش حقوقی حذف شد.'];
    }
}

// واکشی لیست کارکنان برای فرم آپلود
$db = getDB();
$stmt = $db->prepare("SELECT u.id, u.username, st.first_name, st.last_name, st.position, u.created_at
                      FROM users u
                      JOIN staff_profiles st ON u.username = st.national_id
                      WHERE st.academic_year = ? AND u.role = 'staff'
                      ORDER BY st.last_name, st.first_name ASC");
$stmt->execute([$active_year]);
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

// واکشی فیش‌های صادر شده
$stmt = $db->prepare("SELECT ps.*, st.first_name, st.last_name
                      FROM paystubs ps
                      JOIN staff_profiles st ON ps.national_id = st.national_id AND ps.academic_year = st.academic_year
                      WHERE ps.academic_year = ?
                      ORDER BY ps.id DESC");
$stmt->execute([$active_year]);
$all_paystubs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مدیریت فیش‌های حقوقی — مدبران</title>
<link rel="icon" href="/images/logo-T.png" type="image/png">
<style>
@font-face { font-family:'Vazirmatn'; src:url('/fonts/Vazirmatn-Light.woff2') format('woff2'); font-weight:300; font-display:swap; }
@font-face { font-family:'Vazirmatn'; src:url('/fonts/Vazirmatn-Regular.woff2') format('woff2'); font-weight:400; font-display:swap; }
@font-face { font-family:'Vazirmatn'; src:url('/fonts/Vazirmatn-Bold.woff2') format('woff2'); font-weight:700; font-display:swap; }
@font-face { font-family:'Vazirmatn'; src:url('/fonts/Vazirmatn-ExtraBold.woff2') format('woff2'); font-weight:800; font-display:swap; }

*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }

:root {
  --turquoise:        #19b8c2;
  --turquoise-dark:   #0c8790;
  --turquoise-light:  #e6f8fa;
  --turquoise-lighter:#f0fbfd;
  --text:             #0f3d42;
  --gray:             #4e8a90;
  --red:              #c94040;
  --green:            #1a9960;
  --shadow-sm:        0 4px 15px rgba(0,0,0,.08);
  --shadow-md:        0 12px 30px rgba(0,0,0,.12);
  --shadow-lg:        0 20px 50px rgba(0,0,0,.18);
}

body { min-height:100vh; background:linear-gradient(to bottom,#f5fbfd,#fff); font-family:'Vazirmatn',sans-serif; color:var(--text); }

.topbar { background:var(--turquoise); color:#fff; box-shadow:var(--shadow-md); }
.topbar-inner { max-width:1100px; margin:0 auto; padding:14px 20px; display:flex; align-items:center; justify-content:space-between; }
.brand { display:flex; align-items:center; gap:12px; }
.brand-logo { width:50px; height:50px; border-radius:12px; overflow:hidden; background:rgba(255,255,255,.2); }
.brand-logo img { width:100%; height:100%; object-fit:contain; }
.brand-title { font-size:1.1rem; font-weight:800; }

main { max-width:1100px; margin:0 auto; padding:32px 20px 60px; }

.card { background:#fff; border:1.5px solid var(--turquoise-light); border-radius:18px; padding:28px; box-shadow:var(--shadow-sm); margin-bottom:24px; }
.card h3 { font-size:1rem; font-weight:800; margin-bottom:18px; display:flex; align-items:center; gap:8px; }

.alert { padding:12px 16px; border-radius:12px; font-size:.87rem; margin-bottom:18px; }
.alert.success { background:rgba(26,153,96,.08); border:1px solid rgba(26,153,96,.25); color:var(--green); }
.alert.error   { background:rgba(201,64,64,.08); border:1px solid rgba(201,64,64,.25); color:var(--red); }

.table-wrap { overflow-x:auto; border-radius:14px; border:1.5px solid var(--turquoise-light); }
table { width:100%; border-collapse:collapse; }
thead th { background:var(--turquoise-lighter); padding:11px 14px; font-size:.8rem; font-weight:700; color:var(--turquoise-dark); text-align:right; border-bottom:1.5px solid var(--turquoise-light); }
tbody tr { border-bottom:1px solid #edf6f8; }
tbody tr:hover { background:var(--turquoise-lighter); }
tbody td { padding:11px 14px; font-size:.88rem; }

.field { margin-bottom:18px; }
label { display:block; font-size:.78rem; font-weight:700; color:var(--gray); margin-bottom:7px; }
input[type=text], input[type=file] {
  width:100%; border:1.5px solid #c0e5ea; border-radius:12px; padding:11px 14px;
  font-family:'Vazirmatn',sans-serif; font-size:.93rem; color:var(--text);
  background:var(--turquoise-lighter); outline:none; text-align:right;
}

.btn-primary { width:100%; padding:12px; background:linear-gradient(135deg,var(--turquoise),var(--turquoise-dark)); border:none; border-radius:12px; font-family:'Vazirmatn',sans-serif; font-size:.95rem; font-weight:700; color:#fff; cursor:pointer; box-shadow:0 6px 20px rgba(25,184,194,.4); transition:transform .15s; }
.btn-primary:hover { transform:translateY(-2px); }
.btn-sm { padding:8px 15px; border-radius:10px; font-family:'Vazirmatn',sans-serif; font-size:.82rem; font-weight:700; color:#fff; text-decoration:none; cursor:pointer; border:none; }
.btn-del { padding:5px 12px; background:rgba(201,64,64,.08); border:1px solid rgba(201,64,64,.25); border-radius:8px; font-family:'Vazirmatn',sans-serif; font-size:.78rem; font-weight:700; color:var(--red); cursor:pointer; text-decoration:none; }

.back-link { display:inline-flex; align-items:center; gap:6px; margin-top:20px; color:var(--turquoise-dark); text-decoration:none; font-size:.9rem; font-weight:700; }
</style>
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="brand">
      <div class="brand-logo"><img src="/images/logo-Tw.png" alt="لوگو"></div>
      <div class="brand-title">مدیریت فیش‌های حقوقی</div>
    </div>
    <div style="font-size:0.9rem;">سال تحصیلی: <?= to_persian_num($active_year) ?></div>
  </div>
</header>

<main>
    <?php foreach ($msgs as $m): ?>
      <div class="alert <?= $m['type'] ?>"><?= htmlspecialchars($m['text']) ?></div>
    <?php endforeach; ?>

    <div class="card">
      <h3>💵 مدیریت و آپلود فیش‌های حقوقی</h3>
      <form method="POST" enctype="multipart/form-data">
        <div class="field">
          <label>عنوان (مثلاً: فیش حقوقی اردیبهشت ۱۴۰۴)</label>
          <input type="text" name="paystub_title" placeholder="عنوان فیش را وارد کنید..." required>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>نام و نام خانوادگی</th>
                <th>کد ملی</th>
                <th>انتخاب فایل</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($staff as $s): ?>
              <tr>
                <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                <td><?= to_persian_num(htmlspecialchars($s['username'])) ?></td>
                <td><input type="file" name="paystub_files[<?= htmlspecialchars($s['username']) ?>]" accept=".pdf,.jpg,.jpeg,.png"></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" name="upload_paystubs" class="btn-primary" style="margin-top:20px;">📤 شروع آپلود فیش‌ها</button>
      </form>
    </div>

    <div class="card">
      <h3>📋 مدیریت فیش‌های صادر شده</h3>

      <div class="field" style="margin-bottom: 20px;">
          <input type="text" id="paystubSearch" placeholder="🔍 جستجوی نام پرسنل یا عنوان فیش..." onkeyup="filterPaystubs()">
      </div>

      <div class="table-wrap">
        <table id="paystubTable">
          <thead>
            <tr>
              <th>عنوان فیش</th>
              <th>نام پرسنل</th>
              <th>کد ملی</th>
              <th>تاریخ آپلود</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($all_paystubs)): ?>
              <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--gray)">هنوز فیش حقوقی در این سال تحصیلی ثبت نشده است.</td></tr>
            <?php endif; ?>
            <?php foreach ($all_paystubs as $ps): ?>
            <tr>
              <td>
                  <form method="POST" style="display:flex; gap:5px;">
                      <input type="hidden" name="paystub_id" value="<?= $ps['id'] ?>">
                      <input type="text" name="new_title" value="<?= htmlspecialchars($ps['title']) ?>" style="padding:5px; font-size:0.85rem; flex:1;">
                      <button type="submit" name="update_paystub_title" class="btn-sm" style="background:var(--green); padding:5px 10px;">💾</button>
                  </form>
              </td>
              <td><?= htmlspecialchars($ps['first_name'] . ' ' . $ps['last_name']) ?></td>
              <td><?= to_persian_num(htmlspecialchars($ps['national_id'])) ?></td>
              <td><?= to_persian_num(convert_to_jalali($ps['upload_date'])) ?></td>
              <td style="white-space: nowrap;">
                <a href="<?= htmlspecialchars($ps['file_path']) ?>" target="_blank" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none; padding:5px 10px;">👁️</a>
                <a href="?delete_paystub=<?= $ps['id'] ?>"
                   class="btn-del"
                   onclick="return confirm('آیا از حذف این فیش حقوقی اطمینان دارید؟')">🗑️</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="back-link">← بازگشت به داشبورد</a>
</main>

<script>
function filterPaystubs() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("paystubSearch");
    filter = input.value.toUpperCase();
    table = document.getElementById("paystubTable");
    tr = table.getElementsByTagName("tr");
    for (i = 1; i < tr.length; i++) {
        tr[i].style.display = "none";
        var tds = tr[i].getElementsByTagName("td");
        for (var j = 0; j <= 1; j++) {
            if (tds[j]) {
                if (j === 0) {
                    txtValue = tds[j].querySelector('input[name="new_title"]').value;
                } else {
                    txtValue = tds[j].textContent || tds[j].innerText;
                }
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                    break;
                }
            }
        }
    }
}
</script>

</body>
</html>
