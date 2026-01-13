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

// جلب القطاعات المتاحة من جدول الموظفين (لـ <select> القطاع)
$available_sectors = get_employee_sectors();
// جلب أنواع الشكاوى المتاحة (التخصصات النهائية)
$available_types = get_employee_specializations();

// معالجة إضافة شكوى جديدة
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_complaint'])) {
    $complaint_description = $_POST['complaint_description'];
    $type = $_POST['type']; // نوع الشكوى (التخصص)
    $address = $_POST['address'];
    
    // الآن القطاع يتم أخذه مباشرة من القائمة المنسدلة فقط، لا يوجد خيار "أخرى"
    $sector = $_POST['sector_select']; 

    $employee_id = null; // الموظف المسؤول، مبدئياً NULL

    // البحث عن موظف حسب القطاع والتخصص (نوع الشكوى)
    $sql_employee_by_sector_and_type = "SELECT employee_id FROM Employee WHERE sector = ? AND specialization = ? ORDER BY RAND() LIMIT 1";
    $stmt_employee = $conn->prepare($sql_employee_by_sector_and_type);
    $stmt_employee->bind_param("ss", $sector, $type); // ربط القطاع والنوع (التخصص)
    $stmt_employee->execute();
    $result_employee = $stmt_employee->get_result();

    if ($result_employee->num_rows > 0) {
        $employee_id = $result_employee->fetch_assoc()['employee_id'];
    } else {
        // إذا لم يتم العثور على موظف بهذا التخصص في هذا القطاع، ابحث عن موظف بنفس التخصص في أي قطاع
        $sql_employee_by_type = "SELECT employee_id FROM Employee WHERE specialization = ? ORDER BY RAND() LIMIT 1";
        $stmt_employee_by_type = $conn->prepare($sql_employee_by_type);
        $stmt_employee_by_type->bind_param("s", $type);
        $stmt_employee_by_type->execute();
        $result_employee_by_type = $stmt_employee_by_type->get_result();

        if ($result_employee_by_type->num_rows > 0) {
            $employee_id = $result_employee_by_type->fetch_assoc()['employee_id'];
            set_message('لم يتم العثور على موظف متخصص في هذا القطاع. تم تعيين الشكوى لموظف بنفس التخصص في قطاع آخر.', 'info');
        } else {
            // إذا لم يتم العثور على موظف بهذا التخصص على الإطلاق
            set_message('لم يتم العثور على موظف بهذا التخصص لتعيين الشكوى له. يرجى مراجعة الإدارة.', 'error');
            redirect('user_new_complaint.php');
        }
    }

    $complaint_date = date('Y-m-d'); // تاريخ الشكوى هو تاريخ اليوم

    $sql_insert_complaint = "INSERT INTO Complaint (citizen_national_id, employee_id, complaint_description, type, complaint_date, address, sector) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert_complaint = $conn->prepare($sql_insert_complaint);
    $stmt_insert_complaint->bind_param("iisssss", $citizen_info['national_id'], $employee_id, $complaint_description, $type, $complaint_date, $address, $sector);

    if ($stmt_insert_complaint->execute()) {
        set_message('تم إرسال الشكوى بنجاح!', 'success');
        redirect('user_complaint_history.php'); // التوجيه إلى صفحة سجل الشكاوى
    } else {
        set_message('حدث خطأ أثناء إرسال الشكوى: ' . $stmt_insert_complaint->error, 'error');
        redirect('user_new_complaint.php');
    }
}
?>

<!-- بداية محتوى الصفحة بعد الـ header -->
<div class="section add-complaint-form"> <!-- أضفنا class add-complaint-form هنا لتطبيق الستايل -->
    <h2>إرسال شكوى جديدة</h2>
    <form action="user_new_complaint.php" method="POST">
        <label for="complaint_description">وصف الشكوى:</label>
        <textarea id="complaint_description" name="complaint_description" rows="5" placeholder="اكتب تفاصيل الشكوى هنا..." required></textarea>

        <label for="type">نوع الشكوى (يجب أن يتوافق مع تخصص موظف):</label>
        <select id="type" name="type" required>
            <option value="">اختر نوع الشكوى</option>
            <?php foreach ($available_types as $type_option): ?>
                <option value="<?php echo htmlspecialchars($type_option); ?>"><?php echo htmlspecialchars($type_option); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="address">العنوان (شارع، حي، بناء):</label>
        <input type="text" id="address" name="address" placeholder="مثال:  شارع الجلاء" required>

        <label for="sector_select">القطاع:</label>
        <select id="sector_select" name="sector_select" required>
            <option value="">اختر قطاع المشكلة</option>
            <?php foreach ($available_sectors as $sector_option): ?>
                <option value="<?php echo htmlspecialchars($sector_option); ?>"><?php echo htmlspecialchars($sector_option); ?></option>
            <?php endforeach; ?>
        </select>
        
        <button type="submit" name="submit_complaint">إرسال الشكوى</button>
    </form>
</div>

<?php require_once 'footer.php'; ?>