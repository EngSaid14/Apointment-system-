<?php
require_once 'config/db.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php'); // Not authorized
}

// Fetch Appointments for preview
$appointments = $pdo->query("
    SELECT a.id, u_doc.full_name AS doctor_name, p.id AS patient_id, u_pat.full_name AS patient_name,
           a.appointment_date, a.status, a.reason
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u_doc ON d.user_id = u_doc.id
    JOIN patients p ON a.patient_id = p.id
    JOIN users u_pat ON p.user_id = u_pat.id
    ORDER BY a.appointment_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Logic for CSV Export
if (isset($_POST['export_csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="appointments_report.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Doctor', 'Patient ID', 'Patient Name', 'Date', 'Status', 'Reason'));

    foreach ($appointments as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

$pageTitle = 'Reports';
include 'includes/header.php';
?>

<div class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold text-gray-800">System Reports</h2>
            <p class="text-gray-500 mt-2">Preview and download detailed hospital reports.</p>
        </div>

        <!-- CSV Export Card -->
        <div class="mb-10 grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white p-8 rounded-3xl shadow border hover:shadow-lg transition relative overflow-hidden group">
                <div class="absolute top-0 right-0 p-8 w-32 h-32 bg-green-50 rounded-bl-[100px] -mr-4 -mt-4 transition group-hover:bg-green-100"></div>

                <div class="relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-green-200 mb-6">
                        <i class="fas fa-file-csv text-2xl"></i>
                    </div>

                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Appointments Data</h3>
                    <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                        Preview all appointment records before downloading. Includes doctor, patient, status, and reason.
                    </p>

                    <form method="POST">
                        <button type="submit" name="export_csv"
                            class="w-full bg-gray-900 text-white font-semibold py-3.5 rounded-xl hover:bg-green-600 hover:shadow-lg hover:shadow-green-200 transition-all duration-300 flex items-center justify-center group-hover:translate-y-[-2px]">
                            <i class="fas fa-download mr-2"></i> Download CSV Report
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Preview Table -->
        <div class="bg-white rounded-2xl shadow border overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-4">ID</th>
                        <th class="px-6 py-4">Doctor</th>
                        <th class="px-6 py-4">Patient ID</th>
                        <th class="px-6 py-4">Patient Name</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Reason</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if(count($appointments) > 0): ?>
                        <?php foreach($appointments as $app): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 text-xs text-gray-400">#<?php echo $app['id']; ?></td>
                                <td class="px-6 py-4 font-medium"><?php echo htmlspecialchars($app['doctor_name']); ?></td>
                                <td class="px-6 py-4 text-gray-500"><?php echo $app['patient_id']; ?></td>
                                <td class="px-6 py-4 text-gray-600"><?php echo htmlspecialchars($app['patient_name']); ?></td>
                                <td class="px-6 py-4 text-gray-500 text-xs font-mono"><?php echo date('M d, Y H:i', strtotime($app['appointment_date'])); ?></td>
                                <td class="px-6 py-4">
                                    <span class="<?php 
                                        echo match(strtolower($app['status'])) {
                                            'pending' => 'bg-amber-100 text-amber-700',
                                            'confirmed' => 'bg-emerald-100 text-emerald-700',
                                            'completed' => 'bg-blue-100 text-blue-700',
                                            'cancelled' => 'bg-red-100 text-red-700',
                                            default => 'bg-gray-100 text-gray-600'
                                        };
                                    ?> px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide">
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($app['reason']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center text-gray-400">
                                No appointments found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
