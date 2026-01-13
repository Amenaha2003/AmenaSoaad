<?php
require_once 'config.php'; // تضمين ملف الإعدادات والاتصال بقاعدة البيانات

// تأكد من أن هذا الملف لا يُشغل في بيئة إنتاج!
// يمكنك إضافة تحقق إضافي هنا، مثل IP معين أو وضع APP_ENV.
if (strpos(DB_HOST, 'localhost') === false) {
    die("هذا الملف غير مصرح لتشغيله في بيئة الإنتاج.");
}

$output = "بدء عملية إعادة تهيئة قاعدة البيانات...\n\n";

// إيقاف الفحص على المفاتيح الأجنبية مؤقتاً لتسهيل عملية الحذف وإعادة الإنشاء
$conn->query("SET FOREIGN_KEY_CHECKS = 0;");

// -----------------------------------------------------
// 1. حذف الجداول إذا كانت موجودة مسبقاً
// -----------------------------------------------------
$output .= "حذف الجداول القديمة...\n";
$tables = ['Complaint', 'Citizen', 'Employee', 'user_accounts'];
foreach ($tables as $table) {
    if ($conn->query("DROP TABLE IF EXISTS `$table`;")) {
        $output .= "  - تم حذف جدول `$table` بنجاح.\n";
    } else {
        $output .= "  - خطأ في حذف جدول `$table`: " . $conn->error . "\n";
    }
}
$output .= "\n";

// -----------------------------------------------------
// 2. إنشاء هياكل الجداول الجديدة (لا تغيير في الهيكل)
// -----------------------------------------------------
$output .= "إنشاء هياكل الجداول الجديدة...\n";

$sql_create_tables = "
-- Table `user_accounts`
CREATE TABLE user_accounts (
    id INT(10) PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    type ENUM('admin', 'citizen', 'employee') NOT NULL
);

-- Table `Employee`
CREATE TABLE Employee (
    employee_id INT(10) PRIMARY KEY AUTO_INCREMENT,
    user_account_id INT(10) UNIQUE NOT NULL,
    phone_number INT(10) NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    specialization VARCHAR(255) NOT NULL, -- التخصص (مثل: كهرباء، هاتف، مياه، صرف صحي)
    sector VARCHAR(255) NOT NULL,         -- القطاع (مثلاً: الحاضر، الدباغة)
    FOREIGN KEY (user_account_id) REFERENCES user_accounts(id)
);

-- Table `Citizen`
CREATE TABLE Citizen (
    national_id INT(10) PRIMARY KEY,
    user_account_id INT(10) UNIQUE NOT NULL,
    phone_number INT(10) NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    FOREIGN KEY (user_account_id) REFERENCES user_accounts(id)
);

-- Table `Complaint`
CREATE TABLE Complaint (
    complaint_id INT(10) PRIMARY KEY AUTO_INCREMENT,
    citizen_national_id INT(10) NOT NULL,
    employee_id INT(10) NOT NULL,
    repair_description VARCHAR(255),
    complaint_description VARCHAR(255) NOT NULL,
    processing_date DATE,
    type VARCHAR(255) NOT NULL, -- نوع الشكوى (كهرباء، هاتف، مياه، صرف صحي)
    is_processed BOOLEAN NOT NULL DEFAULT FALSE,
    complaint_date DATE NOT NULL,
    address VARCHAR(255) NOT NULL,
    sector VARCHAR(255) NOT NULL, -- القطاع الذي وردت منه الشكوى
    FOREIGN KEY (citizen_national_id) REFERENCES Citizen(national_id),
    FOREIGN KEY (employee_id) REFERENCES Employee(employee_id)
);
";

if ($conn->multi_query($sql_create_tables)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    $output .= "  - تم إنشاء هياكل الجداول بنجاح.\n";
} else {
    $output .= "  - خطأ في إنشاء الجداول: " . $conn->error . "\n";
}
$output .= "\n";


// -----------------------------------------------------
// 3. ملء البيانات الأولية الجديدة (مع القطاعات والتخصصات المحددة)
// -----------------------------------------------------
$output .= "ملء البيانات الأولية الجديدة...\n";

$sql_insert_data = "
-- حسابات للمدير والمواطنين
INSERT INTO user_accounts (username, password, type) VALUES
('admin', 'admin', 'admin'),
('mohammad.khaled@example.com', 'password123', 'citizen'),
('sara.youssef@example.com', 'mysecurepass', 'citizen'),
('khalid.omar@example.com', 'strongpass', 'citizen'),
('mona.assaad@example.com', 'secretpass', 'citizen');

-- بيانات المواطنين
INSERT INTO Citizen (national_id, user_account_id, phone_number, first_name, last_name) VALUES
(1012345678, (SELECT id FROM user_accounts WHERE username = 'mohammad.khaled@example.com'), 933112233, 'محمد', 'الخالد'),
(1023456789, (SELECT id FROM user_accounts WHERE username = 'sara.youssef@example.com'), 944556677, 'سارة', 'اليوسف'),
(1034567890, (SELECT id FROM user_accounts WHERE username = 'khalid.omar@example.com'), 955998877, 'خالد', 'العمر'),
(1045678901, (SELECT id FROM user_accounts WHERE username = 'mona.assaad@example.com'), 966123456, 'منى', 'الأسعد');


-- قائمة القطاعات (مناطق في حماه)
SET @sector_hader = 'الحاضر';
SET @sector_dabaga = 'الدباغة';
SET @sector_sharia = 'الشريعة';
SET @sector_hamidiya = 'الحميدية';
SET @sector_suq = 'السوق';
SET @sector_noria = 'النواعير';
SET @sector_center = 'المركز';
-- تم إزالة قطاع كرناز من القائمة


-- قائمة التخصصات (النهائية)
SET @spec_elec = 'كهرباء';
SET @spec_phone = 'هاتف'; -- تم تغييرها من اتصالات
SET @spec_water = 'مياه';
SET @spec_drain = 'صرف صحي';

-- حسابات الموظفين وتعيينهم للقطاعات والتخصصات (على الأقل موظفين 2 لكل تركيبة تخصص-قطاع)
INSERT INTO user_accounts (username, password, type) VALUES
-- كهرباء
('emp_e_h1@example.com', 'eeh1', 'employee'), ('emp_e_h2@example.com', 'eeh2', 'employee'), -- الحاضر
('emp_e_d1@example.com', 'eed1', 'employee'), ('emp_e_d2@example.com', 'eed2', 'employee'), -- الدباغة
('emp_e_s1@example.com', 'ees1', 'employee'), ('emp_e_s2@example.com', 'ees2', 'employee'), -- الشريعة
('emp_e_ha1@example.com', 'eeha1', 'employee'), ('emp_e_ha2@example.com', 'eeha2', 'employee'), -- الحميدية
('emp_e_sq1@example.com', 'eesq1', 'employee'), ('emp_e_sq2@example.com', 'eesq2', 'employee'), -- السوق
('emp_e_n1@example.com', 'een1', 'employee'), ('emp_e_n2@example.com', 'een2', 'employee'),   -- النواعير

-- هاتف
('emp_ph_h1@example.com', 'eph1', 'employee'), ('emp_ph_h2@example.com', 'eph2', 'employee'), -- الحاضر
('emp_ph_s1@example.com', 'eps1', 'employee'), ('emp_ph_s2@example.com', 'eps2', 'employee'), -- الشريعة
('emp_ph_ha1@example.com', 'epha1', 'employee'), ('emp_ph_ha2@example.com', 'epha2', 'employee'), -- الحميدية
('emp_ph_sq1@example.com', 'epsq1', 'employee'), ('emp_ph_sq2@example.com', 'epsq2', 'employee'), -- السوق

-- مياه
('emp_w_d1@example.com', 'ewd1', 'employee'), ('emp_w_d2@example.com', 'ewd2', 'employee'), -- الدباغة
('emp_w_n1@example.com', 'ewn1', 'employee'), ('emp_w_n2@example.com', 'ewn2', 'employee'), -- النواعير
('emp_w_c1@example.com', 'ewc1', 'employee'), ('emp_w_c2@example.com', 'ewc2', 'employee'), -- المركز

-- صرف صحي
('emp_dr_h1@example.com', 'edrh1', 'employee'), ('emp_dr_h2@example.com', 'edrh2', 'employee'), -- الحاضر
('emp_dr_sq1@example.com', 'edrsq1', 'employee'), ('emp_dr_sq2@example.com', 'edrsq2', 'employee'); -- السوق


-- تم حذف حساب الموظف الخاص بـ 'كرناز' من هنا


-- البيانات الأولية في `Employee`
INSERT INTO Employee (user_account_id, phone_number, first_name, last_name, specialization, sector) VALUES
-- كهرباء
((SELECT id FROM user_accounts WHERE username = 'emp_e_h1@example.com'), 930111001, 'فادي', 'الكهربائي', @spec_elec, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_e_h2@example.com'), 930111002, 'سامر', 'الكهربائي', @spec_elec, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_e_d1@example.com'), 930111003, 'أنس', 'الكردي', @spec_elec, @sector_dabaga),
((SELECT id FROM user_accounts WHERE username = 'emp_e_d2@example.com'), 930111004, 'جهاد', 'الحسن', @spec_elec, @sector_dabaga),
((SELECT id FROM user_accounts WHERE username = 'emp_e_s1@example.com'), 930111005, 'مازن', 'القاسم', @spec_elec, @sector_sharia),
((SELECT id FROM user_accounts WHERE username = 'emp_e_s2@example.com'), 930111006, 'عصام', 'العباس', @spec_elec, @sector_sharia),
((SELECT id FROM user_accounts WHERE username = 'emp_e_ha1@example.com'), 930111007, 'أيهم', 'القاسم', @spec_elec, @sector_hamidiya),
((SELECT id FROM user_accounts WHERE username = 'emp_e_ha2@example.com'), 930111008, 'بلال', 'المعدي', @spec_elec, @sector_hamidiya),
((SELECT id FROM user_accounts WHERE username = 'emp_e_sq1@example.com'), 930111009, 'بلال', 'عياش', @spec_elec, @sector_suq),
((SELECT id FROM user_accounts WHERE username = 'emp_e_sq2@example.com'), 930111010, 'زيد', 'السوقي', @spec_elec, @sector_suq),
((SELECT id FROM user_accounts WHERE username = 'emp_e_n1@example.com'), 930111011, 'معاذ', 'الأسعد', @spec_elec, @sector_noria),
((SELECT id FROM user_accounts WHERE username = 'emp_e_n2@example.com'), 930111012, 'طارق', 'الديري', @spec_elec, @sector_noria),

-- هاتف
((SELECT id FROM user_accounts WHERE username = 'emp_ph_h1@example.com'), 940222001, 'مروان', 'الصالح', @spec_phone, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_h2@example.com'), 940222002, 'أماني', 'الحموي', @spec_phone, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_s1@example.com'), 940222003, 'هبة', 'خليل', @spec_phone, @sector_sharia),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_s2@example.com'), 940222004, 'رامي', 'الشريعة', @spec_phone, @sector_sharia),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_ha1@example.com'), 940222005, 'رامي', 'الحموي', @spec_phone, @sector_hamidiya),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_ha2@example.com'), 940222006, 'نور', 'الحميدي', @spec_phone, @sector_hamidiya),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_sq1@example.com'), 940222007, 'نور', 'الدين', @spec_phone, @sector_suq),
((SELECT id FROM user_accounts WHERE username = 'emp_ph_sq2@example.com'), 940222008, 'سماح', 'الدين', @spec_phone, @sector_suq),

-- مياه
((SELECT id FROM user_accounts WHERE username = 'emp_w_d1@example.com'), 950333001, 'كرم', 'الشاطر', @spec_water, @sector_dabaga),
((SELECT id FROM user_accounts WHERE username = 'emp_w_d2@example.com'), 950333002, 'مها', 'الورد', @spec_water, @sector_dabaga),
((SELECT id FROM user_accounts WHERE username = 'emp_w_n1@example.com'), 950333003, 'أحمد', 'الورد', @spec_water, @sector_noria),
((SELECT id FROM user_accounts WHERE username = 'emp_w_n2@example.com'), 950333004, 'وليد', 'النوري', @spec_water, @sector_noria),
((SELECT id FROM user_accounts WHERE username = 'emp_w_c1@example.com'), 950333005, 'وليد', 'القاسم', @spec_water, @sector_center),
((SELECT id FROM user_accounts WHERE username = 'emp_w_c2@example.com'), 950333006, 'ريم', 'المركز', @spec_water, @sector_center),

-- صرف صحي
((SELECT id FROM user_accounts WHERE username = 'emp_dr_h1@example.com'), 960444001, 'عمر', 'الحلبي', @spec_drain, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_dr_h2@example.com'), 960444002, 'ألاء', 'الزينة', @spec_drain, @sector_hader),
((SELECT id FROM user_accounts WHERE username = 'emp_dr_sq1@example.com'), 960444003, 'زين', 'الدين', @spec_drain, @sector_suq),
((SELECT id FROM user_accounts WHERE username = 'emp_dr_sq2@example.com'), 960444004, 'مجد', 'السراج', @spec_drain, @sector_suq);



-- بيانات الشكاوى الجديدة (مع تحديد الموظفين حسب النوع والقطاع، والتركيز على القطاعات الجديدة)
INSERT INTO Complaint (citizen_national_id, employee_id, complaint_description, repair_description, processing_date, type, is_processed, complaint_date, address, sector) VALUES
(1012345678, (SELECT employee_id FROM Employee WHERE specialization=@spec_elec AND sector=@sector_hader LIMIT 1), 'انقطاع التيار الكهربائي في حي الحاضر', 'تم إصلاح العطل وتبديل قاطع الدارة', '2023-11-20', @spec_elec, TRUE, '2023-11-18', 'حماه - الحاضر - شارع الثورة 10', @sector_hader),
(1023456789, (SELECT employee_id FROM Employee WHERE specialization=@spec_phone AND sector=@sector_sharia LIMIT 1), 'بطء شديد في سرعة الإنترنت بحي الشريعة', NULL, NULL, @spec_phone, FALSE, '2023-11-19', 'حماه - الشريعة - بناء الأوقاف', @sector_sharia),
(1034567890, (SELECT employee_id FROM Employee WHERE specialization=@spec_water AND sector=@sector_suq LIMIT 1), 'تسرب مياه من أنبوب رئيسي في منطقة السوق', 'تم تحديد مكان التسرب وإصلاحه، وتغيير الأنبوب المتضرر', '2023-11-21', @spec_water, TRUE, '2023-11-20', 'حماه - السوق - قرب جامع نور الدين', @sector_suq),
(1045678901, (SELECT employee_id FROM Employee WHERE specialization=@spec_elec AND sector=@sector_hamidiya LIMIT 1), 'تلف في إضاءة الشارع الرئيسي بالحميدية', NULL, NULL, @spec_elec, FALSE, '2023-11-22', 'حماه - الحميدية - الشارع الرئيسي', @sector_hamidiya),
(1012345678, (SELECT employee_id FROM Employee WHERE specialization=@spec_drain AND sector=@sector_hader LIMIT 1), 'انسداد في بالوعة الصرف الصحي بحي الحاضر', 'تم تسليك البالوعة وإزالة العوائق', '2023-11-24', @spec_drain, TRUE, '2023-11-23', 'حماه - الحاضر - الشارع الخلفي', @sector_hader),
(1023456789, (SELECT employee_id FROM Employee WHERE specialization=@spec_elec AND sector=@sector_dabaga LIMIT 1), 'انقطاع الكهرباء عن بعض المنازل في الدباغة', NULL, NULL, @spec_elec, FALSE, '2023-11-25', 'حماه - الدباغة - قرب البلدية', @sector_dabaga),
(1034567890, (SELECT employee_id FROM Employee WHERE specialization=@spec_water AND sector=@sector_noria LIMIT 1), 'ضعف ضغط المياه في منطقة النواعير', NULL, NULL, @spec_water, FALSE, '2023-11-26', 'حماه - النواعير - جانب الكورنيش', @sector_noria),
(1045678901, (SELECT employee_id FROM Employee WHERE specialization=@spec_phone AND sector=@sector_hamidiya LIMIT 1), 'مشكلة في خط الهاتف الأرضي بالحميدية', 'تم الكشف على الخط وتصليح العطل', '2023-11-27', @spec_phone, TRUE, '2023-11-26', 'حماه - الحميدية - ساحة العاصي', @sector_hamidiya);
";

if ($conn->multi_query($sql_insert_data)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    $output .= "  - تم ملء البيانات الأولية بنجاح.\n";
} else {
    $output .= "  - خطأ في إدراج البيانات: " . $conn->error . "\n";
}

// إعادة تفعيل فحص المفاتيح الأجنبية
$conn->query("SET FOREIGN_KEY_CHECKS = 1;");
$output .= "\nعملية إعادة التهيئة اكتملت.";

// عرض المخرجات على الشاشة
header('Content-Type: text/plain; charset=utf-8');
echo $output;

// إغلاق الاتصال بقاعدة البيانات
$conn->close();
?>