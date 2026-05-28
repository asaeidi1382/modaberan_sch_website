<?php
require_once 'vendor/autoload.php';

use Shuchkin\SimpleXLSX;
use Shuchkin\SimpleXLSXGen;

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_registration'])) {
    $data = [
        'full_name' => $_POST['full_name'] ?? '',
        'national_id' => $_POST['national_id'] ?? '',
        'grade' => $_POST['grade'] ?? '',
        'major' => $_POST['major'] ?? '',
        'prev_gpa' => $_POST['prev_gpa'] ?? '',
        'curr_gpa' => $_POST['curr_gpa'] ?? '',
        'student_mobile' => $_POST['student_mobile'] ?? '',
        'father_mobile' => $_POST['father_mobile'] ?? '',
        'mother_mobile' => $_POST['mother_mobile'] ?? '',
        'address_postal' => $_POST['address_postal'] ?? '',
        'reg_date' => date('Y-m-d H:i:s')
    ];

    $dirPath = 'pre_register';
    if (!is_dir($dirPath)) {
        mkdir($dirPath, 0755, true);
        // Create .htaccess to protect the directory
        file_put_contents($dirPath . '/.htaccess', "Order Deny,Allow\nDeny from all");
    }

    $filePath = $dirPath . '/preregister.xlsx';
    $rows = [];

    if (file_exists($filePath)) {
        if ($xlsx = SimpleXLSX::parse($filePath)) {
            $rows = $xlsx->rows();
        }
    }

    if (empty($rows)) {
        // Add header if new file
        $rows[] = [
            'نام و نام خانوادگی',
            'کد ملی',
            'پایه',
            'رشته تحصیلی',
            'معدل پایه قبل',
            'معدل نیمسال اول ۱۴۰۴-۱۴۰۵',
            'شماره موبایل دانش‌آموز',
            'شماره موبایل پدر',
            'شماره موبایل مادر',
            'آدرس و کد پستی',
            'تاریخ ثبت‌نام'
        ];
    }

    $rows[] = array_values($data);

    try {
        SimpleXLSXGen::fromArray($rows)->saveAs($filePath);
        $success = true;
    } catch (Exception $e) {
        $error = 'خطا در ذخیره اطلاعات: ' . $e->getMessage();
    }
}

// Helper to convert numbers to Persian
function toPersianNum($str) {
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    return str_replace($en, $fa, (string)$str);
}

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پیش ثبت‌نام دبیرستان دخترانه توانش</title>

    <!-- Preload Vazirmatn Fonts -->
    <link rel="preload" href="/fonts/Vazirmatn-Regular.woff2" as="font" type="font/woff2" crossorigin="">
    <link rel="preload" href="/fonts/Vazirmatn-Bold.woff2" as="font" type="font/woff2" crossorigin="">

    <style>
        @font-face { font-family: 'Vazirmatn'; src: url('/fonts/Vazirmatn-Regular.woff2') format('woff2'); font-weight: 400; }
        @font-face { font-family: 'Vazirmatn'; src: url('/fonts/Vazirmatn-Bold.woff2') format('woff2'); font-weight: 700; }

        :root {
            --primary: #19b8c2;
            --primary-dark: #159ea6;
            --primary-light: #e6f8fa;
            --text: #0f3d42;
            --bg: #f0fbfd;
            --white: #ffffff;
            --error: #e74c3c;
            --success: #27ae60;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Vazirmatn', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: var(--white);
            width: 100%;
            max-width: 600px;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.1);
            overflow: hidden;
            position: relative;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            background: var(--primary);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 20px;
            padding: 10px;
            margin: 0 auto 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .progress-bar {
            display: flex;
            justify-content: space-between;
            padding: 20px 40px;
            background: var(--primary-light);
            position: relative;
        }

        .progress-bar::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 40px;
            right: 40px;
            height: 2px;
            background: #cbd5e0;
            z-index: 1;
            transform: translateY(-50%);
        }

        .step-indicator {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid #cbd5e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            z-index: 2;
            transition: all 0.3s ease;
            color: #718096;
        }

        .step-indicator.active {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
            box-shadow: 0 0 0 5px var(--primary-light);
        }

        .step-indicator.completed {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        form {
            padding: 40px;
        }

        .step-content {
            display: none;
            opacity: 0;
            transform: translateX(30px);
            transition: all 0.5s ease;
        }

        .step-content.active {
            display: block;
            opacity: 1;
            transform: translateX(0);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .step-content.fade-out {
            opacity: 0;
            transform: translateX(-30px);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px var(--primary-light);
        }

        .btn-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 12px;
            border: none;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
        }

        .btn-next {
            background: var(--primary);
            color: white;
        }

        .btn-next:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(25, 184, 194, 0.3);
        }

        .btn-prev {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-prev:hover {
            background: #cbd5e0;
        }

        .success-message {
            text-align: center;
            padding: 40px;
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            margin: 0 auto 20px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        }

        .contact-info {
            margin-top: 30px;
            text-align: right;
            background: var(--primary-light);
            padding: 20px;
            border-radius: 16px;
            font-size: 0.95rem;
        }

        .contact-info h3 {
            color: var(--primary-dark);
            margin-bottom: 15px;
            border-bottom: 1px solid rgba(25, 184, 194, 0.2);
            padding-bottom: 10px;
        }

        .contact-item {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
        }

        .contact-item strong {
            min-width: 120px;
        }

        @media (max-width: 480px) {
            .container {
                border-radius: 0;
                min-height: 100vh;
            }
            body { padding: 0; }
            form { padding: 25px; }
            .header h1 { font-size: 1.3rem; }
        }

        /* Utility classes */
        .optional {
            font-size: 0.8rem;
            color: #718096;
            font-weight: normal;
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($success): ?>
        <div class="success-message">
            <div class="success-icon">✅</div>
            <h2>رزرو ثبت نام شما انجام شد 😊</h2>
            <p>با شما تماس خواهیم گرفت.</p>

            <div class="contact-info">
                <h3>اطلاعات تماس مدرسه</h3>
                <div class="contact-item">
                    <strong>نشانی:</strong>
                    <span>زرند، شهرک زیتون، لاله ۳</span>
                </div>
                <div class="contact-item">
                    <strong>تلفن:</strong>
                    <span><?= toPersianNum('۰۳۴۳۳۴۰۱۵۲۰') ?></span>
                </div>
                <div class="contact-item" style="margin-top: 15px; flex-direction: column; align-items: flex-start;">
                    <div><strong>تماس با موسس:</strong> <?= toPersianNum('۰۹۱۳۸۴۴۱۰۷۵') ?></div>
                    <div style="margin-right: 20px; font-size: 0.85rem; color: #666;">(سرکار خانم میرزایی)</div>
                </div>
                <div class="contact-item" style="margin-top: 10px; flex-direction: column; align-items: flex-start;">
                    <div><strong>تماس با مدیر:</strong> <?= toPersianNum('۰۹۱۳۲۴۱۲۶۹۶') ?></div>
                    <div style="margin-right: 20px; font-size: 0.85rem; color: #666;">(سرکار خانم سعیدی)</div>
                </div>
            </div>

            <div style="margin-top: 30px;">
                <a href="index.php" class="btn btn-next" style="display: inline-block; text-decoration: none; width: auto; min-width: 200px;">بازگشت به صفحه اصلی</a>
            </div>
        </div>
    <?php else: ?>
        <div class="header">
            <div class="logo">
                <img src="images/logo-Tw.png" alt="لوگو توانش" onerror="this.src='https://via.placeholder.com/80?text=Logo'">
            </div>
            <h1>به سامانه پیش ثبت‌نام دبیرستان توانش خوش آمدید</h1>
            <p>پیش ثبت‌نام سال تحصیلی ۱۴۰۵-۱۴۰۶</p>
        </div>

        <div class="progress-bar">
            <div class="step-indicator active" data-step="1">۱</div>
            <div class="step-indicator" data-step="2">۲</div>
            <div class="step-indicator" data-step="3">۳</div>
        </div>

        <form action="" method="POST" id="regForm">
            <!-- Step 1: Personal Info -->
            <div class="step-content active" id="step1">
                <div class="form-group">
                    <label for="full_name">نام و نام خانوادگی</label>
                    <input type="text" id="full_name" name="full_name" required placeholder="مثال: زهرا رضایی">
                </div>
                <div class="form-group">
                    <label for="national_id">کد ملی</label>
                    <input type="text" id="national_id" name="national_id" required pattern="[0-9]{10}" maxlength="10" placeholder="۱۰ رقم">
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-next" onclick="nextStep(2)">مرحله بعد</button>
                </div>
            </div>

            <!-- Step 2: Academic Info -->
            <div class="step-content" id="step2">
                <div class="form-group">
                    <label for="grade">پایه تحصیلی (۱۴۰۵-۱۴۰۶)</label>
                    <select id="grade" name="grade" required>
                        <option value="">انتخاب کنید</option>
                        <option value="دهم">دهم</option>
                        <option value="یازدهم">یازدهم</option>
                        <option value="دوازدهم">دوازدهم</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="major">رشته تحصیلی</label>
                    <select id="major" name="major" required>
                        <option value="">انتخاب کنید</option>
                        <option value="ریاضی">ریاضی</option>
                        <option value="تجربی">تجربی</option>
                        <option value="انسانی">انسانی</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="prev_gpa">معدل پایه قبل <span class="optional">(اختیاری)</span></label>
                    <input type="number" step="0.01" min="0" max="20" id="prev_gpa" name="prev_gpa" placeholder="مثال: ۱۹.۵۰">
                </div>
                <div class="form-group">
                    <label for="curr_gpa">معدل نیمسال اول ۱۴۰۴-۱۴۰۵</label>
                    <input type="number" step="0.01" min="0" max="20" id="curr_gpa" name="curr_gpa" required placeholder="مثال: ۱۹.۷۵">
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-prev" onclick="nextStep(1)">مرحله قبل</button>
                    <button type="button" class="btn btn-next" onclick="nextStep(3)">مرحله بعد</button>
                </div>
            </div>

            <!-- Step 3: Contact Info -->
            <div class="step-content" id="step3">
                <div class="form-group">
                    <label for="student_mobile">شماره موبایل دانش‌آموز</label>
                    <input type="tel" id="student_mobile" name="student_mobile" required placeholder="۰۹xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label for="father_mobile">شماره موبایل پدر</label>
                    <input type="tel" id="father_mobile" name="father_mobile" required placeholder="۰۹xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label for="mother_mobile">شماره موبایل مادر</label>
                    <input type="tel" id="mother_mobile" name="mother_mobile" required placeholder="۰۹xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label for="address_postal">آدرس و کد پستی</label>
                    <textarea id="address_postal" name="address_postal" rows="3" required placeholder="آدرس دقیق منزل و کد پستی ۱۰ رقمی"></textarea>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-prev" onclick="nextStep(2)">مرحله قبل</button>
                    <button type="submit" name="submit_registration" class="btn btn-next">ثبت نهایی</button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
    function nextStep(step) {
        const currentStepEl = document.querySelector('.step-content.active');
        const currentStepNum = parseInt(currentStepEl.id.replace('step', ''));
        const movingForward = step > currentStepNum;

        if (movingForward) {
            const inputs = currentStepEl.querySelectorAll('input[required], select[required], textarea[required]');
            let valid = true;
            inputs.forEach(input => {
                if (!input.checkValidity()) {
                    valid = false;
                    input.style.borderColor = 'var(--error)';
                } else {
                    input.style.borderColor = '#e2e8f0';
                }
            });

            if (!valid) {
                alert('لطفاً تمامی موارد را به درستی تکمیل کنید.');
                return;
            }
        }

        // Transition effect
        currentStepEl.classList.add('fade-out');

        setTimeout(() => {
            document.querySelectorAll('.step-content').forEach(s => {
                s.classList.remove('active');
                s.classList.remove('fade-out');
            });

            const nextStepEl = document.getElementById('step' + step);
            nextStepEl.classList.add('active');

            // Update indicators
            document.querySelectorAll('.step-indicator').forEach((ind, idx) => {
                const indStep = idx + 1;
                ind.classList.remove('active');
                if (indStep === step) {
                    ind.classList.add('active');
                } else if (indStep < step) {
                    ind.classList.add('completed');
                    ind.innerHTML = '✓';
                } else {
                    ind.classList.remove('completed');
                    ind.innerHTML = indStep;
                }
            });

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }, 300);
    }

    document.getElementById('regForm')?.addEventListener('submit', function() {
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = 'در حال ارسال...';
    });
</script>

</body>
</html>
