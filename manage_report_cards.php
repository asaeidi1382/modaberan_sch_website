<?php
require_once 'auth.php';
requireLogin();

// بررسی دسترسی
if ($_SESSION['role'] !== 'admin') {
    $db = getDB();
    $stmt = $db->prepare("SELECT position FROM staff_profiles WHERE national_id = ? ORDER BY academic_year DESC LIMIT 1");
    $stmt->execute([$_SESSION['username']]);
    $pos = $stmt->fetchColumn() ?: '';
    if (strpos($pos, 'ادمین کارنامه') === false) {
        die('دسترسی غیرمجاز');
    }
}

$active_year = $_SESSION['active_year'];
$msgs = [];

// ─── منطق مدیریت کارنامه‌ها (کپی شده از admin.php) ───

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_report_cards'])) {
    $db = getDB();
    $title = trim($_POST['report_card_title'] ?? '');
    if (!$title) {
        $msgs[] = ['type'=>'error', 'text'=>'❌ عنوان کارنامه الزامی است.'];
    } else {
        if (!is_dir('uploads/report_cards')) {
            mkdir('uploads/report_cards', 0777, true);
        }
        $count = 0;
        foreach ($_FILES['report_card_files']['tmp_name'] as $nid => $tmp_name) {
            if ($tmp_name && is_uploaded_file($tmp_name)) {
                $ext = pathinfo($_FILES['report_card_files']['name'][$nid], PATHINFO_EXTENSION);
                $filename = "report_{$nid}_" . time() . ".$ext";
                $target = "uploads/report_cards/" . $filename;
                $is_visible = isset($_POST['report_card_visible'][$nid]) ? 1 : 0;
                if (move_uploaded_file($tmp_name, $target)) {
                    $stmt = $db->prepare("INSERT INTO report_cards (national_id, academic_year, title, file_path, is_visible) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$nid, $active_year, $title, $target, $is_visible]);
                    $count++;
                }
            }
        }
        $msgs[] = ['type'=>'success', 'text'=>"✅ تعداد $count کارنامه با عنوان '{$title}' آپلود شد."];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_report_card'])) {
    $db = getDB();
    $id = (int)$_POST['report_card_id'];
    $title = trim($_POST['new_title']);
    $is_visible = isset($_POST['is_visible']) ? 1 : 0;
    if ($title) {
        $stmt = $db->prepare("UPDATE report_cards SET title=?, is_visible=? WHERE id=?");
        $stmt->execute([$title, $is_visible, $id]);
        $msgs[] = ['type'=>'success', 'text'=>'✅ کارنامه بروزرسانی شد.'];
    }
}

if (isset($_GET['delete_report_card'])) {
    $db = getDB();
    $id = (int)$_GET['delete_report_card'];
    $stmt = $db->prepare("SELECT file_path FROM report_cards WHERE id=?");
    $stmt->execute([$id]);
    $rc = $stmt->fetch();
    if ($rc) {
        if (file_exists($rc['file_path'])) {
            unlink($rc['file_path']);
        }
        $db->prepare("DELETE FROM report_cards WHERE id=?")->execute([$id]);
        $msgs[] = ['type'=>'success', 'text'=>'✅ کارنامه حذف شد.'];
    }
}

// فیلترها
$f_grade = $_GET['grade'] ?? '';
$f_major = $_GET['major'] ?? '';
$db = getDB();
$sql = "SELECT u.username, sp.first_name, sp.last_name, sp.grade, sp.major
        FROM users u
        JOIN student_profiles sp ON u.username = sp.national_id
        WHERE sp.academic_year = ? AND u.role = 'student'";
$params = [$active_year];
if ($f_grade) { $sql .= " AND sp.grade = ?"; $params[] = $f_grade; }
if ($f_major) { $sql .= " AND sp.major = ?"; $params[] = $f_major; }
$sql .= " ORDER BY sp.last_name, sp.first_name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$filtered_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// واکشی کارنامه‌های صادر شده
$stmt = $db->prepare("SELECT rc.*, sp.first_name, sp.last_name
                      FROM report_cards rc
                      JOIN student_profiles sp ON rc.national_id = sp.national_id AND rc.academic_year = sp.academic_year
                      WHERE rc.academic_year = ?
                      ORDER BY rc.id DESC");
$stmt->execute([$active_year]);
$all_report_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مدیریت کارنامه‌ها — مدبران</title>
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
input[type=text], input[type=file], select {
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
      <div class="brand-title">مدیریت کارنامه‌ها</div>
    </div>
    <div style="font-size:0.9rem;">سال تحصیلی: <?= to_persian_num($active_year) ?></div>
  </div>
</header>

<main>
    <?php foreach ($msgs as $m): ?>
      <div class="alert <?= $m['type'] ?>"><?= htmlspecialchars($m['text']) ?></div>
    <?php endforeach; ?>

    <div class="card">
      <h3>📜 مدیریت و آپلود کارنامه‌ها</h3>

      <div style="background:var(--turquoise-lighter); padding:15px; border-radius:12px; margin-bottom:20px; display:flex; gap:15px; align-items:center; flex-wrap:wrap;">
          <span>فیلتر لیست:</span>
          <select onchange="location.href='?grade='+this.value+'&major=<?= urlencode($f_major) ?>'" style="width:auto;">
              <option value="">همه پایه‌ها</option>
              <?php foreach(['دهم','یازدهم','دوازدهم'] as $g) echo "<option value='$g' ".($f_grade==$g?'selected':'').">$g</option>"; ?>
          </select>
          <select onchange="location.href='?grade=<?= urlencode($f_grade) ?>&major='+this.value" style="width:auto;">
              <option value="">همه رشته‌ها</option>
              <?php foreach(['ریاضی','تجربی','انسانی'] as $m) echo "<option value='$m' ".($f_major==$m?'selected':'').">$m</option>"; ?>
          </select>
          <a href="manage_report_cards.php" style="font-size:0.8rem; color:var(--red);">حذف فیلترها</a>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <div class="field">
          <label>عنوان کارنامه (مثلاً: کارنامه نوبت اول ۱۴۰۴)</label>
          <input type="text" name="report_card_title" placeholder="عنوان کارنامه را وارد کنید..." required>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>نام و نام خانوادگی</th>
                <th>کد ملی</th>
                <th>پایه و رشته</th>
                <th>انتخاب فایل</th>
                <th>قابل مشاهده</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($filtered_students as $s): ?>
              <tr>
                <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                <td><?= to_persian_num(htmlspecialchars($s['username'])) ?></td>
                <td><?= htmlspecialchars($s['grade'] . ' - ' . $s['major']) ?></td>
                <td><input type="file" name="report_card_files[<?= htmlspecialchars($s['username']) ?>]" accept=".pdf,.jpg,.jpeg,.png"></td>
                <td style="text-align:center;"><input type="checkbox" name="report_card_visible[<?= htmlspecialchars($s['username']) ?>]" checked></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" name="upload_report_cards" class="btn-primary" style="margin-top:20px;">📤 شروع آپلود کارنامه‌ها</button>
      </form>
    </div>

    <div class="card">
      <h3>📋 مدیریت کارنامه‌های صادر شده</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>عنوان کارنامه</th>
              <th>نام دانش‌آموز</th>
              <th>کد ملی</th>
              <th>وضعیت نمایش</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($all_report_cards)): ?>
              <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--gray)">هنوز کارنامه‌ای در این سال تحصیلی ثبت نشده است.</td></tr>
            <?php endif; ?>
            <?php foreach ($all_report_cards as $rc): ?>
            <tr>
              <td>
                  <form method="POST" style="display:flex; gap:5px; align-items:center;">
                      <input type="hidden" name="report_card_id" value="<?= $rc['id'] ?>">
                      <input type="text" name="new_title" value="<?= htmlspecialchars($rc['title']) ?>" style="padding:5px; font-size:0.85rem; flex:1;">
                      <label style="font-size:0.7rem; margin-bottom:0;"><input type="checkbox" name="is_visible" <?= $rc['is_visible']?'checked':'' ?>> نمایش</label>
                      <button type="submit" name="update_report_card" class="btn-sm" style="background:var(--green); padding:5px 10px;">💾</button>
                  </form>
              </td>
              <td><?= htmlspecialchars($rc['first_name'] . ' ' . $rc['last_name']) ?></td>
              <td><?= to_persian_num(htmlspecialchars($rc['national_id'])) ?></td>
              <td><?= $rc['is_visible'] ? '<span style="color:var(--green)">✅ قابل مشاهده</span>' : '<span style="color:var(--red)">❌ غیرفعال</span>' ?></td>
              <td style="white-space: nowrap;">
                <a href="<?= htmlspecialchars($rc['file_path']) ?>" target="_blank" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none; padding:5px 10px;">👁️</a>
                <a href="?delete_report_card=<?= $rc['id'] ?>" class="btn-del" onclick="return confirm('حذف کارنامه؟')">🗑️</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="back-link">← بازگشت به داشبورد</a>
</main>
</body>
</html>
