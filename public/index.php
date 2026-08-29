<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$allowedOrigin = 'http://localhost:5173';

if (isset($_SERVER['HTTP_ORIGIN']) &&
    $_SERVER['HTTP_ORIGIN'] === $allowedOrigin) {
    header("Access-Control-Allow-Origin: $allowedOrigin");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function loadEnv(string $path): array
{
    if (!file_exists($path)) {
        throw new RuntimeException('.env file is missing');
    }

    $values = [];

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $values[trim($key)] = trim($value);
    }

    return $values;
}

$env = loadEnv(dirname(__DIR__) . '/.env');

session_set_cookie_params([
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax'
]);

session_start();

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env['DB_HOST'],
        $env['DB_PORT'],
        $env['DB_NAME']
    );

    $pdo = new PDO(
        $dsn,
        $env['DB_USER'],
        $env['DB_PASS'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $error) {
    sendError('Database connection failed', 500);
}

function sendJson(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function sendError(
    string $message,
    int $status = 400,
    array $errors = []
): never {
    sendJson([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $status);
}

function sendSuccess(mixed $data = null, int $status = 200): never
{
    sendJson([
        'success' => true,
        'data' => $data
    ], $status);
}

function requestBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);

    if (!is_array($body)) {
        sendError('Request body must contain valid JSON', 400);
    }

    return $body;
}

function requireLogin(): array
{
    if (!isset($_SESSION['user'])) {
        sendError('Authentication required', 401);
    }

    return $_SESSION['user'];
}

function requireRole(array $roles): array
{
    $user = requireLogin();

    if (!in_array($user['role'], $roles, true)) {
        sendError('You do not have permission to perform this action', 403);
    }

    return $user;
}

function validateEmployee(array $body): array
{
    $errors = [];

    $firstName = trim((string)($body['first_name'] ?? ''));
    $lastName = trim((string)($body['last_name'] ?? ''));
    $email = trim((string)($body['email'] ?? ''));
    $jobTitle = trim((string)($body['job_title'] ?? ''));
    $departmentId = filter_var(
        $body['department_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $salary = $body['salary'] ?? null;
    $hireDate = trim((string)($body['hire_date'] ?? ''));

    if ($firstName === '') {
        $errors['first_name'] = 'First name is required';
    }

    if ($lastName === '') {
        $errors['last_name'] = 'Last name is required';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email address is required';
    }

    if ($jobTitle === '') {
        $errors['job_title'] = 'Job title is required';
    }

    if ($departmentId === false || $departmentId < 1) {
        $errors['department_id'] = 'A valid department is required';
    }

    if (!is_numeric($salary) || (float)$salary < 0) {
        $errors['salary'] = 'Salary must be a positive number';
    }

    $date = DateTime::createFromFormat('Y-m-d', $hireDate);

    if (!$date || $date->format('Y-m-d') !== $hireDate) {
        $errors['hire_date'] = 'Hire date must use YYYY-MM-DD format';
    }

    if ($errors) {
        sendError('Validation failed', 422, $errors);
    }

    return [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'job_title' => $jobTitle,
        'department_id' => $departmentId,
        'salary' => number_format((float)$salary, 2, '.', ''),
        'hire_date' => $hireDate
    ];
}

function getPathParts(): array
{
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $publicPath = '/moderntech-api/public';

    $path = str_replace($publicPath, '', $path);
    $path = trim($path, '/');

    return $path === '' ? [] : explode('/', $path);
}

$method = $_SERVER['REQUEST_METHOD'];
$parts = getPathParts();
$resource = $parts[0] ?? '';
$id = isset($parts[1]) ? (int)$parts[1] : null;

try {
    /*
     * AUTHENTICATION
     */

    if ($resource === 'auth' && ($parts[1] ?? '') === 'login' &&
        $method === 'POST') {

        $body = requestBody();
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            sendError('Email and password are required', 422);
        }

        $statement = $pdo->prepare(
            'SELECT id, email, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            sendError('Invalid email or password', 401);
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        sendSuccess($_SESSION['user']);
    }

    if ($resource === 'auth' && ($parts[1] ?? '') === 'me' &&
        $method === 'GET') {
        sendSuccess(requireLogin());
    }

    if ($resource === 'auth' && ($parts[1] ?? '') === 'logout' &&
        $method === 'POST') {

        $_SESSION = [];
        session_destroy();

        sendSuccess(['message' => 'Logged out successfully']);
    }

    /*
     * DEPARTMENTS
     */

    if ($resource === 'departments' && $method === 'GET') {
        requireLogin();

        $statement = $pdo->prepare(
            'SELECT id, name, location
             FROM departments
             ORDER BY name ASC'
        );

        $statement->execute();
        sendSuccess($statement->fetchAll());
    }

    if ($resource === 'departments' && $method === 'POST') {
        requireRole(['hr']);

        $body = requestBody();
        $name = trim((string)($body['name'] ?? ''));
        $location = trim((string)($body['location'] ?? ''));

        if ($name === '' || $location === '') {
            sendError('Department name and location are required', 422);
        }

        try {
            $statement = $pdo->prepare(
                'INSERT INTO departments (name, location)
                 VALUES (:name, :location)'
            );

            $statement->execute([
                'name' => $name,
                'location' => $location
            ]);
        } catch (PDOException $error) {
            if ($error->errorInfo[1] === 1062) {
                sendError('Department already exists', 409);
            }

            throw $error;
        }

        sendSuccess([
            'id' => (int)$pdo->lastInsertId(),
            'name' => $name,
            'location' => $location
        ], 201);
    }

    /*
     * EMPLOYEES
     */

    if ($resource === 'employees' && $method === 'GET') {
        requireLogin();

        $statement = $pdo->prepare(
            'SELECT e.id, e.first_name, e.last_name, e.email,
                    e.job_title, e.department_id, d.name AS department_name,
                    e.salary, e.hire_date
             FROM employees e
             INNER JOIN departments d ON d.id = e.department_id
             ORDER BY e.last_name ASC, e.first_name ASC'
        );

        $statement->execute();
        sendSuccess($statement->fetchAll());
    }

    if ($resource === 'employees' && $method === 'POST') {
        requireRole(['hr']);
        $employee = validateEmployee(requestBody());

        $check = $pdo->prepare(
            'SELECT id FROM employees WHERE email = :email LIMIT 1'
        );

        $check->execute(['email' => $employee['email']]);

        if ($check->fetch()) {
            sendError('An employee with this email already exists', 409);
        }

        $statement = $pdo->prepare(
            'INSERT INTO employees
                (first_name, last_name, email, job_title,
                 department_id, salary, hire_date)
             VALUES
                (:first_name, :last_name, :email, :job_title,
                 :department_id, :salary, :hire_date)'
        );

        $statement->execute($employee);

        sendSuccess([
            'id' => (int)$pdo->lastInsertId(),
            ...$employee
        ], 201);
    }

    if ($resource === 'employees' && $id && $method === 'PUT') {
        requireRole(['hr']);
        $employee = validateEmployee(requestBody());

        $check = $pdo->prepare(
            'SELECT id FROM employees
             WHERE email = :email AND id <> :id
             LIMIT 1'
        );

        $check->execute([
            'email' => $employee['email'],
            'id' => $id
        ]);

        if ($check->fetch()) {
            sendError('Another employee already uses this email', 409);
        }

        $statement = $pdo->prepare(
            'UPDATE employees
             SET first_name = :first_name,
                 last_name = :last_name,
                 email = :email,
                 job_title = :job_title,
                 department_id = :department_id,
                 salary = :salary,
                 hire_date = :hire_date
             WHERE id = :id'
        );

        $statement->execute([
            ...$employee,
            'id' => $id
        ]);

        if ($statement->rowCount() === 0) {
            sendError('Employee not found', 404);
        }

        sendSuccess([
            'id' => $id,
            ...$employee
        ]);
    }

    if ($resource === 'employees' && $id && $method === 'DELETE') {
        requireRole(['hr']);

        $statement = $pdo->prepare(
            'DELETE FROM employees WHERE id = :id'
        );

        $statement->execute(['id' => $id]);

        if ($statement->rowCount() === 0) {
            sendError('Employee not found', 404);
        }

        sendSuccess(['message' => 'Employee deleted successfully']);
    }

    /*
     * TIME-OFF REQUESTS
     */

    if ($resource === 'time-off' && $method === 'GET') {
        requireLogin();

        $statement = $pdo->prepare(
            'SELECT t.id, t.employee_id, e.first_name, e.last_name,
                    t.start_date, t.end_date, t.reason,
                    t.status, t.created_at
             FROM time_off_requests t
             INNER JOIN employees e ON e.id = t.employee_id
             ORDER BY t.created_at DESC'
        );

        $statement->execute();
        sendSuccess($statement->fetchAll());
    }

    if ($resource === 'time-off' && $method === 'POST') {
        requireLogin();

        $body = requestBody();

        $employeeId = filter_var(
            $body['employee_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = trim((string)($body['start_date'] ?? ''));
        $endDate = trim((string)($body['end_date'] ?? ''));
        $reason = trim((string)($body['reason'] ?? ''));

        $errors = [];

        if ($employeeId === false || $employeeId < 1) {
            $errors['employee_id'] = 'A valid employee is required';
        }

        $start = DateTime::createFromFormat('Y-m-d', $startDate);
        $end = DateTime::createFromFormat('Y-m-d', $endDate);

        if (!$start || $start->format('Y-m-d') !== $startDate) {
            $errors['start_date'] = 'Invalid start date';
        }

        if (!$end || $end->format('Y-m-d') !== $endDate) {
            $errors['end_date'] = 'Invalid end date';
        }

        if ($start && $end && $end < $start) {
            $errors['end_date'] = 'End date cannot be before start date';
        }

        if ($reason === '') {
            $errors['reason'] = 'Reason is required';
        }

        if ($errors) {
            sendError('Validation failed', 422, $errors);
        }

        $employeeCheck = $pdo->prepare(
            'SELECT id FROM employees WHERE id = :id'
        );

        $employeeCheck->execute(['id' => $employeeId]);

        if (!$employeeCheck->fetch()) {
            sendError('Employee does not exist', 404);
        }

        $statement = $pdo->prepare(
            'INSERT INTO time_off_requests
                (employee_id, start_date, end_date, reason, status)
             VALUES
                (:employee_id, :start_date, :end_date, :reason, "pending")'
        );

        $statement->execute([
            'employee_id' => $employeeId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => $reason
        ]);

        sendSuccess([
            'id' => (int)$pdo->lastInsertId(),
            'employee_id' => $employeeId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => $reason,
            'status' => 'pending'
        ], 201);
    }

    if ($resource === 'time-off' && $id &&
        ($parts[2] ?? '') === 'status' &&
        $method === 'PATCH') {

        requireRole(['hr', 'manager']);

        $body = requestBody();
        $status = $body['status'] ?? '';

        if (!in_array($status, ['approved', 'rejected'], true)) {
            sendError(
                'Status must be approved or rejected',
                422,
                ['status' => 'Invalid time-off status']
            );
        }

        $statement = $pdo->prepare(
            'UPDATE time_off_requests
             SET status = :status
             WHERE id = :id'
        );

        $statement->execute([
            'status' => $status,
            'id' => $id
        ]);

        if ($statement->rowCount() === 0) {
            sendError('Time-off request not found', 404);
        }

        sendSuccess([
            'id' => $id,
            'status' => $status
        ]);
    }

    /*
     * PAYROLL
     */

    if ($resource === 'payroll' && $method === 'GET') {
        requireLogin();

        $statement = $pdo->prepare(
            'SELECT p.id, p.employee_id,
                    e.first_name, e.last_name,
                    p.pay_period_start, p.pay_period_end,
                    p.gross_salary, p.deductions, p.net_salary
             FROM payroll_records p
             INNER JOIN employees e ON e.id = p.employee_id
             ORDER BY p.pay_period_end DESC'
        );

        $statement->execute();
        sendSuccess($statement->fetchAll());
    }

    if ($resource === 'payroll' && $method === 'POST') {
        requireRole(['hr']);

        $body = requestBody();

        $employeeId = filter_var(
            $body['employee_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = trim((string)($body['pay_period_start'] ?? ''));
        $endDate = trim((string)($body['pay_period_end'] ?? ''));
        $gross = $body['gross_salary'] ?? null;
        $deductions = $body['deductions'] ?? 0;

        if ($employeeId === false ||
            !is_numeric($gross) ||
            !is_numeric($deductions)) {
            sendError('Invalid payroll data', 422);
        }

        if ((float)$gross < 0 || (float)$deductions < 0) {
            sendError('Salary values cannot be negative', 422);
        }

        $statement = $pdo->prepare(
            'INSERT INTO payroll_records
                (employee_id, pay_period_start, pay_period_end,
                 gross_salary, deductions)
             VALUES
                (:employee_id, :start_date, :end_date,
                 :gross, :deductions)'
        );

        $statement->execute([
            'employee_id' => $employeeId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'gross' => number_format((float)$gross, 2, '.', ''),
            'deductions' => number_format((float)$deductions, 2, '.', '')
        ]);

        sendSuccess([
            'id' => (int)$pdo->lastInsertId()
        ], 201);
    }

    sendError('Endpoint not found', 404);

} catch (PDOException $error) {
    if ($error->errorInfo[1] === 1062) {
        sendError('Duplicate record', 409);
    }

    error_log($error->getMessage());
    sendError('A database error occurred', 500);
} catch (Throwable $error) {
    error_log($error->getMessage());
    sendError('An unexpected server error occurred', 500);
}