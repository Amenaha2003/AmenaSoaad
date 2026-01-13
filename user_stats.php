<?php
require_once 'functions.php';
require_once 'header.php';

// التحقق من أن المستخدم مسجل الدخول وهو مواطن
if (!is_logged_in() || !is_citizen()) {
    redirect('login.php');
}

$user_account_id = $_SESSION['user_account_id'];
$citizen_info = get_citizen_info_by_user_account_id($user_account_id);

if (!$citizen_info) {
    set_message('خطأ في جلب معلومات المستخدم. يرجى تسجيل الدخول مرة أخرى.', 'error');
    logout();
}

// جلب إحصائيات المواطن
$citizen_stats = get_citizen_stats($citizen_info['national_id']);
?>

<div class="section">
    <h2>إحصائيات شكاواك</h2>
    <p>هنا يمكنك رؤية ملخص للشكاوى التي قمت بتقديمها.</p>
    <div class="stats-cards">
        <div class="stat-card">
            <h3>إجمالي شكاواك</h3>
            <p><?php echo htmlspecialchars($citizen_stats['total_complaints']); ?></p>
        </div>
        <div class="stat-card green">
            <h3>شكاواك المنجزة</h3>
            <p><?php echo htmlspecialchars($citizen_stats['processed_complaints']); ?></p>
        </div>
        <div class="stat-card red">
            <h3>شكاواك قيد المعالجة</h3>
            <p><?php echo htmlspecialchars($citizen_stats['pending_complaints']); ?></p>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
