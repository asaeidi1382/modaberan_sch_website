<?php
require_once 'auth.php';
requireLogin();

// بررسی دسترسی
$isTuitionAdmin = false;
if ($_SESSION['role'] === 'admin') {
    $isTuitionAdmin = true;
} else {
    $db = getDB();
    $stmt = $db->prepare("SELECT position FROM staff_profiles WHERE national_id = ? ORDER BY academic_year DESC LIMIT 1");
    $stmt->execute([$_SESSION['username']]);
    $pos = $stmt->fetchColumn() ?: '';
    if (strpos($pos, 'ادمین شهریه') !== false) {
        $isTuitionAdmin = true;
    }
}

if (!$isTuitionAdmin) {
    die('دسترسی غیرمجاز');
}

$active_year = $_SESSION['active_year'];
$msgs = [];
$db = getDB();

// ─── منطق مدیریت شهریه (برگرفته از admin.php) ───

// ثبت پرداختی خودکار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_payment_auto'])) {
    $national_id = $_POST['national_id'];
    $pay_amount = (int)str_replace(',', '', $_POST['pay_amount']);
    $py = $_POST['pay_y'] ?? '';
    $pm = $_POST['pay_m'] ?? '';
    $pd = $_POST['pay_d'] ?? '';
    $pay_date = ($py && $pm && $pd) ? sprintf("%04d/%02d/%02d", $py, $pm, $pd) : '';

    if ($pay_amount > 0) {
        $result = distributePayment($db, $national_id, $active_year, $pay_amount, $pay_date, 'manual');
        if ($result['success']) {
            $msgs[] = ['type'=>'success', 'text'=>'✅ مبلغ پرداختی ثبت و بین اقساط توزیع شد.'];
        } else {
            $msgs[] = ['type'=>'error', 'text'=>$result['error']];
        }
    }
}

$tab = $_GET['tab'] ?? 'students';

// واکشی لیست دانش‌آموزان
$stmt = $db->prepare("SELECT u.id, u.username, sp.first_name, sp.last_name, u.created_at
                      FROM users u
                      JOIN student_profiles sp ON u.username = sp.national_id
                      WHERE sp.academic_year = ? AND u.role = 'student'
                      ORDER BY sp.last_name, sp.first_name ASC");
$stmt->execute([$active_year]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مدیریت شهریه — مدبران</title>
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
input[type=text], select {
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
      <div class="brand-title">مدیریت شهریه</div>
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
        <a href="?tab=debtors" class="tab <?= $tab==='debtors'?'active':'' ?>">📉 لیست بدهکاران</a>
    </div>

    <?php if ($tab === 'students'): ?>
    <div class="card">
        <h3>👩‍🎓 لیست دانش‌آموزان (<?= to_persian_num(count($students)) ?> نفر)</h3>
        <div class="field" style="margin-bottom: 20px;">
            <input type="text" id="studentSearch" placeholder="🔍 جستجوی نام یا کد ملی..." onkeyup="filterStudents()">
        </div>
        <div class="table-wrap">
            <table id="studentTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>نام</th>
                        <th>نام خانوادگی</th>
                        <th>کد ملی</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $s): ?>
                    <tr>
                        <td><?= to_persian_num($i + 1) ?></td>
                        <td><?= htmlspecialchars($s['first_name'] ?: '—') ?></td>
                        <td><?= htmlspecialchars($s['last_name'] ?: '—') ?></td>
                        <td><?= to_persian_num(htmlspecialchars($s['username'])) ?></td>
                        <td>
                            <a href="?username=<?= urlencode($s['username']) ?>" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none;">مدیریت شهریه</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
    function filterStudents() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("studentSearch");
        filter = input.value.toUpperCase();
        table = document.getElementById("studentTable");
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

    <?php elseif ($tab === 'debtors'):
        if (isset($_POST['ref_y'], $_POST['ref_m'], $_POST['ref_d'])) {
            $ref_date = sprintf("%04d/%02d/%02d", $_POST['ref_y'], $_POST['ref_m'], $_POST['ref_d']);
        } else {
            $ref_date = get_jalali_today();
        }
        $debtors = [];
        foreach ($students as $u) {
            $stmt = $db->prepare("SELECT SUM(amount) as total_due, SUM(paid_amount) as total_paid FROM tuition WHERE national_id = ? AND academic_year = ? AND due_date <= ?");
            $stmt->execute([$u['username'], $active_year, $ref_date]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $debt = (int)$res['total_due'] - (int)$res['total_paid'];
            if ($debt > 0) {
                $debtors[] = [
                    'full_name' => trim($u['first_name'].' '.$u['last_name']),
                    'username'  => $u['username'],
                    'total_due' => (int)$res['total_due'],
                    'total_paid'=> (int)$res['total_paid'],
                    'debt'      => $debt
                ];
            }
        }
    ?>
    <div class="card">
        <h3>📉 گزارش بدهکاران</h3>
        <form method="POST" style="display:flex; gap:10px; align-items:flex-end; margin-bottom:20px;">
            <div class="field" style="flex:1; margin-bottom:0;">
                <label>تاریخ مرجع (بدهی تا این تاریخ)</label>
                <?php list($ry, $rm, $rd) = explode('/', $ref_date); ?>
                <div style="display:flex; gap:5px; direction:rtl;">
                    <select name="ref_d" style="flex:1;">
                        <?php for($i=1; $i<=31; $i++) echo "<option value='".sprintf("%02d",$i)."' ".((int)$rd==$i?'selected':'').">$i</option>"; ?>
                    </select>
                    <select name="ref_m" style="flex:1;">
                        <?php for($i=1; $i<=12; $i++) echo "<option value='".sprintf("%02d",$i)."' ".((int)$rm==$i?'selected':'').">$i</option>"; ?>
                    </select>
                    <select name="ref_y" style="flex:1;">
                        <?php foreach(['1404','1405','1406'] as $y) echo "<option value='$y' ".($ry==$y?'selected':'').">$y</option>"; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary" style="width:auto; padding:11px 24px;">بروزرسانی گزارش</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>نام دانش‌آموز</th>
                        <th>کد ملی</th>
                        <th>بدهی</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($debtors as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['full_name'] ?: $d['username']) ?></td>
                        <td><?= to_persian_num(htmlspecialchars($d['username'])) ?></td>
                        <td style="color:var(--red); font-weight:bold;"><?= to_persian_num(number_format($d['debt'])) ?> تومان</td>
                        <td>
                            <a href="?username=<?= urlencode($d['username']) ?>" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none;">مدیریت شهریه</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($debtors)): ?>
                        <tr><td colspan="4" style="text-align:center; padding:30px;">هیچ بدهکاری یافت نشد.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php else:
        $target_user = $_GET['username'];
        $stmt = $db->prepare("SELECT sp.first_name, sp.last_name FROM student_profiles sp WHERE national_id = ? AND academic_year = ?");
        $stmt->execute([$target_user, $active_year]);
        $prof = $stmt->fetch(PDO::FETCH_ASSOC);
        $fullName = trim(($prof['first_name']??'').' '.($prof['last_name']??'')) ?: $target_user;

        $t_stmt = $db->prepare("SELECT * FROM tuition WHERE national_id = ? AND academic_year = ? ORDER BY installment_no ASC");
        $t_stmt->execute([$target_user, $active_year]);
        $student_tuition = $t_stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <div class="card">
        <h3>💰 مدیریت شهریه: <?= htmlspecialchars($fullName) ?></h3>
        <p style="font-size: 0.8rem; margin-bottom: 10px; color: var(--gray);">ثبت پرداختی خودکار (مبالغ به ترتیب بین اقساط توزیع می‌شود)</p>
        <form method="POST" style="display: flex; gap: 10px; align-items: flex-end;">
            <input type="hidden" name="national_id" value="<?= htmlspecialchars($target_user) ?>">
            <div class="field" style="flex: 1; margin-bottom: 0;">
                <label>مبلغ پرداختی (تومان)</label>
                <input type="text" name="pay_amount" placeholder="مثلا 5,000,000">
            </div>
            <div class="field" style="flex: 1; margin-bottom: 0;">
                <label>تاریخ پرداخت</label>
                <?php list($ty, $tm, $td) = explode('/', get_jalali_today()); ?>
                <div style="display:flex; gap:5px; direction:rtl;">
                    <select name="pay_d" style="flex:1;">
                        <?php for($i=1; $i<=31; $i++) echo "<option value='".sprintf("%02d",$i)."' ".((int)$td==$i?'selected':'').">$i</option>"; ?>
                    </select>
                    <select name="pay_m" style="flex:1;">
                        <?php for($i=1; $i<=12; $i++) echo "<option value='".sprintf("%02d",$i)."' ".((int)$tm==$i?'selected':'').">$i</option>"; ?>
                    </select>
                    <select name="pay_y" style="flex:1;">
                        <?php foreach(['1404','1405','1406'] as $y) echo "<option value='$y' ".($ty==$y?'selected':'').">$y</option>"; ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="register_payment_auto" class="btn-primary" style="width: auto; padding: 11px 24px;">ثبت و توزیع</button>
        </form>
    </div>

    <div class="card">
        <h3>📋 لیست اقساط</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>مبلغ</th>
                        <th>پرداختی</th>
                        <th>سررسید</th>
                        <th>تاریخ پرداخت</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($student_tuition as $row): ?>
                    <tr>
                        <td><?= to_persian_num($row['installment_no']) ?></td>
                        <td><?= to_persian_num(number_format($row['amount'])) ?></td>
                        <td style="color:var(--green); font-weight:bold;"><?= to_persian_num(number_format($row['paid_amount'])) ?></td>
                        <td><?= to_persian_num($row['due_date'] ?: '---') ?></td>
                        <td><?= to_persian_num($row['paid_date'] ?: '---') ?></td>
                        <td>
                            <?php
                                $st_labels = ['paid'=>'پرداخت شده','partial'=>'ناقص','unpaid'=>'پرداخت نشده'];
                                echo $st_labels[$row['status']] ?? $row['status'];
                            ?>
                        </td>
                        <td>---</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="text-align:center;"><a href="manage_tuition.php" class="btn-sm" style="background:var(--gray); text-decoration:none;">← بازگشت به لیست</a></div>
    <?php endif; ?>

    <a href="dashboard.php" class="back-link">← بازگشت به داشبورد</a>
</main>
</body>
</html>
