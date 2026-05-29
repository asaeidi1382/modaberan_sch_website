<?php
require_once 'auth.php';
requireLogin();

// بررسی دسترسی
if ($_SESSION['role'] !== 'admin') {
    $db = getDB();
    $stmt = $db->prepare("SELECT position FROM staff_profiles WHERE national_id = ? ORDER BY academic_year DESC LIMIT 1");
    $stmt->execute([$_SESSION['username']]);
    $pos = $stmt->fetchColumn() ?: '';
    if (strpos($pos, 'ادمین اخبار') === false) {
        die('دسترسی غیرمجاز');
    }
}

$msgs = [];

// ─── منطق مدیریت اخبار (کپی شده از admin.php) ───

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_news'])) {
    $db = getDB();
    $title = trim($_POST['title']);
    $date = trim($_POST['date']);
    $content = trim($_POST['content']);
    $video_embed = trim($_POST['video_embed']);

    if (!is_dir('uploads/news')) {
        mkdir('uploads/news', 0777, true);
    }

    $uploaded_images = [];
    if (!empty($_FILES['news_images']['name'][0])) {
        foreach ($_FILES['news_images']['tmp_name'] as $key => $tmp_name) {
            $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $_FILES['news_images']['name'][$key]);
            $target = "uploads/news/" . $filename;
            if (move_uploaded_file($tmp_name, $target)) {
                $uploaded_images[] = $target;
            }
        }
    }

    $images_json = json_encode($uploaded_images);

    $stmt = $db->prepare("INSERT INTO news (title, date, content, images, video_embed) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$title, $date, $content, $images_json, $video_embed]);
    $msgs[] = ['type'=>'success', 'text'=>'✅ خبر با موفقیت ثبت شد.'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_news'])) {
    $db = getDB();
    $id = (int)$_POST['news_id'];
    $title = trim($_POST['title']);
    $date = trim($_POST['date']);
    $content = trim($_POST['content']);
    $video_embed = trim($_POST['video_embed']);

    $stmt = $db->prepare("SELECT images FROM news WHERE id=?");
    $stmt->execute([$id]);
    $old_news = $stmt->fetch();
    $images = json_decode($old_news['images'], true) ?: [];

    if (!is_dir('uploads/news')) {
        mkdir('uploads/news', 0777, true);
    }

    if (!empty($_FILES['news_images']['name'][0])) {
        foreach ($_FILES['news_images']['tmp_name'] as $key => $tmp_name) {
            if (!$tmp_name) continue;
            $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $_FILES['news_images']['name'][$key]);
            $target = "uploads/news/" . $filename;
            if (move_uploaded_file($tmp_name, $target)) {
                $images[] = $target;
            }
        }
    }

    if (isset($_POST['remove_images']) && is_array($_POST['remove_images'])) {
        foreach ($_POST['remove_images'] as $img_to_remove) {
            if (($key = array_search($img_to_remove, $images)) !== false) {
                unset($images[$key]);
                if (file_exists($img_to_remove)) unlink($img_to_remove);
            }
        }
        $images = array_values($images);
    }

    $images_json = json_encode($images);
    $stmt = $db->prepare("UPDATE news SET title=?, date=?, content=?, images=?, video_embed=? WHERE id=?");
    $stmt->execute([$title, $date, $content, $images_json, $video_embed, $id]);
    $msgs[] = ['type'=>'success', 'text'=>'✅ خبر بروزرسانی شد.'];
}

if (isset($_GET['delete_news'])) {
    $db = getDB();
    $id = (int)$_GET['delete_news'];
    $stmt = $db->prepare("SELECT images FROM news WHERE id=?");
    $stmt->execute([$id]);
    $news_item = $stmt->fetch();
    if ($news_item) {
        $images = json_decode($news_item['images'], true);
        if (is_array($images)) {
            foreach ($images as $img) {
                if (file_exists($img)) unlink($img);
            }
        }
    }
    $db->prepare("DELETE FROM news WHERE id=?")->execute([$id]);
    header('Location: manage_news.php');
    exit;
}

$db = getDB();
$all_news = $db->query("SELECT * FROM news ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مدیریت اخبار — مدبران</title>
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
input[type=text], input[type=file], textarea {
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
      <div class="brand-title">مدیریت اخبار مدرسه</div>
    </div>
  </div>
</header>

<main>
    <?php foreach ($msgs as $m): ?>
      <div class="alert <?= $m['type'] ?>"><?= htmlspecialchars($m['text']) ?></div>
    <?php endforeach; ?>

    <?php if (isset($_GET['edit_news'])):
      $db = getDB();
      $stmt = $db->prepare("SELECT * FROM news WHERE id=?");
      $stmt->execute([(int)$_GET['edit_news']]);
      $edit_item = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($edit_item):
        $imgs = json_decode($edit_item['images'], true) ?: [];
    ?>
    <div class="card">
      <h3>✏️ ویرایش خبر</h3>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="news_id" value="<?= $edit_item['id'] ?>">
        <div class="field">
          <label>عنوان خبر</label>
          <input type="text" name="title" value="<?= htmlspecialchars($edit_item['title']) ?>" required>
        </div>
        <div class="field">
          <label>تاریخ</label>
          <input type="text" name="date" value="<?= htmlspecialchars($edit_item['date']) ?>" required>
        </div>
        <div class="field">
          <label>متن خبر</label>
          <textarea name="content" rows="10"><?= htmlspecialchars($edit_item['content']) ?></textarea>
        </div>
        <div class="field">
          <label>تصاویر فعلی (جهت حذف انتخاب کنید)</label>
          <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
            <?php foreach ($imgs as $img): ?>
              <div style="position:relative; width:100px; height:100px;">
                <img src="<?= htmlspecialchars($img) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:8px;">
                <input type="checkbox" name="remove_images[]" value="<?= htmlspecialchars($img) ?>" style="position:absolute; top:5px; right:5px;">
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="field">
          <label>افزودن تصاویر جدید</label>
          <input type="file" name="news_images[]" multiple accept="image/*">
        </div>
        <div class="field">
          <label>کد امبد ویدیو</label>
          <input type="text" name="video_embed" value="<?= htmlspecialchars($edit_item['video_embed']) ?>">
        </div>
        <div style="display:flex; gap:10px;">
          <button type="submit" name="update_news" class="btn-primary">بروزرسانی خبر</button>
          <a href="manage_news.php" class="btn-sm" style="background:var(--gray); text-decoration:none; padding:12px 20px; border-radius:12px; display:inline-block; text-align:center;">انصراف</a>
        </div>
      </form>
    </div>
    <?php endif; endif; ?>

    <div class="card">
      <h3>📰 افزودن خبر جدید</h3>
      <form method="POST" enctype="multipart/form-data">
        <div class="field">
          <label>عنوان خبر</label>
          <input type="text" name="title" required>
        </div>
        <div class="field">
          <label>تاریخ (مثلاً ۱۶ اردیبهشت ۱۴۰۵)</label>
          <input type="text" name="date" value="<?= get_jalali_today() ?>" required>
        </div>
        <div class="field">
          <label>متن خبر</label>
          <textarea name="content" rows="6"></textarea>
        </div>
        <div class="field">
          <label>تصاویر گالری (چند انتخابی)</label>
          <input type="file" name="news_images[]" multiple accept="image/*">
        </div>
        <div class="field">
          <label>کد امبد ویدیو (آپارات)</label>
          <input type="text" name="video_embed" placeholder='<script type="text/JavaScript" src="..."></script>'>
        </div>
        <button type="submit" name="add_news" class="btn-primary">انتشار خبر</button>
      </form>
    </div>

    <div class="card">
      <h3>📋 لیست اخبار منتشر شده</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>عنوان</th>
              <th>تاریخ</th>
              <th>تصاویر</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($all_news as $n):
              $imgs = json_decode($n['images'], true) ?: [];
            ?>
            <tr>
              <td><?= htmlspecialchars($n['title']) ?></td>
              <td><?= to_persian_num(htmlspecialchars($n['date'])) ?></td>
              <td><?= to_persian_num(count($imgs)) ?> تصویر</td>
              <td>
                <a href="?edit_news=<?= $n['id'] ?>" class="btn-sm" style="background:var(--turquoise-dark); text-decoration:none; padding:5px 10px;">ویرایش</a>
                <a href="?delete_news=<?= $n['id'] ?>" class="btn-del" onclick="return confirm('آیا از حذف این خبر اطمینان دارید؟')">🗑️</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($all_news)): ?>
              <tr><td colspan="4" style="text-align:center; padding:20px;">هیچ خبری ثبت نشده است.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="back-link">← بازگشت به داشبورد</a>
</main>
</body>
</html>
