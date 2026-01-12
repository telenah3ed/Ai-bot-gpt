<?php
$token = "00000";
$APIVD = "https://viscodev.x10.mx/GPT-4/api.php";
function sendApiRequest($url, $data = null, $headers = []) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        
        if (empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: multipart/form-data'
            ]);
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['response' => $response, 'http_code' => $httpCode];
}


function bot($method, $datas = []) {
    global $token;
    $url = "https://api.telegram.org/bot" . $token . "/" . $method;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($ch);
    if (curl_error($ch)) {
        return null;
    }
    return json_decode($res);
}

$update = json_decode(file_get_contents('php://input'));
$message = $update->message ?? null;
$callback_query = $update->callback_query ?? null;

if ($callback_query) {
    $call_data = $callback_query->data;
    $call_chat_id = $callback_query->message->chat->id;
    $call_id = $callback_query->id;
    $call_message_id = $callback_query->message->message_id;
    $call_first_name = $callback_query->from->first_name ?? 'المستخدم';
}

function sendTypingAction($chatId) {
    bot('sendChatAction', [
        'chat_id' => $chatId,
        'action' => 'typing'
    ]);
}

function processWithAI($text, $chatId, $messageId) {
    global $APIVD;
    
    $data = [
        'message' => $text,
        'chat_id' => $chatId,
        'message_id' => $messageId
    ];
    
    $result = sendApiRequest($APIVD, json_encode($data), ['Content-Type: application/json']);
    
    if ($result['http_code'] == 200) {
        $responseData = json_decode($result['response'], true);
        return $responseData;
    }
    
    return ['success' => false, 'error' => 'فشل في الاتصال بالخادم'];
}

function getChannelButton() {
    return [
        'inline_keyboard' => [
            [
                [
                    'text' => '📢 قناة البوت ',
                    'url' => 'https://t.me/Hacker_Igres'
                ]
            ]
        ]
    ];
}

function getStartKeyboard() {
    return [
        'inline_keyboard' => [
            [
                [
                    'text' => '📢 قناة البوت ',
                    'url' => 'https://t.me/Hacker_Igres'
                ]
            ],
            [
                [
                    'text' => '🚀 ابدأ المحادثة',
                    'callback_data' => 'start_chat'
                ]
            ]
        ]
    ];
}

function sendWelcomeMessage($chatId, $firstName) {
    $welcomeText = "👋 <b>أهلاً وسهلاً بك {$firstName}!</b>\n\n";
    $welcomeText .= "🤖 <b>أنا بوت الذكاء الاصطناعي المتقدم</b>\n\n";
    $welcomeText .= "✨ <b>المميزات:</b>\n";
    $welcomeText .= "• 💬 دردشة ذكية مع الذكاء الاصطناعي\n";
    $welcomeText .= "• 🚀 معالجة سريعة ودقيقة\n";
    $welcomeText .= "🔍 <b>كيفية الاستخدام:</b>\n";
    $welcomeText .= "ما عليك سوى إرسال رسالة وسأرد عليك فوراً!\n\n";
    $welcomeText .= "⚡ <b>لبدء المحادثة:</b>\n";
    $welcomeText .= "اضغط على الزر أدناه أو اكتب رسالة مباشرة";
    
    return bot('sendPhoto', [
        'chat_id' => $chatId,
        'photo' => 'https://t.me/bgrtiio/30',
        'caption' => $welcomeText,
        'parse_mode' => 'HTML',
        'reply_markup' => json_encode(getStartKeyboard())
    ]);
}

function processMessage($message) {
    $message_id = $message->message_id;
    $chat_id = $message->chat->id;
    $user_id = $message->from->id;
    $first_name = $message->from->first_name ?? 'المستخدم';
    $text = isset($message->text) ? $message->text : '';

    if($text == '/start') {
        sendWelcomeMessage($chat_id, $first_name);
        return;
    }

    if(empty($text)) {
        bot('sendMessage', [
            'chat_id' => $chat_id,
            'text' => '⚠️ أرسل نصاً للدردشة مع الذكاء الاصطناعي',
            'reply_to_message_id' => $message_id
        ]);
        return;
    }
    
    $processing_msg = bot('sendMessage', [
        'chat_id' => $chat_id,
        'text' => '☕',
        'reply_to_message_id' => $message_id
    ]);
    
 
    sendTypingAction($chat_id);
    
    
    $aiResponse = processWithAI($text, $chat_id, $message_id);
    
 
    if($processing_msg && isset($processing_msg->result->message_id)) {
        bot('deleteMessage', [
            'chat_id' => $chat_id,
            'message_id' => $processing_msg->result->message_id
        ]);
    }
    
    if(isset($aiResponse['success']) && $aiResponse['success']) {
        bot('sendMessage', [
            'chat_id' => $chat_id,
            'text' => $aiResponse['response'],
            'reply_to_message_id' => $message_id,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode(getChannelButton())
        ]);
    } else {
        $errorMsg = "❌ <b>حدث خطأ:</b> " . ($aiResponse['error'] ?? 'خطأ غير معروف');
        bot('sendMessage', [
            'chat_id' => $chat_id,
            'text' => $errorMsg,
            'reply_to_message_id' => $message_id,
            'parse_mode' => 'HTML'
        ]);
    }
}


if(isset($callback_query) && $callback_query) {
   
    if($call_data == '/start' || $call_data == 'start_chat') {
       
        bot('deleteMessage', [
            'chat_id' => $call_chat_id,
            'message_id' => $call_message_id
        ]);
        
        if($call_data == '/start') {
            sendWelcomeMessage($call_chat_id, $call_first_name);
        } else if($call_data == 'start_chat') {
            bot('sendMessage', [
                'chat_id' => $call_chat_id,
                'text' => "💬 <b>أهلاً بك في وضع المحادثة!</b>\n\n" .
                          "يمكنك الآن إرسال أي رسالة وسأرد عليك باستخدام الذكاء الاصطناعي.\n\n" .
                          "🚀 <b>اكتب رسالتك الآن...</b>",
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode(getChannelButton())
            ]);
        }
        
       
        bot('answerCallbackQuery', [
            'callback_query_id' => $call_id,
            'text' => '✅ تم البدء'
        ]);
    }
} else if(isset($message) && $message) {
    
    processMessage($message);
} else {
  
    if (isset($_GET['test'])) {
        $testText = $_GET['test'] ?? 'مرحبا';
        $testChatId = $_GET['chat_id'] ?? '123456';
        $testMessageId = $_GET['message_id'] ?? '1';
        
        $result = processWithAI($testText, $testChatId, $testMessageId);
        echo "<pre>";
        print_r($result);
        echo "</pre>";
    } else {
        echo "@hakme1 - Bot is running!";
    }
}