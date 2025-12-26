<?php
/*
Plugin Name: AZ Appointments
Description: תוסף לניהול תורים ואימונים.
Version: 1.0
Author: AZ Team
*/

// מניעת גישה ישירה לקובץ
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// הוספת תפריט צד בדאשבורד
function az_appointments_menu() {
    add_menu_page(
        'ניהול תורים',
        'AZ Appointments',
        'manage_options',
        'az-appointments',
        'az_appointments_dashboard',
        'dashicons-calendar-alt',
        6
    );

    // תפריטים נוספים
    add_submenu_page('az-appointments', 'הוספת משתמש', 'הוספת משתמש', 'manage_options', 'add-user', 'az_add_user_page');
    add_submenu_page('az-appointments', 'ניהול משתמשים', 'ניהול משתמשים', 'manage_options', 'manage-users', 'az_manage_users_page');
    add_submenu_page('az-appointments', 'הגדרת שעות', 'הגדרת שעות', 'manage_options', 'set-hours', 'az_set_hours_page');
    add_submenu_page('az-appointments', 'לוח תורים', 'לוח תורים', 'manage_options', 'appointment-calendar', 'az_appointment_calendar_page');
}

// רישום הפונקציה
add_action('admin_menu', 'az_appointments_menu');

// פונקציות עזר להצגת התוכן בעמודים
function az_appointments_dashboard() {
    echo '<h1>ברוך הבא לניהול התורים!</h1>';
    // תוכן נוסף יהיה כאן
}




/*
az_add_user_page

*/

function az_add_user_page() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'az_users';
    $charset_collate = $wpdb->get_charset_collate();

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            full_name tinytext NOT NULL,
            phone varchar(15) NOT NULL,
            password varchar(255) NOT NULL,
            start_date date NOT NULL,
            end_date date NOT NULL,
            training_type varchar(20) NOT NULL,
            training_days tinyint NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    // טיפול בטופס
if (isset($_POST['submit'])) {
    $full_name = sanitize_text_field($_POST['full_name']);
    $phone = sanitize_text_field($_POST['phone']);
    $password = sanitize_text_field($_POST['password']);
    $start_date = sanitize_text_field($_POST['start_date']);
    $end_date = sanitize_text_field($_POST['end_date']);
    $training_type = sanitize_text_field($_POST['training_type']);
    $training_days = intval($_POST['training_days']);

    // בדיקה אם המספר טלפון או השם כבר קיימים
    $existing_phone = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE phone = %s", $phone));
    $existing_name = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE full_name = %s", $full_name));

    if ($existing_phone > 0) {
        echo '<div class="error"><p>מספר הטלפון כבר קיים במערכת!</p></div>';
    } elseif ($existing_name > 0) {
        echo '<div class="error"><p>השם כבר קיים במערכת!</p></div>';
    } else {
        // הוספת משתמש למסד הנתונים
        $wpdb->insert(
            $table_name,
            array(
                'full_name' => $full_name,
                'phone' => $phone,
                'password' => wp_hash_password($password), // hashed password for security
                'start_date' => $start_date,
                'end_date' => $end_date,
                'training_type' => $training_type,
                'training_days' => $training_days,
            )
        );

        echo '<div class="updated"><p>משתמש נוסף בהצלחה!</p></div>';
    }
}


    // טופס הוספת משתמש
    ?>
    <h1>הוספת משתמש</h1>
    <form method="post" action="">
        <label for="full_name">שם מלא:</label>
        <input type="text" name="full_name" required><br>

        <label for="phone">טלפון:</label>
        <input type="tel" name="phone" required><br>

        <label for="password">סיסמה:</label>
        <input type="password" name="password" required><br>

        <label for="start_date">תאריך התחלה:</label>
        <input type="date" name="start_date" required><br>

        <label for="end_date">תאריך סיום:</label>
        <input type="date" name="end_date" required><br>

        <label for="training_type">סוג אימון:</label>
        <select name="training_type" required>
            <option value="בר">בר</option>
            <option value="מכשיר">מכשיר</option>
            <option value="מזרן">מזרן</option>
            <option value="בהריון">בהריון</option>
            <option value="נגמר המינוי">נגמר המינוי</option>
        </select><br>

        <label for="training_days">ימי אימון בחודש:</label>
        <input type="number" name="training_days" min="1" max="30" required><br>

        <input type="submit" name="submit" value="הוסף משתמש">
    </form>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
        }
        h2 {
            color: #333;
        }
        form {
            background: #fff;
            padding: 20px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input[type="date"], input[type="number"], select {
            width: 100%;
            padding: 8px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        input[type="submit"] {
            background: #5cb85c;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #4cae4c;
        }
    </style>
    <?php
}

// פונקציית shortcode להצגת טופס הוספת המשתמש
function az_add_user_form_shortcode() {
    ob_start();
    az_add_user_page();
    return ob_get_clean();
}
add_shortcode('az_add_user_form', 'az_add_user_form_shortcode');



/*

az_login_user_page + az_user_profile_page

*/

function fetch_available_training_times($training_type) {
    global $wpdb;

    $query = $wpdb->prepare(
        "SELECT training_date
         FROM wp_az_training_hours 
         WHERE training_type = %s 
         GROUP BY training_date 
         HAVING COUNT(*) = SUM(CASE WHEN max_participants = current_participants THEN 1 ELSE 0 END)",
        $training_type
    );

    $results = $wpdb->get_results($query);

    $available_dates = array();

    foreach ($results as $row) {
        $available_dates[] = $row->training_date;
    }


    // הדפסת המערך לקונסולה של הדפדפן
    echo '<script>';
    echo 'console.log(' . json_encode($available_dates) . ');';
    echo '</script>';

    return $available_dates;
}





function az_enqueue_scripts() {
    // הוספת jQuery UI
    wp_enqueue_script('jquery-ui-datepicker');
    wp_enqueue_style('jquery-ui-css', 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');

    // הוספת קובץ השפה לעברית
    wp_enqueue_script('jquery-ui-datepicker-i18n', 'https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/i18n/datepicker-he.js', array('jquery-ui-datepicker'));
}

add_action('wp_enqueue_scripts', 'az_enqueue_scripts');



function az_login_form() {
    global $wpdb;

    // אם הטופס נשלח
    if (isset($_POST['login_submit'])) {
        $phone = sanitize_text_field($_POST['phone']);
        $password = sanitize_text_field($_POST['password']);
        
        // חיפוש המשתמש במסד הנתונים
        $table_name = $wpdb->prefix . 'az_users';
        $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE phone = %s", $phone));

        // אם נמצא משתמש ובדיקה אם הסיסמה נכונה
        if ($user && wp_check_password($password, $user->password)) {
            // בדיקת תאריך סיום המינוי
            $current_date = date('Y-m-d');
            if ($user->end_date < $current_date) {
                return '<div class="error"><p>המינוי שלך הסתיים. אנא פנה למנהל המערכת.</p></div>';
            }
            // חיפוש מספר האימונים שהמשתמש קבע בחודש הנוכחי
            $current_month = date('Y-m'); // מקבל את השנה והחודש הנוכחי
            $scheduled_hours = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(*) FROM {$wpdb->prefix}az_appointments_users 
                WHERE user_id = %d 
                AND training_date LIKE %s", $user->id, $current_month . '%'));

            // חישוב הימים שנותרו
            $remaining_days = $user->training_days - $scheduled_hours;

            // הצגת פרטי המשתמש
$output = '
    <div class="notifications-container">' . do_shortcode('[az_display_notifications]') . '</div> 
<div class="abut" style="text-align: center;">
    <div class="logo">
        <img src="https://pilates-house.net/wp-content/uploads/2024/10/Untitled-3-e1729932468250.png" alt="Logo" style="max-width: 100%; height: 70px;">
    </div>
    <h2>ברוך הבא, ' . esc_html($user->full_name) . '</h2>
    <div class="grid-container">
        <div class="grid-item">מינוי עד<br> ' . esc_html($user->end_date) . '</div>
        <div class="grid-item">סוג אימון<br> ' . esc_html($user->training_type) . '</div>
        <div class="grid-item">ימי אימון בחודש<br> ' . esc_html($user->training_days) . '</div>
        <div class="grid-item">ימים שנותרו<br> ' . esc_html($remaining_days) . '</div>
    </div>
</div>

<style>
    .grid-container {
        display: grid;
        grid-template-columns: repeat(4, 1fr); /* מחלק ל-4 עמודות */
        gap: 10px; /* רווח בין העמודות */
        margin-top: 20px; /* רווח מעל ה-grid */
    }
    .grid-item {
        background-color: #f9f9f9; /* צבע רקע לפסקאות */
        padding: 15px; /* ריפוד לפסקאות */
        border-radius: 5px; /* פינות מעוגלות */
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* צל קטן */
            font-size: 12px;

    }
</style>
';


            wp_set_auth_cookie($user->id);



            // הצגת האימונים שנקבעו
            $appointmentstables = $wpdb->get_results($wpdb->prepare("
                SELECT * FROM {$wpdb->prefix}az_appointments_users 
                WHERE user_id = %d", $user->id));

if (!empty($appointmentstables)) {
    $output .= '<h3>האימונים שנקבעו:</h3>';
    $output .= '<table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #ddd; padding: 8px;">תאריך אימון</th>
                        <th style="border: 1px solid #ddd; padding: 8px;">שעת אימון</th>
                        <th style="border: 1px solid #ddd; padding: 8px;">מחיקה</th>
                    </tr>
                </thead>
                <tbody>';
                foreach ($appointmentstables as $appointmentstable) {
                    // מועד האימון כולל תאריך ושעה
                    $training_datetime = new DateTime($appointmentstable->training_date . ' ' . $appointmentstable->training_time);
                    $current_datetime = new DateTime(); // תאריך ושעה נוכחיים
                
                    // חישוב ההפרש בשעות
                    $hours_difference = ($training_datetime->getTimestamp() - $current_datetime->getTimestamp()) / 3600;
                
                    // בדיקה אם נותרו יותר מ-12 שעות לאימון
                    $can_delete = $hours_difference > 12; // רק אם ההפרש מעל 12 שעות
                
                    $output .= '<tr>
                                    <td style="border: 1px solid #ddd; padding: 8px;">' . esc_html($appointmentstable->training_date) . '</td>
                                    <td style="border: 1px solid #ddd; padding: 8px;">' . esc_html($appointmentstable->training_time) . '</td>
                                    <td style="border: 1px solid #ddd; padding: 8px;">';
                    
                    if ($can_delete) {
                        $output .= '<form method="post" action="">
                                        <input type="hidden" name="appointment_id" value="' . esc_attr($appointmentstable->id) . '">
                                        <input type="submit" name="delete_appointment" value="מחק" class="btn" onclick="return confirm(\'האם אתה בטוח שברצונך למחוק את האימון?\');">
                                    </form>';
                    } else {
                        $output .= '<span>לא ניתן למחוק</span>'; // טקסט חלופי כאשר לא ניתן למחוק
                    }
                
                    $output .= '</td>
                                </tr>';
                }
                
    $output .= '</tbody></table>';
} else {
    $output .= '<p>לא נמצאו אימונים קבועים.</p>';
}


            $training_not_dates = fetch_available_training_times($user->training_type);

            // קבלת שעות האימון לפי סוג
            $training_dates = $wpdb->get_results($wpdb->prepare("SELECT DISTINCT training_date FROM {$wpdb->prefix}az_training_hours WHERE training_type = %s", $user->training_type));

            if ($remaining_days <= 0) {
                // הצגת הודעה אם אין ימים זמינים
                $output .= '<div class="error"><p>לא נותרו לך ימי אימון בחודש זה.</p></div>';
            } else {
                // יצירת div עם datepicker אם יש ימים זמינים
                $output .= '<h3>קביעת אימון</h3>';
                $output .= '<div id="datepicker" style="margin-bottom: 20px;"></div>';
                $output .= '<div id="available_times" style="display:none;"></div>';

                // הוספת הסקריפט ל-datepicker
                $output .= '
                <script>
                    jQuery(function($) {
                        // הגדרת תרגום ימי השבוע
                        $.datepicker.setDefaults($.datepicker.regional["he"]);
                        
                        $("#datepicker").datepicker({
                            dateFormat: "yy-mm-dd",
                            minDate: 0,
                            beforeShowDay: function(date) {
                                var notavailableDates = ' . json_encode($training_not_dates) . ';
                                var dates = ' . json_encode(array_column($training_dates, 'training_date')) . ';
                                var string = jQuery.datepicker.formatDate("yy-mm-dd", date);
                                
                                // המרה של $user->end_date לפורמט תאריך
                                var endDate = new Date("' . esc_js($user->end_date) . '");
                                var selectedDate = new Date(string);

                                // בודק אם התאריך נבחר גדול מהתאריך המוגדר
                                if (selectedDate > endDate) {
                                    return [false, ""]; // אם התאריך נבחר גדול מ-$user->end_date
                                }
                                
                                if (dates.indexOf(string) !== -1 && notavailableDates.indexOf(string) === -1) {
                                    return [true, ""]; 
                                }
                                if (dates.indexOf(string) !== -1) {
                                    return [false, ""];
                                }  
                                return [false, ""]; 
                            },

                            onSelect: function(dateText) {
                                $("#available_times").html("<p>טוען שעות זמינות...</p>").show();
                                $.ajax({
                                    url: "' . admin_url('admin-ajax.php') . '",
                                    type: "POST",
                                    data: {
                                        action: "get_available_times",
                                        date: dateText,
                                        training_type: "' . esc_js($user->training_type) . '",
                                        user_phone: "' . esc_js($user->phone) . '"
                                    },
                                    success: function(response) {
                                        $("#available_times").html(response); 
                                    }
                                });
                            }
                        });
                    });
                </script>
                <style>
                    .red-date a {
                        background-color: red !important;
                        color: white !important; /* צבע טקסט לבן */
                    }
                    .green-date a {
                        background-color: green !important;
                        color: white !important; /* צבע טקסט לבן */
                    }
                    .ui-datepicker-inline.ui-datepicker.ui-widget.ui-widget-content.ui-helper-clearfix.ui-corner-all.ui-datepicker-rtl {
                        width: 100% !important;
                    }
                </style>';
            }
             
            return $output;
        } else {
            return '<div class="error"><p>שם המשתמש או הסיסמה שגויים.</p></div>';
        }
    }if (isset($_POST['delete_appointment'])) {
    $appointment_id = intval($_POST['appointment_id']);

    // חיפוש האימון כדי לקבל את תאריך, שעת האימון ו-user_id
    $appointment = $wpdb->get_row($wpdb->prepare("SELECT training_date, training_time, user_id FROM {$wpdb->prefix}az_appointments_users WHERE id = %d", $appointment_id));

    if ($appointment) {
        // חיפוש שם המתאמן ו-end_date על פי user_id
        $user = $wpdb->get_row($wpdb->prepare("SELECT full_name, end_date FROM {$wpdb->prefix}az_users WHERE id = %d", $appointment->user_id));

        // מחיקת האימון מהמסד נתונים
        $table_name = $wpdb->prefix . 'az_appointments_users';
        $wpdb->delete($table_name, array('id' => $appointment_id));

        // עדכון מספר המשתתפים הנוכחיים בטבלת az_training_hours
        $training_hour_table = $wpdb->prefix . 'az_training_hours';
        $wpdb->query($wpdb->prepare("
            UPDATE $training_hour_table
            SET current_participants = current_participants - 1
            WHERE training_date = %s AND training_time = %s", $appointment->training_date, $appointment->training_time));

        // שליחת מייל על המחיקה
        $to = 'amrzhwh1998@gmail.com';
        $subject = 'אימון התבטל - ' . ($user ? $user->full_name : 'לא נמצא');

        // עיצוב ה-HTML של ההודעה
        $message = '
        <html>
        <head>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    direction: rtl; /* מימין לשמאל */
                    text-align: right; /* יישור לימין */
                    background-color: #f8f9fa;
                    padding: 20px;
                }
                .container {
                    background-color: #ffffff;
                    border-radius: 8px;
                    padding: 20px;
                    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
                }
                h1 {
                    color: #333;
                }
                p {
                    color: #555;
                }

            </style>
        </head>
        <body>
            <div class="container">

                <h1>אימון התבטל</h1>
                <p>האימון של המתאמן <strong>' . ($user ? $user->full_name : 'לא נמצא') . '</strong> בתאריך <strong>' . $appointment->training_date . '</strong> ובשעה <strong>' . $appointment->training_time . '</strong> התבטל בהצלחה.</p>
            </div>
        </body>
        </html>';

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: אימון התבטל <malak@pilates-house.net>'
        );

        wp_mail($to, $subject, $message, $headers);

        // הצגת הודעה על המחיקה
        $output .= '
        <div class="success">
            <p>האימון נמחק בהצלחה. נא לקבוע תור חדש עד התאריך <strong>' . ($user ? $user->end_date : 'לא נמצא') . '</strong>.</p>
            <p>לא יהיה לך אפשרות לקבוע אימון אחר אחרי התאריך <strong>' . ($user ? $user->end_date : 'לא נמצא') . '</strong>.</p>
            <a href="https://calendar.pilates-house.net/profile/" style="background-color: #aa8594; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">חזור לדף הראשי</a>
        </div>
        <style>
        .success {
    background-color: #f8dfb542; /* רקע ירוק רך */
    border: 1px solid #aa8594; /* מסגרת בצבע ירוק */
    color: #333; /* צבע טקסט אפור כהה */
    padding: 20px; /* ריווח פנימי */
    border-radius: 8px; /* עיגול פינות */
    font-family: Arial, sans-serif;
    line-height: 1.6;
    max-width: 600px;
    margin: 20px auto; /* מרכז את התיבה בעמוד */
}

.success p {
    margin: 10px 0; /* רווח בין הפסקאות */
}

.success strong {
    color: #aa8594; /* הדגשה בצבע ירוק */
}

.success a {
    background-color: #aa8594; /* רקע ירוק לכפתור */
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
    transition: background-color 0.3s ease;
}

.success a:hover {
    background-color: #aa8594; /* צבע כהה יותר במעבר עכבר */
}

        </style>
        ';
        return $output;
    } else {
        $output .= '<div class="error"><p>האימון לא נמצא.</p></div>';
    }
}



  
    // טופס התחברות
    ob_start();
    ?>
    
    <div class="login-container">
		                <div class="logo">
                    <img src="https://pilates-house.net/wp-content/uploads/2024/10/Untitled-3-e1729932468250.png" alt="Logo" style="max-width: 100%; height: 70px;">
                </div>
        <h1>התחברות</h1>
        <form method="post" action="">
            <div class="form-group">
                <label for="phone">טלפון:</label>
                <input type="tel" name="phone" required>
            </div>

            <div class="form-group">
                <label for="password">סיסמה:</label>
                <input type="password" name="password" required>
            </div>

            <input type="submit" name="login_submit" value="התחבר" class="btn">
        </form>
    </div>

    <style>

        .login-container {
            max-width: 400px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }
        input[type="tel"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        input[type="submit"] {
            width: 100%;
            padding: 10px;
            background-color: #0073aa;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #005177;
        }
    </style>

    <?php
    return ob_get_clean();
}

// הוספת ה-shortcode
add_shortcode('az_login_form', 'az_login_form');

// הוספת AJAX לחיפוש שעות זמינות
add_action('wp_ajax_get_available_times', 'get_available_times');
add_action('wp_ajax_nopriv_get_available_times', 'get_available_times');

function get_available_times() {
    global $wpdb;

    $date = sanitize_text_field($_POST['date']);
    $training_type = sanitize_text_field($_POST['training_type']);
    $user_phone = sanitize_text_field($_POST['user_phone']); // הוסף את מספר הטלפון של המשתמש

    // קבלת השעה הנוכחית
    $current_time = date('H:i:s');

    // קבלת שעות האימון לפי תאריך וסוג
    if ($date === date('Y-m-d')) {
        // אם התאריך הוא היום, נציג רק שעות שלא עברו
        $training_hours = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}az_training_hours 
            WHERE training_date = %s AND training_type = %s 
            AND current_participants < max_participants
            AND training_time > %s
        ", $date, $training_type, $current_time)); // משאירים רק שעות לאחר השעה הנוכחית
    } else {
        // אם התאריך הוא לא היום, נציג את כל השעות
        $training_hours = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}az_training_hours 
            WHERE training_date = %s AND training_type = %s 
            AND current_participants < max_participants
        ", $date, $training_type));
    }

    // בדיקת קביעות קיימות עבור התאריך והשעה
    foreach ($training_hours as $hour) {
        $existing_appointment = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM {$wpdb->prefix}az_appointments_users 
            WHERE training_date = %s AND training_time = %s AND user_id = %s
        ", $date, $hour->training_time, $user_phone));
        
        if ($existing_appointment > 0) {
            // אם קיימת קביעה, הוצא את השעה הזו
            unset($training_hours[array_search($hour, $training_hours)]);
        }
    }

    // יצירת כפתורי רדיו לשעות
    if ($training_hours) {
        foreach ($training_hours as $hour) {
            echo '<label><input type="radio" name="training_time" value="' . esc_attr($hour->id) . '"> ' . esc_html($hour->training_time) . '</label><br>';
        }
        // כפתור קביעת שעה
        echo '<button id="book_appointment">קבע אימון</button>';
    } else {
        echo 'אין שעות זמינות לתאריך זה.';
    }

    // הוספת סקריפט לביצוע הקביעה
    echo '
    <script>
        jQuery("#book_appointment").on("click", function(e) {
            e.preventDefault(); // מונע את שליחת הטופס
            var selectedTime = jQuery("input[name=\'training_time\']:checked").val();
            if (selectedTime) {
                jQuery.ajax({
                    url: "' . admin_url('admin-ajax.php') . '",
                    type: "POST",
                    data: {
                        action: "book_training",
                        date: "' . esc_js($date) . '",
                        training_time: selectedTime, // ודא שזה ID של השעה הנבחרת
                        user_phone: "' . esc_js($user_phone) . '"
                    },
                    success: function(response) {
                        alert(response);
                        if (response.includes("האימון נקבע בהצלחה!")) {
                        location.reload(); 
                        }
                    }
                });
            } else {
                alert("אנא בחר שעה.");
            }
        });
    </script>';

    wp_die();
}


// הוספת פונקציה לקביעת אימון
add_action('wp_ajax_book_training', 'book_training');
add_action('wp_ajax_nopriv_book_training', 'book_training');
function book_training() {
    global $wpdb;

    $date = sanitize_text_field($_POST['date']);
    $training_time_id = intval($_POST['training_time']); // כאן אנחנו לוקחים את ה-ID של השעה
    $user_phone = sanitize_text_field($_POST['user_phone']);

    // קבלת פרטי השעה שנבחרה
    $training_hour = $wpdb->get_row($wpdb->prepare("
        SELECT * FROM {$wpdb->prefix}az_training_hours 
        WHERE id = %d", $training_time_id));

    if ($training_hour) {
        // קבלת מזהה המשתמש על פי מספר הטלפון
        $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}az_users WHERE phone = %s", $user_phone));

        if ($user) {
            // בדיקה אם כבר קיימת קביעה לאותו משתמש באותה שעה
            $existing_appointment = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(*) FROM {$wpdb->prefix}az_appointments_users 
                WHERE user_id = %d AND training_date = %s AND training_time = %s",
                $user->id, $date, $training_hour->training_time));

            if ($existing_appointment > 0) {
                echo "כבר קיימת קביעה לאימון בשעה זו.";
                wp_die(); // לסיים את הביצוע
            }

            // הוספת קביעת האימון לטבלה
            $wpdb->insert(
                "{$wpdb->prefix}az_appointments_users",
                array(
                    'user_id' => $user->id,
                    'training_date' => $date,
                    'training_time' => $training_hour->training_time, // כאן נשתמש בשעה שנבחרה
                )
            );

            // עדכון מספר המשתתפים הנוכחיים
            $wpdb->query($wpdb->prepare("
                UPDATE {$wpdb->prefix}az_training_hours 
                SET current_participants = current_participants + 1 
                WHERE id = %d", $training_time_id));

            $to = 'amrzhwh1998@gmail.com';
            $subject = 'נקבע אימון חדש - ' . ($user ? $user->full_name : 'לא נמצא');

            $message = sprintf(
                "האימון נקבע בהצלחה עבור המתאמן %s בתאריך %s ובשעה %s.",
                $user->full_name,
                $date,
                $training_hour->training_time
            );
            $headers = array(
                'Content-Type: text/html; charset=UTF-8',
                'From: נקבע אימון חדש <malak@pilates-house.net>'
            );

            wp_mail($to, $subject, $message, $headers);

            echo "האימון נקבע בהצלחה!";
        } else {
            echo "אירעה שגיאה, אנא נסה שוב.";
        }
    } else {
        echo "שעת האימון לא נמצאה.";
    }

    wp_die();
}


/*
 טופס לניהול הגדרות Notification
*/

function az_notification_settings_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'az_notifications';

    // בדיקה אם הטבלה קיימת. אם לא, יצירתה
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            notification_text text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    // טיפול בהוספת הודעה חדשה
    if (isset($_POST['add_notification'])) {
        $notification_text = sanitize_text_field($_POST['notification_text']);
        if (!empty($notification_text)) {
            $wpdb->insert($table_name, array('notification_text' => $notification_text));
            echo '<div class="updated"><p>הודעה נוספה בהצלחה!</p></div>';
        }
    }

    // טיפול במחיקת הודעה
    if (isset($_GET['delete_notification'])) {
        $notification_id = intval($_GET['delete_notification']);
        $wpdb->delete($table_name, array('id' => $notification_id));
        echo '<div class="updated"><p>הודעה נמחקה בהצלחה!</p></div>';
    }

    // הצגת טופס להוספת הודעה
    ?>
    <h2>הגדרת Notification</h2>
    <form method="post" action="">
        <label for="notification_text">תוכן ההודעה:</label><br>
        <textarea name="notification_text" rows="3" cols="50" required></textarea><br>
        <input type="submit" name="add_notification" value="הוסף הודעה">
    </form>
    <?php

    // הצגת כל ההודעות הקיימות עם אפשרות למחיקה
    $notifications = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");
    if ($notifications) {
        echo '<h3>הודעות קיימות:</h3>';
        echo '<ul>';
        foreach ($notifications as $notification) {
            echo '<li>' . esc_html($notification->notification_text) . ' <em>(' . esc_html($notification->created_at) . ')</em>';
            echo ' <a href="?page=' . esc_attr($_GET['page']) . '&delete_notification=' . esc_attr($notification->id) . '" onclick="return confirm(\'האם אתה בטוח שברצונך למחוק הודעה זו?\');">מחק</a>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>לא נמצאו הודעות.</p>';
    }
}

// הצגת עמוד ניהול ההודעות דרך Shortcode
function az_notification_settings_shortcode() {
    ob_start();
    az_notification_settings_page();
    return ob_get_clean();
}
add_shortcode('az_notification_settings', 'az_notification_settings_shortcode');

/*
הצגת ההודעות דרך Shortcode נוסף עם חלון הודעות (notification) שניתן לפתיחה וסגירה
*/
function az_display_notifications_shortcode() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'az_notifications';

    // שליפת כל ההודעות מהטבלה
    $notifications = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");

    // הצגת ההודעות בעיצוב של חלון notification
    if ($notifications) {
        $notification_count = count($notifications); // ספירת ההודעות
        $output = '
        <style>
            .az-notifications-container {
                position: relative;
                text-align: right;
            }
            .az-notification-icon {
                cursor: pointer;
                font-size: 24px;
                padding: 10px;
                color: #0073aa;
                top: 30px;
                position: absolute;
                transition: color 0.3s ease;
            }
            .az-notification-icon:hover {
                color: #005082;
            }
            .notification-count {
                position: absolute;
                top: 0px;
                left: 0px;
                background-color: red;
                color: white;
                border-radius: 50%;
                width: 20px;
                height: 20px;
                display: flex;
                justify-content: center;
                align-items: center;
                font-size: 14px;
            }
            .az-notifications {
                display: none;
                position: absolute;
                right: 0;
                top: 40px;
                background-color: #fff;
                border-radius: 10px;
                padding: 20px;
                box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
                width: 300px;
                z-index: 10;
                animation: fadeIn 0.3s ease;
                border: 1px solid #e2e8f0;
            }
            .az-notifications p {
                margin: 0;
                padding: 10px 0;
                border-bottom: 1px solid #f0f0f0;
                font-size: 14px;
                color: #333;
            }
            .az-notifications p:last-child {
                border-bottom: none;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>

        <div class="az-notifications-container">
            <span class="az-notification-icon" onclick="toggleNotifications(event)">🔔
                <span class="notification-count">' . esc_html($notification_count) . '</span>
            </span>
            <div class="az-notifications">';

        foreach ($notifications as $notification) {
            $output .= '<p>' . esc_html($notification->notification_text) . '</p>';
        }

        $output .= '</div></div>

        <script>
            function toggleNotifications(event) {
                event.stopPropagation(); // למנוע את האירוע להגיע ל-body
                var notifications = document.querySelector(".az-notifications");
                if (notifications.style.display === "none" || notifications.style.display === "") {
                    notifications.style.display = "block";
                } else {
                    notifications.style.display = "none";
                }
            }

            // סגירת הפופאפ בלחיצה מחוץ לו
            document.addEventListener("click", function(event) {
                var notifications = document.querySelector(".az-notifications");
                if (notifications.style.display === "block") {
                    notifications.style.display = "none";
                }
            });

            // הימנע מסגירה כאשר לוחצים על חלון ההודעות עצמו
            document.querySelector(".az-notifications").addEventListener("click", function(event) {
                event.stopPropagation();
            });
        </script>';

        return $output;
    } else {
        return '<p>אין הודעות זמינות כרגע.</p>';
    }
}
add_shortcode('az_display_notifications', 'az_display_notifications_shortcode');


/*
az_manage_users_page
*/
function az_manage_users_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'az_users'; // שם הטבלה כולל הפרפיקס של וורדפרס
 // טיפול בעריכת משתמש
    if (isset($_POST['edit_user'])) {
        $user_id = intval($_POST['edit_user_id']);
        $user = $wpdb->get_row("SELECT * FROM $table_name WHERE id = $user_id");

        // הצגת טופס עדכון המשתמש
        if ($user) {
            ?>
            <h2>עריכת משתמש (<?php echo esc_attr($user->full_name); ?>)</h2>
            <form method="post" action="">
                <input type="hidden" name="user_id" value="<?php echo esc_attr($user->id); ?>">
                
                <label for="start_date">תאריך התחלה:</label>
                <input type="date" name="start_date" value="<?php echo esc_attr($user->start_date); ?>" required><br>

                <label for="end_date">תאריך סיום:</label>
                <input type="date" name="end_date" value="<?php echo esc_attr($user->end_date); ?>" required><br>

                <label for="training_type">סוג אימון:</label>
                <select name="training_type" required>
                    <option value="בר" <?php selected($user->training_type, 'בר'); ?>>בר</option>
                    <option value="מכשיר" <?php selected($user->training_type, 'מכשיר'); ?>>מכשיר</option>
                    <option value="מזרן" <?php selected($user->training_type, 'מזרן'); ?>>מזרן</option>
                    <option value="בהריון" <?php selected($user->training_type, 'בהריון'); ?>>בהריון</option>
                    <option value="נגמר המינוי" <?php selected($user->training_type, 'נגמר המינוי'); ?>>נגמר המינוי</option>
                </select><br>

                <label for="training_days">ימי אימון בחודש:</label>
                <input type="number" name="training_days" value="<?php echo esc_attr($user->training_days); ?>" min="1" max="30" required><br>

                <input type="submit" name="update_user" value="עדכן משתמש">
            </form>
            <?php
        }
    }
    echo '<h1>ניהול משתמשים</h1>';

    // טופס חיפוש לסינון לפי שם או מספר טלפון
    echo '<form method="get" action="">';
    echo '<label for="search_term">חפש לפי שם או מספר טלפון:</label> ';
    echo '<input type="text" name="search_term" value="' . esc_attr($_GET['search_term'] ?? '') . '" placeholder="הכנס שם או טלפון">';
    echo '<input type="submit" value="חפש">';
    echo '</form><br>';

    // בדיקת אם יש ערך חיפוש
    $search_term = isset($_GET['search_term']) ? sanitize_text_field($_GET['search_term']) : '';

    // בדיקת אם טופס העדכון נשלח
    if (isset($_POST['update_user'])) {
        $user_id = intval($_POST['user_id']);
        $start_date = sanitize_text_field($_POST['start_date']);
        $end_date = sanitize_text_field($_POST['end_date']);
        $training_type = sanitize_text_field($_POST['training_type']);
        $training_days = intval($_POST['training_days']);

        // עדכון פרטי המשתמש
        $wpdb->update(
            $table_name,
            array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'training_type' => $training_type,
                'training_days' => $training_days,
            ),
            array('id' => $user_id)
        );
        
        echo '<div class="updated"><p>המשתמש עודכן בהצלחה!</p></div>';
    }

    // בניית השאילתה עם סינון לפי שם או טלפון אם קיים ערך חיפוש ומיון לפי תאריך התחלה
    $query = "SELECT * FROM $table_name";
    if (!empty($search_term)) {
        $query .= $wpdb->prepare(" WHERE full_name LIKE %s OR phone LIKE %s", '%' . $search_term . '%', '%' . $search_term . '%');
    }
    $query .= " ORDER BY start_date ASC"; // מיון לפי תאריך התחלה מהקטן לגדול

    // שליפת כל המשתמשים מהטבלה
    $users = $wpdb->get_results($query);

    // בדיקת אם יש משתמשים
    if ($users) {
        echo '<table style="width: 100%; border-collapse: collapse;">';
        echo '<tr>';
        echo '<th style="border: 1px solid black; padding: 8px;">שם מלא</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">טלפון</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">תאריך התחלה</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">תאריך סיום</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">סוג אימון</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">ימי אימון</th>';
        echo '<th style="border: 1px solid black; padding: 8px;">אפשרויות</th>';
        echo '</tr>';

        // לולאה על כל המשתמשים
        foreach ($users as $user) {
            echo '<tr>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->full_name) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->phone) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->start_date) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->end_date) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->training_type) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">' . esc_html($user->training_days) . '</td>';
            echo '<td style="border: 1px solid black; padding: 8px;">';

            // כפתור עריכה
            echo '<form method="post" action="" style="display:inline;">';
            echo '<input type="hidden" name="edit_user_id" value="' . intval($user->id) . '">';
            echo '<input type="submit" name="edit_user" value="ערוך">';
            echo '</form>';

            // כפתור מחיקה
            echo '<form method="post" action="" style="display:inline; margin-left: 5px;">';
            echo '<input type="hidden" name="delete_user_id" value="' . intval($user->id) . '">';
            echo '<input type="submit" name="delete_user" value="מחק" onclick="return confirm(\'אתה בטוח שברצונך למחוק את המשתמש?\');">';
            echo '</form>';

            // כפתור תזכורת בווטסאפ עבור משתמשים עם "נגמר המינוי"
            if ($user->training_type === 'נגמר המינוי') {
                $phone = esc_attr($user->phone);
                $full_name = esc_attr($user->full_name);
                $end_date = esc_attr($user->end_date);
                $message = urlencode("שלום $full_name, רצינו להזכיר לך שהמנוי שלך הסתיים ב-$end_date. נשמח לחדש את המנוי עבורך ולהמשיך באימונים!");
                $whatsapp_link = "https://wa.me/$phone?text=$message";

                echo '<a href="' . $whatsapp_link . '" target="_blank" style="display:inline-block; margin-left: 5px; padding:5px 10px; background-color:#25D366; color:white; text-decoration:none; border-radius:3px;">שלח תזכורת בווטסאפ</a>';
            }

            echo '</td>';
            echo '</tr>';
        }

        echo '</table>';
    } else {
        echo '<p>לא נמצאו משתמשים התואמים את החיפוש.</p>';
    }

    // טיפול במחיקת משתמש
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['delete_user_id']);
        $wpdb->delete($table_name, array('id' => $user_id));
        echo '<div class="updated"><p>המשתמש נמחק בהצלחה!</p></div>';
    }

   
}


// פונקציית shortcode לדף ניהול המשתמשים
function az_manage_users_shortcode() {
    ob_start();
    az_manage_users_page();
    return ob_get_clean();
}
add_shortcode('az_manage_users', 'az_manage_users_shortcode');



/*
az_update_expired_memberships

*/

function az_update_expired_memberships() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'az_users';

    // קבלת התאריך של היום
    $today = current_time('Y-m-d');

    // עדכון כל המשתמשים עם תאריך סיום שעבר ל"נגמר המינוי"
    $wpdb->query("
        UPDATE $table_name
        SET training_type = 'נגמר המינוי'
        WHERE end_date < '$today' AND training_type != 'נגמר המינוי'
    ");
}
add_action('init', 'az_update_expired_memberships');





/*
az_set_hours_page
*/


/*
az_set_hours_page
*/

function az_set_hours_page() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'az_training_hours'; 
    $charset_collate = $wpdb->get_charset_collate();

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            training_date date NOT NULL,
            training_time time NOT NULL,
            training_type varchar(20) NOT NULL,
            max_participants tinyint NOT NULL,
            current_participants tinyint DEFAULT 0,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }


    if (isset($_POST['set_hour'])) {
        $training_time = sanitize_text_field($_POST['training_time']);
        $training_type = sanitize_text_field($_POST['training_type']);
        $max_participants = intval($_POST['max_participants']); 

        if ($_POST['setting_type'] === 'single_day') {
            $training_date = sanitize_text_field($_POST['training_date']);

            $existing_hour = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE training_date = %s AND training_time = %s",
                $training_date,
                $training_time
            ));

            if ($existing_hour > 0) {
                echo '<div class="error"><p>שעה ותאריך אלו כבר קיימים!</p></div>';
            } else {
                $wpdb->insert(
                    $table_name,
                    array(
                        'training_date' => $training_date,
                        'training_time' => $training_time,
                        'training_type' => $training_type,
                        'max_participants' => $max_participants,
                    )
                );
                echo '<div class="updated"><p>שעה נוספה בהצלחה!</p></div>';
            }
        }
        elseif ($_POST['setting_type'] === 'global_setting') {
    $selected_day = sanitize_text_field($_POST['week_day']);
    $selected_month_year = sanitize_text_field($_POST['month_year']);
    list($selected_month, $selected_year) = explode('/', $selected_month_year);

    // מוודא שהחודש והשנה הם נכונים
    $today = new DateTime();
    $month = $today->format('m');
    $year = $today->format('Y');

    // המרת היום הראשון של החודש שנבחר
    $selected_month_first_day = new DateTime("$selected_year-$selected_month-01");
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);

    for ($day = 1; $day <= $days_in_month; $day++) {
        $date = DateTime::createFromFormat('Y-m-d', "$selected_year-$selected_month-$day");
        if ($date && $date->format('N') == $selected_day) { 
                    $previous_day = $date->modify('-1 day');

            // בדיקת אם יש שעה באותו יום
            $existing_hour = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE training_date = %s AND training_time = %s",
                        $previous_day->format('Y-m-d'),
                $training_time
            ));

            if ($existing_hour > 0) {
                echo '<div class="error"><p>שעה ותאריך אלו כבר קיימים!</p></div>';
            } else {
                // הוספת שעה לכל יום בשבוע הנבחר בחודש
                $wpdb->insert(
                    $table_name,
                    array(
                        'training_date' => $date->format('Y-m-d'),
                        'training_time' => $training_time,
                        'training_type' => $training_type,
                        'max_participants' => $max_participants,
                    )
                );
            }
        }
    }
    echo '<div class="updated"><p>שעות נוספו בהצלחה לחודש שנבחר!</p></div>';
}

    }

if (isset($_POST['delete_hour'])) {
    $hour_id = intval($_POST['delete_hour_id']);

    // מחיקת השעה מהטבלה wp_az_training_hours
    $deleted_hour = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $hour_id));

    if ($deleted_hour) {
        $wpdb->delete($table_name, array('id' => $hour_id));

        // מחיקת כל האימונים מהטבלה wp_az_appointments_users שמתאימים לתאריך ושעת האימון
        $appointments_table = $wpdb->prefix . 'az_appointments_users';
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM $appointments_table WHERE training_date = %s AND training_time = %s",
                $deleted_hour->training_date,
                $deleted_hour->training_time
            )
        );

        echo '<div class="updated"><p>השעה וכל האימונים המתאימים נמחקו בהצלחה!</p></div>';
    }
}



    $date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
    $date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';

    $query = "SELECT * FROM $table_name WHERE 1=1"; 
    if ($date_from) {
        $query .= $wpdb->prepare(" AND training_date >= %s", $date_from);
    }
    if ($date_to) {
        $query .= $wpdb->prepare(" AND training_date <= %s", $date_to);
    }

    $query .= " ORDER BY training_date ASC"; 

    $hours = $wpdb->get_results($query);

    $grouped_hours = [];
    foreach ($hours as $hour) {
        $grouped_hours[$hour->training_date][] = $hour;
    }

    ?>
    <h2>הגדרת שעות אימון</h2>
    <form method="post" action="">
        <label for="setting_type">בחר הגדרה:</label><br>
        <div style="display: flex; gap: 10px;">
        <input type="radio" name="setting_type" value="single_day" id="single_day" checked>
        <label for="single_day">הגדרה ליום בודד</label>
        </div>
        <div style="display: flex; gap: 10px; margin-top:10px;">
        <input type="radio" name="setting_type" value="global_setting" id="global_setting">
        <label for="global_setting">הגדרה גלובאלית</label>
        </div>
        <div id="single_day_options">
            <label for="training_date">תאריך:</label>
            <input type="date" name="training_date" required><br>
        </div>

<div id="global_setting_options" style="display: none;">
    <label for="week_day">יום בשבוע:</label>
    <select name="week_day" required>
        <option value="1">ראשון</option>
        <option value="2">שני</option>
        <option value="3">שלישי</option>
        <option value="4">רביעי</option>
        <option value="5">חמישי</option>
        <option value="6">שישי</option>
        <option value="7">שבת</option>
    </select><br>
    
    <label for="month_year">בחר חודש ושנה:</label>
    <select name="month_year" required>
        <?php 
        $current_month = date('m');
        $current_year = date('Y');
        for ($i = 0; $i < 12; $i++) {
            $next_month = strtotime("+$i month", strtotime("$current_year-$current_month-01"));
            $month = date('m', $next_month);
            $year = date('Y', $next_month);
            echo "<option value=\"$month/$year\">" . date('m/Y', $next_month) . "</option>";
        }
        ?>
    </select><br>
</div>


<label for="training_time">שעה:</label>
<input type="time" name="training_time" id="training_time" min="05:00" max="23:00" required>
<br>


        <label for="training_type">סוג אימון:</label>
        <select name="training_type" required>
            <option value="בר">בר</option>
            <option value="מכשיר">מכשיר</option>
            <option value="מזרן">מזרן</option>
            <option value="בהריון">בהריון</option>
        </select><br>

        <label for="max_participants">כמות בשעה:</label>
        <input type="number" name="max_participants" required min="1" value="1"><br>

        <input type="submit" name="set_hour" value="הוסף שעה">
    </form>

    <h2>סינון שעות אימון לפי תאריכים</h2>
    <form method="post" action="">
        <label for="date_from">תאריך התחלה:</label>
        <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>"><br>

        <label for="date_to">תאריך סיום:</label>
        <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>"><br>

        <input type="submit" value="סנן">
    </form>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
        }
        h2 {
            color: #333;
        }
        form {
            background: #fff;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input[type="date"], input[type="number"], select {
            width: 100%;
            padding: 8px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        input[type="submit"] {
            background: #5cb85c;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #4cae4c;
        }
    </style>

    <h2>שעות אימון קיימות</h2>
<div class="hours-grid">
    <?php
    $today = date('Y-m-d'); // תאריך היום בפורמט yyyy-mm-dd
    foreach ($grouped_hours as $date => $date_hours):
        if ($date < $today) {
            continue; // דלג על תאריכים שכבר עברו
        }
    ?>
        <div class="hour-card">
            <h3 style="text-align: center; color: #555;"><?php echo esc_html($date); ?></h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background-color: #f2f2f2;">
                        <th style="border: 1px solid black; padding: 10px;">שעה</th>
                        <th style="border: 1px solid black; padding: 10px;">סוג אימון</th>
                        <th style="border: 1px solid black; padding: 10px;">כמות משתתפים</th>
                        <th style="border: 1px solid black; padding: 10px;">פעולות</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($date_hours as $hour): ?>
                        <tr style="background-color: <?php echo $hour->id % 2 === 0 ? '#fff' : '#f9f9f9'; ?>;">
                            <td style="border: 1px solid black; padding: 8px;"><?php echo esc_html($hour->training_time); ?></td>
                            <td style="border: 1px solid black; padding: 8px;"><?php echo esc_html($hour->training_type); ?></td>
                            <td style="border: 1px solid black; padding: 8px;"><?php echo esc_html($hour->max_participants); ?></td>
                            <td style="border: 1px solid black; padding: 8px;">
                                <form method="post" action="">
                                    <input type="hidden" name="delete_hour_id" value="<?php echo esc_attr($hour->id); ?>">
                                    <input type="submit" name="delete_hour" value="מחק">
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</div>

    <style>
        .hours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        @media (max-width: 600px) { 
            .hours-grid {
                grid-template-columns: 1fr; 
            }
        }

        .hour-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background-color: #fff;
        }
    </style>

<script>
    document.querySelectorAll('input[name="setting_type"]').forEach(function(element) {
        element.addEventListener('change', function() {
            const trainingDateInput = document.querySelector('input[name="training_date"]');

            if (this.value === 'single_day') {
                document.getElementById('single_day_options').style.display = 'block';
                document.getElementById('global_setting_options').style.display = 'none';
                trainingDateInput.setAttribute('required', 'required');
            } else {
                document.getElementById('single_day_options').style.display = 'none';
                document.getElementById('global_setting_options').style.display = 'block';
                trainingDateInput.removeAttribute('required');
            }
        });
    });
        document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            // אם מדובר בטופס שמבצע מחיקה
            if (this.querySelector('input[name="delete_hour_id"]')) {
                const confirmation = confirm('האם אתה בטוח שברצונך למחוק את השעה והאימונים המתאימים?');
                if (!confirmation) {
                    event.preventDefault(); // אם המשתמש לא אישר, מבטל את שליחת הטופס
                }
            }
        });
    });
</script>

    <?php
}


function az_set_hours_page_shortcode() {
    ob_start();
    az_set_hours_page();
    return ob_get_clean();
}

add_shortcode('az_set_hours', 'az_set_hours_page_shortcode');






/**/
function az_appointment_calendar_page() {
    global $wpdb;

    // שם הטבלה של האימונים והשעות
    $users_table = $wpdb->prefix . 'az_users';
    $hours_table = $wpdb->prefix . 'az_training_hours';

    // טיפול בהוספת אימון
    if (isset($_POST['add_appointment'])) {
        $user_id = intval($_POST['user_id']);
        $training_date = sanitize_text_field($_POST['training_date']);
        $training_time = sanitize_text_field($_POST['training_time']);
        
        // בדיקה אם יש מקום פנוי לשעה הנבחרת
        $current_participants = $wpdb->get_var($wpdb->prepare("SELECT current_participants FROM $hours_table WHERE training_date = %s AND training_time = %s", $training_date, $training_time));
        $max_participants = $wpdb->get_var($wpdb->prepare("SELECT max_participants FROM $hours_table WHERE training_date = %s AND training_time = %s", $training_date, $training_time));

        if ($current_participants < $max_participants) {
            // שמירת האימון ב-wp_az_appointments_users
            $wpdb->insert(
                $wpdb->prefix . 'az_appointments_users',
                array(
                    'user_id' => $user_id,
                    'training_date' => $training_date,
                    'training_time' => $training_time
                )
            );

            // עדכון מספר המשתתפים הנוכחי
            $wpdb->update(
                $hours_table,
                array('current_participants' => $current_participants + 1),
                array('training_date' => $training_date, 'training_time' => $training_time)
            );

            echo '<div class="updated"><p>האימון נוסף בהצלחה!</p></div>';
        } else {
            echo '<div class="error"><p>לא ניתן לקבוע אימון בשעה זו - הגעת למגבלה המקסימלית של משתתפים.</p></div>';
        }
    }

    // הצגת הטופס להוספת אימון
    ?>
    <h2>הוספת אימון</h2>
    <form method="post" action="">
        <label for="user_id">מתאמן:</label>
        <select id="user_id" name="user_id" required>
            <option value="">בחר מתאמן</option>
            <?php
            // קבלת המתאמנים עם סינון של מתאמן שהמינוי שלהם נגמר
            $users = $wpdb->get_results("SELECT id, full_name, training_type, start_date, end_date, training_days FROM $users_table WHERE training_type != 'נגמר המינוי'");
            foreach ($users as $user) {
                // קבלת מספר הקביעות שכבר קיימות למתאמן מאז תאריך ההתחלה
                $appointment_count = $wpdb->get_var($wpdb->prepare("
                    SELECT COUNT(*) 
                    FROM {$wpdb->prefix}az_appointments_users 
                    WHERE user_id = %d 
                    AND training_date >= %s", 
                    $user->id, $user->start_date));

                // בדיקה אם המתאמן חרג ממספר הימים המותרים
                if ($appointment_count < $user->training_days) {
                    echo '<option value="' . esc_attr($user->id) . '" data-training-type="' . esc_attr($user->training_type) . '">' . esc_html($user->full_name) . '</option>';
                }
            }
            ?>
        </select><br>

        <!-- שדה מוסתר לסוג האימון -->
        <input type="hidden" id="training_type" name="training_type" value="">

        <label for="training_date">תאריך:</label>
        <select id="training_date" name="training_date" required>
            <option value="">בחר תאריך</option>
        </select><br>

        <label for="training_time">שעה:</label>
        <select id="training_time" name="training_time" required>
            <option value="">בחר שעה</option>
        </select><br>

        <input type="submit" name="add_appointment" value="הוסף אימון">
    </form>

<h2>לוח תורים</h2>
<div class="appointments-grid">
    <?php
    // תאריך של היום בפורמט המתאים למסד הנתונים
    $today = date('Y-m-d');

    // אוספים את הקביעות מתאריך היום והלאה וממיינים לפי תאריך ושעה
    $appointments_by_date = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}az_appointments_users WHERE training_date >= %s ORDER BY training_date, training_time",
            $today
        )
    );

    // משתנה לשמירת הקביעות לפי תאריכים ושעות
    $appointments = [];
    foreach ($appointments_by_date as $appointment) {
        $appointments[$appointment->training_date][$appointment->training_time][] = $appointment;
    }

    // לולאה להצגת הקביעות
    foreach ($appointments as $date => $times): ?>
        <div class="appointment-card">
            <h3><?php echo esc_html($date); ?></h3>
            <ul>
                <?php foreach ($times as $time => $appointments_in_time): 
                    // קבלת סוג האימון לכל שעה
                    $training_type = $wpdb->get_var($wpdb->prepare("SELECT training_type FROM $hours_table WHERE training_date = %s AND training_time = %s", $date, $time));
                ?>
                    <li>
                        <strong>שעה:</strong> <?php echo esc_html($time); ?> (<?php echo count($appointments_in_time); ?> <?php echo esc_html($training_type); ?>)
                        <button onclick="showDetails('<?php echo esc_js($date); ?>', '<?php echo esc_js($time); ?>')">הצג פרטים</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</div>


<script>
    function showDetails(date, time) {
    // שליחת בקשת AJAX כדי להביא את רשימת המתאמנים והפרטים של קביעות לאותה שעה
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) {
            // הצגת הפופאפ עם התוכן שהוחזר
            Swal.fire({
title: 'פירוט מתאמנים לשעה\n\n' + time,
                html: xhr.responseText, // התוכן של הפופאפ הוא התשובה מהשרת
                showCloseButton: true,
                showCancelButton: false,
                focusConfirm: false
            });
        } else {
            Swal.fire('שגיאה', 'לא ניתן להציג את הפרטים.', 'error');
        }
    };
    xhr.send('action=get_appointment_details&date=' + date + '&time=' + time);
}

</script>

<style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
        }
        h2 {
            color: #333;
        }
        form {
            background: #fff;
            padding: 20px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input[type="date"], input[type="number"], select {
            width: 100%;
            padding: 8px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        input[type="submit"] {
            background: #5cb85c;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #4cae4c;
        }
    .appointments-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); 
        gap: 20px;
    }

    .appointment-card {
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 15px;
        background-color: #fff;
    }

    .appointment-card h3 {
        margin-top: 0;
    }

    .appointment-card ul {
        list-style-type: none;
        padding: 0;
    }

    .appointment-card li {
        margin-bottom: 10px;
    }

    .appointment-card button {
        background-color: #4CAF50;
        color: #fff;
        border: none;
        padding: 5px 10px;
        cursor: pointer;
        border-radius: 4px;
    }

    .appointment-card button:hover {
        background-color: #45a049;
    }
</style>




    <link href='https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js'></script>
    
    <script>
    document.getElementById('user_id').addEventListener('change', function() {
        var userId = this.value;
        var trainingType = this.options[this.selectedIndex].dataset.trainingType;

        // שליחת בקשה AJAX לקבלת תאריכים
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                // ניקוי התאריכים הקודמים
                var dateSelect = document.getElementById('training_date');
                dateSelect.innerHTML = '<option value="">בחר תאריך</option>';
                dateSelect.innerHTML += xhr.responseText; // הוספת התאריכים החדשים
            }
        };
        xhr.send('action=get_training_dates&user_id=' + userId + '&training_type=' + trainingType);
    });

    document.getElementById('training_date').addEventListener('change', function() {
        var selectedDate = this.value;
        var trainingType = document.getElementById('user_id').options[document.getElementById('user_id').selectedIndex].dataset.trainingType;

        // שליחת בקשה AJAX לקבלת שעות
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                // ניקוי השעות הקודמות
                var timeSelect = document.getElementById('training_time');
                timeSelect.innerHTML = '<option value="">בחר שעה</option>';
                timeSelect.innerHTML += xhr.responseText; // הוספת השעות החדשות
            }
        };
        xhr.send('action=get_training_times&date=' + selectedDate + '&training_type=' + trainingType);
    });

    function deleteAppointment(appointmentId) {
        if (confirm('האם אתה בטוח שאתה רוצה למחוק את הקביעה?')) {
            // שליחת בקשת AJAX למחיקת הקביעה
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    Swal.fire('הקביעה נמחקה בהצלחה!');
                    location.reload(); // רענון הדף לאחר המחיקה
                } else {
                    Swal.fire('שגיאה במחיקת הקביעה.');
                }
            };
            xhr.send('action=delete_appointment&appointment_id=' + appointmentId);
        }
    }
    </script>
    <?php
}
// הפונקציה לשורטקוד
function az_appointment_calendar_page_shortcode() {
    ob_start();
    az_appointment_calendar_page();
    return ob_get_clean();
}

// רישום השורטקוד
add_shortcode('az_set_appointments', 'az_appointment_calendar_page_shortcode');





// פונקציה לטעינת תאריכים זמינים בהתאם לסוג האימון והמנוי
function get_training_dates() {
    global $wpdb;
    $hours_table = $wpdb->prefix . 'az_training_hours';
    $users_table = $wpdb->prefix . 'az_users';

    $training_type = sanitize_text_field($_POST['training_type']);
    $user_id = intval($_POST['user_id']);

    // קבלת תאריך הסיום של המנוי של המשתמש הנבחר
    $end_date = $wpdb->get_var($wpdb->prepare("SELECT end_date FROM $users_table WHERE id = %d", $user_id));

    // קבלת התאריכים הזמינים בהתאם לסוג האימון ולתאריך הסיום של המנוי
    $dates = $wpdb->get_results($wpdb->prepare("
        SELECT DISTINCT training_date 
        FROM $hours_table 
        WHERE training_type = %s 
        AND training_date <= %s 
        AND training_date >= CURDATE()  
        AND current_participants < max_participants", 
        $training_type, $end_date));

    if ($dates) {
        foreach ($dates as $date) {
            echo '<option value="' . esc_attr($date->training_date) . '">' . esc_html($date->training_date) . '</option>';
        }
    } else {
        echo '<option value="">אין תאריכים זמינים</option>';
    }

    wp_die(); // עצירת הביצוע של ה-AJAX
}
add_action('wp_ajax_get_training_dates', 'get_training_dates');
add_action('wp_ajax_nopriv_get_training_dates', 'get_training_dates');

// פונקציה לטעינת שעות זמינות עבור תאריך וסוג אימון
function get_training_times() {
    global $wpdb;
    $hours_table = $wpdb->prefix . 'az_training_hours';

    $training_type = sanitize_text_field($_POST['training_type']);
    $training_date = sanitize_text_field($_POST['date']);

    // קבלת השעות הזמינות בהתאם לסוג האימון ותאריך האימון
    $times = $wpdb->get_results($wpdb->prepare("
        SELECT DISTINCT training_time 
        FROM $hours_table 
        WHERE training_type = %s 
        AND training_date = %s 
        AND current_participants < max_participants", 
        $training_type, $training_date));

    if ($times) {
        foreach ($times as $time) {
            echo '<option value="' . esc_attr($time->training_time) . '">' . esc_html($time->training_time) . '</option>';
        }
    } else {
        echo '<option value="">אין שעות זמינות</option>';
    }

    wp_die(); // עצירת הביצוע של ה-AJAX
}
add_action('wp_ajax_get_training_times', 'get_training_times');
add_action('wp_ajax_nopriv_get_training_times', 'get_training_times');


// פונקציה למחיקת קביעה
add_action('wp_ajax_delete_appointment', 'delete_appointment');
function delete_appointment() {
    global $wpdb;

    // קבל את מזהה הקביעה
    $appointment_id = intval($_POST['appointment_id']);
    
    // שליפת פרטי הקביעה מהטבלה של הקביעות
    $appointment = $wpdb->get_row($wpdb->prepare("SELECT user_id, training_date, training_time FROM {$wpdb->prefix}az_appointments_users WHERE id = %d", $appointment_id));

    if ($appointment) {
        // שליפת פרטי השעות לעדכון מספר המשתתפים
        $training_type = $wpdb->get_var($wpdb->prepare("SELECT training_type FROM {$wpdb->prefix}az_training_hours WHERE training_date = %s AND training_time = %s", $appointment->training_date, $appointment->training_time));
        
        // עדכון מספר המשתתפים הנוכחיים
        $current_participants = $wpdb->get_var($wpdb->prepare("SELECT current_participants FROM {$wpdb->prefix}az_training_hours WHERE training_date = %s AND training_time = %s", $appointment->training_date, $appointment->training_time));
        
        // מחיקת הקביעה
        $wpdb->delete("{$wpdb->prefix}az_appointments_users", array('id' => $appointment_id));

        // עדכון מספר המשתתפים בטבלה
        $wpdb->update(
            "{$wpdb->prefix}az_training_hours",
            array('current_participants' => $current_participants - 1),
            array(
                'training_date' => $appointment->training_date,
                'training_time' => $appointment->training_time
            )
        );

        echo 'success';
    } else {
        echo 'error';
    }

    wp_die();
}

// פונקציה לבדוק וליצור את הטבלה az_appointments_users
function create_appointments_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'az_appointments_users';
    
    // SQL ליצירת הטבלה אם היא לא קיימת
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        training_date date NOT NULL,
        training_time time NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // ביצוע השאילתה
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// הוק של WordPress כדי לוודא שהטבלה נוצרה כשמתקינים את התוסף
add_action('plugins_loaded', 'create_appointments_table');

function get_appointment_details() {
    global $wpdb;
    
    $date = sanitize_text_field($_POST['date']);
    $time = sanitize_text_field($_POST['time']);
    
    $appointments = $wpdb->get_results($wpdb->prepare("
        SELECT a.id, u.full_name, u.phone, t.training_type, a.training_time 
        FROM {$wpdb->prefix}az_appointments_users a
        JOIN {$wpdb->prefix}az_users u ON a.user_id = u.id
        JOIN {$wpdb->prefix}az_training_hours t ON t.training_date = a.training_date AND t.training_time = a.training_time
        WHERE a.training_date = %s AND a.training_time = %s", 
        $date, $time
    ));
    
    if ($appointments) {
        echo '<table style="width: 100%"><tr><th>שם</th><th>סוג</th><th>פעולה</th><th>תזכורת</th></tr>';
        foreach ($appointments as $appointment) {
            echo '<tr>';
            echo '<td>' . esc_html($appointment->full_name) . '</td>';
            echo '<td>' . esc_html($appointment->training_type) . '</td>';
            echo '<td><button onclick="deleteAppointment(' . esc_js($appointment->id) . ')">מחק</button></td>';
            echo '<td><a href="https://wa.me/+972' . esc_html($appointment->phone) . '?text=' . urlencode("שלום " . esc_html($appointment->full_name) . ", זה תזכורת לתור שלך היום בשעה " . esc_html($appointment->training_time) . ". אנחנו מחכים לראותך!") . '" target="_blank"><button>שלח</button></a></td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo 'אין מתאמנים לשעה זו.';
    }
    
    wp_die(); // לעצור את AJAX
}

add_action('wp_ajax_get_appointment_details', 'get_appointment_details');
add_action('wp_ajax_nopriv_get_appointment_details', 'get_appointment_details');



?>
