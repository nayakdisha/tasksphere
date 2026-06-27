// app.js - Client-side logic for TaskSphere

document.addEventListener('DOMContentLoaded', () => {
    // --- Application State ---
    let tasks = [];
    let categories = [];
    let currentTheme = localStorage.getItem('theme') || 'light';

    // --- DOM Elements ---
    const body = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    
    // Stats elements
    const statTotal = document.getElementById('stat-total-value');
    const statPending = document.getElementById('stat-pending-value');
    const statProgress = document.getElementById('stat-progress-value');
    const statOverdue = document.getElementById('stat-overdue-value');

    // Controls
    const searchInput = document.getElementById('task-search-input');
    const filterStatus = document.getElementById('filter-status');
    const filterPriority = document.getElementById('filter-priority');
    const filterCategory = document.getElementById('filter-category');
    
    // Grid container
    const tasksGrid = document.getElementById('tasks-grid');
    const tasksCountBadge = document.getElementById('tasks-count-badge');

    // Modals
    const addModal = document.getElementById('add-task-modal');
    const editModal = document.getElementById('edit-task-modal');
    
    // Modal buttons
    const openAddModalBtn = document.getElementById('open-add-modal-btn');
    const closeAddModalBtn = document.getElementById('close-add-modal-btn');
    const cancelAddBtn = document.getElementById('cancel-add-btn');
    const closeEditModalBtn = document.getElementById('close-edit-modal-btn');
    const cancelEditBtn = document.getElementById('cancel-edit-btn');

    // Forms
    const addTaskForm = document.getElementById('add-task-form');
    const editTaskForm = document.getElementById('edit-task-form');

    // --- Initialize Theme ---
    if (currentTheme === 'dark') {
        body.classList.add('dark-theme');
    }

    themeToggleBtn.addEventListener('click', () => {
        if (body.classList.contains('dark-theme')) {
            body.classList.remove('dark-theme');
            localStorage.setItem('theme', 'light');
        } else {
            body.classList.add('dark-theme');
            localStorage.setItem('theme', 'dark');
        }
    });

    // --- Modal Management Helpers ---
    function openModal(modal) {
        modal.classList.add('open');
    }

    function closeModal(modal) {
        modal.classList.remove('open');
    }

    openAddModalBtn.addEventListener('click', () => openModal(addModal));
    closeAddModalBtn.addEventListener('click', () => closeModal(addModal));
    cancelAddBtn.addEventListener('click', () => closeModal(addModal));
    
    closeEditModalBtn.addEventListener('click', () => closeModal(editModal));
    cancelEditBtn.addEventListener('click', () => closeModal(editModal));

    // Close modal if clicking outside the card
    window.addEventListener('click', (e) => {
        if (e.target === addModal) closeModal(addModal);
        if (e.target === editModal) closeModal(editModal);
    });

    // --- Data Fetching and UI Rendering ---

    // Fetch dashboard stats
    async function fetchStats() {
        try {
            const response = await fetch('api.php?action=get_stats');
            const data = await response.json();
            
            if (data.success) {
                const stats = data.stats;
                animateCount(statTotal, stats.total);
                animateCount(statPending, stats.pending);
                animateCount(statProgress, stats.in_progress);
                animateCount(statOverdue, stats.overdue);
            }
        } catch (error) {
            console.error('Error fetching stats:', error);
        }
    }

    // Number animation helper
    function animateCount(element, targetValue) {
        const startValue = parseInt(element.textContent) || 0;
        if (startValue === targetValue) return;
        
        const duration = 800; // ms
        const startTime = performance.now();

        function update(currentTime) {
            const elapsedTime = currentTime - startTime;
            const progress = Math.min(elapsedTime / duration, 1);
            
            // Ease out quad
            const easeProgress = progress * (2 - progress);
            const currentValue = Math.floor(startValue + (targetValue - startValue) * easeProgress);
            
            element.textContent = currentValue;

            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                element.textContent = targetValue;
            }
        }

        requestAnimationFrame(update);
    }

    // Fetch tasks list (applies active filters)
    async function fetchTasks() {
        const search = searchInput.value;
        const status = filterStatus.value;
        const priority = filterPriority.value;
        const category = filterCategory.value;

        // Build query string
        const params = new URLSearchParams({
            action: 'get_tasks',
            search: search,
            status: status,
            priority: priority,
            category: category
        });

        try {
            const response = await fetch(`api.php?${params.toString()}`);
            const data = await response.json();

            if (data.success) {
                tasks = data.tasks;
                updateCategoryFilter(data.categories);
                renderTasks();
            }
        } catch (error) {
            console.error('Error fetching tasks:', error);
            tasksGrid.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">⚠️</div>
                    <h3>Failed to load tasks</h3>
                    <p>There was an error communicating with the backend API.</p>
                </div>
            `;
        }
    }

    // Populate the category filter dropdown dynamically
    function updateCategoryFilter(backendCategories) {
        const previousValue = filterCategory.value;
        
        // Remove existing custom categories, keep the 'All' option
        while (filterCategory.options.length > 1) {
            filterCategory.remove(1);
        }

        backendCategories.forEach(cat => {
            if (cat && cat !== 'General') {
                const option = document.createElement('option');
                option.value = cat;
                option.textContent = cat;
                filterCategory.appendChild(option);
            }
        });

        // Ensure General is there if any tasks exist with it
        if (!backendCategories.includes('General') && tasks.some(t => t.category === 'General')) {
            const option = document.createElement('option');
            option.value = 'General';
            option.textContent = 'General';
            filterCategory.appendChild(option);
        }

        // Restore selected value if it still exists
        const exists = Array.from(filterCategory.options).some(opt => opt.value === previousValue);
        if (exists) {
            filterCategory.value = previousValue;
        } else {
            filterCategory.value = 'all';
        }
    }

    // Render task cards in the grid
    function renderTasks() {
        tasksCountBadge.textContent = `${tasks.length} task${tasks.length === 1 ? '' : 's'}`;
        
        if (tasks.length === 0) {
            tasksGrid.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🚀</div>
                    <h3>No tasks found</h3>
                    <p>Add a new task or adjust your filters to get started.</p>
                    <button class="btn btn-primary" onclick="document.getElementById('open-add-modal-btn').click()">+ Add Task</button>
                </div>
            `;
            return;
        }

        tasksGrid.innerHTML = '';
        
        tasks.forEach(task => {
            const card = document.createElement('article');
            card.className = `glass-card task-card status-${task.status}`;
            card.dataset.id = task.id;

            // Formats dates nicely
            let dateHtml = '';
            if (task.due_date) {
                const dueDateObj = new Date(task.due_date);
                const today = new Date();
                today.setHours(0,0,0,0);
                
                let isOverdue = dueDateObj < today && task.status !== 'completed';
                const formattedDate = dueDateObj.toLocaleDateString(undefined, {month: 'short', day: 'numeric', year: 'numeric'});
                
                dateHtml = `
                    <div class="task-date ${isOverdue ? 'overdue' : ''}">
                        <span>📅</span>
                        <span>${isOverdue ? 'Overdue: ' : ''}${formattedDate}</span>
                    </div>
                `;
            }

            // Description HTML
            const descHtml = task.description 
                ? `<p class="task-card-desc">${escapeHtml(task.description)}</p>` 
                : `<p class="task-card-desc" style="color: var(--text-muted); font-style: italic;">No description provided.</p>`;

            card.innerHTML = `
                <div class="task-card-header">
                    <h3 class="task-card-title">${escapeHtml(task.title)}</h3>
                    <span class="priority-badge priority-${task.priority}">${task.priority}</span>
                </div>
                
                ${descHtml}
                
                <div class="task-card-meta">
                    <div class="task-meta-row">
                        <span class="task-category">${escapeHtml(task.category || 'General')}</span>
                        ${dateHtml}
                    </div>
                </div>
                
                <div class="task-card-actions">
                    <label class="checkbox-container">
                        <input type="checkbox" class="task-status-checkbox" ${task.status === 'completed' ? 'checked' : ''}>
                        <span class="custom-checkbox"></span>
                        <span>Completed</span>
                    </label>
                    
                    <div class="action-buttons">
                        <button class="icon-btn edit-btn" aria-label="Edit Task">✏️</button>
                        <button class="icon-btn delete-btn" aria-label="Delete Task">🗑️</button>
                    </div>
                </div>
            `;

            // Event Listeners for actions inside card
            
            // Edit Click
            card.querySelector('.edit-btn').addEventListener('click', () => {
                showEditModal(task);
            });

            // Title Click also triggers Edit
            card.querySelector('.task-card-title').addEventListener('click', () => {
                showEditModal(task);
            });

            // Delete Click
            card.querySelector('.delete-btn').addEventListener('click', () => {
                confirmDeleteTask(task.id, card);
            });

            // Checkbox Status Toggle
            card.querySelector('.task-status-checkbox').addEventListener('change', (e) => {
                toggleTaskStatus(task.id, e.target.checked);
            });

            tasksGrid.appendChild(card);
        });
    }

    // Escape HTML helper
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // --- Task CRUD AJAX Actions ---

    // Create Task
    addTaskForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('title', document.getElementById('new-task-title').value);
        formData.append('description', document.getElementById('new-task-desc').value);
        formData.append('priority', document.getElementById('new-task-priority').value);
        formData.append('status', document.getElementById('new-task-status').value);
        formData.append('category', document.getElementById('new-task-category').value);
        formData.append('due_date', document.getElementById('new-task-date').value);

        try {
            const response = await fetch('api.php?action=create_task', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                closeModal(addModal);
                addTaskForm.reset();
                fetchTasks();
                fetchStats();
            } else {
                alert('Error creating task: ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save task.');
        }
    });

    // Populate and show edit modal
    function showEditModal(task) {
        document.getElementById('edit-task-id').value = task.id;
        document.getElementById('edit-task-title').value = task.title;
        document.getElementById('edit-task-desc').value = task.description || '';
        document.getElementById('edit-task-priority').value = task.priority;
        document.getElementById('edit-task-status').value = task.status;
        document.getElementById('edit-task-category').value = task.category || 'General';
        document.getElementById('edit-task-date').value = task.due_date || '';
        
        openModal(editModal);
    }

    // Edit Task Submit
    editTaskForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const id = document.getElementById('edit-task-id').value;
        const formData = new FormData();
        formData.append('id', id);
        formData.append('title', document.getElementById('edit-task-title').value);
        formData.append('description', document.getElementById('edit-task-desc').value);
        formData.append('priority', document.getElementById('edit-task-priority').value);
        formData.append('status', document.getElementById('edit-task-status').value);
        formData.append('category', document.getElementById('edit-task-category').value);
        formData.append('due_date', document.getElementById('edit-task-date').value);

        try {
            const response = await fetch('api.php?action=update_task', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                closeModal(editModal);
                fetchTasks();
                fetchStats();
            } else {
                alert('Error updating task: ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to update task.');
        }
    });

    // Toggle Task Status
    async function toggleTaskStatus(id, isCompleted) {
        const status = isCompleted ? 'completed' : 'pending';
        const formData = new FormData();
        formData.append('id', id);
        formData.append('status', status);

        try {
            const response = await fetch('api.php?action=update_task', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                // If the user toggle is checked, add class for immediate visual strike-through feedback
                const card = document.querySelector(`.task-card[data-id="${id}"]`);
                if (card) {
                    if (isCompleted) {
                        card.className = `glass-card task-card status-completed`;
                    } else {
                        card.className = `glass-card task-card status-pending`;
                    }
                }
                
                // Fetch updated tasks list & stats in background to keep order
                fetchTasks();
                fetchStats();
            } else {
                alert('Failed to update status: ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }

    // Delete Task
    async function confirmDeleteTask(id, cardElement) {
        if (confirm('Are you sure you want to delete this task?')) {
            const formData = new FormData();
            formData.append('id', id);

            try {
                // Visual fade out first for modern interactive feel
                cardElement.style.transition = 'opacity 0.3s, transform 0.3s';
                cardElement.style.opacity = '0';
                cardElement.style.transform = 'scale(0.9)';

                const response = await fetch('api.php?action=delete_task', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    setTimeout(() => {
                        fetchTasks();
                        fetchStats();
                    }, 300);
                } else {
                    cardElement.style.opacity = '1';
                    cardElement.style.transform = 'scale(1)';
                    alert('Error deleting task: ' + data.message);
                }
            } catch (error) {
                cardElement.style.opacity = '1';
                cardElement.style.transform = 'scale(1)';
                console.error('Error:', error);
                alert('Failed to delete task.');
            }
        }
    }

    // --- Search & Filter Listeners ---
    let searchTimeout = null;
    searchInput.addEventListener('input', () => {
        // Debounce search input to avoid spamming network requests
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            fetchTasks();
        }, 300);
    });

    filterStatus.addEventListener('change', fetchTasks);
    filterPriority.addEventListener('change', fetchTasks);
    filterCategory.addEventListener('change', fetchTasks);

    // --- Page Load Execution ---
    fetchStats();
    fetchTasks();
});
