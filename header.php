<?php
require_once 'functions.php'; // من الأفضل تضمينه هنا لضمان توفر الدوال في كل صفحة تستخدم الهيدر
start_session_if_not_started(); // يجب بدء الجلسة في كل صفحة

// التحقق من أن المستخدم مسجل الدخول
if (!is_logged_in()) {
    redirect('login.php');
}

// تحديد ما إذا كان المستخدم مديراً أو مواطناً لعرض الروابط المناسبة
$is_user_admin = is_admin();
$is_user_citizen = is_citizen();

// تحديد لوحة التحكم التي سيعود إليها المستخدم بعد تسجيل الخروج
$dashboard_link = $is_user_admin ? 'dashboardAdmin.php' : 'dashboardUser.php';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - لوحة التحكم</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Styles for the new dashboard home */
        .dashboard-links {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .dashboard-link {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-decoration: none;
            color: #333;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .dashboard-link:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            background-color: #fff;
        }
        .link-icon {
            font-size: 2.5rem;
        }
        .link-text {
            font-size: 1.1rem;
            font-weight: 500;
        }
        /* Styles for stats page */
        .stats-section {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .stats-section h3 {
            margin-top: 0;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="app-title"><?php echo APP_NAME; ?></div>
        <ul>
            <?php if ($is_user_admin): ?>
                <li><a href="dashboardAdmin.php">لوحة التحكم (المدير)</a></li>
                <li><a href="admin_stats.php">الإحصائيات</a></li>
                <li><a href="dashboardAdmin.php?section=complaints">جميع الشكاوى</a></li>
                <li><a href="dashboardAdmin.php?section=citizens">قائمة المواطنين</a></li>
                <li><a href="dashboardAdmin.php?section=employees">قائمة الموظفين</a></li>
            <?php elseif ($is_user_citizen): ?>
                <li><a href="dashboardUser.php">لوحة التحكم</a></li>
                <li><a href="user_stats.php">إحصائيات شكاواي</a></li>
                <li><a href="user_new_complaint.php">إرسال شكوى جديدة</a></li>
                <li><a href="user_complaint_history.php">شكاواي السابقة</a></li>
            <?php endif; ?>
        </ul>
        <a href="?action=logout" class="logout-btn">تسجيل الخروج</a>
    </nav>
    <div class="container">
    <?php echo get_and_clear_message(); ?>