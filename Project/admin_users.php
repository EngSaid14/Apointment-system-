<?php
require_once 'config/db.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$pageTitle = 'User Management';
$msg = '';

/* =========================
   DELETE USER
========================= */
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    if ($_GET['id'] != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $msg = "User deleted successfully!";
    } else {
        $msg = "You cannot delete your own admin account!";
    }
}

/* =========================
   FETCH USER FOR EDIT
========================= */
$editUser = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editUser = $stmt->fetch();
}

/* =========================
   UPDATE USER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $stmt = $pdo->prepare("
        UPDATE users
        SET full_name = ?, email = ?, role = ?
        WHERE id = ?
    ");
    $stmt->execute([
        trim($_POST['full_name']),
        trim($_POST['email']),
        $_POST['role'],
        $_POST['user_id']
    ]);
    $msg = "User updated successfully!";
}

/* =========================
   FETCH USERS
========================= */
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

include 'includes/header.php';
?>

<div class="p-8">

    <div class="flex justify-between items-center mb-8">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">User Management</h3>
            <p class="text-gray-500 text-sm mt-1">Manage all registered users and their roles.</p>
        </div>
        <a href="admin_add_user.php"
           class="bg-primary hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl transition shadow-lg flex items-center font-medium">
            <i class="fas fa-plus mr-2"></i> Add New User
        </a>
    </div>

    <?php if ($msg): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <!-- =========================
         EDIT FORM
    ========================= -->
    <?php if ($editUser): ?>
        <div class="bg-white p-6 rounded-xl shadow mb-8 border">
            <h4 class="text-lg font-bold mb-4">Edit User</h4>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">

                <div>
                    <label class="text-sm font-medium">Full Name</label>
                    <input type="text" name="full_name" required
                           value="<?php echo htmlspecialchars($editUser['full_name']); ?>"
                           class="w-full border rounded px-3 py-2">
                </div>

                <div>
                    <label class="text-sm font-medium">Email</label>
                    <input type="email" name="email" required
                           value="<?php echo htmlspecialchars($editUser['email']); ?>"
                           class="w-full border rounded px-3 py-2">
                </div>

                <div>
                    <label class="text-sm font-medium">Role</label>
                    <select name="role" class="w-full border rounded px-3 py-2">
                        <option value="admin"   <?php if ($editUser['role']=='admin') echo 'selected'; ?>>Admin</option>
                        <option value="doctor"  <?php if ($editUser['role']=='doctor') echo 'selected'; ?>>Doctor</option>
                        <option value="patient" <?php if ($editUser['role']=='patient') echo 'selected'; ?>>Patient</option>
                    </select>
                </div>

                <div class="flex items-end space-x-3">
                    <button type="submit" name="update_user"
                            class="bg-indigo-600 text-white px-6 py-2 rounded-lg">
                        Update
                    </button>
                    <a href="users.php"
                       class="bg-gray-100 text-gray-700 px-6 py-2 rounded-lg">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- =========================
         USERS TABLE
    ========================= -->
    <div class="bg-white rounded-2xl shadow border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50 text-xs uppercase text-gray-400">
                        <th class="px-6 py-4">ID</th>
                        <th class="px-6 py-4">Name</th>
                        <th class="px-6 py-4">Email</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4">Joined</th>
                        <th class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-xs text-gray-400">#<?php echo $u['id']; ?></td>
                            <td class="px-6 py-4 font-semibold"><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($u['email']); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                <?php echo match ($u['role']) {
                                    'admin' => 'bg-purple-100 text-purple-700',
                                    'doctor' => 'bg-blue-100 text-blue-700',
                                    'patient' => 'bg-green-100 text-green-700',
                                    default => 'bg-gray-100 text-gray-700'
                                }; ?>">
                                    <?php echo $u['role']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-400">
                                <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <!-- EDIT & DELETE ICONS (ISLA STYLE KII APPOINTMENTS) -->
                                <div class="flex items-center justify-end space-x-3">
                                    <!-- EDIT -->
                                    <a href="?action=edit&id=<?php echo $u['id']; ?>"
                                       class="text-gray-400 hover:text-indigo-500 transition"
                                       title="Edit User">
                                        <i class="fas fa-edit text-lg"></i>
                                    </a>

                                    <!-- DELETE -->
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="?action=delete&id=<?php echo $u['id']; ?>"
                                           onclick="return confirm('Are you sure you want to delete this user?');"
                                           class="text-gray-400 hover:text-red-600 transition"
                                           title="Delete User">
                                            <i class="fas fa-trash text-lg"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
