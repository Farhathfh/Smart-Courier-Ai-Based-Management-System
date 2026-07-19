<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

function public_chat_is_greeting(string $lower): bool
{
    return (bool)preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening)\b/', $lower);
}

function gemini_public_chat(string $userMessage): ?string
{
    if (!defined('ENABLE_GEMINI') || !ENABLE_GEMINI || !defined('GEMINI_API_KEY') || GEMINI_API_KEY === '') {
        return null;
    }

    $instructions = "You are a warm, concise assistant on the Smart Courier website homepage. Visitors are browsing in public — they are not logged in.\n"
        . "Explain in plain language (about 2–6 short sentences unless they ask for detail):\n"
        . "- Customers: Register / Login, then use Package History, Package Payment, Live Tracking (after payment), and AI Track for logged-in help.\n"
        . "- Personal package status or tracking IDs: they must log in as a customer — you cannot look up their shipment from here.\n"
        . "- Rough delivery time: point them to the Quick Estimate section on this same homepage.\n"
        . "- Staff / Driver / Admin: one sentence each on what those portals are for.\n"
        . "Never invent tracking numbers, prices, or claim you accessed a database. If unsure, suggest Login or the Contact section.\n\n"
        . "Visitor message:\n"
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

function public_chat_rule_answer(string $lower): string
{
    if (public_chat_is_greeting($lower)) {
        return "Hello! I'm the Smart Courier assistant. I can explain how tracking, payments, and our portals work. For your own packages, log in as a customer — then you can use AI Track or Package History with your tracking ID (starts with SC). What would you like to know?";
    }
    if (str_contains($lower, 'register') || str_contains($lower, 'sign up') || str_contains($lower, 'create account')) {
        return "Use the Register link in the header to create a customer account. After you verify and log in, you'll see Package Payment, Live Tracking, Package History, and AI Track in your dashboard.";
    }
    if (str_contains($lower, 'login') || str_contains($lower, 'sign in') || str_contains($lower, 'log in')) {
        return "Click Login at the top, choose Customer (or your role), and sign in. Customers get tracking, payments, and the AI assistant with their own data once authenticated.";
    }
    if (str_contains($lower, 'track') || str_contains($lower, 'where is my package') || str_contains($lower, 'tracking code') || str_contains($lower, 'tracking id')) {
        return "To see live status and maps, log in as a customer. Your tracking codes appear in Package History and after checkout. Paste your ID in AI Track for a friendly summary, or open Live Package Tracking once the package is paid.";
    }
    if (str_contains($lower, 'eta') || str_contains($lower, 'how long') || str_contains($lower, 'how fast') || str_contains($lower, 'delivery time')) {
        return "Exact ETAs depend on distance and traffic. On this page, use the Quick Estimate section for a rough idea. After you book a shipment and log in, you'll see AI-powered estimates on your package.";
    }
    if (str_contains($lower, 'pay') || str_contains($lower, 'payment') || str_contains($lower, 'stripe') || str_contains($lower, 'card')) {
        return "Customers pay online from the Package Payment area after logging in. Once payment succeeds, Live Tracking unlocks for that shipment.";
    }
    if (str_contains($lower, 'price') || str_contains($lower, 'cost') || str_contains($lower, 'fee') || str_contains($lower, 'how much')) {
        return "Pricing follows active rules staff use when registering a package. For a ballpark, try Quick Estimate on this page with distance and weight; exact totals appear on your package after booking.";
    }
    if (str_contains($lower, 'contact') || str_contains($lower, 'email') || str_contains($lower, 'phone') || str_contains($lower, 'support')) {
        return "Scroll to the Contact section on this page to send us a message. For account-specific issues, logging in first helps us route you faster.";
    }
    if (str_contains($lower, 'staff')) {
        return "Staff register packages, set pricing, assign drivers, and can generate daily AI summaries. Access requires a staff login.";
    }
    if (str_contains($lower, 'driver')) {
        return "Drivers see assigned stops, can share live location in Driver Mode, and update delivery status. They sign in with a driver account.";
    }
    if (str_contains($lower, 'admin')) {
        return "Admin manages users, pricing rules, offers, monitoring, and analytics across the platform.";
    }
    if (str_contains($lower, 'thank')) {
        return "You're welcome! If you need anything else, ask here or use the Contact section.";
    }

    return "I'm here to help with Smart Courier basics: tracking (after customer login), payments, Quick Estimate on this page, and our customer/staff/driver portals. Try asking how to track a package, how to register, or what Live Tracking does. For personal shipment details, please log in first.";
}

try {
    $question = trim((string)($_POST['question'] ?? ''));
    if ($question === '') {
        throw new RuntimeException('Please type a message.');
    }
    if (strlen($question) > 4000) {
        $question = substr($question, 0, 4000);
    }

    $lower = strtolower($question);
    $source = 'RULE_BASED';

    $gemini = gemini_public_chat($question);
    if ($gemini !== null) {
        $answer = $gemini;
        $source = 'GEMINI';
    } else {
        $answer = public_chat_rule_answer($lower);
    }

    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'model_source' => $source,
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
