<?php
require_once 'config.php'; // تضمين ملف الإعدادات

// بدء الجلسة في بداية كل ملف يحتاج إليها
function start_session_if_not_started() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// دالة للتوجيه إلى صفحة معينة
function redirect($location) {
    header("Location: " . $location);
    exit;
}

// دالة للتحقق مما إذا كان المستخدم مسجلاً الدخول
function is_logged_in() {
    start_session_if_not_started();
    return isset($_SESSION['user_account_id']);
}

// دالة للتحقق مما إذا كان المستخدم هو مدير
function is_admin() {
    start_session_if_not_started();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// دالة للتحقق مما إذا كان المستخدم مواطناً
function is_citizen() {
    start_session_if_not_started();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'citizen';
}

// دالة لجلب معلومات حساب المستخدم (من جدول user_accounts)
function get_user_account_info($user_account_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM user_accounts WHERE id = ?");
    $stmt->bind_param("i", $user_account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// دالة لجلب معلومات المواطن (من جدول Citizen) بناءً على user_account_id
function get_citizen_info_by_user_account_id($user_account_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM Citizen WHERE user_account_id = ?");
    $stmt->bind_param("i", $user_account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// دالة لجلب معلومات الموظف (من جدول Employee) بناءً على user_account_id
function get_employee_info_by_user_account_id($user_account_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM Employee WHERE user_account_id = ?");
    $stmt->bind_param("i", $user_account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// دالة لجلب جميع القطاعات الفريدة للموظفين (مفيدة للفلاتر)
function get_employee_sectors() {
    global $conn;
    $sectors = [];
    $sql = "SELECT DISTINCT sector FROM Employee ORDER BY sector";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $sectors[] = $row['sector'];
        }
    }
    return $sectors;
}

// ***************************************************************
// الدالة المحدثة: جلب التخصصات النهائية الأربعة
// ***************************************************************
function get_employee_specializations() {
    // بناءً على آخر تحديث لقاعدة البيانات، هذه هي التخصصات الفنية.
    // يمكن جلبها ديناميكياً إذا أردت من جدول الموظفين ولكن هذه ثابتة الآن.
    return ['كهرباء', 'هاتف', 'مياه', 'صرف صحي'];
}


// دالة لجلب جميع الموظفين للاختيار في القوائم المنسدلة
function get_all_employees_for_selection() {
    global $conn;
    $employees = [];
    $sql = "SELECT employee_id, first_name, last_name, specialization, sector, phone_number FROM Employee ORDER BY first_name ASC";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $employees[] = $row;
        }
    }
    return $employees;
}

// الدالة: جلب الموظفين حسب القطاع والتخصص
function get_employees_by_sector_and_specialization($sector, $specialization) {
    global $conn;
    $employees = [];
    $sql = "SELECT employee_id, first_name, last_name, specialization, sector, phone_number
            FROM Employee
            WHERE sector = ? AND specialization = ?
            ORDER BY first_name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $sector, $specialization);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $employees[] = $row;
        }
    }
    return $employees;
}

// دالة لجلب تفاصيل شكوى معينة
function get_complaint_details($complaint_id) {
    global $conn;
    $sql = "SELECT c.*, ci.first_name AS citizen_fname, ci.last_name AS citizen_lname, ci.phone_number AS citizen_phone, e.first_name AS employee_fname, e.last_name AS employee_lname, e.phone_number AS employee_phone, e.specialization AS employee_specialization
            FROM Complaint c
            JOIN Citizen ci ON c.citizen_national_id = ci.national_id
            LEFT JOIN Employee e ON c.employee_id = e.employee_id
            WHERE c.complaint_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $complaint_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// دالة لجلب إحصائيات لوحة التحكم للمدير
function get_dashboard_stats() {
    global $conn;
    $stats = [];

    $result = $conn->query("SELECT COUNT(*) AS total_users FROM user_accounts");
    $stats['total_users'] = $result->fetch_assoc()['total_users'];
    $result = $conn->query("SELECT COUNT(*) AS total_complaints FROM Complaint");
    $stats['total_complaints'] = $result->fetch_assoc()['total_complaints'];
    $result = $conn->query("SELECT COUNT(*) AS processed_complaints FROM Complaint WHERE is_processed = 1");
    $stats['processed_complaints'] = $result->fetch_assoc()['processed_complaints'];
    $result = $conn->query("SELECT COUNT(*) AS pending_complaints FROM Complaint WHERE is_processed = 0");
    $stats['pending_complaints'] = $result->fetch_assoc()['pending_complaints'];
    $result = $conn->query("SELECT COUNT(*) AS total_citizens FROM Citizen");
    $stats['total_citizens'] = $result->fetch_assoc()['total_citizens'];
    $result = $conn->query("SELECT COUNT(*) AS total_employees FROM Employee");
    $stats['total_employees'] = $result->fetch_assoc()['total_employees'];
    $result = $conn->query("SELECT COUNT(DISTINCT sector) AS covered_sectors FROM Employee");
    $stats['covered_sectors'] = $result->fetch_assoc()['covered_sectors'];

    return $stats;
}

// دالة لجلب إحصائيات الموظفين حسب التخصص
function get_employee_stats_by_specialization() {
    global $conn;
    $stats = [];
    $specializations = get_employee_specializations(); // ['كهرباء', 'هاتف', 'مياه', 'صرف صحي']

    foreach ($specializations as $spec) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM Employee WHERE specialization = ?");
        $stmt->bind_param("s", $spec);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'] ?? 0;
        $stats[$spec] = $count;
    }
    return $stats;
}

// دالة لجلب إحصائيات المواطن
function get_citizen_stats($citizen_national_id) {
    global $conn;
    $stats = [];
    
    $stmt = $conn->prepare("SELECT COUNT(*) AS total_complaints FROM Complaint WHERE citizen_national_id = ?");
    $stmt->bind_param("i", $citizen_national_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_complaints'] = $result->fetch_assoc()['total_complaints'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS processed_complaints FROM Complaint WHERE citizen_national_id = ? AND is_processed = 1");
    $stmt->bind_param("i", $citizen_national_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['processed_complaints'] = $result->fetch_assoc()['processed_complaints'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS pending_complaints FROM Complaint WHERE citizen_national_id = ? AND is_processed = 0");
    $stmt->bind_param("i", $citizen_national_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pending_complaints'] = $result->fetch_assoc()['pending_complaints'];

    return $stats;
}

// دالة لعرض رسائل النظام (مثل رسائل النجاح أو الخطأ)
function set_message($message, $type = 'info') {
    start_session_if_not_started();
    $_SESSION['message'] = ['text' => $message, 'type' => $type];
}

function get_and_clear_message() {
    start_session_if_not_started();
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return '<div style="padding: 10px; margin-bottom: 15px; border-radius: 5px; ' .
               ($message['type'] == 'success' ? 'background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb;' :
                ($message['type'] == 'error' ? 'background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;' :
                 'background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb;')) . '">' .
               $message['text'] . '</div>';
    }
    return '';
}

// دالة تسجيل الخروج
function logout() {
    start_session_if_not_started();
    session_unset();
    session_destroy();
    redirect('login.php');
}

// التعامل مع طلب تسجيل الخروج
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    logout();
}

?>