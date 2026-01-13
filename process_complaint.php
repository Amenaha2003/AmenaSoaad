<?php
require_once 'functions.php';
start_session_if_not_started();

if (!is_admin()) {
    redirect('login.php');
}

$message = get_and_clear_message();
$complaint_id = $_GET['id'] ?? null;

if (!$complaint_id) {
    set_message('لم يتم تحديد رقم الشكوى.', 'error');
    redirect('dashboardAdmin.php?section=complaints');
}

$complaint = get_complaint_details($complaint_id);

if (!$complaint) {
    set_message('الشكوى المطلوبة غير موجودة.', 'error');
    redirect('dashboardAdmin.php?section=complaints');
}

// إذا لم يتم تعيين موظف، لا يمكن معالجة الشكوى
if (empty($complaint['employee_id'])) {
    set_message('لا يمكن معالجة هذه الشكوى لأنه لم يتم تعيين موظف لها بعد.', 'error');
    redirect('respond_complaint.php?id=' . $complaint_id);
}

// معالجة تحديث الشكوى
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_processing'])) {
    $processing_date = $_POST['processing_date'];
    $repair_description = empty($_POST['repair_description']) ? null : $_POST['repair_description'];
    $is_processed = 1; // تم المعالجة

    $sql_update = "UPDATE Complaint SET processing_date = ?, repair_description = ?, is_processed = ? WHERE complaint_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssii", $processing_date, $repair_description, $is_processed, $complaint_id);

    if ($stmt_update->execute()) {
        set_message('تمت معالجة الشكوى وتحديث حالتها بنجاح!', 'success');
        redirect('dashboardAdmin.php?section=complaints');
    } else {
        set_message('حدث خطأ أثناء تحديث الشكوى: ' . $stmt_update->error, 'error');
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - معالجة الشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 600px; text-align: right; }
        h1, h2 { color: #333; text-align: center; margin-bottom: 25px; }
        .complaint-details p { margin-bottom: 10px; line-height: 1.6; }
        .complaint-details strong { color: #007bff; }
        hr { border: none; border-top: 1px solid #eee; margin: 30px 0; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        input[type="date"], textarea { width: calc(100% - 22px); padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        textarea { resize: vertical; min-height: 80px; }
        button { padding: 12px 25px; background-color: #28a745; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background-color 0.3s ease; margin-top: 10px; width: 100%; }
        button:hover { background-color: #218838; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #007bff; text-decoration: none; font-size: 15px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>معالجة الشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></h1>
        <?php echo $message; ?>

        <div class="complaint-details">
            <h2>تفاصيل الشكوى</h2>
            <p><strong>تاريخ الشكوى:</strong> <?php echo htmlspecialchars($complaint['complaint_date']); ?></p>
            <p><strong>وصف الشكوى:</strong> <?php echo htmlspecialchars($complaint['complaint_description']); ?></p>
            <p><strong>نوع الشكوى:</strong> <?php echo htmlspecialchars($complaint['type']); ?></p>
            <p><strong>القطاع:</strong> <?php echo htmlspecialchars($complaint['sector']); ?></p>
            <p><strong>العنوان:</strong> <?php echo htmlspecialchars($complaint['address']); ?></p>
            <p><strong>المواطن صاحب الشكوى:</strong> <?php echo htmlspecialchars($complaint['citizen_fname'] . ' ' . $complaint['citizen_lname']); ?> (هاتف: <?php echo htmlspecialchars($complaint['citizen_phone']); ?>)</p>
            <p><strong>الموظف المسؤول الحالي:</strong> <?php echo htmlspecialchars($complaint['employee_fname'] . ' ' . $complaint['employee_lname']); ?> (هاتف: <?php echo htmlspecialchars($complaint['employee_phone']); ?>)</p>
            <p><strong>الحالة الحالية:</strong> <span class="<?php echo $complaint['is_processed'] ? 'status-processed' : 'status-pending'; ?>"><?php echo $complaint['is_processed'] ? 'تمت المعالجة' : 'قيد المعالجة'; ?></span></p>
            <p><strong>تاريخ المعالجة :</strong> <?php echo htmlspecialchars($complaint['processing_date'] ?? 'لا يوجد'); ?></p>
            <p><strong>وصف الإصلاح :</strong> <?php echo htmlspecialchars($complaint['repair_description'] ?? 'لا يوجد'); ?></p>
        </div>

        <hr>

        <form action="process_complaint.php?id=<?php echo htmlspecialchars($complaint['complaint_id']); ?>" method="POST">
            <h2>تسجيل تفاصيل المعالجة</h2>

            <label for="processing_date">تاريخ المعالجة:</label>
            <input type="date" id="processing_date" name="processing_date" value="<?php echo date('Y-m-d'); ?>" required>

            <label for="repair_description">توصيف المعالجة / وصف الإصلاح:</label>
            <textarea id="repair_description" name="repair_description" placeholder="اكتب تفاصيل المعالجة أو الإصلاح هنا..." required></textarea>
            
            <button type="submit" name="submit_processing">استجابة الشكوى وتحديث (تمت المعالجة تلقائياً)</button>
        </form>
        <a href="dashboardAdmin.php?section=complaints" class="back-link">العودة إلى قائمة الشكاوى</a>
    </div>
</body>
</html>
