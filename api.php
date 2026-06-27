<?php
// api.php - Task Management REST API (JSON endpoint)

header('Content-Type: application/json');

require_once __DIR__ . '/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_tasks':
        try {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? 'all';
            $priority = $_GET['priority'] ?? 'all';
            $category = $_GET['category'] ?? 'all';

            $query = "SELECT * FROM tasks WHERE user_id = :user_id";
            $params = [':user_id' => $userId];

            if (!empty($search)) {
                $query .= " AND (title LIKE :search OR description LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }

            if ($status !== 'all') {
                $query .= " AND status = :status";
                $params[':status'] = $status;
            }

            if ($priority !== 'all') {
                $query .= " AND priority = :priority";
                $params[':priority'] = $priority;
            }

            if ($category !== 'all' && !empty($category)) {
                $query .= " AND category = :category";
                $params[':category'] = $category;
            }

            // Order by status (pending & in_progress first), then by due_date, then created_at
            $query .= " ORDER BY CASE WHEN status = 'completed' THEN 2 ELSE 1 END, due_date ASC, created_at DESC";

            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $tasks = $stmt->fetchAll();

            // Fetch distinct categories for the filter dropdown
            $catStmt = $db->prepare("SELECT DISTINCT category FROM tasks WHERE user_id = ? AND category IS NOT NULL AND category != ''");
            $catStmt->execute([$userId]);
            $categories = array_column($catStmt->fetchAll(), 'category');

            echo json_encode([
                'success' => true,
                'tasks' => $tasks,
                'categories' => $categories
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'create_task':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        // Get post parameters
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        $status = $_POST['status'] ?? 'pending';
        $category = trim($_POST['category'] ?? 'General');
        $dueDate = $_POST['due_date'] ?? null;

        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'Task title is required.']);
            exit;
        }

        if (empty($category)) {
            $category = 'General';
        }

        if (empty($dueDate)) {
            $dueDate = null;
        }

        try {
            $stmt = $db->prepare("
                INSERT INTO tasks (user_id, title, description, priority, status, category, due_date)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $title, $description, $priority, $status, $category, $dueDate]);

            echo json_encode(['success' => true, 'message' => 'Task created successfully.', 'task_id' => $db->lastInsertId()]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_task':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Task ID is required.']);
            exit;
        }

        try {
            // Verify ownership
            $stmt = $db->prepare("SELECT id FROM tasks WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. You do not own this task.']);
                exit;
            }

            // Build dynamic update
            $fields = [];
            $params = [];

            if (isset($_POST['title'])) {
                $fields[] = "title = ?";
                $params[] = trim($_POST['title']);
            }
            if (isset($_POST['description'])) {
                $fields[] = "description = ?";
                $params[] = trim($_POST['description']);
            }
            if (isset($_POST['priority'])) {
                $fields[] = "priority = ?";
                $params[] = $_POST['priority'];
            }
            if (isset($_POST['status'])) {
                $fields[] = "status = ?";
                $params[] = $_POST['status'];
            }
            if (isset($_POST['category'])) {
                $fields[] = "category = ?";
                $params[] = empty(trim($_POST['category'])) ? 'General' : trim($_POST['category']);
            }
            if (isset($_POST['due_date'])) {
                $fields[] = "due_date = ?";
                $params[] = empty($_POST['due_date']) ? null : $_POST['due_date'];
            }

            if (empty($fields)) {
                echo json_encode(['success' => false, 'message' => 'No fields to update.']);
                exit;
            }

            // Add ID and UserID to params for WHERE clause
            $params[] = $id;
            $params[] = $userId;

            $query = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute($params);

            echo json_encode(['success' => true, 'message' => 'Task updated successfully.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_task':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Task ID is required.']);
            exit;
        }

        try {
            // Verify ownership
            $stmt = $db->prepare("SELECT id FROM tasks WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            if (!$stmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. You do not own this task.']);
                exit;
            }

            $deleteStmt = $db->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
            $deleteStmt->execute([$id, $userId]);

            echo json_encode(['success' => true, 'message' => 'Task deleted successfully.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_stats':
        try {
            $stats = [];

            // Total tasks
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ?");
            $stmt->execute([$userId]);
            $stats['total'] = (int)$stmt->fetchColumn();

            // Completed tasks
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'completed'");
            $stmt->execute([$userId]);
            $stats['completed'] = (int)$stmt->fetchColumn();

            // Pending tasks
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$userId]);
            $stats['pending'] = (int)$stmt->fetchColumn();

            // In Progress tasks
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'in_progress'");
            $stmt->execute([$userId]);
            $stats['in_progress'] = (int)$stmt->fetchColumn();

            // High priority tasks
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND priority = 'high' AND status != 'completed'");
            $stmt->execute([$userId]);
            $stats['high_priority'] = (int)$stmt->fetchColumn();

            // Overdue tasks (due_date < current_date and not completed)
            $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND due_date < CURRENT_DATE() AND status != 'completed'");
            $stmt->execute([$userId]);
            $stats['overdue'] = (int)$stmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}
?>
