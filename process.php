<?php
include 'db_connection.php';

// ADD new record
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $student_id = $_POST['student_id'];
    $fullname = $_POST['fullname'];
    $date = date('Y-m-d');
    $login_time = date('H:i:s');

    // Insert to students table if not exists
    $check_student = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
    $check_student->bind_param("s", $student_id);
    $check_student->execute();
    $result = $check_student->get_result();

    if ($result->num_rows == 0) {
        $insert_student = $conn->prepare("INSERT INTO students (student_id, fullname) VALUES (?, ?)");
        $insert_student->bind_param("ss", $student_id, $fullname);
        $insert_student->execute();
    }

    // Insert to activity table
    $library_id = uniqid("LIB_");
    $insert_activity = $conn->prepare("INSERT INTO activity (library_id, student_id, fullname, login_time, date) VALUES (?, ?, ?, ?, ?)");
    $insert_activity->bind_param("sssss", $library_id, $student_id, $fullname, $login_time, $date);
    $insert_activity->execute();

    echo "success";
    exit;
}

// FETCH data for table display
if (isset($_GET['action']) && $_GET['action'] === 'fetch') {
    $query = "SELECT * FROM activity ORDER BY date DESC, login_time DESC";
    $result = $conn->query($query);
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    echo json_encode($rows);
    exit;
}

// UPDATE record (edit fullname, time, etc.)
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $library_id = $_POST['library_id'];
    $fullname = $_POST['fullname'];

    $update = $conn->prepare("UPDATE activity SET fullname = ? WHERE library_id = ?");
    $update->bind_param("ss", $fullname, $library_id);
    $update->execute();

    echo "updated";
    exit;
}

// DELETE record
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $library_id = $_POST['library_id'];

    $delete = $conn->prepare("DELETE FROM activity WHERE library_id = ?");
    $delete->bind_param("s", $library_id);
    $delete->execute();

    echo "deleted";
    exit;
}

// LOGOUT student and calculate minutes stayed
if (isset($_POST['action']) && $_POST['action'] === 'logout') {
    $library_id = $_POST['library_id'];
    $logout_time = date('H:i:s');

    // Get login time
    $stmt = $conn->prepare("SELECT login_time FROM activity WHERE library_id = ?");
    $stmt->bind_param("s", $library_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row) {
        $login_time = $row['login_time'];
        $duration = (strtotime($logout_time) - strtotime($login_time)) / 60; // in minutes
        $duration = round($duration, 1);

        $update = $conn->prepare("UPDATE activity SET logout_time = ?, mins = ? WHERE library_id = ?");
        $update->bind_param("sds", $logout_time, $duration, $library_id);
        $update->execute();

        echo "loggedout";
    } else {
        echo "error";
    }

    exit;
}
?>
