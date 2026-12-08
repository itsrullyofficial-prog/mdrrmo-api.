<?php
declare(strict_types=1);

/**
 * Tomas Oppus (San Isidro) MDRRMO Command Center - Incident List API
 * GET /api/incidents/list.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function mdrrmoIncidentListResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET, OPTIONS');
    mdrrmoIncidentListResponse(405, [
        'success' => false,
        'message' => 'Method not allowed. Use GET to retrieve incidents.',
    ]);
}

try {
    $databaseFile = dirname(__DIR__, 3) . '/src/db_connection.php';
    if (!is_file($databaseFile) || !is_readable($databaseFile)) {
        throw new RuntimeException('Database connection helper not found or unreadable: ' . $databaseFile);
    }

    require_once $databaseFile;
    require_once dirname(__DIR__, 3) . '/src/incident_photos.php';

    if (!function_exists('getDatabaseConnection')) {
        throw new RuntimeException('getDatabaseConnection() is not defined in db_connection.php.');
    }

    $pdo = getDatabaseConnection();
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Database helper did not return a valid PDO connection.');
    }

    ensureEmergencyIncidentsTable($pdo);

    $hasPhotoTable = incidentPhotosTableExists($pdo);
    $sql = $hasPhotoTable
        ? '
            SELECT
                i.incident_id,
                i.emergency_type,
                i.description,
                i.persons_affected,
                i.latitude,
                i.longitude,
                i.gps_accuracy,
                i.status,
                i.reported_at,
                (p.incident_id IS NOT NULL) AS has_photo
            FROM public.emergency_incidents i
            LEFT JOIN public.incident_photos p
                ON p.incident_id = i.incident_id
            WHERE 1 = 1
        '
        : '
            SELECT
                i.incident_id,
                i.emergency_type,
                i.description,
                i.persons_affected,
                i.latitude,
                i.longitude,
                i.gps_accuracy,
                i.status,
                i.reported_at,
                FALSE AS has_photo
            FROM public.emergency_incidents i
            WHERE 1 = 1
        ';

    $params = [];

    if (isset($_GET['status']) && trim((string) $_GET['status']) !== '') {
        $sql .= ' AND LOWER(i.status) = LOWER(:status)';
        $params['status'] = trim((string) $_GET['status']);
    }

    if (isset($_GET['type']) && trim((string) $_GET['type']) !== '') {
        $sql .= ' AND LOWER(i.emergency_type) = LOWER(:type)';
        $params['type'] = trim((string) $_GET['type']);
    }

    $requestedLimit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
    if ($requestedLimit === false || $requestedLimit === null) {
        $requestedLimit = 100;
    }

    $limit = max(1, min(500, $requestedLimit));
    $sql .= '
        ORDER BY i.reported_at DESC NULLS LAST, i.incident_id DESC
        LIMIT ' . $limit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $baseUrl = buildPublicBaseUrl();

    foreach ($incidents as &$incident) {
        $id = isset($incident['incident_id']) ? (int) $incident['incident_id'] : 0;
        $incident['incident_id'] = $id;

        if (isset($incident['persons_affected']) && is_numeric($incident['persons_affected'])) {
            $incident['persons_affected'] = (int) $incident['persons_affected'];
        }

        foreach (['latitude', 'longitude', 'gps_accuracy'] as $field) {
            if (isset($incident[$field]) && is_numeric($incident[$field])) {
                $incident[$field] = (float) $incident[$field];
            }
        }

        $hasPhoto = filter_var($incident['has_photo'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $incident['has_photo'] = $hasPhoto;
        $incident['photo_path'] = $hasPhoto && $id > 0 ? ('/api/incidents/photo.php?id=' . $id) : null;
        $incident['photo_url'] = ($hasPhoto && $id > 0 && $baseUrl !== '') ? ($baseUrl . $incident['photo_path']) : $incident['photo_path'];
    }
    unset($incident);

    mdrrmoIncidentListResponse(200, [
        'success' => true,
        'message' => 'Emergency reports retrieved successfully.',
        'count' => count($incidents),
        'data' => $incidents,
    ]);
} catch (Throwable $e) {
    error_log('MDRRMO incident list API error: ' . $e->getMessage());
    mdrrmoIncidentListResponse(500, [
        'success' => false,
        'message' => 'Unable to retrieve incident reports. Check the Render server logs.',
    ]);
}
