<?php
require_once 'functions.php'; // تضمين ملف الدوال المساعدة
start_session_if_not_started(); // بدء الجلسة

// التحقق من أن المستخدم هو مدير
if (!is_admin()) {
    redirect('login.php');
}

$message = get_and_clear_message();

$complaint_id = $_GET['id'] ?? null;

if (!$complaint_id) {
    set_message('لم يتم تحديد رقم الشكوى.', 'error');
    redirect('dashboardAdmin.php');
}

$complaint = get_complaint_details($complaint_id);

if (!$complaint) {
    set_message('الشكوى المطلوبة غير موجودة.', 'error');
    redirect('dashboardAdmin.php');
}

// ***************************************************************
// جلب الموظفين ذوي الصلة (نفس القطاع ونفس التخصص)
$relevant_employees = get_employees_by_sector_and_specialization($complaint['sector'], $complaint['type']);

// إذا لم يتم العثور على موظفين في نفس القطاع والتخصص، حاول البحث بنفس التخصص فقط
if (empty($relevant_employees)) {
    $sql_employees_by_specialization = "SELECT employee_id, first_name, last_name, specialization, sector, phone_number 
                                       FROM Employee 
                                       WHERE specialization = ? 
                                       ORDER BY first_name ASC";
    $stmt_by_spec = $conn->prepare($sql_employees_by_specialization);
    $stmt_by_spec->bind_param("s", $complaint['type']);
    $stmt_by_spec->execute();
    $result_by_spec = $stmt_by_spec->get_result();
    if ($result_by_spec->num_rows > 0) {
        while ($row = $result_by_spec->fetch_assoc()) {
            $relevant_employees[] = $row;
        }
        set_message('لم يتم العثور على موظفين بنفس التخصص في نفس القطاع. تم عرض موظفين بنفس التخصص في قطاعات أخرى.', 'info');
    }
}

// إذا لا يزال لا يوجد موظفين ذوي صلة (بعد البحثين)، جلب جميع الموظفين كخيار أخير
if (empty($relevant_employees)) {
    $relevant_employees = get_all_employees_for_selection();
    set_message('لم يتم العثور على موظفين بهذا التخصص أو في هذا القطاع. تم عرض جميع الموظفين.', 'info');
}

// ***************************************************************
// منطق اقتراح الموظف الأنسب
$suggested_employee_id = null;
if (!empty($relevant_employees)) {
    // حاول اقتراح الموظف الذي كان مسؤولاً سابقاً (إذا كان لا يزال ضمن الموظفين ذوي الصلة)
    $found_current_employee_in_relevant = false;
    foreach ($relevant_employees as $emp) {
        if ($emp['employee_id'] == $complaint['employee_id']) {
            $suggested_employee_id = $complaint['employee_id'];
            $found_current_employee_in_relevant = true;
            break;
        }
    }

    // إذا لم يكن الموظف الحالي في القائمة، أو إذا لم يكن هناك موظف حالي، اقترح الأول في القائمة ذوي الصلة
    if (!$found_current_employee_in_relevant && !empty($relevant_employees[0])) {
        $suggested_employee_id = $relevant_employees[0]['employee_id'];
    }
}


// معالجة تحديث الشكوى
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_employee'])) {
    $new_employee_id = $_POST['employee_id'];
    
    // تحديث بيانات الشكوى في قاعدة البيانات
    $sql_update_complaint = "UPDATE Complaint SET employee_id = ? WHERE complaint_id = ?";
    $stmt_update = $conn->prepare($sql_update_complaint);
    $stmt_update->bind_param("ii", $new_employee_id, $complaint_id);

    if ($stmt_update->execute()) {
        set_message('تم تعيين الموظف للشكوى بنجاح!', 'success');
        redirect('dashboardAdmin.php?section=complaints');
    } else {
        set_message('حدث خطأ أثناء تعيين الموظف: ' . $stmt_update->error, 'error');
    }
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - تعيين موظف للشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 600px; text-align: right; }
        h1, h2 { color: #333; text-align: center; margin-bottom: 25px; }
        .complaint-details p { margin-bottom: 10px; line-height: 1.6; }
        .complaint-details strong { color: #007bff; }
        hr { border: none; border-top: 1px solid #eee; margin: 30px 0; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        select { width: calc(100% - 22px); padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        button { padding: 12px 25px; background-color: #007bff; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background-color 0.3s ease; margin-top: 10px; width: 100%; }
        button:hover { background-color: #0056b3; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #007bff; text-decoration: none; font-size: 15px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>تعيين موظف للشكوى رقم <?php echo htmlspecialchars($complaint['complaint_id']); ?></h1>
        <?php echo $message; ?>

        <div class="complaint-details">
            <h2>تفاصيل الشكوى</h2>
            <p><strong>تاريخ الشكوى:</strong> <?php echo htmlspecialchars($complaint['complaint_date']); ?></p>
            <p><strong>نوع الشكوى:</strong> <?php echo htmlspecialchars($complaint['type']); ?></p>
            <p><strong>القطاع:</strong> <?php echo htmlspecialchars($complaint['sector']); ?></p>
            <p><strong>المواطن:</strong> <?php echo htmlspecialchars($complaint['citizen_fname'] . ' ' . $complaint['citizen_lname']); ?></p>
            <p><strong>الموظف المسؤول الحالي:</strong> 
                <?php 
                    if (!empty($complaint['employee_fname'])) {
                        echo htmlspecialchars($complaint['employee_fname'] . ' ' . $complaint['employee_lname']);
                    } else {
                        echo 'لم يتم التعيين بعد';
                    }
                ?>
            </p>
        </div>

        <hr>

        <form action="respond_complaint.php?id=<?php echo htmlspecialchars($complaint['complaint_id']); ?>" method="POST">
            <h2>اختر الموظف المسؤول</h2>

            <label for="employee_id">الموظف المسؤول المقترح / الجديد:</label>
            <select id="employee_id" name="employee_id" required>
                <?php if (!empty($relevant_employees)): ?>
                    <?php foreach ($relevant_employees as $employee): ?>
                        <option value="<?php echo htmlspecialchars($employee['employee_id']); ?>"
                            <?php if ($suggested_employee_id == $employee['employee_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name'] . ' (' . $employee['specialization'] . ' - ' . $employee['sector'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="">لا يوجد موظفون متاحون لهذا القطاع والتخصص</option>
                <?php endif; ?>
            </select>
            
            <button type="submit" name="assign_employee">حفظ تعيين الموظف</button>
        </form>
        <a href="dashboardAdmin.php?section=complaints" class="back-link">العودة إلى قائمة الشكاوى</a>
    </div>
</body>
</html>