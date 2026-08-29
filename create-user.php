<?php

declare(strict_types=1);

function ask(string $question): string
{
    echo $question;
    $answer = fgets(STDIN);

    if ($answer === false) {
        exit("\nCould not read terminal input.\n");
    }

    return trim($answer);
}

$envPath = __DIR__ . '/.env';

if (!file_exists($envPath)) {
    exit(".env file was not found in: " . $envPath . PHP_EOL);
}

$env = [];

foreach (file(
    $envPath,
    FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
) as $line) {
    $line = trim($line);

    if ($line === '' || str_starts_with($line, '#')) {
        continue;
    }

    [$key, $value] = array_pad(explode('=', $line, 2), 2, '');

    $env[trim($key)] = trim($value);
}

$email = ask('Email: ');
$password = ask('Password: ');
$role = ask('Role (hr/manager): ');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid email address." . PHP_EOL);
}

if (strlen($password) < 8) {
    exit("Password must contain at least 8 characters." . PHP_EOL);
}

if (!in_array($role, ['hr', 'manager'], true)) {
    exit("Role must be hr or manager." . PHP_EOL);
}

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
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $statement = $pdo->prepare(
        'INSERT INTO users (email, password_hash, role)
         VALUES (:email, :password_hash, :role)'
    );

    $statement->execute([
        'email' => $email,
        'password_hash' => $passwordHash,
        'role' => $role
    ]);

    echo PHP_EOL . "User created successfully." . PHP_EOL;
} catch (PDOException $error) {
    if ($error->errorInfo[1] ?? null === 1062) {
        exit("That email address already exists." . PHP_EOL);
    }

    exit("Database error: " . $error->getMessage() . PHP_EOL);
}