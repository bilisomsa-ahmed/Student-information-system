<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dbconnection.php';

header('Content-Type: application/json; charset=utf-8');

function sis_json_response(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sis_demo_data(): array
{
    return [
        'students' => [
            ['id' => 'ST001', 'name' => 'Abebe Kebede', 'gender' => 'Male', 'department' => 'Computer Science', 'year' => '3', 'email' => 'abebe@example.com'],
            ['id' => 'ST002', 'name' => 'Amina Hassan', 'gender' => 'Female', 'department' => 'Information Technology', 'year' => '2', 'email' => 'amina@example.com'],
            ['id' => 'ST003', 'name' => 'Daniel Tadesse', 'gender' => 'Male', 'department' => 'Software Engineering', 'year' => '4', 'email' => 'daniel@example.com'],
            ['id' => 'ST004', 'name' => 'Hana Bekele', 'gender' => 'Female', 'department' => 'Information Systems', 'year' => '1', 'email' => 'hana@example.com'],
        ],
        'courses' => [
            ['id' => 'C001', 'code' => 'CS301', 'name' => 'Web Development', 'credit' => 3, 'department' => 'Computer Science'],
            ['id' => 'C002', 'code' => 'CS302', 'name' => 'Database Systems', 'credit' => 3, 'department' => 'Computer Science'],
            ['id' => 'C003', 'code' => 'IT301', 'name' => 'Network Administration', 'credit' => 3, 'department' => 'Information Technology'],
            ['id' => 'C004', 'code' => 'SE401', 'name' => 'Software Engineering', 'credit' => 3, 'department' => 'Software Engineering'],
            ['id' => 'C005', 'code' => 'IS201', 'name' => 'Information Systems', 'credit' => 3, 'department' => 'Information Systems'],
        ],
        'registrations' => [],
        'attendance' => [],
        'results' => [],
        'fees' => [],
        'library' => [],
    ];
}

function sis_store_data(PDO $conn, string $owner, array $data): void
{
    $categories = ['students', 'courses', 'registrations', 'attendance', 'results', 'fees', 'library'];
    $conn->beginTransaction();
    try {
        $remove = $conn->prepare('DELETE FROM sis_records WHERE owner_key = ?');
        $remove->execute([$owner]);
        $insert = $conn->prepare('INSERT INTO sis_records (owner_key, category, record_key, payload) VALUES (?, ?, ?, ?)');
        foreach ($categories as $category) {
            $records = $data[$category] ?? [];
            if (!is_array($records)) {
                throw new InvalidArgumentException('Invalid records supplied.');
            }
            foreach ($records as $record) {
                if (!is_array($record) || !isset($record['id']) || !is_scalar($record['id'])) {
                    throw new InvalidArgumentException('Every record needs an ID.');
                }
                $key = (string)$record['id'];
                if ($key === '' || strlen($key) > 100) {
                    throw new InvalidArgumentException('Invalid record ID.');
                }
                $insert->execute([$owner, $category, $key, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
            }
        }
        $insert->execute([$owner, '__meta', 'initialized', '{"initialized":true}']);
        $conn->commit();
    } catch (Throwable $exception) {
        $conn->rollBack();
        throw $exception;
    }
}

function sis_load_data(PDO $conn, string $owner): array
{
    $check = $conn->prepare("SELECT 1 FROM sis_records WHERE owner_key = ? AND category = '__meta' AND record_key = 'initialized'");
    $check->execute([$owner]);
    if (!$check->fetchColumn()) {
        sis_store_data($conn, $owner, sis_demo_data());
    }

    $data = sis_demo_data();
    foreach ($data as $category => $_) {
        $data[$category] = [];
    }
    $query = $conn->prepare('SELECT category, payload FROM sis_records WHERE owner_key = ? ORDER BY id');
    $query->execute([$owner]);
    foreach ($query->fetchAll() as $row) {
        if (array_key_exists($row['category'], $data)) {
            $record = json_decode($row['payload'], true);
            if (is_array($record)) {
                $data[$row['category']][] = $record;
            }
        }
    }
    return $data;
}

if (empty($_SESSION['username'])) {
    sis_json_response(['error' => 'Your session has expired. Sign in again.'], 401);
}

$owner = (string)$_SESSION['username'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        sis_json_response(['data' => sis_load_data($conn, $owner)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sis_json_response(['error' => 'Method not allowed.'], 405);
    }
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrf)) {
        sis_json_response(['error' => 'Session check failed. Reload the page and try again.'], 403);
    }
    $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $action = $body['action'] ?? '';
    if ($action === 'reset') {
        sis_store_data($conn, $owner, sis_demo_data());
        sis_json_response(['data' => sis_demo_data()]);
    }
    if ($action !== 'sync' || !isset($body['data']) || !is_array($body['data'])) {
        sis_json_response(['error' => 'Invalid request.'], 400);
    }
    sis_store_data($conn, $owner, $body['data']);
    sis_json_response(['ok' => true]);
} catch (JsonException | InvalidArgumentException $exception) {
    sis_json_response(['error' => 'Please check the submitted information and try again.'], 400);
} catch (Throwable $exception) {
    sis_json_response(['error' => 'The records could not be saved. Check the database setup and try again.'], 500);
}
