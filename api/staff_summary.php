<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['STAFF', 'ADMIN']);
header('Content-Type: application/json');

try {
    $staffId = current_user()['id'];
    if (current_user()['role_key'] === 'ADMIN' && isset($_POST['staff_id'])) {
        $staffId = (int)$_POST['staff_id'];
    }

    $stats = db_fetch_one(
        "SELECT
            COUNT(*) AS total_packages,
            SUM(CASE WHEN delivery_status = 'DELIVERED' THEN 1 ELSE 0 END) AS delivered_count,
            SUM(CASE WHEN delivery_status IN ('CREATED','PICKED','IN_TRANSIT') THEN 1 ELSE 0 END) AS pending_count
        FROM packages
        WHERE staff_id = :staff_id
          AND DATE(created_at) = CURDATE()",
        ['staff_id' => $staffId]
    );

    $total = (int)($stats['total_packages'] ?? 0);
    $delivered = (int)($stats['delivered_count'] ?? 0);
    $pending = (int)($stats['pending_count'] ?? 0);

    $summaryText = "Today you handled {$total} packages. Delivered: {$delivered}. Pending: {$pending}. Focus next on pending routes to improve on-time delivery.";
    $modelSource = 'RULE_BASED';

    if (defined('ENABLE_GEMINI') && ENABLE_GEMINI && defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
        $prompt = "You are an operations assistant for a courier company.\n" .
            "Generate a concise staff daily summary with:\n" .
            "1) Performance overview\n2) Key risk or delay insight\n3) Next best action\n" .
            "Use this data:\n" .
            "- Total packages: {$total}\n" .
            "- Delivered: {$delivered}\n" .
            "- Pending: {$pending}\n" .
            "Keep output under 120 words and professional.";

        $payload = json_encode([
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . rawurlencode(GEMINI_API_KEY));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if (!$curlErr && $raw !== false && $code < 400) {
            $data = json_decode($raw, true);
            $geminiText = trim((string)($data['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($geminiText !== '') {
                $summaryText = $geminiText;
                $modelSource = 'GEMINI';
            }
        }
    }

    db_query(
        'INSERT INTO staff_daily_summaries (staff_id, summary_date, total_packages, delivered_count, pending_count, ai_summary_text, model_source)
         VALUES (:staff_id, CURDATE(), :total, :delivered, :pending, :text, :model_source)
         ON DUPLICATE KEY UPDATE
            total_packages = VALUES(total_packages),
            delivered_count = VALUES(delivered_count),
            pending_count = VALUES(pending_count),
            ai_summary_text = VALUES(ai_summary_text),
            model_source = VALUES(model_source)',
        [
            'staff_id' => $staffId,
            'total' => $total,
            'delivered' => $delivered,
            'pending' => $pending,
            'text' => $summaryText,
            'model_source' => $modelSource
        ]
    );

    echo json_encode([
        'success' => true,
        'total_packages' => $total,
        'delivered_count' => $delivered,
        'pending_count' => $pending,
        'summary' => $summaryText,
        'model_source' => $modelSource
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
