<?php
require_once 'functions.php'; // تضمين ملف الدوال المساعدة
start_session_if_not_started(); // بدء الجلسة

// إذا كان المستخدم مسجلاً الدخول بالفعل، يتم توجيهه إلى لوحة التحكم المناسبة
if (is_logged_in()) {
    if (is_admin()) {
        redirect('dashboardAdmin.php');
    } else { // أي مستخدم مسجل دخول غير المدير (مواطن أو موظف)
        redirect('dashboardUser.php'); // يمكن إنشاء dashboardEmployee.php لاحقاً
    }
}

$message = get_and_clear_message(); // جلب رسائل النظام

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username']; // أصبحنا نستخدم username بدلاً من email
    $password = $_POST['password'];

    // التحقق من صلاحيات المدير أو المواطن أو الموظف من جدول user_accounts
    $sql = "SELECT id, type FROM user_accounts WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user_account = $result->fetch_assoc();
        $_SESSION['user_account_id'] = $user_account['id'];
        $_SESSION['user_type'] = $user_account['type'];

        set_message('تم تسجيل الدخول بنجاح!', 'success');

        if ($_SESSION['user_type'] === 'admin') {
            redirect('dashboardAdmin.php');
        } else { // إذا كان citizen أو employee
            redirect('dashboardUser.php'); // يمكن التوجيه إلى dashboardEmployee.php إذا أردت فصلها
        }
    } else {
        set_message('اسم المستخدم أو كلمة المرور غير صحيحة.', 'error');
        redirect('login.php'); // إعادة التوجيه لعرض الرسالة بعد التحديث
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - تسجيل الدخول</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .login-container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        .login-container h2 { margin-bottom: 25px; color: #333; }
        .login-container input[type="text"], /* تغير من email إلى text */
        .login-container input[type="password"] { width: calc(100% - 20px); padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .login-container button { width: 100%; padding: 12px; background-color: #007bff; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background-color 0.3s ease; }
        .login-container button:hover { background-color: #0056b3; }
        .login-container p { margin-top: 20px; font-size: 14px; color: #555; }
        .login-container a { color: #007bff; text-decoration: none; }
        .login-container a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>تسجيل الدخول</h2>
        <?php echo $message; ?>
        <form action="login.php" method="POST">
            <input type="text" name="username" placeholder="اسم المستخدم (البريد الإلكتروني)" required>
            <input type="password" name="password" placeholder="كلمة المرور" required>
            <button type="submit">تسجيل الدخول</button>
        </form>
        <p>ليس لديك حساب؟ <a href="register.php">سجل الآن</a></p>
    </div>
</body>
</html>