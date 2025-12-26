




<?php
//note: We used this code inside wordpress in a snippet which will manage links between react and wordpress

function malak_register_login_api() {
    register_rest_route(
        'malak/v1',
        '/login',
        array(
            'methods'             => 'POST',
            'callback'            => 'malak_login_user',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_login_api');

function malak_login_user($request) {
    global $wpdb;

    // קבלת פרטי התחברות
    $phone    = sanitize_text_field($request['phone']);
    $password = $request['password'];

    // בדיקת קיום המשתמש
    $user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}az_users WHERE phone = %s",
            $phone
        )
    );

    if (!$user) {
        return new WP_Error('invalid_user', 'מספר הטלפון לא נמצא', array('status' => 401));
    }

    // אימות סיסמה
    if (!wp_check_password($password, $user->password)) {
        return new WP_Error('invalid_password', 'סיסמה שגויה', array('status' => 401));
    }

    // החזרת פרטי משתמש לאחר התחברות מוצלחת
    return rest_ensure_response(array(
        'id'        => $user->id,
        'full_name' => $user->full_name,
		'end_date' => $user->end_date,
		'training_type' => $user->training_type,
		'training_days' => $user->training_days,
        'message'   => 'התחברות מוצלחת',
    ));
}
function malak_register_user_api() {
    register_rest_route(
        'malak/v1',
        '/user/(?P<id>\d+)', // קריאה לפי ID
        array(
            'methods'             => 'GET',
            'callback'            => 'malak_get_user_data',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_user_api');

function malak_get_user_data($request) {
    global $wpdb;

    $user_id = intval($request['id']);

    // שליפת הנתונים מהדאטאבייס
    $user = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM {$wpdb->prefix}az_users WHERE id = %d", $user_id)
    );

    if (!$user) {
        return new WP_Error('invalid_user', 'משתמש לא נמצא', array('status' => 404));
    }

    // החזרת הנתונים כתגובה
    return rest_ensure_response(array(
        'id'            => $user->id,
        'full_name'     => $user->full_name,
        'phone'         => $user->phone,
        'end_date'      => $user->end_date,
        'training_type' => $user->training_type,
		'training_days' => $user->training_days,

    ));
}

function malak_register_training_hours_api() {
    register_rest_route(
        'malak/v1',
        '/training-hours',
        array(
            'methods'             => 'GET',
            'callback'            => 'malak_get_training_hours',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_training_hours_api');

function malak_get_training_hours($request) {
    global $wpdb;

    // קבלת כל שעות האימונים
    $results = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}az_training_hours"
    );

    // החזרת הנתונים כתגובה
    return rest_ensure_response($results);
}
function malak_register_booking_api() {
    register_rest_route(
        'malak/v1',
        '/book-appointment',
        array(
            'methods'             => 'POST',
            'callback'            => 'malak_book_appointment',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_booking_api');
function malak_book_appointment($request) {
    global $wpdb;

    $user_id        = intval($request['user_id']);
    $training_date  = sanitize_text_field($request['training_date']);
    $training_time  = sanitize_text_field($request['training_time']);

    // התחלת טרנזקציה
    $wpdb->query('START TRANSACTION');

    // בדיקה אם כבר קיימת קביעה לאותו תאריך ושעה
    $existing_appointment = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}az_appointments_users 
             WHERE user_id = %d AND training_date = %s AND training_time = %s FOR UPDATE",
            $user_id, $training_date, $training_time
        )
    );

    if ($existing_appointment > 0) {
        $wpdb->query('ROLLBACK'); // ביטול טרנזקציה
        return new WP_Error('appointment_exists', 'כבר קבעת תור לאימון בתאריך ובשעה הזו', array('status' => 400));
    }

    // בדיקה האם מספר המשתתפים המרבי כבר הושג
    $training_details = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT max_participants, current_participants 
             FROM {$wpdb->prefix}az_training_hours 
             WHERE training_date = %s AND training_time = %s FOR UPDATE",
            $training_date, $training_time
        )
    );

    if ($training_details) {
        if ($training_details->current_participants >= $training_details->max_participants) {
            $wpdb->query('ROLLBACK'); // ביטול טרנזקציה
            return new WP_Error('max_participants_reached', 'מספר המשתתפים המרבי לאימון זה הושג', array('status' => 400));
        }
    } else {
        $wpdb->query('ROLLBACK'); // ביטול טרנזקציה
        return new WP_Error('training_not_found', 'לא נמצא אימון בתאריך ובשעה האלו', array('status' => 404));
    }

    // הוספת התור בטבלת wp_az_appointments_users
    $wpdb->insert(
        "{$wpdb->prefix}az_appointments_users",
        array(
            'user_id'        => $user_id,
            'training_date'  => $training_date,
            'training_time'  => $training_time,
        )
    );

    // עדכון מספר המשתתפים הנוכחי
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$wpdb->prefix}az_training_hours
             SET current_participants = current_participants + 1
             WHERE training_date = %s AND training_time = %s",
            $training_date, $training_time
        )
    );

    // סיום טרנזקציה
    $wpdb->query('COMMIT');
	 // שליפת שם המשתמש מתוך wp_az_users
    $user_name = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT full_name FROM {$wpdb->prefix}az_users WHERE id = %d",
            $user_id
        )
    );

    // אם לא נמצא שם משתמש, נשתמש בברירת מחדל
    if (!$user_name) {
        $user_name = 'משתמש לא ידוע';
    }
	
    // שליחת מייל
    $to = 'amrzhwh1998@gmail.com';
    $subject = "נקבע אימון חדש - $user_name";
    $message = "האימון נקבע בהצלחה עבור המתאמן $user_name בתאריך $training_date ובשעה $training_time.";
    $headers = array('From: malak@pilates-house.net');
 

    wp_mail($to, $subject, $message, $headers);

    return rest_ensure_response(array('success' => true));
}



/*
function malak_register_update_training_participants_api() {
    register_rest_route(
        'malak/v1',
        '/update-training-participants',
        array(
            'methods'             => 'POST',
            'callback'            => 'malak_update_training_participants',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_update_training_participants_api');

function malak_update_training_participants($request) {
    global $wpdb;

    $training_id = intval($request['training_id']);

    // עדכון מספר המשתתפים בטבלת wp_az_training_hours
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$wpdb->prefix}az_training_hours
            SET current_participants = current_participants + 1
            WHERE id = %d",
            $training_id
        )
    );

    // החזרת הצלחה
    return rest_ensure_response(array('success' => true));
}
*/
function malak_register_user_appointments_api() {
    register_rest_route(
        'malak/v1',
        '/user-appointments/(?P<id>\d+)', // קריאה לפי ID
        array(
            'methods'             => 'GET',
            'callback'            => 'malak_get_user_appointments',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_user_appointments_api');

function malak_get_user_appointments($request) {
    global $wpdb;

    $user_id = intval($request['id']);

    // ספירת מספר הקביעות של המשתמש
    $appointments = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}az_appointments_users WHERE user_id = %d",
            $user_id
        )
    );

    // החזרת כמות הקביעות כתגובה
    return rest_ensure_response(array(
        'appointments_count' => $appointments
    ));
}


function malak_register_user_appointments_list_api() {
    register_rest_route(
        'malak/v1',
        '/user-appointments-list/(?P<id>\d+)', // קריאה לפי ID
        array(
            'methods'             => 'GET',
            'callback'            => 'malak_get_user_appointments_list',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_user_appointments_list_api');

function malak_get_user_appointments_list($request) {
    global $wpdb;

    $user_id = intval($request['id']);

    // שליפת הקביעות של המשתמש
    $appointments = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT training_date, training_time 
             FROM {$wpdb->prefix}az_appointments_users 
             WHERE user_id = %d 
             ORDER BY training_date, training_time",
            $user_id
        )
    );

    // החזרת הנתונים כתגובה
    return rest_ensure_response($appointments);
}





function malak_register_delete_appointment_api() {
    register_rest_route(
        'malak/v1',
        '/delete-appointment',
        array(
            'methods'             => 'POST',
            'callback'            => 'malak_delete_appointment',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_delete_appointment_api');

function malak_delete_appointment($request) {
    global $wpdb;

    $user_id        = intval($request['user_id']);
    $training_date  = sanitize_text_field($request['training_date']);
    $training_time  = sanitize_text_field($request['training_time']);

    // מחיקת קביעה מהטבלה wp_az_appointments_users
    $wpdb->delete(
        "{$wpdb->prefix}az_appointments_users",
        array(
            'user_id'        => $user_id,
            'training_date'  => $training_date,
            'training_time'  => $training_time,
        )
    );

    // עדכון מספר המשתתפים בטבלת wp_az_training_hours
    $training = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}az_training_hours WHERE training_date = %s AND training_time = %s",
            $training_date, $training_time
        )
    );

    if ($training) {
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->prefix}az_training_hours
                SET current_participants = current_participants - 1
                WHERE id = %d",
                $training->id
            )
        );
    }

    // שליפת שם המשתמש מתוך wp_az_users
    $user_name = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT full_name FROM {$wpdb->prefix}az_users WHERE id = %d",
            $user_id
        )
    );

    // אם לא נמצא שם משתמש, נשתמש בברירת מחדל
    if (!$user_name) {
        $user_name = 'משתמש לא ידוע';
    }

    // שליפת שם המאמן (דוגמה, יש להתאים לפי מבנה הטבלאות שלך)
    $trainer_name = "שם המאמן"; // תחליף בשאילתה מתאימה אם שם המאמן מאוחסן בבסיס הנתונים

    // שליחת מייל על ביטול התור
    $to = 'amrzhwh1998@gmail.com';
    $subject = "בוטל אימון - $user_name";
    $message = "האימון עבור המתאמן $user_name בתאריך $training_date ובשעה $training_time בוטל.";
    $headers = array('From: malak@pilates-house.net');

    wp_mail($to, $subject, $message, $headers);

    // החזרת הצלחה
    return rest_ensure_response(array('success' => true));
}

// שינוי שם השולח למיילים
add_filter('wp_mail_from_name', function($name) {
    return 'Pilates House';
});

function malak_delete_old_appointments() {
    global $wpdb;

    // קבלת כל המשתמשים
    $users = $wpdb->get_results("SELECT id, start_date FROM {$wpdb->prefix}az_users");

    foreach ($users as $user) {
        // מחיקת כל הקביעות לפני start_date של המשתמש
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}az_appointments_users WHERE user_id = %d AND training_date < %s",
                $user->id, $user->start_date
            )
        );
    }

    return rest_ensure_response(array('success' => true));
}

function malak_register_delete_old_appointments_api() {
    register_rest_route(
        'malak/v1',
        '/delete-old-appointments',
        array(
            'methods'             => 'POST',
            'callback'            => 'malak_delete_old_appointments',
            'permission_callback' => '__return_true', // כל אחד יכול לגשת
        )
    );
}
add_action('rest_api_init', 'malak_register_delete_old_appointments_api');


/**************************************/




