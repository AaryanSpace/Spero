<?php
// ====================================================
// SPERO BROWSER - AI Brain (brain.php) v2.0
// FIX #19: added log_only endpoint so JS can save logs
// FIX #19: session_start() added so $userId works
// ====================================================
session_start();  // FIX #19: needed to read $_SESSION['user_id']
include 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache');
error_reporting(0);
ini_set('display_errors', 0);

// ====================================================
// FIX #19 — LOG-ONLY MODE (called from voice_engine.js)
// JS sends: log_only=1&command=...&reply=...&action=...&url=...
// ====================================================
if (!empty($_POST['log_only'])) {
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($userId > 0) {
        $cmd    = mysqli_real_escape_string($conn, substr(trim($_POST['command'] ?? ''), 0, 500));
        $reply  = mysqli_real_escape_string($conn, substr(trim($_POST['reply']   ?? ''), 0, 500));
        $action = mysqli_real_escape_string($conn, substr(trim($_POST['action']  ?? 'chat'), 0, 100));
        $url    = mysqli_real_escape_string($conn, substr(trim($_POST['url']     ?? ''), 0, 500));
        if ($url) {
            mysqli_query($conn, "INSERT INTO command_history (user_id, command, ai_reply, action_taken, url_opened, created_at)
                VALUES ($userId, '$cmd', '$reply', '$action', '$url', NOW())");
        } else {
            mysqli_query($conn, "INSERT INTO command_history (user_id, command, ai_reply, action_taken, created_at)
                VALUES ($userId, '$cmd', '$reply', '$action', NOW())");
        }
    }
    echo json_encode(['ok' => true]);
    exit;
}

function respond($reply, $action = 'chat', $value = null, $category = 'conversation') {
    echo json_encode([
        "reply"    => (string)$reply,
        "action"   => (string)$action,
        "category" => (string)$category,
        "value"    => $value,
        "lang_code"=> "en-IN"
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Get command
$command = '';
if (!empty($_POST['command'])) {
    $command = strtolower(trim($_POST['command']));
} else {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) $command = strtolower(trim($json['command'] ?? $json['text'] ?? ''));
}
if (empty($command)) respond("I didn't catch that. Try again.");

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// ====================================================
// POPULAR SITES
// ====================================================
$popularSites = [
    'youtube'     => 'https://www.youtube.com',
    'youtube music'=> 'https://music.youtube.com',
    'google'      => 'https://www.google.com',
    'instagram'   => 'https://www.instagram.com',
    'facebook'    => 'https://www.facebook.com',
    'whatsapp'    => 'https://web.whatsapp.com',
    'chatgpt'     => 'https://chatgpt.com',
    'github'      => 'https://github.com',
    'gmail'       => 'https://mail.google.com',
    'amazon'      => 'https://www.amazon.in',
    'flipkart'    => 'https://www.flipkart.com',
    'netflix'     => 'https://www.netflix.com',
    'twitter'     => 'https://www.x.com',
    'x'           => 'https://www.x.com',
    'linkedin'    => 'https://www.linkedin.com',
    'wikipedia'   => 'https://www.wikipedia.org',
    'reddit'      => 'https://www.reddit.com',
    'gemini'      => 'https://gemini.google.com',
    'drive'       => 'https://drive.google.com',
    'classroom'   => 'https://classroom.google.com',
    'jiohotstar'  => 'https://www.jiohotstar.com',
    'hotstar'     => 'https://www.jiohotstar.com',
    'maps'        => 'https://maps.google.com',
    'meet'        => 'https://meet.google.com',
    'spotify'     => 'https://open.spotify.com',
    'telegram'    => 'https://web.telegram.org',
    'discord'     => 'https://discord.com',
    'prime'       => 'https://www.primevideo.com',
    'pinterest'   => 'https://www.pinterest.com',
];

// ====================================================
// RULE-BASED FAST PROCESSING
// ====================================================

// SCROLL
if (strpos($command,'scroll down')!==false||strpos($command,'go down')!==false) {
    saveHistory($userId,$command,'Scrolling down','scroll_down');
    respond('Scrolling down.','scroll_down',null,'browser_action');
}
if (strpos($command,'scroll up')!==false||strpos($command,'go up')!==false) {
    saveHistory($userId,$command,'Scrolling up','scroll_up');
    respond('Scrolling up.','scroll_up',null,'browser_action');
}

// BROWSER
if (strpos($command,'refresh')!==false||strpos($command,'reload')!==false) {
    saveHistory($userId,$command,'Refreshed','refresh');
    respond('Refreshing.','refresh',null,'browser_action');
}
if (strpos($command,'go back')!==false||$command==='back') {
    saveHistory($userId,$command,'Back','back');
    respond('Going back.','back',null,'browser_action');
}
if (strpos($command,'new tab')!==false) {
    saveHistory($userId,$command,'New tab','new_tab');
    respond('Opening a new tab.','new_tab',null,'browser_action');
}

// MUSIC — FIX #3: return YouTube Music search URL
if (strpos($command,'play')!==false) {
    $song=trim(preg_replace('/^play(\s+(the\s+)?song|\s+music)?\s*/i','',$command));
    $url='https://music.youtube.com/search?q='.urlencode($song);
    saveHistory($userId,$command,'Playing: '.$song,'open_url',$url);
    respond('Playing '.$song.' on YouTube Music.','open_url',$url,'web_nav');
}

// SEARCH
if (strpos($command,'search')!==false) {
    $term=trim(preg_replace('/^search(\s+for)?\s*/i','',$command));
    $url='https://www.google.com/search?q='.urlencode($term);
    saveHistory($userId,$command,'Searched: '.$term,'open_url',$url);
    respond('Searching for '.$term.'.','open_url',$url,'web_nav');
}

// OPEN POPULAR SITES — sort by key length (longer = more specific)
if (strpos($command,'open')!==false||strpos($command,'go to')!==false) {
    uksort($popularSites, fn($a,$b)=>strlen($b)-strlen($a));
    foreach ($popularSites as $site => $url) {
        if (strpos($command,$site)!==false) {
            saveHistory($userId,$command,'Opened '.$site,'open_url',$url);
            respond('Opening '.ucfirst($site).'.','open_url',$url,'web_nav');
        }
    }
    // Smart URL guess
    preg_match('/(?:open|go\s+to)\s+([a-z0-9\s\-\.]+)/i',$command,$m);
    if (!empty($m[1])) {
        $site=trim($m[1]);
        $url='https://www.'.str_replace(' ','',$site).'.com';
        saveHistory($userId,$command,'Opened '.$site,'open_url',$url);
        respond('Opening '.$site.'.','open_url',$url,'web_nav');
    }
}

// ====================================================
// GROQ AI FALLBACK
// FIX #9: system prompt asks for multilingual support
// ====================================================
// ====================================================
// UPDATED GROQ AI FOR LLAMA3-8B-8192
// ====================================================
$apiKey="YOUR_GROQ_API_KEY_HERE"; // Apni naya key yahan dalein
$apiUrl="https://api.groq.com/openai/v1/chat/completions";

$systemPrompt="You are KIBO, the AI inside Spero Browser. 
Reply in the SAME language the user uses (English/Hindi/Nepali).
CRITICAL: You MUST output ONLY a valid JSON object. Do not include any conversational text before or after the JSON.

{
  \"reply\": \"Your short spoken response here\",
  \"action\": \"chat\",
  \"category\": \"conversation\",
  \"value\": null
}";

$requestData=[
    "model"=>"llama3-8b-8192", // Force stable model
    "messages"=>[
        ["role"=>"system", "content"=>$systemPrompt],
        ["role"=>"user", "content"=>$command]
    ],
    "response_format"=>["type"=>"json_object"], // Force JSON mode
    "temperature"=>0.5, // Lower temperature = more stable JSON
    "max_tokens"=>150
];

$ch=curl_init($apiUrl);
curl_setopt_array($ch,[
    CURLOPT_RETURNTRANSFER=>true,
    CURLOPT_POST=>true,
    CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$apiKey],
    CURLOPT_POSTFIELDS=>json_encode($requestData),
    CURLOPT_SSL_VERIFYPEER=>false,
    CURLOPT_TIMEOUT=>10
]);
$response=curl_exec($ch);
$httpCode=curl_getinfo($ch,CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode===200 && $response) {
    $resData=json_decode($response,true);
    $aiContent = $resData['choices'][0]['message']['content'] ?? '';
    
    if (!empty($aiContent)) {
        $aiJson = json_decode($aiContent, true);
        if ($aiJson && isset($aiJson['reply'])) {
            saveHistory($userId, $command, $aiJson['reply'], $aiJson['action'] ?? 'chat');
            respond($aiJson['reply'], $aiJson['action'] ?? 'chat', $aiJson['value'] ?? null);
        }
    }
}

saveHistory($userId,$command,"I'm here!",'chat');
respond("Hey! I'm Kibo. Try saying 'open YouTube' or 'scroll down'.",'chat',null,'conversation');

// ====================================================
// HELPER: Save to DB
// FIX #19: accept optional url param, add url_opened col
// ====================================================
function saveHistory($userId, $command, $reply, $action, $url='') {
    global $conn;
    if ($userId <= 0) return;
    $command = mysqli_real_escape_string($conn, substr($command,0,500));
    $reply   = mysqli_real_escape_string($conn, substr($reply,0,500));
    $action  = mysqli_real_escape_string($conn, substr($action,0,100));
    $url     = mysqli_real_escape_string($conn, substr($url,0,500));
    if ($url) {
        mysqli_query($conn,"INSERT INTO command_history (user_id,command,ai_reply,action_taken,url_opened,created_at)
            VALUES ($userId,'$command','$reply','$action','$url',NOW())");
    } else {
        mysqli_query($conn,"INSERT INTO command_history (user_id,command,ai_reply,action_taken,created_at)
            VALUES ($userId,'$command','$reply','$action',NOW())");
    }
}
?>