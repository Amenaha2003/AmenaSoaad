<?php
require_once 'functions.php'; // تضمين ملف الدوال المساعدة
start_session_if_not_started(); // بدء الجلسة

$message = get_and_clear_message(); // جلب رسائل النظام

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $national_id = $_POST['national_id'];
    $phone_number = $_POST['phone_number'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $username = $_POST['username']; // اسم المستخدم الجديد (يمكن أن يكون البريد الإلكتروني)
    $password = $_POST['password']; // تذكر: في نظام حقيقي، يجب تشفير هذه الكلمة

    // التحقق من وجود الرقم الوطني أو اسم المستخدم (البريد الإلكتروني) مسبقاً
    $sql_check_citizen = "SELECT national_id FROM Citizen WHERE national_id = ?";
    $stmt_check_citizen = $conn->prepare($sql_check_citizen);
    $stmt_check_citizen->bind_param("i", $national_id);
    $stmt_check_citizen->execute();
    $result_check_citizen = $stmt_check_citizen->get_result();

    $sql_check_user_account = "SELECT id FROM user_accounts WHERE username = ?";
    $stmt_check_user_account = $conn->prepare($sql_check_user_account);
    $stmt_check_user_account->bind_param("s", $username);
    $stmt_check_user_account->execute();
    $result_check_user_account = $stmt_check_user_account->get_result();

    if ($result_check_citizen->num_rows > 0) {
        set_message('الرقم الوطني مسجل بالفعل!', 'error');
        redirect('register.php');
    } elseif ($result_check_user_account->num_rows > 0) {
        set_message('اسم المستخدم (البريد الإلكتروني) مسجل بالفعل!', 'error');
        redirect('register.php');
    } else {
        // 1. إدراج بيانات الحساب الجديد في user_accounts
        $conn->begin_transaction(); // بدء عملية قاعدة البيانات لضمان التكامل
        try {
            $sql_insert_account = "INSERT INTO user_accounts (username, password, type) VALUES (?, ?, 'citizen')";
            $stmt_insert_account = $conn->prepare($sql_insert_account);
            $stmt_insert_account->bind_param("ss", $username, $password);
            $stmt_insert_account->execute();

            $user_account_id = $conn->insert_id; // جلب ID الحساب الجديد

            // 2. إدراج بيانات المواطن الجديد في Citizen مع ربطها بمعرف الحساب
            $sql_insert_citizen = "INSERT INTO Citizen (national_id, user_account_id, phone_number, first_name, last_name) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert_citizen = $conn->prepare($sql_insert_citizen);
            $stmt_insert_citizen->bind_param("iiiss", $national_id, $user_account_id, $phone_number, $first_name, $last_name);
            $stmt_insert_citizen->execute();

            $conn->commit(); // تأكيد العملية إذا نجحت كلتا الإضافتين
            set_message('تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.', 'success');
            redirect('login.php');

        } catch (mysqli_sql_exception $e) {
            $conn->rollback(); // التراجع عن العملية في حالة حدوث خطأ
            set_message('حدث خطأ أثناء التسجيل: ' . $e->getMessage(), 'error');
            redirect('register.php');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - تسجيل جديد</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .register-container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 400px; text-align: center; }
        .register-container h2 { margin-bottom: 25px; color: #333; }
        .register-container input { width: calc(100% - 20px); padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .register-container button { width: 100%; padding: 12px; background-color: #28a745; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background-color 0.3s ease; }
        .register-container button:hover { background-color: #218838; }
        .register-container p { margin-top: 20px; font-size: 14px; color: #555; }
        .register-container a { color: #007bff; text-decoration: none; }
        .register-container a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>تسجيل حساب جديد</h2>
        <?php echo $message; ?>
        <form action="register.php" method="POST">
            <input type="number" name="national_id" placeholder="الرقم الوطني" required>
            <input type="number" name="phone_number" placeholder="رقم الهاتف" required>
            <input type="text" name="first_name" placeholder="الاسم الأول" required>
            <input type="text" name="last_name" placeholder="الكنية" required>
            <input type="text" name="username" placeholder="اسم المستخدم (البريد الإلكتروني)" required> <!-- تم تغيير النوع إلى text -->
            <input type="password" name="password" placeholder="كلمة المرور" required>
            <button type="submit">تسجيل</button>
        </form>
        <p>لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
    </div>
</body>
</html>