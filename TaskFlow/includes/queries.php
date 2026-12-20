<?php
/**
 * includes/queries.php
 * Database reads + input validation shared by pages and actions.
 * Pages never write SQL themselves: they call these functions.
 */

const PROJECT_STATUSES = ['planning', 'active', 'on_hold', 'completed'];
const TASK_STATUSES    = ['todo', 'doing', 'done'];
const TASK_PRIORITIES  = ['low', 'medium', 'high'];

/* ---------------------------------------------------------------
 * Notifications
 * ------------------------------------------------------------- */

function count_unread_notifications(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND is_read = 0');
    $stmt->execute([':u' => $userId]);
    return (int) $stmt->fetchColumn();
}

/** Creates "deadline approaching" notifications (max one per task per day). */
function generate_deadline_notifications(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (user_id, title, message, link, category)
         SELECT :uid1, 'Deadline approaching',
                CONCAT('Task \"', t.title, '\" is due on ', t.due_date),
                CONCAT('pages/task-details.php?id=', t.id), 'tasks'
         FROM tasks t
         WHERE t.assigned_to = :uid2
           AND t.status <> 'done'
           AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)
           AND NOT EXISTS (
               SELECT 1 FROM notifications n
               WHERE n.user_id = :uid3
                 AND n.title = 'Deadline approaching'
                 AND n.link = CONCAT('pages/task-details.php?id=', t.id)
                 AND DATE(n.created_at) = CURDATE()
           )"
    );
    $stmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
}

/* ---------------------------------------------------------------
 * Users
 * ------------------------------------------------------------- */

function get_user_name(PDO $pdo, int $userId): string
{
    $stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = :id');
    $stmt->execute([':id' => $userId]);
    return (string) ($stmt->fetchColumn() ?: 'Unknown user');
}

function get_all_users(PDO $pdo): array
{
    return $pdo->query('SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC')->fetchAll();
}

function get_user_stats(PDO $pdo): array
{
    $row = $pdo->query(
        "SELECT COUNT(*) AS total, SUM(status = 'active') AS active, SUM(status = 'inactive') AS inactive FROM users"
    )->fetch();
    return ['total' => (int) $row['total'], 'active' => (int) $row['active'], 'inactive' => (int) $row['inactive']];
}

/** People shown in the "assigned member" filter. */
function get_filter_users(PDO $pdo, array $user): array
{
    if ($user['role'] === ROLE_ADMIN) {
        return $pdo->query(
            'SELECT DISTINCT u.id, u.full_name FROM users u JOIN project_members pm ON pm.user_id = u.id ORDER BY u.full_name'
        )->fetchAll();
    }
    $stmt = $pdo->prepare(
        'SELECT DISTINCT u.id, u.full_name FROM users u
         JOIN project_members pm ON pm.user_id = u.id
         WHERE pm.project_id IN (SELECT project_id FROM project_members WHERE user_id = :uid)
         ORDER BY u.full_name'
    );
    $stmt->execute([':uid' => (int) $user['id']]);
    return $stmt->fetchAll();
}

/* ---------------------------------------------------------------
 * Projects
 * ------------------------------------------------------------- */

/** Projects visible to the user (admin: all; others: projects they belong to). */
function get_projects(PDO $pdo, array $user, string $search = ''): array
{
    $sql = "SELECT p.*, u.full_name AS manager_name,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'done') AS done_tasks,
                (SELECT COUNT(*) FROM project_members m WHERE m.project_id = p.id) AS member_count
            FROM projects p
            JOIN users u ON u.id = p.manager_id
            WHERE 1 = 1";
    $params = [];

    if ($user['role'] !== ROLE_ADMIN) {
        $sql .= ' AND EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = :uid)';
        $params[':uid'] = (int) $user['id'];
    }
    if ($search !== '') {
        $sql .= ' AND p.name LIKE :q';
        $params[':q'] = '%' . addcslashes($search, '%_\\') . '%';
    }
    $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_project(PDO $pdo, int $projectId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT p.*, u.full_name AS manager_name FROM projects p JOIN users u ON u.id = p.manager_id WHERE p.id = :id'
    );
    $stmt->execute([':id' => $projectId]);
    return $stmt->fetch() ?: null;
}

/** Progress % = done tasks / all tasks (calculated, never stored). */
function project_progress(array $project): int
{
    $total = (int) ($project['total_tasks'] ?? 0);
    return $total > 0 ? (int) round(((int) $project['done_tasks'] / $total) * 100) : 0;
}

function get_project_members(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.role, pm.joined_at
         FROM project_members pm JOIN users u ON u.id = pm.user_id
         WHERE pm.project_id = :p ORDER BY u.full_name'
    );
    $stmt->execute([':p' => $projectId]);
    return $stmt->fetchAll();
}

/** Active managers/members who are not yet in the project. */
function get_addable_users(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, role FROM users
         WHERE status = 'active' AND role IN ('manager', 'member')
           AND id NOT IN (SELECT user_id FROM project_members WHERE project_id = :p)
         ORDER BY full_name"
    );
    $stmt->execute([':p' => $projectId]);
    return $stmt->fetchAll();
}

/** Returns [cleaned data, list of error messages]. */
function validate_project_input(): array
{
    $data = [
        'name'        => input_post('name'),
        'description' => input_post('description'),
        'start_date'  => input_post('start_date'),
        'end_date'    => input_post('end_date'),
        'status'      => input_post('status'),
    ];
    $errors = [];

    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 150) {
        $errors[] = 'Project name must be between 2 and 150 characters.';
    }
    if (mb_strlen($data['description']) > 2000) {
        $errors[] = 'Description cannot exceed 2000 characters.';
    }
    $startOk = is_valid_date($data['start_date']);
    $endOk   = is_valid_date($data['end_date']);
    if (!$startOk) { $errors[] = 'Please enter a valid start date.'; }
    if (!$endOk)   { $errors[] = 'Please enter a valid end date.'; }
    if ($startOk && $endOk && $data['end_date'] < $data['start_date']) {
        $errors[] = 'End date cannot be before the start date.';
    }
    if (!is_allowed_value($data['status'], PROJECT_STATUSES)) {
        $errors[] = 'Please choose a valid project status.';
    }
    return [$data, $errors];
}

/* ---------------------------------------------------------------
 * Tasks
 * ------------------------------------------------------------- */

function get_task(PDO $pdo, int $taskId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT t.*, p.name AS project_name, p.manager_id,
                a.full_name AS assignee_name, c.full_name AS creator_name
         FROM tasks t
         JOIN projects p ON p.id = t.project_id
         LEFT JOIN users a ON a.id = t.assigned_to
         JOIN users c ON c.id = t.created_by
         WHERE t.id = :id'
    );
    $stmt->execute([':id' => $taskId]);
    return $stmt->fetch() ?: null;
}

/**
 * What may this user do with this task? (task row must come from get_task/get_tasks)
 *  edit : edit + delete -> only the manager who owns the project
 *  move : change status -> that manager, or the member the task is assigned to
 */
function task_permissions(array $task, array $user): array
{
    $isOwnerManager = $user['role'] === ROLE_MANAGER && (int) $task['manager_id'] === (int) $user['id'];
    $isAssignee = $task['assigned_to'] !== null
        && (int) $task['assigned_to'] === (int) $user['id']
        && $user['role'] !== ROLE_ADMIN;

    return ['edit' => $isOwnerManager, 'move' => $isOwnerManager || $isAssignee];
}

/** SQL fragment: which tasks (alias t) may this user see? */
function visible_task_where(array $user): array
{
    if ($user['role'] === ROLE_ADMIN) {
        return ['1 = 1', []];
    }
    return [
        'EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = t.project_id AND pm.user_id = :vis_uid)',
        [':vis_uid' => (int) $user['id']],
    ];
}

/** Filtered task list. Filters: project_id, status, priority, assigned_to, due, q */
function get_tasks(PDO $pdo, array $user, array $filters = []): array
{
    [$where, $params] = visible_task_where($user);
    $conditions = [$where];

    if (!empty($filters['project_id'])) {
        $conditions[] = 't.project_id = :project_id';
        $params[':project_id'] = (int) $filters['project_id'];
    }
    if (is_allowed_value((string) ($filters['status'] ?? ''), TASK_STATUSES)) {
        $conditions[] = 't.status = :status';
        $params[':status'] = $filters['status'];
    }
    if (is_allowed_value((string) ($filters['priority'] ?? ''), TASK_PRIORITIES)) {
        $conditions[] = 't.priority = :priority';
        $params[':priority'] = $filters['priority'];
    }

    $assigned = (string) ($filters['assigned_to'] ?? '');
    if ($assigned === 'unassigned') {
        $conditions[] = 't.assigned_to IS NULL';
    } elseif (ctype_digit($assigned)) {
        $conditions[] = 't.assigned_to = :assigned_to';
        $params[':assigned_to'] = (int) $assigned;
    }

    switch ($filters['due'] ?? '') {
        case 'overdue': $conditions[] = "t.due_date < CURDATE() AND t.status <> 'done'"; break;
        case 'today':   $conditions[] = 't.due_date = CURDATE()'; break;
        case 'week':    $conditions[] = 't.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'; break;
        case 'none':    $conditions[] = 't.due_date IS NULL'; break;
    }

    $search = trim((string) ($filters['q'] ?? ''));
    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $conditions[] = '(t.title LIKE :q_title OR p.name LIKE :q_project)';
        $params[':q_title'] = $like;
        $params[':q_project'] = $like;
    }

    $sql = "SELECT t.id, t.title, t.project_id, t.assigned_to, t.priority, t.status, t.due_date,
                   p.name AS project_name, p.manager_id, a.full_name AS assignee_name,
                   (t.status <> 'done' AND t.due_date < CURDATE()) AS is_overdue
            FROM tasks t
            JOIN projects p ON p.id = t.project_id
            LEFT JOIN users a ON a.id = t.assigned_to
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY FIELD(t.priority, 'high', 'medium', 'low'), t.due_date IS NULL, t.due_date ASC, t.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Returns [cleaned data, error messages] for the task form. */
function validate_task_input(PDO $pdo, int $projectId): array
{
    $assignedRaw = input_post('assigned_to');
    $data = [
        'title'       => input_post('title'),
        'description' => input_post('description'),
        'assigned_to' => null,
        'priority'    => input_post('priority'),
        'status'      => input_post('status'),
        'start_date'  => input_post('start_date') ?: null,
        'due_date'    => input_post('due_date') ?: null,
    ];
    $errors = [];

    if (mb_strlen($data['title']) < 2 || mb_strlen($data['title']) > 200) {
        $errors[] = 'Task title must be between 2 and 200 characters.';
    }
    if (mb_strlen($data['description']) > 3000) {
        $errors[] = 'Description cannot exceed 3000 characters.';
    }
    if (!is_allowed_value($data['priority'], TASK_PRIORITIES)) {
        $errors[] = 'Please choose a valid priority.';
    }
    if (!is_allowed_value($data['status'], TASK_STATUSES)) {
        $errors[] = 'Please choose a valid status.';
    }
    if ($data['start_date'] !== null && !is_valid_date($data['start_date'])) {
        $errors[] = 'Please enter a valid start date.';
    }
    if ($data['due_date'] !== null && !is_valid_date($data['due_date'])) {
        $errors[] = 'Please enter a valid due date.';
    }
    if (!$errors && $data['start_date'] && $data['due_date'] && $data['due_date'] < $data['start_date']) {
        $errors[] = 'Due date cannot be before the start date.';
    }

    if ($assignedRaw !== '') {
        if (!ctype_digit($assignedRaw)) {
            $errors[] = 'Invalid assigned user.';
        } else {
            // The assignee MUST be an active member of this project.
            $stmt = $pdo->prepare(
                "SELECT 1 FROM project_members pm JOIN users u ON u.id = pm.user_id
                 WHERE pm.project_id = :p AND pm.user_id = :u AND u.status = 'active'"
            );
            $stmt->execute([':p' => $projectId, ':u' => (int) $assignedRaw]);
            if ($stmt->fetchColumn()) {
                $data['assigned_to'] = (int) $assignedRaw;
            } else {
                $errors[] = 'The selected user is not an active member of this project.';
            }
        }
    }
    return [$data, $errors];
}

function get_task_comments(PDO $pdo, int $taskId): array
{
    $stmt = $pdo->prepare(
        'SELECT c.id, c.user_id, c.comment, c.created_at, u.full_name
         FROM task_comments c JOIN users u ON u.id = c.user_id
         WHERE c.task_id = :t ORDER BY c.created_at ASC, c.id ASC'
    );
    $stmt->execute([':t' => $taskId]);
    return $stmt->fetchAll();
}

/* ---------------------------------------------------------------
 * Dashboard
 * ------------------------------------------------------------- */

/** Which tasks count on the dashboard? admin: all, manager: own projects, member: assigned to me. */
function dashboard_scope(array $user): array
{
    if ($user['role'] === ROLE_ADMIN) {
        return ['1 = 1', []];
    }
    if ($user['role'] === ROLE_MANAGER) {
        return ['p.manager_id = :scope_uid', [':scope_uid' => (int) $user['id']]];
    }
    return ['t.assigned_to = :scope_uid', [':scope_uid' => (int) $user['id']]];
}

function get_dashboard_stats(PDO $pdo, array $user): array
{
    [$scope, $params] = dashboard_scope($user);
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                SUM(t.status = 'todo')  AS todo,
                SUM(t.status = 'doing') AS doing,
                SUM(t.status = 'done')  AS done,
                SUM(t.status <> 'done') AS pending,
                SUM(t.status <> 'done' AND t.due_date < CURDATE()) AS overdue
         FROM tasks t JOIN projects p ON p.id = t.project_id
         WHERE $scope"
    );
    $stmt->execute($params);
    $row = $stmt->fetch();

    $stats = [];
    foreach (['total', 'todo', 'doing', 'done', 'pending', 'overdue'] as $key) {
        $stats[$key] = (int) $row[$key];
    }
    return $stats;
}

/** $mode = 'upcoming' (nearest deadlines) or 'recent' (newest tasks). */
function get_dashboard_tasks(PDO $pdo, array $user, string $mode, int $limit): array
{
    [$scope, $params] = dashboard_scope($user);
    $extra = $mode === 'upcoming'
        ? "AND t.status <> 'done' AND t.due_date IS NOT NULL AND t.due_date >= CURDATE()" : '';
    $order = $mode === 'upcoming' ? 't.due_date ASC' : 't.created_at DESC, t.id DESC';

    $stmt = $pdo->prepare(
        "SELECT t.id, t.title, t.priority, t.status, t.due_date,
                p.name AS project_name, a.full_name AS assignee_name
         FROM tasks t JOIN projects p ON p.id = t.project_id
         LEFT JOIN users a ON a.id = t.assigned_to
         WHERE $scope $extra ORDER BY $order LIMIT " . (int) $limit
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Activity log: for one project, or (no project) everything the user may see. */
function get_recent_activity(PDO $pdo, array $user, ?int $projectId = null, int $limit = 10): array
{
    $params = [];
    if ($projectId !== null) {
        $where = 'a.project_id = :pid';
        $params[':pid'] = $projectId;
    } elseif ($user['role'] === ROLE_ADMIN) {
        $where = '1 = 1';
    } else {
        $where = 'p.manager_id = :uid';
        $params[':uid'] = (int) $user['id'];
    }

    $stmt = $pdo->prepare(
        "SELECT a.action, a.created_at, u.full_name, p.name AS project_name
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         LEFT JOIN projects p ON p.id = a.project_id
         WHERE $where ORDER BY a.id DESC LIMIT " . (int) $limit
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}
