<?php
date_default_timezone_set('Asia/Tehran');
session_start();

define('DB_PATH', __DIR__ . '/database.sqlite');

function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // جدول کاربران
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            username    TEXT UNIQUE NOT NULL,
            email       TEXT UNIQUE,
            password    TEXT NOT NULL,
            role        TEXT DEFAULT 'student',
            created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // ستون‌های مورد نیاز
        try { $db->exec("ALTER TABLE users ADD COLUMN role TEXT DEFAULT 'student'"); } catch(Exception $e){}
        try { $db->exec("ALTER TABLE users ADD COLUMN profile_image TEXT"); } catch(Exception $e){}

        // جدول اقساط شهریه
        $db->exec("CREATE TABLE IF NOT EXISTS tuition (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            national_id     TEXT NOT NULL,
            installment_no  INTEGER NOT NULL,
            amount          INTEGER NOT NULL DEFAULT 0,
            due_date        TEXT,
            paid_amount     INTEGER DEFAULT 0,
            paid_date       TEXT,
            status          TEXT DEFAULT 'unpaid',
            academic_year   TEXT DEFAULT '1404-1405'
        )");
        try { $db->exec("ALTER TABLE tuition ADD COLUMN academic_year TEXT DEFAULT '1404-1405'"); } catch(Exception $e){}
        try { $db->exec("ALTER TABLE tuition DROP COLUMN description"); } catch(Exception $e){}

        // جدول پروفایل دانش‌آموزان
        $db->exec("CREATE TABLE IF NOT EXISTS student_profiles (
            national_id    TEXT NOT NULL,
            academic_year  TEXT NOT NULL DEFAULT '1404-1405',
            first_name     TEXT,
            last_name      TEXT,
            grade          TEXT,
            major          TEXT,
            father_name    TEXT,
            mother_name    TEXT,
            mother_phone   TEXT,
            father_phone   TEXT,
            home_phone     TEXT,
            left_handed    INTEGER DEFAULT 0,
            seat_no        TEXT,
            address        TEXT,
            student_phone  TEXT,
            PRIMARY KEY (national_id, academic_year)
        )");

        // جدول پروفایل کارکنان
        $db->exec("CREATE TABLE IF NOT EXISTS staff_profiles (
            national_id    TEXT NOT NULL,
            academic_year  TEXT NOT NULL,
            first_name     TEXT,
            last_name      TEXT,
            birth_date     TEXT,
            birth_place    TEXT,
            education      TEXT,
            position       TEXT,
            father_name    TEXT,
            home_phone     TEXT,
            address        TEXT,
            schedule       TEXT,
            mobile_phone   TEXT,
            contract_date  TEXT,
            bank           TEXT,
            sheba          TEXT,
            letter_no      TEXT,
            PRIMARY KEY (national_id, academic_year)
        )");

        // جدول فیش حقوقی
        $db->exec("CREATE TABLE IF NOT EXISTS paystubs (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            national_id    TEXT NOT NULL,
            academic_year  TEXT NOT NULL,
            title          TEXT NOT NULL,
            file_path      TEXT NOT NULL,
            upload_date    DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // جدول کارنامه
        $db->exec("CREATE TABLE IF NOT EXISTS report_cards (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            national_id    TEXT NOT NULL,
            academic_year  TEXT NOT NULL,
            title          TEXT NOT NULL,
            file_path      TEXT NOT NULL,
            is_visible     INTEGER DEFAULT 1,
            upload_date    DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // جدول امتحانات
        $db->exec("CREATE TABLE IF NOT EXISTS exams (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            title          TEXT NOT NULL,
            date           TEXT NOT NULL,
            lesson         TEXT NOT NULL,
            grade          TEXT NOT NULL,
            major          TEXT NOT NULL,
            teacher_id     TEXT NOT NULL,
            max_score      REAL DEFAULT 20,
            is_published   INTEGER DEFAULT 0,
            academic_year  TEXT NOT NULL,
            created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // جدول نمرات
        $db->exec("CREATE TABLE IF NOT EXISTS scores (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_id        INTEGER NOT NULL,
            student_id     TEXT NOT NULL,
            score          REAL,
            status         TEXT DEFAULT 'present',
            description    TEXT,
            created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(exam_id, student_id)
        )");

        // جدول تنظیمات
        $db->exec("CREATE TABLE IF NOT EXISTS settings (
            key   TEXT PRIMARY KEY,
            value TEXT
        )");

        // جدول لاگ پرداختی‌ها
        $db->exec("CREATE TABLE IF NOT EXISTS payment_logs (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            national_id     TEXT NOT NULL,
            academic_year   TEXT NOT NULL,
            amount          INTEGER NOT NULL,
            payment_date    TEXT,
            source          TEXT, -- 'excel' or 'manual'
            created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // جزئیات لاگ پرداختی‌ها (ارتباط با اقساط)
        $db->exec("CREATE TABLE IF NOT EXISTS payment_log_details (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            log_id          INTEGER NOT NULL,
            tuition_id      INTEGER NOT NULL,
            amount_applied  INTEGER NOT NULL,
            FOREIGN KEY (log_id) REFERENCES payment_logs(id) ON DELETE CASCADE
        )");
        
        // مقدار پیش‌فرض سال تحصیلی
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'active_year'");
        if (!$stmt->fetch()) {
            $db->exec("INSERT INTO settings (key, value) VALUES ('active_year', '1404-1405')");
        }
    }
    return $db;
}

// مقداردهی سال تحصیلی فعال در سشن از دیتابیس
if (!isset($_SESSION['active_year'])) {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'active_year'");
        $val = $stmt->fetchColumn();
        if ($val) {
            $_SESSION['active_year'] = $val;
        } else {
            $_SESSION['active_year'] = '1404-1405';
        }
    } catch (Exception $e) {
        $_SESSION['active_year'] = '1404-1405';
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function loginUser($usernameOrEmail, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :u OR email = :u");
    $stmt->execute([':u' => $usernameOrEmail]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']       = $user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['role']          = $user['role'] ?: 'student';
        $_SESSION['profile_image'] = $user['profile_image'];

        // پیدا کردن نام واقعی از پروفایل
        $fullName = getUserRealName($user['username'], $user['role']);
        $_SESSION['full_name']  = $fullName ?: $user['username'];

        return ['success' => true];
    }
    return ['success' => false];
}

function getUserRealName($national_id, $role, $academic_year = null) {
    if (!$academic_year) {
        $academic_year = $_SESSION['active_year'] ?? '1404-1405';
    }
    $db = getDB();
    if ($role === 'staff') {
        $stmt = $db->prepare("SELECT first_name, last_name FROM staff_profiles WHERE national_id = ? AND academic_year = ?");
    } else {
        $stmt = $db->prepare("SELECT first_name, last_name FROM student_profiles WHERE national_id = ? AND academic_year = ?");
    }
    $stmt->execute([$national_id, $academic_year]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($profile && ($profile['first_name'] || $profile['last_name'])) {
        return trim($profile['first_name'] . ' ' . $profile['last_name']);
    }
    return null;
}

function registerUser($username, $email, $password) {
    if (strlen($username) < 3)
        return ['success' => false, 'error' => 'Username must be at least 3 characters.'];
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL))
        return ['success' => false, 'error' => 'Invalid email address.'];
    if (strlen($password) < 6)
        return ['success' => false, 'error' => 'Password must be at least 6 characters.'];

    $db = getDB();
    try {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email ?: null, $hash]);
        return ['success' => true];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'UNIQUE') !== false)
            return ['success' => false, 'error' => 'already taken'];
        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }
}

// ایجاد یا به‌روزرسانی حساب دانش‌آموز (برای ایمپورت)
function upsertStudent($national_id, $first_name, $last_name, $academic_year = '1404-1405', $extra = []) {
    $db = getDB();
    $hash = password_hash($national_id, PASSWORD_BCRYPT);
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$national_id]);
    $user_exists = $stmt->fetch();

    if (!$user_exists) {
        $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'student')")
            ->execute([
                $national_id,
                $national_id . '@modaberan.local',
                $hash
            ]);
        $status = 'created';
    } else {
        $db->prepare("UPDATE users SET role = 'student' WHERE username = ?")
           ->execute([$national_id]);
        $status = 'updated';
    }

    $stmt = $db->prepare("SELECT national_id FROM student_profiles WHERE national_id = ? AND academic_year = ?");
    $stmt->execute([$national_id, $academic_year]);
    if (!$stmt->fetch()) {
        $fields = ['national_id', 'academic_year', 'first_name', 'last_name'];
        $values = [$national_id, $academic_year, $first_name, $last_name];
        foreach ($extra as $k => $v) {
            $fields[] = $k;
            $values[] = $v;
        }
        $placeholders = implode(',', array_fill(0, count($fields), '?'));
        $sql = "INSERT INTO student_profiles (" . implode(',', $fields) . ") VALUES ($placeholders)";
        $db->prepare($sql)->execute($values);
    } else {
        $fields = ['first_name = ?', 'last_name = ?'];
        $values = [$first_name, $last_name];
        foreach ($extra as $k => $v) {
            $fields[] = "$k = ?";
            $values[] = $v;
        }
        $values[] = $national_id;
        $values[] = $academic_year;
        $sql = "UPDATE student_profiles SET " . implode(',', $fields) . " WHERE national_id = ? AND academic_year = ?";
        $db->prepare($sql)->execute($values);
    }

    return $status;
}

// ایجاد یا به‌روزرسانی حساب کارمند
function upsertStaff($national_id, $first_name, $last_name, $academic_year = '1404-1405', $extra = []) {
    $db = getDB();
    $hash = password_hash($national_id, PASSWORD_BCRYPT);
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$national_id]);
    $user_exists = $stmt->fetch();

    if (!$user_exists) {
        $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'staff')")
            ->execute([
                $national_id,
                $national_id . '@modaberan.local',
                $hash
            ]);
        $status = 'created';
    } else {
        $db->prepare("UPDATE users SET role = 'staff' WHERE username = ?")
           ->execute([$national_id]);
        $status = 'updated';
    }

    $stmt = $db->prepare("SELECT national_id FROM staff_profiles WHERE national_id = ? AND academic_year = ?");
    $stmt->execute([$national_id, $academic_year]);
    if (!$stmt->fetch()) {
        $fields = ['national_id', 'academic_year', 'first_name', 'last_name'];
        $values = [$national_id, $academic_year, $first_name, $last_name];
        foreach ($extra as $k => $v) {
            $fields[] = $k;
            $values[] = $v;
        }
        $placeholders = implode(',', array_fill(0, count($fields), '?'));
        $sql = "INSERT INTO staff_profiles (" . implode(',', $fields) . ") VALUES ($placeholders)";
        $db->prepare($sql)->execute($values);
    } else {
        $fields = ['first_name = ?', 'last_name = ?'];
        $values = [$first_name, $last_name];
        foreach ($extra as $k => $v) {
            $fields[] = "$k = ?";
            $values[] = $v;
        }
        $values[] = $national_id;
        $values[] = $academic_year;
        $sql = "UPDATE staff_profiles SET " . implode(',', $fields) . " WHERE national_id = ? AND academic_year = ?";
        $db->prepare($sql)->execute($values);
    }

    return $status;
}

function get_jalali_today() {
    // This is a VERY simplified approximation for demonstration
    // In a real app, use a proper Jalali library.
    // We'll use the system date if it's already set to Jalali,
    // or just return a hardcoded/calculated string for now.
    // Given the context of the school, let's assume we want YYYY/MM/DD.
    // A better way is to use a simple Gregorian to Jalali algorithm.

    $g_y = (int)date('Y');
    $g_m = (int)date('m');
    $g_d = (int)date('d');

    $d_4 = $g_y % 4;
    $g_a = array(0, 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
    $doy_g = $g_a[$g_m] + $g_d;
    if ($d_4 == 0 && $g_m > 2) $doy_g++;
    $d_33 = (int)(($g_y - 16) % 132 / 33);
    $leap = (int)(($g_y - 16) % 132 * 8 / 33);
    $d_4 = (int)(($g_y - 16) % 4);
    if ($d_4 == 0) $leap++;

    $jy = $g_y - 621;
    $jd = $doy_g - 79;

    if ($jd <= 0) {
        $jy--;
        $jd += 365;
        if ($d_4 == 1) $jd++;
    }

    if ($jd <= 186) {
        $jm = (int)(($jd - 1) / 31) + 1;
        $jd = ($jd - 1) % 31 + 1;
    } else {
        $jm = (int)(($jd - 187) / 30) + 7;
        $jd = ($jd - 187) % 30 + 1;
    }

    return sprintf("%04d/%02d/%02d", $jy, $jm, $jd);
}

function gregorian_to_jalali($gy, $gm, $gd) {
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $jy = ($gy <= 1600) ? 0 : 979;
    $gy -= ($gy <= 1600) ? 621 : 1600;
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
    $jy += 33 * ((int)($days / 12053));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    $jy += (int)(($days - 1) / 365);
    if ($days > 365) $days = ($days - 1) % 365;
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function convert_to_jalali($date_str) {
    if (empty($date_str)) return "";
    
    // Check if it's already in YYYY/MM/DD (Jalali) format
    if (preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $date_str)) {
        return $date_str;
    }

    $parts = explode(' ', $date_str);
    $date_parts = explode('-', $parts[0]);
    if (count($date_parts) !== 3) return $date_str;
    $jalali = gregorian_to_jalali((int)$date_parts[0], (int)$date_parts[1], (int)$date_parts[2]);
    return sprintf("%04d/%02d/%02d", $jalali[0], $jalali[1], $jalali[2]);
}

function to_persian_num($str) {
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return str_replace($en, $fa, (string)$str);
}

/**
 * پردازش و ذخیره تصویر پروفایل (برش مربعی از مرکز)
 */
function handleProfileImageUpload($file, $username) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;

    $info = getimagesize($file['tmp_name']);
    if (!$info) return null;

    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg': $src = imagecreatefromjpeg($file['tmp_name']); break;
        case 'image/png':  $src = imagecreatefrompng($file['tmp_name']); break;
        case 'image/webp': $src = imagecreatefromwebp($file['tmp_name']); break;
        default: return null;
    }

    if (!$src) return null;

    $width = imagesx($src);
    $height = imagesy($src);
    $size = min($width, $height);
    
    $x = ($width - $size) / 2;
    $y = ($height - $size) / 2;

    $dst = imagecreatetruecolor(300, 300); // سایز مناسب ۳۰۰ در ۳۰۰
    imagecopyresampled($dst, $src, 0, 0, $x, $y, 300, 300, $size, $size);

    if (!is_dir('uploads/profiles')) {
        mkdir('uploads/profiles', 0777, true);
    }

    $filename = 'profile_' . $username . '_' . time() . '.jpg';
    $target = 'uploads/profiles/' . $filename;
    
    imagejpeg($dst, $target, 85);
    imagedestroy($src);
    imagedestroy($dst);

    return $target;
}

/**
 * توزیع مبلغ پرداختی بین اقساط و ثبت در لاگ
 */
function distributePayment($db, $national_id, $academic_year, $amount, $payment_date, $source = 'manual') {
    if ($amount <= 0) return ['success' => false, 'error' => 'مبلغ باید بیشتر از صفر باشد.'];

    // ۰. چک کردن سقف بدهی
    $stDebt = $db->prepare("SELECT SUM(amount - paid_amount) as total_debt FROM tuition WHERE national_id = ? AND academic_year = ?");
    $stDebt->execute([$national_id, $academic_year]);
    $total_debt = (int)$stDebt->fetchColumn();

    if ($amount > $total_debt) {
        return ['success' => false, 'error' => '❌ مبلغ پرداختی بیشتر از کل بدهی دانش‌آموز است. (مانده بدهی: ' . number_format($total_debt) . ' تومان)'];
    }

    // ۱. ثبت در جدول لاگ
    $stmt = $db->prepare("INSERT INTO payment_logs (national_id, academic_year, amount, payment_date, source) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$national_id, $academic_year, $amount, $payment_date, $source]);
    $log_id = $db->lastInsertId();

    // ۲. واکشی اقساط پرداخت نشده
    $stmt = $db->prepare("SELECT * FROM tuition WHERE national_id=? AND academic_year=? AND status != 'paid' ORDER BY installment_no ASC");
    $stmt->execute([$national_id, $academic_year]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $remaining = $amount;
    foreach ($rows as $row) {
        if ($remaining <= 0) break;
        $needed = $row['amount'] - $row['paid_amount'];
        if ($needed <= 0) continue;

        $applied = 0;
        if ($remaining >= $needed) {
            $applied = $needed;
            $new_paid = $row['amount'];
            $new_status = 'paid';
            $remaining -= $needed;
        } else {
            $applied = $remaining;
            $new_paid = $row['paid_amount'] + $remaining;
            $new_status = 'partial';
            $remaining = 0;
        }

        // بروزرسانی قسط
        $db->prepare("UPDATE tuition SET paid_amount=?, status=?, paid_date=? WHERE id=?")
           ->execute([$new_paid, $new_status, $payment_date ?: null, $row['id']]);

        // ثبت جزئیات لاگ
        $db->prepare("INSERT INTO payment_log_details (log_id, tuition_id, amount_applied) VALUES (?, ?, ?)")
           ->execute([$log_id, $row['id'], $applied]);
    }
    return ['success' => true, 'log_id' => $log_id];
}

/**
 * حذف یک لاگ پرداختی و بازگشت مبالغ اقساط به حالت قبل
 */
function deletePaymentLog($db, $log_id) {
    // ۱. واکشی جزئیات لاگ برای کسر مبالغ
    $stmt = $db->prepare("SELECT * FROM payment_log_details WHERE log_id = ?");
    $stmt->execute([$log_id]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($details as $det) {
        $tuition_id = $det['tuition_id'];
        $amount_applied = $det['amount_applied'];

        // واکشی وضعیت فعلی قسط
        $st = $db->prepare("SELECT * FROM tuition WHERE id = ?");
        $st->execute([$tuition_id]);
        $t_row = $st->fetch(PDO::FETCH_ASSOC);

        if ($t_row) {
            $new_paid = max(0, $t_row['paid_amount'] - $amount_applied);

            // محاسبه وضعیت جدید
            $new_status = 'unpaid';
            if ($new_paid > 0) {
                $new_status = ($new_paid >= $t_row['amount']) ? 'paid' : 'partial';
            }

            // اگر مبلغ پرداختی صفر شد، تاریخ پرداخت هم پاک شود (اختیاری)
            $new_date = ($new_paid <= 0) ? null : $t_row['paid_date'];

            $db->prepare("UPDATE tuition SET paid_amount=?, status=?, paid_date=? WHERE id=?")
               ->execute([$new_paid, $new_status, $new_date, $tuition_id]);
        }
    }

    // ۲. حذف خود لاگ (باعث حذف دیتای details هم می‌شود اگر ON DELETE CASCADE باشد، اما محض احتیاط دستی هم می‌زنیم)
    $db->prepare("DELETE FROM payment_log_details WHERE log_id = ?")->execute([$log_id]);
    $db->prepare("DELETE FROM payment_logs WHERE id = ?")->execute([$log_id]);
}

/**
 * همگام‌سازی وضعیت قسط بر اساس مبلغ پرداختی و مبلغ کل
 */
function syncTuitionRow($db, $tuition_id) {
    $stmt = $db->prepare("SELECT amount, paid_amount FROM tuition WHERE id = ?");
    $stmt->execute([$tuition_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return;

    $status = 'unpaid';
    if ($row['paid_amount'] >= $row['amount']) {
        $status = 'paid';
    } elseif ($row['paid_amount'] > 0) {
        $status = 'partial';
    }

    $db->prepare("UPDATE tuition SET status = ? WHERE id = ?")->execute([$status, $tuition_id]);
}
