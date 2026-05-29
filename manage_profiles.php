<?php
require_once 'auth.php';
requireLogin();

// بررسی دسترسی
$isProfileAdmin = false;
if ($_SESSION['role'] === 'admin') {
    $isProfileAdmin = true;
} else {
    $db = getDB();
    $stmt = $db->prepare("SELECT position FROM staff_profiles WHERE national_id = ? ORDER BY academic_year DESC LIMIT 1");
    $stmt->execute([$_SESSION['username']]);
    $pos = $stmt->fetchColumn() ?: '';
    if (strpos($pos, 'ادمین پروفایل') !== false) {
        $isProfileAdmin = true;
    }
}

if (!$isProfileAdmin) {
    die('دسترسی غیرمجاز');
}

$active_year = $_SESSION['active_year'];
$msgs = [];
$db = getDB();

// ─── منطق مدیریت پروفایل دانش‌آموز (کپی شده از admin.php) ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student_profile'])) {
    $old_username = $_POST['old_username'];
    $new_username = trim($_POST['new_username']);
    $first_name   = trim($_POST['first_name']);
    $last_name    = trim($_POST['last_name']);
    $new_password = trim($_POST['new_password'] ?? '');

    // Profile Image
    if (isset($_POST['remove_profile_image'])) {
        $stmt = $db->prepare("SELECT profile_image FROM users WHERE username = ?");
        $stmt->execute([$old_username]);
        $old_img = $stmt->fetchColumn();
        if ($old_img && file_exists($old_img)) unlink($old_img);
        $db->prepare("UPDATE users SET profile_image = NULL WHERE username = ?")->execute([$old_username]);
    }
    if (!empty($_FILES['profile_image']['name'])) {
        $new_img = handleProfileImageUpload($_FILES['profile_image'], $new_username);
        if ($new_img) {
            $stmt = $db->prepare("SELECT profile_image FROM users WHERE username = ?");
            $stmt->execute([$old_username]);
            $old_img = $stmt->fetchColumn();
            if ($old_img && file_exists($old_img)) unlink($old_img);
            $db->prepare("UPDATE users SET profile_image = ? WHERE username = ?")->execute([$new_img, $old_username]);
        }
    }

    // Metadata
    $grade         = $_POST['grade'] ?? '';
    $major         = $_POST['major'] ?? '';
    $father_name   = $_POST['father_name'] ?? '';
    $mother_name   = $_POST['mother_name'] ?? '';
    $mother_phone  = $_POST['mother_phone'] ?? '';
    $father_phone  = $_POST['father_phone'] ?? '';
    $home_phone    = $_POST['home_phone'] ?? '';
    $student_phone = $_POST['student_phone'] ?? '';
    $address       = $_POST['address'] ?? '';
    $left_handed   = isset($_POST['left_handed']) ? 1 : 0;

    try {
        $db->beginTransaction();
        if ($new_password) {
            $hash = password_hash($new_password, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET username=?, password=? WHERE username=?")->execute([$new_username, $hash, $old_username]);
        } else {
            $db->prepare("UPDATE users SET username=? WHERE username=?")->execute([$new_username, $old_username]);
        }
        if ($new_username !== $old_username) {
            $db->prepare("UPDATE tuition SET national_id=? WHERE national_id=?")->execute([$new_username, $old_username]);
            $db->prepare("UPDATE student_profiles SET national_id=? WHERE national_id=?")->execute([$new_username, $old_username]);
        }
        $stmt = $db->prepare("UPDATE student_profiles SET
            first_name=?, last_name=?, grade=?, major=?, father_name=?, mother_name=?, mother_phone=?, father_phone=?,
            home_phone=?, student_phone=?, address=?, left_handed=?
            WHERE national_id=? AND academic_year=?");
        $stmt->execute([
            $first_name, $last_name, $grade, $major, $father_name, $mother_name, $mother_phone, $father_phone,
            $home_phone, $student_phone, $address, $left_handed,
            $new_username, $active_year
        ]);
        $db->commit();
        $msgs[] = ['type'=>'success', 'text'=>'✅ پروفایل دانش‌آموز بروزرسانی شد.'];
        $_GET['username'] = $new_username;
    } catch (Exception $e) {
        $db->rollBack();
        $msgs[] = ['type'=>'error', 'text'=>'❌ خطا: ' . $e->getMessage()];
    }
}

// ─── منطق مدیریت پروفایل کارمند (کپی شده از admin.php) ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_staff_profile'])) {
    $old_username = $_POST['old_username'];
    $new_username = trim($_POST['new_username']);
    $first_name   = trim($_POST['first_name']);
    $last_name    = trim($_POST['last_name']);
    $new_password = trim($_POST['new_password'] ?? '');

    // Profile Image
    if (isset($_POST['remove_profile_image'])) {
        $stmt = $db->prepare("SELECT profile_image FROM users WHERE username = ?");
        $stmt->execute([$old_username]);
        $old_img = $stmt->fetchColumn();
        if ($old_img && file_exists($old_img)) unlink($old_img);
        $db->prepare("UPDATE users SET profile_image = NULL WHERE username = ?")->execute([$old_username]);
    }
    if (!empty($_FILES['profile_image']['name'])) {
        $new_img = handleProfileImageUpload($_FILES['profile_image'], $new_username);
        if ($new_img) {
            $stmt = $db->prepare("SELECT profile_image FROM users WHERE username = ?");
            $stmt->execute([$old_username]);
            $old_img = $stmt->fetchColumn();
            if ($old_img && file_exists($old_img)) unlink($old_img);
            $db->prepare("UPDATE users SET profile_image = ? WHERE username = ?")->execute([$new_img, $old_username]);
        }
    }

    $fields = [
        'birth_date', 'birth_place', 'education', 'position', 'father_name',
        'home_phone', 'address', 'schedule', 'mobile_phone', 'contract_date',
        'bank', 'sheba', 'letter_no'
    ];
    $data = [];
    foreach ($fields as $f) { $data[$f] = $_POST[$f] ?? ''; }

    try {
        $db->beginTransaction();
        if ($new_password) {
            $hash = password_hash($new_password, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET username=?, password=? WHERE username=?")->execute([$new_username, $hash, $old_username]);
        } else {
            $db->prepare("UPDATE users SET username=? WHERE username=?")->execute([$new_username, $old_username]);
        }
        if ($new_username !== $old_username) {
            $db->prepare("UPDATE staff_profiles SET national_id=? WHERE national_id=?")->execute([$new_username, $old_username]);
        }
        $sql = "UPDATE staff_profiles SET first_name=?, last_name=?, " . implode("=?, ", $fields) . "=? WHERE national_id=? AND academic_year=?";
        $params = array_merge([$first_name, $last_name], array_values($data), [$new_username, $active_year]);
        $db->prepare($sql)->execute($params);

        $db->commit();
        $msgs[] = ['type'=>'success', 'text'=>'✅ پروفایل کارمند بروزرسانی شد.'];
        $_GET['username'] = $new_username;
    } catch (Exception $e) {
        $db->rollBack();
        $msgs[] = ['type'=>'error', 'text'=>'❌ خطا: ' . $e->getMessage()];
    }
}

// واکشی لیست‌ها
$stmt = $db->prepare("SELECT u.id, u.username, sp.first_name, sp.last_name, u.created_at
                      FROM users u
                      JOIN student_profiles sp ON u.username = sp.national_id
                      WHERE sp.academic_year = ? AND u.role = 'student'
                      ORDER BY sp.last_name, sp.first_name ASC");
$stmt->execute([$active_year]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT u.id, u.username, st.first_name, st.last_name, st.position, u.created_at
                      FROM users u
                      JOIN staff_profiles st ON u.username = st.national_id
                      WHERE st.academic_year = ? AND u.role = 'staff'
                      ORDER BY st.last_name, st.first_name ASC");
$stmt->execute([$active_year]);
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tab = $_GET['tab'] ?? 'students';

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مدیریت پروفایل — مدبران</title>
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
}

body { min-height:100vh; background:linear-gradient(to bottom,#f5fbfd,#fff); font-family:'Vazirmatn',sans-serif; color:var(--text); }

.topbar { background:var(--turquoise); color:#fff; box-shadow:0 12px 30px rgba(0,0,0,.12); }
.topbar-inner { max-width:1100px; margin:0 auto; padding:14px 20px; display:flex; align-items:center; justify-content:space-between; }
.brand { display:flex; align-items:center; gap:12px; }
.brand-logo { width:50px; height:50px; border-radius:12px; overflow:hidden; background:rgba(255,255,255,.2); }
.brand-logo img { width:100%; height:100%; object-fit:contain; }
.brand-title { font-size:1.1rem; font-weight:800; }

main { max-width:1100px; margin:0 auto; padding:32px 20px 60px; }

.tabs { display:flex; gap:8px; margin-bottom:28px; }
.tab { padding:10px 22px; border-radius:12px; font-family:'Vazirmatn',sans-serif; font-size:.88rem; font-weight:700; text-decoration:none; color:var(--gray); background:#fff; border:1.5px solid var(--turquoise-light); transition:all .2s; }
.tab:hover,.tab.active { background:var(--turquoise); color:#fff; border-color:var(--turquoise); }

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
input[type=text], input[type=password], input[type=file], select, textarea {
  width:100%; border:1.5px solid #c0e5ea; border-radius:12px; padding:11px 14px;
  font-family:'Vazirmatn',sans-serif; font-size:.93rem; color:var(--text);
  background:var(--turquoise-lighter); outline:none; text-align:right;
}

.btn-primary { width:100%; padding:12px; background:linear-gradient(135deg,var(--turquoise),var(--turquoise-dark)); border:none; border-radius:12px; font-family:'Vazirmatn',sans-serif; font-size:.95rem; font-weight:700; color:#fff; cursor:pointer; box-shadow:0 6px 20px rgba(25,184,194,.4); transition:transform .15s; }
.btn-primary:hover { transform:translateY(-2px); }
.btn-sm { padding:8px 15px; border-radius:10px; font-family:'Vazirmatn',sans-serif; font-size:.82rem; font-weight:700; color:#fff; text-decoration:none; cursor:pointer; border:none; }

.back-link { display:inline-flex; align-items:center; gap:6px; margin-top:20px; color:var(--turquoise-dark); text-decoration:none; font-size:.9rem; font-weight:700; }
</style>
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="brand">
      <div class="brand-logo"><img src="/images/logo-Tw.png" alt="لوگو"></div>
      <div class="brand-title">مدیریت پروفایل کاربران</div>
    </div>
    <div style="font-size:0.9rem;">سال تحصیلی: <?= to_persian_num($active_year) ?></div>
  </div>
</header>

<main>
    <?php foreach ($msgs as $m): ?>
      <div class="alert <?= $m['type'] ?>"><?= htmlspecialchars($m['text']) ?></div>
    <?php endforeach; ?>

    <?php if (!isset($_GET['username'])): ?>
    <div class="tabs">
        <a href="?tab=students" class="tab <?= $tab==='students'?'active':'' ?>">👩‍🎓 لیست دانش‌آموزان</a>
        <a href="?tab=staff" class="tab <?= $tab==='staff'?'active':'' ?>">👥 مدیریت کارکنان</a>
    </div>

    <?php if ($tab === 'students'): ?>
    <div class="card">
        <h3>👩‍🎓 لیست دانش‌آموزان (<?= to_persian_num(count($students)) ?> نفر)</h3>
        <div class="field" style="margin-bottom: 20px;">
            <input type="text" id="studentSearch" placeholder="🔍 جستجوی نام یا کد ملی..." onkeyup="filterTable('studentTable', 'studentSearch')">
        </div>
        <div class="table-wrap">
            <table id="studentTable">
                <thead>
                    <tr><th>#</th><th>نام</th><th>نام خانوادگی</th><th>کد ملی</th><th>عملیات</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $s): ?>
                    <tr>
                        <td><?= to_persian_num($i + 1) ?></td>
                        <td><?= htmlspecialchars($s['first_name'] ?: '—') ?></td>
                        <td><?= htmlspecialchars($s['last_name'] ?: '—') ?></td>
                        <td><?= to_persian_num(htmlspecialchars($s['username'])) ?></td>
                        <td><a href="?username=<?= urlencode($s['username']) ?>" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none;">ویرایش پروفایل</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($tab === 'staff'): ?>
    <div class="card">
        <h3>👥 مدیریت کارکنان (<?= to_persian_num(count($staff)) ?> نفر)</h3>
        <div class="field" style="margin-bottom: 20px;">
            <input type="text" id="staffSearch" placeholder="🔍 جستجوی نام یا کد ملی..." onkeyup="filterTable('staffTable', 'staffSearch')">
        </div>
        <div class="table-wrap">
            <table id="staffTable">
                <thead>
                    <tr><th>#</th><th>نام و نام خانوادگی</th><th>کد ملی</th><th>سمت</th><th>عملیات</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $i => $s): ?>
                    <tr>
                        <td><?= to_persian_num($i + 1) ?></td>
                        <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                        <td><?= to_persian_num(htmlspecialchars($s['username'])) ?></td>
                        <td><?= htmlspecialchars($s['position'] ?: '—') ?></td>
                        <td><a href="?username=<?= urlencode($s['username']) ?>&type=staff" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none;">ویرایش پروفایل</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    <script>
    function filterTable(tableId, inputId) {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById(inputId);
        filter = input.value.toUpperCase();
        table = document.getElementById(tableId);
        tr = table.getElementsByTagName("tr");
        for (i = 1; i < tr.length; i++) {
            tr[i].style.display = "none";
            tds = tr[i].getElementsByTagName("td");
            for (var j = 1; j < tds.length - 1; j++) {
                if (tds[j]) {
                    txtValue = tds[j].textContent || tds[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                        break;
                    }
                }
            }
        }
    }
    </script>

    <?php else:
        $target_user = $_GET['username'];
        $type = $_GET['type'] ?? 'student';
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$target_user]);
        $u_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$u_info):
            echo "<div class='alert error'>❌ کاربر یافت نشد.</div>";
        elseif ($type === 'staff'):
            $stmt = $db->prepare("SELECT * FROM staff_profiles WHERE national_id = ? AND academic_year = ?");
            $stmt->execute([$target_user, $active_year]);
            $st_prof = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    ?>
    <div class="card">
        <h3>⚙️ مدیریت پروفایل کارمند: <?= htmlspecialchars(($st_prof['first_name']??'') . ' ' . ($st_prof['last_name']??'')) ?></h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="old_username" value="<?= htmlspecialchars($u_info['username']) ?>">
            <div style="display:flex; align-items:center; gap:20px; margin-bottom:20px; background:var(--turquoise-lighter); padding:15px; border-radius:15px;">
                <div style="width:100px; height:100px; border-radius:50%; overflow:hidden; border:3px solid #fff; background:#fff; display:flex; align-items:center; justify-content:center; font-size:40px;">
                    <?php if (!empty($u_info['profile_image'])): ?><img src="<?= htmlspecialchars($u_info['profile_image']) ?>" style="width:100%; height:100%; object-fit:cover;"><?php else: ?>👤<?php endif; ?>
                </div>
                <div style="flex:1;">
                    <label>عکس پروفایل جدید</label>
                    <input type="file" name="profile_image" accept="image/*">
                    <?php if (!empty($u_info['profile_image'])): ?><div style="margin-top:8px;"><label style="color:var(--red); cursor:pointer;"><input type="checkbox" name="remove_profile_image" value="1"> حذف عکس فعلی</label></div><?php endif; ?>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div class="field"><label>نام</label><input type="text" name="first_name" value="<?= htmlspecialchars($st_prof['first_name']??'') ?>"></div>
                <div class="field"><label>نام خانوادگی</label><input type="text" name="last_name" value="<?= htmlspecialchars($st_prof['last_name']??'') ?>"></div>
                <div class="field"><label>کد ملی (نام کاربری)</label><input type="text" name="new_username" value="<?= htmlspecialchars($u_info['username']) ?>"></div>
                <div class="field"><label>رمز عبور جدید</label><input type="password" name="new_password" placeholder="********"></div>
                <div class="field"><label>تاریخ تولد</label><input type="text" name="birth_date" value="<?= htmlspecialchars($st_prof['birth_date']??'') ?>"></div>
                <div class="field"><label>محل صدور</label><input type="text" name="birth_place" value="<?= htmlspecialchars($st_prof['birth_place']??'') ?>"></div>
                <div class="field"><label>مدرک تحصیلی</label><input type="text" name="education" value="<?= htmlspecialchars($st_prof['education']??'') ?>"></div>
                <div class="field"><label>سمت</label><input type="text" name="position" value="<?= htmlspecialchars($st_prof['position']??'') ?>"></div>
                <div class="field"><label>نام پدر</label><input type="text" name="father_name" value="<?= htmlspecialchars($st_prof['father_name']??'') ?>"></div>
                <div class="field"><label>تلفن منزل</label><input type="text" name="home_phone" value="<?= htmlspecialchars($st_prof['home_phone']??'') ?>"></div>
                <div class="field"><label>تلفن همراه</label><input type="text" name="mobile_phone" value="<?= htmlspecialchars($st_prof['mobile_phone']??'') ?>"></div>
                <div class="field"><label>تاریخ قرارداد</label><input type="text" name="contract_date" value="<?= htmlspecialchars($st_prof['contract_date']??'') ?>"></div>
                <div class="field"><label>بانک</label><input type="text" name="bank" value="<?= htmlspecialchars($st_prof['bank']??'') ?>"></div>
                <div class="field"><label>شماره شبا</label><input type="text" name="sheba" value="<?= htmlspecialchars($st_prof['sheba']??'') ?>"></div>
                <div class="field"><label>شماره نامه</label><input type="text" name="letter_no" value="<?= htmlspecialchars($st_prof['letter_no']??'') ?>"></div>
            </div>
            <div class="field"><label>آدرس</label><textarea name="address" rows="2"><?= htmlspecialchars($st_prof['address']??'') ?></textarea></div>
            <div class="field"><label>برنامه حضور</label><textarea name="schedule" rows="2"><?= htmlspecialchars($st_prof['schedule']??'') ?></textarea></div>
            <button type="submit" name="update_staff_profile" class="btn-primary">بروزرسانی پروفایل کارمند</button>
        </form>
    </div>
    <div style="text-align:center;"><a href="manage_profiles.php?tab=staff" class="btn-sm" style="background:var(--gray); text-decoration:none;">← بازگشت به لیست</a></div>

    <?php else:
            $stmt = $db->prepare("SELECT * FROM student_profiles WHERE national_id = ? AND academic_year = ?");
            $stmt->execute([$target_user, $active_year]);
            $prof = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    ?>
    <div class="card">
        <h3>⚙️ مدیریت پروفایل دانش‌آموز: <?= htmlspecialchars(($prof['first_name']??'').' '.($prof['last_name']??'')) ?: $target_user ?></h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="old_username" value="<?= htmlspecialchars($u_info['username']) ?>">
            <div style="display:flex; align-items:center; gap:20px; margin-bottom:20px; background:var(--turquoise-lighter); padding:15px; border-radius:15px;">
                <div style="width:100px; height:100px; border-radius:50%; overflow:hidden; border:3px solid #fff; background:#fff; display:flex; align-items:center; justify-content:center; font-size:40px;">
                    <?php if (!empty($u_info['profile_image'])): ?><img src="<?= htmlspecialchars($u_info['profile_image']) ?>" style="width:100%; height:100%; object-fit:cover;"><?php else: ?>👤<?php endif; ?>
                </div>
                <div style="flex:1;">
                    <label>عکس پروفایل جدید</label>
                    <input type="file" name="profile_image" accept="image/*">
                    <?php if (!empty($u_info['profile_image'])): ?><div style="margin-top:8px;"><label style="color:var(--red); cursor:pointer;"><input type="checkbox" name="remove_profile_image" value="1"> حذف عکس فعلی</label></div><?php endif; ?>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div class="field"><label>نام</label><input type="text" name="first_name" value="<?= htmlspecialchars($prof['first_name']??'') ?>"></div>
                <div class="field"><label>نام خانوادگی</label><input type="text" name="last_name" value="<?= htmlspecialchars($prof['last_name']??'') ?>"></div>
                <div class="field"><label>کد ملی</label><input type="text" name="new_username" value="<?= htmlspecialchars($u_info['username']) ?>"></div>
                <div class="field"><label>رمز عبور جدید</label><input type="password" name="new_password" placeholder="********"></div>
                <div class="field"><label>پایه تحصیلی</label>
                    <select name="grade"><option value="">انتخاب کنید</option><?php foreach(['دهم','یازدهم','دوازدهم'] as $g) echo "<option value='$g' ".((($prof['grade']??'')==$g)?'selected':'').">$g</option>"; ?></select>
                </div>
                <div class="field"><label>رشته تحصیلی</label>
                    <select name="major"><option value="">انتخاب کنید</option><?php foreach(['ریاضی','تجربی','انسانی'] as $m) echo "<option value='$m' ".((($prof['major']??'')==$m)?'selected':'').">$m</option>"; ?></select>
                </div>
                <div class="field"><label>نام پدر</label><input type="text" name="father_name" value="<?= htmlspecialchars($prof['father_name']??'') ?>"></div>
                <div class="field"><label>تلفن پدر</label><input type="text" name="father_phone" value="<?= htmlspecialchars($prof['father_phone']??'') ?>"></div>
                <div class="field"><label>نام مادر</label><input type="text" name="mother_name" value="<?= htmlspecialchars($prof['mother_name']??'') ?>"></div>
                <div class="field"><label>تلفن مادر</label><input type="text" name="mother_phone" value="<?= htmlspecialchars($prof['mother_phone']??'') ?>"></div>
                <div class="field"><label>تلفن ثابت منزل</label><input type="text" name="home_phone" value="<?= htmlspecialchars($prof['home_phone']??'') ?>"></div>
                <div class="field"><label>تلفن همراه دانش‌آموز</label><input type="text" name="student_phone" value="<?= htmlspecialchars($prof['student_phone']??'') ?>"></div>
            </div>
            <div class="field"><input type="checkbox" name="left_handed" id="lh" <?= ($prof['left_handed']??0)?'checked':'' ?>> <label for="lh" style="display:inline;">دانش‌آموز چپ‌دست است</label></div>
            <div class="field"><label>آدرس منزل</label><textarea name="address" rows="3"><?= htmlspecialchars($prof['address']??'') ?></textarea></div>
            <button type="submit" name="update_student_profile" class="btn-primary">بروزرسانی پروفایل دانش‌آموز</button>
        </form>
    </div>
    <div style="text-align:center;"><a href="manage_profiles.php" class="btn-sm" style="background:var(--gray); text-decoration:none;">← بازگشت به لیست</a></div>
    <?php endif; endif; ?>

    <a href="dashboard.php" class="back-link">← بازگشت به داشبورد</a>
</main>
</body>
</html>
