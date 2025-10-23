<?php
include 'db_connection.php';

// ✅ Count total students safely
$totalLoggedIn = 0;
$totalQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM activity");
if ($totalQuery) {
  $row = mysqli_fetch_assoc($totalQuery);
  $totalLoggedIn = isset($row['total']) ? (int)$row['total'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Library Activity</title>
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: #f8f6f2;
  display: flex;
  justify-content: center;
  padding: 20px;
  gap: 20px;
}
.container {
  display: flex;
  background: #fff9f3;
  border: 2px solid #c19a6b;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.form-section {
  width: 320px;
  border-right: 2px solid #c19a6b;
  padding-right: 20px;
}
.form-section h2 {
  text-align: center;
}
.form-section label {
  display: block;
  margin-top: 10px;
  font-weight: bold;
}
.form-section input {
  width: 100%;
  padding: 8px;
  border: 1px solid #c19a6b;
  border-radius: 5px;
  margin-top: 5px;
}
.form-section button {
  margin-top: 15px;
  width: 100%;
  background: #c19a6b;
  border: none;
  color: white;
  padding: 10px;
  border-radius: 5px;
  cursor: pointer;
  font-weight: bold;
}
.form-section button:hover { background: #a6794b; }
.table-container { width: 850px; padding-left: 20px; }
.table-container h2 { text-align: center; }
table {
  width: 100%;
  border-collapse: collapse;
  text-align: center;
}
th, td {
  border: 1px solid #c19a6b;
  padding: 8px;
}
th { background: #fff3e0; }
.stats {
  margin-top: 20px;
  border: 2px solid #c19a6b;
  border-radius: 10px;
  padding: 10px;
}
.stats p { font-weight: bold; margin: 8px 0; }
.action-btn {
  cursor: pointer;
  border: none;
  background: none;
  font-size: 18px;
}
.action-btn:hover { color: red; }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container">
  <div class="form-section">
    <h2>STUDENT LIBRARY ACTIVITY</h2>
    <form id="logForm">
      <label>School ID:</label>
      <input type="text" id="student_id" required>
      <label>Full Name:</label>
      <input type="text" id="fullname" required>
      <label>Date:</label>
      <input type="date" id="date" value="<?php echo date('Y-m-d'); ?>" required>
      <label>Time:</label>
      <input type="time" id="time" value="<?php echo date('H:i'); ?>" required>
      <button type="submit">Log In</button>
    </form>
  </div>

  <div class="table-container">
    <h2>Library Records</h2>
    <table id="studentTable">
      <thead>
        <tr>
          <th>Library ID</th>
          <th>Student ID</th>
          <th>Full Name</th>
          <th>Login</th>
          <th>Logout</th>
          <th>Date</th>
          <th>(Mins)</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>

    <div class="stats">
      <p>Total Logged-in Students: <span id="totalLogged"><?php echo $totalLoggedIn > 0 ? $totalLoggedIn : 0; ?></span></p>
    </div>
  </div>
</div>

<script>
// ✅ Load table from database
function loadTable() {
  $.getJSON("process.php", { action: "fetch" }, function(data) {
    const tbody = $("#studentTable tbody");
    tbody.empty();

    if (data.length === 0) {
      tbody.append("<tr><td colspan='8'>No records found</td></tr>");
      $("#totalLogged").text(0);
      return;
    }

    data.forEach(row => {
      tbody.append(`
        <tr data-id="${row.library_id}">
          <td>${row.library_id}</td>
          <td contenteditable="false" class="editable">${row.student_id}</td>
          <td contenteditable="false" class="editable">${row.fullname}</td>
          <td contenteditable="false" class="editable">${row.login_time || ''}</td>
          <td contenteditable="false" class="editable">${row.logout_time || ''}</td>
          <td contenteditable="false" class="editable">${row.date}</td>
          <td contenteditable="false" class="editable">${row.mins || ''}</td>
          <td>
            <button class="action-btn edit-btn" data-id="${row.library_id}">✏️</button>
            <button class="action-btn save-btn" data-id="${row.library_id}" style="display:none;">💾</button>
            <button class="action-btn delete-btn" data-id="${row.library_id}">🗑</button>
          </td>
        </tr>
      `);
    });

    // ✅ Update total count dynamically
    $("#totalLogged").text(data.length);
  });
}

// ✅ Add new student log
$("#logForm").on("submit", function(e) {
  e.preventDefault();
  const data = {
    action: "add",
    student_id: $("#student_id").val(),
    fullname: $("#fullname").val()
  };

  $.post("process.php", data, function(response) {
    if (response === "success") {
      alert("Log added!");
      loadTable();
      $("#logForm")[0].reset();
    } else {
      alert("Error: " + response);
    }
  });
});

// ✅ Delete record
$(document).on("click", ".delete-btn", function() {
  const id = $(this).data("id");
  if (!confirm("Are you sure you want to delete this record?")) return;

  $.post("process.php", { action: "delete", library_id: id }, function(response) {
    if (response === "deleted") {
      alert("Record deleted successfully!");
      loadTable();
    } else {
      alert("Failed to delete!");
    }
  });
});

// ✅ Enable editing for whole row
$(document).on("click", ".edit-btn", function() {
  const id = $(this).data("id");
  const row = $(`tr[data-id='${id}']`);

  // Disable all others first
  $("#studentTable tbody tr").each(function() {
    $(this).find(".editable").attr("contenteditable", "false").css("background-color", "");
    $(this).find(".edit-btn").show();
    $(this).find(".save-btn").hide();
  });

  // Enable this row
  row.find(".editable").attr("contenteditable", "true").css("background-color", "#fff3e0");
  row.find(".edit-btn").hide();
  row.find(".save-btn").show();
});

// ✅ Save edited row
$(document).on("click", ".save-btn", function() {
  const id = $(this).data("id");
  const row = $(`tr[data-id='${id}']`);
  const cells = row.find(".editable");

  const updatedData = {
    action: "updateRow",
    library_id: id,
    student_id: $(cells[0]).text().trim(),
    fullname: $(cells[1]).text().trim(),
    login_time: $(cells[2]).text().trim(),
    logout_time: $(cells[3]).text().trim(),
    date: $(cells[4]).text().trim(),
    mins: $(cells[5]).text().trim()
  };

  $.post("process.php", updatedData, function(response) {
    if (response === "updated") {
      alert("Row updated successfully!");
      row.find(".editable").attr("contenteditable", "false").css("background-color", "");
      row.find(".edit-btn").show();
      row.find(".save-btn").hide();
    } else {
      alert("Failed to update!");
    }
  });
});

$(document).ready(() => loadTable());
</script>
</body>
</html>
