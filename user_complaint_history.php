<?php
require_once 'functions.php'; // تضمين ملف الدوال المساعدة
require_once 'header.php'; // تضمين رأس الصفحة وشريط التنقل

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

// جلب شكاوى هذا المواطن باستخدام الرقم الوطني
$sql_complaints = "SELECT * FROM Complaint WHERE citizen_national_id = ? ORDER BY complaint_date DESC";
$stmt_complaints = $conn->prepare($sql_complaints);
$stmt_complaints->bind_param("i", $citizen_info['national_id']);
$stmt_complaints->execute();
$user_complaints = $stmt_complaints->get_result();

?>

<!-- بداية محتوى الصفحة بعد الـ header -->
<div class="section">
    <h2>شكاواك السابقة</h2>
    <?php if ($user_complaints->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>الرقم</th>
                <th>تاريخ الشكوى</th>
                <th>الوصف</th>
                <th>النوع</th>
                <th>القطاع</th>
                <th>الحالة</th>
                <th>تاريخ المعالجة</th>
                <th>وصف الإصلاح</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $user_complaints->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['complaint_id']); ?></td>
                <td><?php echo htmlspecialchars($row['complaint_date']); ?></td>
                <td><?php echo htmlspecialchars($row['complaint_description']); ?></td>
                <td><?php echo htmlspecialchars($row['type']); ?></td>
                <td><?php echo htmlspecialchars($row['sector']); ?></td>
                <td class="<?php echo $row['is_processed'] ? 'status-processed' : 'status-pending'; ?>">
                    <?php echo $row['is_processed'] ? 'تمت المعالجة' : 'قيد المعالجة'; ?>
                </td>
                <td><?php echo htmlspecialchars($row['processing_date'] ?? 'لا يوجد'); ?></td>
                <td><?php echo htmlspecialchars($row['repair_description'] ?? 'لا يوجد'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>لم تقم بإرسال أي شكوى بعد.</p>
    <?php endif; ?>
</div>

<!-- تضمين تذييل الصفحة -->
<?php require_once 'footer.php'; ?>