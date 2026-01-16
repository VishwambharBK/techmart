<?php
require_once '../config/database.php';
require_once 'includes/admin_auth.php';

$sql = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$result = $conn->query($sql);

// Handle admin response submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_response'])) {
    $message_id = $_POST['message_id'];
    $admin_response = $_POST['admin_response'];
    
    $update_sql = "UPDATE contact_messages SET admin_response = ?, response_date = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param('si', $admin_response, $message_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Response submitted successfully!';
    } else {
        $_SESSION['error'] = 'Error submitting response.';
    }
    
    header('Location: contact_messages.php');
    exit();
}

include 'includes/header.php';
?>

<div class="flex">
    <?php include 'includes/admin_sidebar.php'; ?>
    
    <div class="flex-1 p-4 md:p-6 max-w-full overflow-hidden">
        <div class="bg-white rounded-lg shadow-md p-4 md:p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Contact Messages</h1>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full divide-y divide-gray-200 table-fixed">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($row['id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($row['subject']); ?></td>
                                <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars(substr($row['message'], 0, 50)) . '...'; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($row['admin_response']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Answered</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <button onclick="openModal('messageModal<?php echo $row['id']; ?>')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md text-sm">
                                        View/Respond
                                    </button>
                                </td>
                            </tr>

                            <!-- Modal for each message -->
                            <div id="messageModal<?php echo $row['id']; ?>" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
                                <div class="relative top-10 mx-auto p-4 md:p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-lg bg-white max-h-[90vh] overflow-y-auto">
                                    <div class="flex flex-col">
                                        <div class="flex justify-between items-center pb-3">
                                            <h3 class="text-xl font-semibold text-gray-900">Message from <?php echo htmlspecialchars($row['name']); ?></h3>
                                            <button onclick="closeModal('messageModal<?php echo $row['id']; ?>')" class="text-gray-400 hover:text-gray-500">
                                                <span class="text-2xl">&times;</span>
                                            </button>
                                        </div>
                                        <div class="mt-4">
                                            <div class="mb-4">
                                                <p class="text-sm text-gray-500">Subject: <?php echo htmlspecialchars($row['subject']); ?></p>
                                                <p class="text-sm text-gray-500">Sent on: <?php echo date('F j, Y H:i', strtotime($row['created_at'])); ?></p>
                                            </div>
                                            <div class="mb-4">
                                                <h4 class="font-medium text-gray-900">Message:</h4>
                                                <p class="mt-2 text-gray-600"><?php echo nl2br(htmlspecialchars($row['message'])); ?></p>
                                            </div>
                                            <?php if ($row['admin_response']): ?>
                                                <div class="mb-4">
                                                    <h4 class="font-medium text-gray-900">Admin Response:</h4>
                                                    <p class="mt-2 text-gray-600"><?php echo nl2br(htmlspecialchars($row['admin_response'])); ?></p>
                                                    <p class="text-sm text-gray-500 mt-1">Responded on: <?php echo date('F j, Y H:i', strtotime($row['response_date'])); ?></p>
                                                </div>
                                            <?php endif; ?>
                                            <form method="POST" class="mt-4">
                                                <input type="hidden" name="message_id" value="<?php echo $row['id']; ?>">
                                                <div class="mb-4">
                                                    <label for="admin_response<?php echo $row['id']; ?>" class="block text-sm font-medium text-gray-700">Your Response</label>
                                                    <textarea id="admin_response<?php echo $row['id']; ?>" name="admin_response" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"><?php echo htmlspecialchars($row['admin_response'] ?? ''); ?></textarea>
                                                </div>
                                                <div class="flex justify-end">
                                                    <button type="submit" name="submit_response" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md text-sm">Submit Response</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}
</script>