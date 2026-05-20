<?php
function containsContactDetails($text) {
    if (empty($text)) return false;
    
    $forbiddenKeywords = [
        'whatsapp', 'watsap', 'whtsapp', 'whats app', 'wa.me',
        'telegram', 'skype', 'imo', 'viber', 'wechat',
        'phone number', 'mobile number', 'contact number', 'phone no', 'mobile no',
        'number do', 'number de', 'contact karo', 'whatsapp pr', 'whatsapp par', 'whatsapp pe',
        'call me', 'contact me on', 'baat karein', 'direct client'
    ];
    
    $normalizedText = strtolower($text);
    foreach ($forbiddenKeywords as $keyword) {
        if (strpos($normalizedText, $keyword) !== false) {
            return true;
        }
    }
    
    $cleanText = preg_replace('/\b\d{4}[-\/]\d{2}[-\/]\d{2}\b/', '', $normalizedText);
    $cleanText = preg_replace('/\b\d{2}[-\/]\d{2}[-\/]\d{4}\b/', '', $cleanText);
    $cleanText = preg_replace('/[#$€£]\d+/', '', $cleanText);
    
    if (preg_match('/(?:\d[\s-]?){7,15}/', $cleanText)) {
        return true;
    }
    
    return false;
}

$testCases = [
    "Hello how are you?" => false,
    "Let's meet on 05/18/2026 for order #1234" => false,
    "The total price is $50.00" => false,
    "My number is 03001234567" => true,
    "call me at +92-300-1234567" => true,
    "whatsapp pr ao baat krte hain" => true,
    "send me your contact detail please" => false,
    "let's chat on Skype" => true,
    "please contact on whatsapp" => true
];

foreach ($testCases as $text => $expected) {
    $result = containsContactDetails($text);
    echo "\"$text\" => Expected: " . ($expected ? 'true' : 'false') . ", Got: " . ($result ? 'true' : 'false') . " (" . ($result === $expected ? 'PASS' : 'FAIL') . ")\n";
}
