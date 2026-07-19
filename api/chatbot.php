<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['CUSTOMER']);
header('Content-Type: application/json');

/**
 * Codes from generate_tracking_code(): SC + 8 hex chars + time(His) = 6 digits.
 */
function extract_tracking_code_from_message(string $text): ?string
{
    if (preg_match('/\b(SC[0-9A-F]{8}\d{6})\b/i', $text, $m)) {
        return strtoupper($m[1]);
    }
    return null;
}

function customer_chat_is_tracking_intent(string $lower): bool
{
    $phrases = [
        'track my', 'track a', 'track the', 'tracking', 'trace my',
        'where is my', 'where\'s my', "where's my", 'wheres my',
        'package status', 'my package', 'shipment', 'delivery status',
        'when will my', 'when my package', 'eta ', ' eta',
        'estimated delivery', 'estimated arrival', 'locate my',
        'order status', 'follow my', 'status of my', 'check my package',
        'where my package', 'package where', 'delivery estimate',
    ];
    foreach ($phrases as $p) {
        if (str_contains($lower, $p)) {
            return true;
        }
    }
    if (preg_match('/\b(track|tracing)\b/', $lower)) {
        return !str_contains($lower, 'soundtrack');
    }
    return false;
}

function format_customer_package_chat_answer(array $p): string
{
    $lines = [];
    $lines[] = 'Hi! Here is a summary for tracking ID ' . $p['tracking_code'] . '.';
    $lines[] = '';
    $lines[] = '• Delivery status: ' . $p['delivery_status'];
    $lines[] = '• Payment: ' . $p['payment_status'];
    $lines[] = '• Sender: ' . $p['sender_name'];
    $lines[] = '• Receiver: ' . $p['receiver_name'];
    $lines[] = '• Total: LKR ' . $p['final_amount'] . ' (fee LKR ' . $p['fee_amount'] . ', discount LKR ' . $p['discount_amount'] . ')';
    $lines[] = '• Weight: ' . $p['package_weight_kg'] . ' kg — Route distance: ' . $p['distance_km'] . ' km';

    $driver = trim((string)($p['driver_name'] ?? ''));
    if ($driver !== '') {
        $lines[] = '• Driver: ' . $driver;
    }

    $lines[] = '';
    $lines[] = 'Delivery timing:';

    $deliveredAt = $p['delivered_at'] ?? null;
    if ($deliveredAt !== null && (string)$deliveredAt !== '') {
        $lines[] = '• Delivered at: ' . $deliveredAt . '.';
    } else {
        $expected = $p['expected_delivery_at'] ?? null;
        if ($expected !== null && (string)$expected !== '') {
            $lines[] = '• Expected delivery target: ' . $expected . '.';
        }
        $etaMin = $p['ai_eta_minutes'] ?? null;
        if ($etaMin !== null && $etaMin !== '') {
            $eta = (int)$etaMin;
            $conf = $p['ai_eta_confidence'] ?? null;
            $confBit = ($conf !== null && $conf !== '') ? ', confidence about ' . round((float)$conf, 1) . '%' : '';
            $traffic = trim((string)($p['ai_traffic_level'] ?? ''));
            $trafficBit = $traffic !== '' ? ', traffic level: ' . $traffic : '';
            $lines[] = '• AI estimate: roughly ' . $eta . ' minutes from the last prediction' . $confBit . $trafficBit . '.';
        } elseif ($deliveredAt === null || (string)$deliveredAt === '') {
            $lines[] = '• No fresh minute-by-minute AI estimate is stored right now. Check Package History or Live Tracking for the latest movement.';
        }
    }

    $lines[] = '';
    $lines[] = 'Suggestions:';
    if (($p['payment_status'] ?? '') === 'UNPAID') {
        $lines[] = '• Finish payment under Package Payment to unlock live map tracking.';
    }
    if (($p['payment_status'] ?? '') === 'PAID' && ($p['delivery_status'] ?? '') !== 'DELIVERED') {
        $lines[] = '• Use Live Package Tracking and pick this code to open the live map.';
    }
    $lines[] = '• Open Package History any time for the full timeline and every field.';

    $lines[] = '';
    $lines[] = 'Ask me another question any time, or paste a different tracking ID.';

    return implode("\n", $lines);
}

function gemini_customer_chat(string $userMessage): ?string
{
    if (!defined('ENABLE_GEMINI') || !ENABLE_GEMINI || !defined('GEMINI_API_KEY') || GEMINI_API_KEY === '') {
        return null;
    }

    $instructions = "You are Smart Courier's friendly customer assistant. The customer is logged into the Smart Courier customer portal.\n"
        . "Reply in a warm, conversational tone. Keep answers concise (about 2–5 short sentences) unless they clearly want more detail.\n"
        . "You may explain: Package Payment, Live Package Tracking (for paid packages), Package History, Profile, and general courier workflow.\n"
        . "Never invent tracking numbers, ETAs, or package facts. If they need their own shipment data, ask them to paste their tracking ID (it starts with SC).\n"
        . "Do not say you looked up a package unless the user pasted a code and the system would have matched it — you only have their message, not database rows.\n\n"
        . "Customer message:\n"
        . $userMessage;

    $payload = json_encode([
        'contents' => [
            [
                'parts' => [
                    ['text' => $instructions],
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES);

    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . rawurlencode(GEMINI_API_KEY));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 35,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr !== '' || $raw === false || $httpCode >= 400) {
        return null;
    }

    $data = json_decode($raw, true);
    $text = trim((string)($data['candidates'][0]['content']['parts'][0]['text'] ?? ''));
    return $text !== '' ? $text : null;
}

function customer_chat_fallback_answer(string $lower): string
{
    if (preg_match('/^(hi|hello|hey|good morning|good afternoon)\b/', $lower)) {
        return "Hello! I'm your Smart Courier assistant. Ask me how anything works in your portal, or paste your tracking ID (starts with SC) and I'll summarize your package, timing, and useful next steps.";
    }
    if (str_contains($lower, 'pay') || str_contains($lower, 'payment') || str_contains($lower, 'stripe')) {
        return "You can complete pending payments under Package Payment. Once a package is paid, Live Package Tracking lets you follow it on the map. Paste a tracking ID if you'd like me to recap that shipment's details.";
    }
    if (str_contains($lower, 'how to') || str_contains($lower, 'help')) {
        return "Try Package History to see every shipment on your account, Package Payment for checkout, and Live Package Tracking after payment. I'm also happy to answer specific questions — or paste a tracking code for your personal summary.";
    }
    return "I'm here to help in a friendly way. You can ask how the customer portal works, or paste your tracking ID (format SC…) for full details and delivery timing hints. What would you like to know?";
}

try {
    $question = trim((string)($_POST['question'] ?? ''));
    if ($question === '') {
        throw new RuntimeException('Please type a message.');
    }

    $user = current_user();
    if (!$user) {
        throw new RuntimeException('Not logged in.');
    }
    $customerId = (int)$user['id'];
    $lower = strtolower($question);

    $answer = '';
    $source = 'RULE_BASED';

    $code = extract_tracking_code_from_message($question);
    if ($code !== null) {
        $pkg = db_fetch_one(
            'SELECT p.*, d.full_name AS driver_name
             FROM packages p
             LEFT JOIN users d ON d.id = p.driver_id
             WHERE p.tracking_code = :code AND p.customer_id = :cid
             LIMIT 1',
            ['code' => $code, 'cid' => $customerId]
        );
        if ($pkg) {
            $answer = format_customer_package_chat_answer($pkg);
        } else {
            $answer = "I couldn't find tracking ID {$code} on your account. Please check the code (copy it from Package History or your receipt). If it's correct and you still don't see it, you may need a different login or staff can help link the order.";
        }
    } elseif (customer_chat_is_tracking_intent($lower)) {
        $answer = "Happy to help with your shipment! Please paste your tracking ID here so I can pull up the details and delivery timing. It usually starts with SC followed by letters and numbers — you'll find it under Package History or on your payment confirmation.";
    } else {
        $gemini = gemini_customer_chat($question);
        if ($gemini !== null) {
            $answer = $gemini;
            $source = 'GEMINI';
        } else {
            $answer = customer_chat_fallback_answer($lower);
        }
    }

    db_query(
        'INSERT INTO chatbot_logs (user_id, question, answer, model_source) VALUES (:user_id, :question, :answer, :model_source)',
        [
            'user_id' => $user['id'],
            'question' => $question,
            'answer' => $answer,
            'model_source' => $source,
        ]
    );

    echo json_encode(['success' => true, 'answer' => $answer, 'model_source' => $source]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
