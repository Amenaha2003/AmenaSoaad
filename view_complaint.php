<?php
require_once 'functions.php';
start_session_if_not_started();

// التحقق من أن المستخدم هو مدير
if (!is_admin()) {
    redirect('login.php');
}

$message = get_and_clear_message();
$complaint_id = $_GET['id'] ?? null;

// التحقق من وجود معرف الشكوى
if (!$complaint_id) {
    set_message('لم يتم تحديد رقم الشكوى.', 'error');
    redirect('dashboardAdmin.php?section=complaints');
}

// جلب تفاصيل الشكوى
$complaint = get_complaint_details($complaint_id);

// التحقق من وجود الشكوى
if (!$complaint) {
    set_message('الشكوى المطلوبة غير موجودة.', 'error');
    redirect('dashboardAdmin.php?section=complaints');
}

// معالجة طلب إعادة فتح الشكوى
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reopen_complaint'])) {
    // إعادة الشكوى إلى حالة "قيد المعالجة" مع مسح بيانات المعالجة
    $sql_reopen = "UPDATE Complaint SET is_processed = 0, processing_date = NULL, repair_description = NULL WHERE complaint_id = ?";
    $stmt_reopen = $conn->prepare($sql_reopen);
    $stmt_reopen->bind_param("i", $complaint_id);

    if ($stmt_reopen->execute()) {
        set_message('تمت إعادة فتح الشكوى بنجاح وأصبحت الآن قيد المعالجة.', 'success');
        redirect('dashboardAdmin.php?section=complaints');
    } else {
        set_message('حدث خطأ أثناء إعادة فتح الشكوى.', 'error');
        redirect('view_complaint.php?id=' . $complaint_id);
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - تفاصيل الشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9f9f9; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: flex-start; min-height: 100vh; }
        .container { background-color: #fff; padding: 30px 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); width: 700px; text-align: right; }
        h1 { color: #333; text-align: center; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .detail-item { background-color: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #007bff; }
        .detail-item strong { display: block; color: #333; margin-bottom: 8px; font-size: 1rem; }
        .detail-item p { margin: 0; font-size: 0.95rem; color: #555; }
        
        .status-section { margin-top: 30px; padding: 20px; border-radius: 8px; text-align: center; }
        .status-processed { background-color: #d4edda; color: #155724; }
        .status-pending { background-color: #f8d7da; color: #721c24; }
        .status-section h2 { margin: 0; font-size: 1.2rem; }

        .actions { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; }
        .reopen-button { padding: 12px 25px; background-color: #dc3545; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; transition: background-color 0.3s ease; }
        .reopen-button:hover { background-color: #c82333; }
        
        .back-link { display: block; text-align: center; margin-top: 20px; color: #007bff; text-decoration: none; font-size: 15px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>تفاصيل الشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></h1>
        <?php echo $message; ?>

        <div class="details-grid">
            <div class="detail-item">
                <strong>المواطن صاحب الشكوى</strong>
                <p><?php echo htmlspecialchars($complaint['citizen_fname'] . ' ' . $complaint['citizen_lname']); ?></p>
                <p>هاتف: <?php echo htmlspecialchars($complaint['citizen_phone']); ?></p>
            </div>
            <div class="detail-item">
                <strong>الموظف المسؤول</strong>
                <p><?php echo !empty($complaint['employee_fname']) ? htmlspecialchars($complaint['employee_fname'] . ' ' . $complaint['employee_lname']) : 'لم يتم التعيين'; ?></p>
                <p><?php echo !empty($complaint['employee_phone']) ? 'هاتف: ' . htmlspecialchars($complaint['employee_phone']) : ''; ?></p>
            </div>
            <div class="detail-item">
                <strong>تاريخ الشكوى</strong>
                <p><?php echo htmlspecialchars($complaint['complaint_date']); ?></p>
            </div>
            <div class="detail-item">
                <strong>نوع الشكوى / التخصص</strong>
                <p><?php echo htmlspecialchars($complaint['type']); ?></p>
            </div>
            <div class="detail-item">
                <strong>القطاع</strong>
                <p><?php echo htmlspecialchars($complaint['sector']); ?></p>
            </div>
            <div class="detail-item">
                <strong>العنوان التفصيلي</strong>
                <p><?php echo htmlspecialchars($complaint['address']); ?></p>
            </div>
        </div>

        <div class="detail-item" style="grid-column: 1 / -1; margin-top: 20px; border-left-color: #6c757d;">
            <strong>وصف الشكوى</strong>
            <p><?php echo nl2br(htmlspecialchars($complaint['complaint_description'])); ?></p>
        </div>

        <div class="status-section <?php echo $complaint['is_processed'] ? 'status-processed' : 'status-pending'; ?>">
            <h2>الحالة الحالية: <?php echo $complaint['is_processed'] ? 'تمت المعالجة' : 'قيد المعالجة'; ?></h2>
        </div>

        <?php if ($complaint['is_processed']): ?>
            <div class="details-grid" style="margin-top: 20px;">
                <div class="detail-item" style="border-left-color: #28a745;">
                    <strong>تاريخ المعالجة</strong>
                    <p><?php echo htmlspecialchars($complaint['processing_date']); ?></p>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1; border-left-color: #28a745;">
                    <strong>وصف الإصلاح</strong>
                    <p><?php echo nl2br(htmlspecialchars($complaint['repair_description'])); ?></p>
                </div>
            </div>

            <div class="actions">
                <form action="view_complaint.php?id=<?php echo $complaint_id; ?>" method="POST" onsubmit="return confirm('هل أنت متأكد من أنك تريد إعادة فتح هذه الشكوى؟ سيتم حذف تاريخ وتوصيف المعالجة.');">
                    <button type="submit" name="reopen_complaint" class="reopen-button">إعادة فتح الشكوى (إرجاعها كـ "قيد المعالجة")</button>
                </form>
            </div>
        <?php endif; ?>

        <a href="dashboardAdmin.php?section=complaints" class="back-link">العودة إلى قائمة الشكاوى</a>
    </div>
</body>
</html>
