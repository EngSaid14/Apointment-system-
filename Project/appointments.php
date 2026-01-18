<?php
require_once 'config/db.php';

// Auth check
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$msg    = '';

// =======================
// Fetch Doctors
// =======================
$doctors = $pdo->query("
    SELECT d.id, u.full_name, s.name AS specialty
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
")->fetchAll();

// =======================
// Fetch Patients (Admin)
// =======================
$patients_list = [];
if ($role === 'admin') {
    $patients_list = $pdo->query("
        SELECT id, full_name FROM users WHERE role = 'patient'
    ")->fetchAll();
}

// =======================
// DELETE Appointment
// =======================
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    if ($role === 'admin' || $role === 'patient') {
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $msg = "Appointment deleted successfully!";
    }
}

// =======================
// EDIT Fetch
// =======================
$editAppointment = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editAppointment = $stmt->fetch();
}

// =======================
// CREATE Appointment
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {

    extract($_POST);
    $reason = trim($reason);

    // Get patient id
    if ($role === 'admin') {
        $uid = $patient_user_id;
    } else {
        $uid = $userId;
    }

    $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
    $stmt->execute([$uid]);
    $pRow = $stmt->fetch();

    if (!$pRow) {
        $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$uid]);
        $patient_id = $pdo->lastInsertId();
    } else {
        $patient_id = $pRow['id'];
    }

    if ($doctor_id && $date && $reason) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$patient_id, $doctor_id, $date, $reason]);
        $msg = "Appointment booked successfully!";
    }
}

// =======================
// UPDATE Appointment
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_appointment'])) {

    $stmt = $pdo->prepare("
        UPDATE appointments
        SET doctor_id = ?, appointment_date = ?, reason = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $_POST['doctor_id'],
        $_POST['date'],
        trim($_POST['reason']),
        $_POST['appointment_id']
    ]);

    $msg = "Appointment updated successfully!";
}

// =======================
// Status Update
// =======================
if (isset($_GET['action'], $_GET['id'])) {
    $map = [
        'cancel'   => 'cancelled',
        'confirm'  => 'confirmed',
        'complete' => 'completed'
    ];

    if (isset($map[$_GET['action']])) {
        if ($_GET['action'] === 'cancel' || $role === 'doctor') {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $stmt->execute([$map[$_GET['action']], $_GET['id']]);
            $msg = "Status updated!";
        }
    }
}

// =======================
// Fetch Appointments
// =======================
$sql = "
SELECT a.*, 
       u_doc.full_name AS doctor_name,
       u_pat.full_name AS patient_name,
       s.name AS specialty
FROM appointments a
JOIN doctors d ON a.doctor_id = d.id
JOIN users u_doc ON d.user_id = u_doc.id
JOIN specialties s ON d.specialty_id = s.id
JOIN patients p ON a.patient_id = p.id
JOIN users u_pat ON p.user_id = u_pat.id
";

if ($role === 'patient') {
    $sql .= " WHERE u_pat.id = $userId";
} elseif ($role === 'doctor') {
    $sql .= " WHERE u_doc.id = $userId";
}

$sql .= " ORDER BY a.appointment_date DESC";
$appointments = $pdo->query($sql)->fetchAll();

$pageTitle = 'Appointments';
include 'includes/header.php';
?>

<!-- ======================= UI ======================= -->

<div class="p-6">
<h2 class="text-2xl font-bold mb-4">Appointments</h2>

<?php if ($msg): ?>
<div class="bg-green-100 p-3 rounded mb-4"><?php echo $msg; ?></div>
<?php endif; ?>

<?php if ($role !== 'doctor'): ?>
<button onclick="document.getElementById('formBox').style.display='block'"
class="bg-indigo-600 text-white px-4 py-2 rounded mb-4">
<?php echo $editAppointment ? 'Edit Appointment' : 'New Appointment'; ?>
</button>
<?php endif; ?>

<div id="formBox" class="bg-white p-6 rounded shadow mb-6 <?php echo $editAppointment ? '' : 'hidden'; ?>">
<form method="POST">

<input type="hidden" name="appointment_id"
value="<?php echo $editAppointment['id'] ?? ''; ?>">

<?php if ($role === 'admin'): ?>
<select name="patient_user_id" required class="border p-2 w-full mb-3">
<option value="">Select Patient</option>
<?php foreach ($patients_list as $p): ?>
<option value="<?php echo $p['id']; ?>">
<?php echo htmlspecialchars($p['full_name']); ?>
</option>
<?php endforeach; ?>
</select>
<?php endif; ?>

<select name="doctor_id" class="border p-2 w-full mb-3">
<?php foreach ($doctors as $d): ?>
<option value="<?php echo $d['id']; ?>"
<?php if (($editAppointment['doctor_id'] ?? '') == $d['id']) echo 'selected'; ?>>
<?php echo $d['full_name'].' ('.$d['specialty'].')'; ?>
</option>
<?php endforeach; ?>
</select>

<input type="datetime-local" name="date" required
value="<?php echo $editAppointment ? date('Y-m-d\TH:i', strtotime($editAppointment['appointment_date'])) : ''; ?>"
class="border p-2 w-full mb-3">

<textarea name="reason" class="border p-2 w-full mb-3"><?php
echo $editAppointment['reason'] ?? ''; ?></textarea>

<button type="submit"
name="<?php echo $editAppointment ? 'update_appointment' : 'book_appointment'; ?>"
class="bg-green-600 text-white px-4 py-2 rounded">
<?php echo $editAppointment ? 'Update' : 'Book'; ?>
</button>

</form>
</div>

<table class="w-full bg-white rounded shadow">
<tr class="bg-gray-100">
<th class="p-3">Patient</th>
<th>Doctor</th>
<th>Specialty</th>
<th>Date</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php foreach ($appointments as $a): ?>
<tr class="border-t">
<td class="p-3"><?php echo $a['patient_name']; ?></td>
<td><?php echo $a['doctor_name']; ?></td>
<td><?php echo $a['specialty']; ?></td>
<td><?php echo date('Y-m-d H:i', strtotime($a['appointment_date'])); ?></td>
<td><?php echo ucfirst($a['status']); ?></td>
<td class="space-x-2">

<a href="?action=edit&id=<?php echo $a['id']; ?>">✏️</a>
<a href="?action=delete&id=<?php echo $a['id']; ?>"
onclick="return confirm('Delete appointment?')">🗑️</a>

<?php if ($a['status'] === 'pending'): ?>
<a href="?action=cancel&id=<?php echo $a['id']; ?>">❌</a>
<?php if ($role === 'doctor'): ?>
<a href="?action=confirm&id=<?php echo $a['id']; ?>">✅</a>
<?php endif; ?>
<?php endif; ?>

</td>
</tr>
<?php endforeach; ?>
</table>
</div>

<?php include 'includes/footer.php'; ?>
