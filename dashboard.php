<?php
// dashboard.php - Main dashboard view

require_once __DIR__ . '/auth.php';

// Enforce authentication
requireLogin();

$username = $_SESSION['username'];
$email = $_SESSION['email'];

// Handle logout action if requested by regular link
if (isset($_GET['logout'])) {
    logoutUser();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your tasks, filter by priority and category, and view analytics on TaskSphere.">
    <title>TaskSphere - Dashboard</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Style Sheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">
    <div class="dashboard-wrapper">
        <!-- Floating background elements -->
        <div class="bubble bubble-1"></div>
        <div class="bubble bubble-2"></div>

        <!-- Navigation Bar -->
        <header class="glass-header" id="main-header">
            <div class="header-container">
                <div class="logo">
                    <span class="logo-icon">✨</span>
                    <span class="logo-text">TaskSphere</span>
                </div>
                
                <div class="header-actions">
                    <div class="user-badge" id="user-profile-badge">
                        <span class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
                        <span class="user-name"><?php echo htmlspecialchars($username); ?></span>
                    </div>

                    <!-- Theme Toggle Button -->
                    <button class="theme-toggle-btn" id="theme-toggle-btn" aria-label="Toggle Theme">
                        <span class="theme-icon-light">☀️</span>
                        <span class="theme-icon-dark">🌙</span>
                    </button>

                    <a href="dashboard.php?logout=1" class="btn btn-outline" id="logout-btn">
                        <span>Log Out</span>
                        <span class="btn-icon">🚪</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="dashboard-main container">
            <!-- Welcome Header -->
            <section class="welcome-section">
                <h1>Hello, <span class="text-gradient"><?php echo htmlspecialchars($username); ?></span>!</h1>
                <p class="subtitle">Here's an overview of your projects and outstanding tasks.</p>
            </section>

            <!-- Stats Dashboard Grid -->
            <section class="stats-grid" id="stats-container">
                <div class="glass-card stat-card total" id="stat-total-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Tasks</span>
                        <span class="stat-icon">📋</span>
                    </div>
                    <div class="stat-value" id="stat-total-value">0</div>
                    <div class="stat-footer">Tasks created</div>
                </div>

                <div class="glass-card stat-card pending" id="stat-pending-card">
                    <div class="stat-header">
                        <span class="stat-title">Pending</span>
                        <span class="stat-icon">⏳</span>
                    </div>
                    <div class="stat-value" id="stat-pending-value">0</div>
                    <div class="stat-footer">Waiting to start</div>
                </div>

                <div class="glass-card stat-card in-progress" id="stat-progress-card">
                    <div class="stat-header">
                        <span class="stat-title">In Progress</span>
                        <span class="stat-icon">⚡</span>
                    </div>
                    <div class="stat-value" id="stat-progress-value">0</div>
                    <div class="stat-footer">Currently working on</div>
                </div>

                <div class="glass-card stat-card overdue" id="stat-overdue-card">
                    <div class="stat-header">
                        <span class="stat-title">Overdue</span>
                        <span class="stat-icon">⚠️</span>
                    </div>
                    <div class="stat-value" id="stat-overdue-value">0</div>
                    <div class="stat-footer">Passed due date</div>
                </div>
            </section>

            <!-- Content controls section -->
            <section class="controls-section glass-card">
                <div class="search-box">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="task-search-input" placeholder="Search tasks by title or details...">
                </div>

                <div class="filter-group">
                    <div class="select-wrapper">
                        <select id="filter-status" aria-label="Filter by Status">
                            <option value="all">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>

                    <div class="select-wrapper">
                        <select id="filter-priority" aria-label="Filter by Priority">
                            <option value="all">All Priorities</option>
                            <option value="low">Low Priority</option>
                            <option value="medium">Medium Priority</option>
                            <option value="high">High Priority</option>
                        </select>
                    </div>

                    <div class="select-wrapper">
                        <select id="filter-category" aria-label="Filter by Category">
                            <option value="all">All Categories</option>
                            <!-- Dynamically loaded -->
                        </select>
                    </div>
                </div>

                <button class="btn btn-primary" id="open-add-modal-btn">
                    <span class="btn-icon">+</span>
                    <span>Add Task</span>
                </button>
            </section>

            <!-- Task Board / Grid -->
            <section class="tasks-section">
                <div class="tasks-header">
                    <h2>Tasks List</h2>
                    <span class="tasks-count-badge" id="tasks-count-badge">0 tasks</span>
                </div>

                <div class="tasks-grid" id="tasks-grid">
                    <!-- Tasks will be dynamically injected by JavaScript -->
                    <div class="loading-spinner-wrapper" id="tasks-loading">
                        <div class="spinner"></div>
                        <p>Loading your tasks...</p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Modal: Add Task -->
        <div class="modal-overlay" id="add-task-modal">
            <div class="glass-card modal-card">
                <div class="modal-header">
                    <h3>Create New Task</h3>
                    <button class="modal-close-btn" id="close-add-modal-btn">&times;</button>
                </div>
                <form id="add-task-form" class="modal-form">
                    <div class="form-group">
                        <label for="new-task-title">Task Title *</label>
                        <input type="text" id="new-task-title" required placeholder="What needs to be done?">
                    </div>

                    <div class="form-group">
                        <label for="new-task-desc">Description</label>
                        <textarea id="new-task-desc" rows="3" placeholder="Enter task details..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col">
                            <label for="new-task-priority">Priority</label>
                            <select id="new-task-priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        
                        <div class="form-group col">
                            <label for="new-task-status">Status</label>
                            <select id="new-task-status">
                                <option value="pending" selected>Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col">
                            <label for="new-task-category">Category</label>
                            <input type="text" id="new-task-category" placeholder="General, Work, Personal, etc.">
                        </div>

                        <div class="form-group col">
                            <label for="new-task-date">Due Date</label>
                            <input type="date" id="new-task-date">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" id="cancel-add-btn">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="save-new-task-btn">Create Task</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit Task -->
        <div class="modal-overlay" id="edit-task-modal">
            <div class="glass-card modal-card">
                <div class="modal-header">
                    <h3>Edit Task</h3>
                    <button class="modal-close-btn" id="close-edit-modal-btn">&times;</button>
                </div>
                <form id="edit-task-form" class="modal-form">
                    <input type="hidden" id="edit-task-id">
                    
                    <div class="form-group">
                        <label for="edit-task-title">Task Title *</label>
                        <input type="text" id="edit-task-title" required>
                    </div>

                    <div class="form-group">
                        <label for="edit-task-desc">Description</label>
                        <textarea id="edit-task-desc" rows="3"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col">
                            <label for="edit-task-priority">Priority</label>
                            <select id="edit-task-priority">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        
                        <div class="form-group col">
                            <label for="edit-task-status">Status</label>
                            <select id="edit-task-status">
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col">
                            <label for="edit-task-category">Category</label>
                            <input type="text" id="edit-task-category">
                        </div>

                        <div class="form-group col">
                            <label for="edit-task-date">Due Date</label>
                            <input type="date" id="edit-task-date">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" id="cancel-edit-btn">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="save-edit-task-btn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="app.js"></script>
</body>
</html>
