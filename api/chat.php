<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

$adminActions = ['test_key', 'delete_session', 'list_sessions', 'view_session'];
if (in_array($action, $adminActions)) {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
}

$csrfAdminActions = ['test_key', 'delete_session'];
if (in_array($action, $csrfAdminActions) && $method === 'POST') {
    $csrfToken = $input['csrf_token'] ?? '';
    if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

$settings = $db->getAll('site_settings');
$s = !empty($settings) ? $settings[0] : [];
$chatEnabled = ($s['chat_enabled'] ?? 'false') === 'true';

if (!$chatEnabled && !in_array($action, $adminActions)) {
    echo json_encode(['success' => false, 'message' => 'Chat is currently disabled']);
    exit;
}

$rawKeys = $s['inworld_api_keys'] ?? '';
$apiKeys = array_values(array_filter(array_map('trim', explode('|', $rawKeys))));
$botName = $s['chat_bot_name'] ?? 'SafeCore AI Assistant';
$welcomeMsg = $s['chat_welcome_message'] ?? 'Hello! How can I help you today?';
$defaultLang = $s['chat_default_language'] ?? 'en';
$inworldWorkspace = $s['inworld_workspace'] ?? '';
$inworldCharacter = $s['inworld_character'] ?? '';

function getInworldApiKey(): ?string {
    global $apiKeys;
    if (empty($apiKeys)) return null;
    return $apiKeys[array_rand($apiKeys)];
}

function callInworldAPI(string $message, string $sessionId, string $language): array {
    global $apiKeys, $inworldWorkspace, $inworldCharacter, $db, $botName;

    if (empty($apiKeys)) {
        return buildLocalResponse($message, $language);
    }

    $history = [];
    $messages = $db->where('chat_messages', 'session_id', $sessionId);
    usort($messages, function($a, $b) {
        return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
    });
    $recentMessages = array_slice($messages, -10);
    foreach ($recentMessages as $msg) {
        $history[] = [
            'role' => $msg['role'],
            'content' => $msg['message']
        ];
    }

    $lastError = null;
    foreach ($apiKeys as $key) {
        $result = makeInworldRequest($key, $message, $history, $inworldWorkspace, $inworldCharacter);
        if ($result['success']) {
            return $result;
        }
        $lastError = $result['message'] ?? 'Unknown error';
    }

    return buildLocalResponse($message, $language);
}

function makeInworldRequest(string $apiKey, string $message, array $history, string $workspace, string $character): array {
    if (empty($workspace) || empty($character)) {
        return ['success' => false, 'message' => 'Workspace and character name are required for Inworld.ai API'];
    }

    $urls = [
        "https://api.inworld.ai/v1/workspaces/{$workspace}/characters/{$character}:simpleSendText",
        "https://studio.inworld.ai/v1/workspaces/{$workspace}/characters/{$character}:simpleSendText",
    ];

    $payload = json_encode([
        'text' => $message,
        'endUserFullname' => 'Student',
    ]);

    $lastError = '';
    $lastHttpCode = 0;

    foreach ($urls as $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . $apiKey,
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            $lastError = 'Connection error: ' . $error;
            continue;
        }

        $lastHttpCode = $httpCode;

        if ($httpCode >= 200 && $httpCode < 300) {
            $data = json_decode($response, true);
            $text = $data['text'] ?? $data['response'] ?? $data['message'] ?? '';
            if (!empty($text)) {
                return ['success' => true, 'response' => $text];
            }
            if (isset($data['textList']) && !empty($data['textList'])) {
                return ['success' => true, 'response' => implode(' ', $data['textList'])];
            }
            if (!empty($response) && $response !== '{}') {
                return ['success' => true, 'response' => $response];
            }
        }

        if ($httpCode === 401 || $httpCode === 403) {
            return ['success' => false, 'message' => "Authentication failed (HTTP {$httpCode})", 'http_code' => $httpCode];
        }

        $lastError = "API returned HTTP {$httpCode}";
    }

    return ['success' => false, 'message' => $lastError ?: "API request failed", 'http_code' => $lastHttpCode];
}

function getDynamicCourseList(): string {
    global $db;
    try {
        $courses = $db->getAll('courses');
        $active = array_filter($courses, function($c) {
            $val = strtolower(trim($c['is_active'] ?? ''));
            return in_array($val, ['true', '1', 'yes']);
        });
        if (empty($active)) return '';
        $list = [];
        foreach ($active as $c) {
            $title = $c['title'] ?? '';
            $feeVal = $c['fees'] ?? $c['price'] ?? '';
            $price = !empty($feeVal) ? (' - ₹' . $feeVal) : '';
            $dur = !empty($c['duration']) ? (' (' . $c['duration'] . ')') : '';
            if ($title) $list[] = '• ' . $title . $dur . $price;
        }
        return implode("\n", $list);
    } catch (\Throwable $e) {
        return '';
    }
}

function getDynamicSiteInfo(): array {
    global $db;
    try {
        $s = $db->getAll('site_settings');
        $s = !empty($s) ? $s[0] : [];
        return [
            'name' => $s['site_name'] ?? 'SafeCore Safety Academy',
            'email' => $s['contact_email'] ?? 'info@safecore.academy',
            'phone' => $s['contact_phone'] ?? '+91 98765 43210',
            'address' => $s['contact_address'] ?? 'New Delhi, India',
        ];
    } catch (\Throwable $e) {
        return ['name' => 'SafeCore Safety Academy', 'email' => 'info@safecore.academy', 'phone' => '+91 98765 43210', 'address' => 'New Delhi, India'];
    }
}

function buildLocalResponse(string $message, string $language): array {
    $msg = mb_strtolower(trim($message));
    $msg = preg_replace('/\s+/', ' ', $msg);

    $site = getDynamicSiteInfo();
    $siteName = $site['name'];
    $siteEmail = $site['email'];
    $sitePhone = $site['phone'];
    $siteAddr = $site['address'];

    $dynamicCourses = getDynamicCourseList();
    $defaultCourseList = "• Diploma in Industrial Safety Management\n• PG Diploma in Industrial Safety Management\n• Rigger / Rigging Supervisor / Rigging Foreman\n• Scaffolder / Scaffolding Supervisor / Scaffolding Inspector\n• Authorized Gas Tester\n• BBS (Behavior Based Safety)\n• PTW (Permit to Work)\n• Chemical Handling & Material Handling\n• Fire Fighting & Fire Safety";
    $courseList = $dynamicCourses ?: $defaultCourseList;

    $hiResponses = [
        'greeting' => "नमस्ते! {$siteName} में आपका स्वागत है।\n\nमैं आपकी इन बातों में मदद कर सकता हूँ:\n• Courses और Programs\n• Admission और Enrollment\n• Certificates\n• Fees और Payment\n• Trade Validation\n• Contact जानकारी\n\nआप क्या जानना चाहेंगे?",
        'courses' => "हम ये professional safety courses offer करते हैं:\n\n{$courseList}\n\nसभी courses Online और Offline दोनों modes में available हैं। हर course में video lessons, study materials और certificate शामिल है।\n\n👉 सभी courses देखें: /courses",
        'about' => "{$siteName} एक Industrial Safety Training संस्थान है जो Government Recognized certifications देता है।\n\n• ISO Certified और AICTE Approved\n• Experienced Trainers\n• Online + Offline Learning\n• Practical Training\n\n👉 और जानें: /about",
        'contact' => "हमसे संपर्क करें:\n\n📧 Email: {$siteEmail}\n📞 Phone: {$sitePhone}\n📍 पता: {$siteAddr}\n🕐 समय: सोमवार-शनिवार, सुबह 9 से शाम 6 बजे\n\nWhatsApp पर भी message कर सकते हैं!",
        'enroll' => "Course में enroll करने के steps:\n\n1. Register — website पर account बनाएं\n2. Payment — Online payment करें\n3. Login — अपना ID और Password मिलेगा\n4. Study — Video lessons और notes से पढ़ाई करें\n5. Exam — Online MCQ exam दें\n6. Certificate — Pass करने पर certificate मिलेगा\n\n👉 Register करें: /auth/register\n👉 Courses देखें: /courses",
        'exam' => "हमारी परीक्षा प्रणाली:\n\n• Format: MCQ (Multiple Choice Questions)\n• Time-bound online exams\n• तुरंत Result और Auto-grading\n• Pass करने पर automatic certificate\n• Re-attempt facility available\n\nExam कहीं से भी online दे सकते हैं!",
        'certificate' => "हमारे certificates:\n\n• Government Recognized\n• QR Code से Verify हो सकता है\n• Digital Certificate (download और print)\n• Industry में मान्य\n\nCourse complete और exam pass करने के बाद certificate automatically मिलता है।\n\n👉 Certificate Verify करें: /verify-certificate",
        'price' => "हमारे courses की fees competitive हैं।\n\n• Flexible payment options\n• Discount coupons available\n• Online payment (UPI, Cards, Net Banking)\n\nDetailed pricing के लिए:\n👉 Courses page देखें: /courses\n📞 Call करें: {$sitePhone}",
        'thanks' => "धन्यवाद! कोई और सवाल हो तो पूछें, हम यहाँ हैं।",
        'bye' => "अलविदा! {$siteName} से chat करने के लिए धन्यवाद। कभी भी वापस आएं!",
        'help' => "मैं {$siteName} का AI Assistant हूँ। मैं इन topics में मदद कर सकता हूँ:\n\n• Courses — सभी training programs की जानकारी\n• Enrollment — कैसे join करें\n• Certificates — verification और details\n• Contact — हमसे संपर्क करें\n• Trade Validation — trade assessments\n• Pricing — fees और payment options\n• E-Learning — online classes\n\nकोई भी topic type करें!",
        'language' => "हाँ, मैं हिंदी में बात कर सकता हूँ!\n\nChat header में language selector से भाषा बदल सकते हैं। हम 20+ भाषाएं support करते हैं — Hindi, English, Bengali, Tamil, Telugu, Marathi, Gujarati, और बहुत सी भाषाएं।",
        'link' => "हमारे important pages:\n\n• Home: /\n• Courses: /courses\n• About Us: /about\n• E-Learning: /elearning\n• Trade Validation: /trade-validation\n• Certificate Verification: /verify-certificate\n• Gallery: /gallery\n• Login: /auth/login\n• Register: /auth/register\n\nWebsite: course.degitalservice.com",
        'diploma' => "Diploma in Industrial Safety Management:\n\n• Duration: 6-12 months\n• Mode: Online + Offline\n• Certificate: Government Recognized\n\nTopics: Industrial Safety, Hazard Identification, Fire Safety, Legal Compliance, Workplace Safety, Practical Training\n\n👉 Enroll करें: /courses",
        'pgdiploma' => "PG Diploma in Industrial Safety Management:\n\n• Duration: 12-18 months\n• Mode: Online + Offline\n• Certificate: Government Recognized (Advanced)\n\nAdvanced topics: Risk Management, Safety Audit, Environmental Safety, Industrial Hygiene, Emergency Planning\n\n👉 Enroll करें: /courses",
        'website' => "{$siteName} website features:\n\n• E-Learning Platform — Video lessons, PPTs, study materials\n• Online Exams — MCQ-based, auto-graded\n• Digital Certificates — QR-verifiable\n• Trade Validation — competency assessments\n• AI Chat — 24/7 instant help\n• 20+ Languages supported\n• Voice Support — text-to-speech\n• Mobile Friendly\n\n👉 Visit: course.degitalservice.com",
        'duration' => "Course durations:\n\n• Diploma in Industrial Safety: 6-12 months\n• PG Diploma: 12-18 months\n• Rigging courses: 2-4 months\n• Scaffolding courses: 2-4 months\n• Short courses: 1-4 weeks\n\nApni pace se online padh sakte hain।\n\n👉 Course details: /courses",
        'safety' => "Hamari training mein ye cover hota hai:\n\n• Fire Safety\n• Construction Safety\n• Electrical Safety\n• Industrial Safety\n• First Aid\n• Chemical Handling\n• Permit to Work (PTW)\n• Behavior Based Safety (BBS)\n• Rigging aur Scaffolding Safety\n\n👉 Courses dekhein: /courses",
        'elearning' => "Hamara E-Learning platform:\n\n• Video Lessons — multi-language audio ke saath\n• PPT Presentations\n• Study Materials — downloadable notes\n• Live Classes\n• AI Voice — 20+ languages\n• Online Exams\n• Mobile Friendly\n\n👉 Shuru karein: /elearning",
        'career' => "{$siteName} ke graduates ki demand hai — construction, manufacturing, oil & gas, power plants aur bahut se industries mein.\n\nHam career guidance aur placement support dete hain.\n\n👉 Courses dekhein: /courses",
        'trade' => "Hamare Trade Validation programs:\n\n• Rigging: Rigger, Rigging Supervisor, Rigging Foreman\n• Scaffolding: Scaffolder, Scaffolding Supervisor, Scaffolding Inspector\n• Aur: Crane Operator, Gas Cutter, Carpenter, Electrician, Bar Bender, Grinder\n\nHar trade mein competency assessment aur certification hai.\n\n👉 Details: /trade-validation",
        'accreditation' => "{$siteName} ISO Certified, AICTE Approved hai aur Government Recognized certifications deta hai.\n\n👉 Accreditations dekhein: /about",
        'ceo' => "{$siteName} experienced industrial safety professionals ne banaya hai। Hamara mission hai har workplace ko accident-free banana.\n\nTeam ke baare mein jaanein:\n👉 About Us: /about",
        'gallery' => "Hamari gallery mein training photos, site visits, practical sessions aur certification ceremonies hain.\n\n👉 Gallery dekhein: /gallery",
    ];

    $enResponses = [
        'greeting' => "Hello! Welcome to {$siteName}.\n\nI can help you with:\n• Courses and Programs\n• Admission and Enrollment\n• Certificates\n• Fees and Payment\n• Trade Validation\n• Contact Information\n\nWhat would you like to know?",
        'courses' => "We offer these professional safety courses:\n\n{$courseList}\n\nAll courses are available in Online and Offline modes. Each includes video lessons, study materials, and certification.\n\n👉 Browse all courses: /courses",
        'about' => "{$siteName} is an Industrial Safety Training institution offering Government Recognized certifications.\n\n• ISO Certified and AICTE Approved\n• Experienced Trainers\n• Online + Offline Learning\n• Practical Training\n\n👉 Learn more: /about",
        'contact' => "Get in touch with us:\n\n📧 Email: {$siteEmail}\n📞 Phone: {$sitePhone}\n📍 Address: {$siteAddr}\n🕐 Hours: Monday-Saturday, 9 AM to 6 PM IST\n\nYou can also reach us on WhatsApp!",
        'enroll' => "Enrolling is easy — follow these steps:\n\n1. Register — Create your account on our website\n2. Payment — Complete online payment\n3. Login — Get your ID and Password\n4. Study — Learn through video lessons and notes\n5. Exam — Take the online MCQ examination\n6. Certificate — Receive your certificate on passing\n\n👉 Register now: /auth/register\n👉 Browse courses: /courses",
        'exam' => "Our examination system:\n\n• Format: MCQ (Multiple Choice Questions)\n• Time-bound online examinations\n• Instant results with auto-grading\n• Automatic certificate on passing\n• Re-attempt facility available\n\nYou can take exams from anywhere — fully online!",
        'certificate' => "Our certificates:\n\n• Government Recognized\n• QR Code Verification System\n• Digital Certificate (downloadable and printable)\n• Accepted across industries\n\nCertificates are automatically generated upon course completion and exam passing.\n\n👉 Verify a certificate: /verify-certificate",
        'price' => "Our course pricing is competitive.\n\n• Flexible payment options\n• Discount coupons available\n• Online payment (UPI, Cards, Net Banking)\n\nPricing varies by course duration and level.\n\n👉 Visit courses page: /courses\n📞 Call us: {$sitePhone}",
        'thanks' => "You're welcome! If you have more questions, feel free to ask. We're here to help.",
        'bye' => "Goodbye! Thank you for chatting with {$siteName}. Feel free to come back anytime.",
        'help' => "I'm the {$siteName} AI Assistant. I can help with:\n\n• Courses — All training programs\n• Enrollment — How to join\n• Certificates — Verification and details\n• Contact — Reach our team\n• Trade Validation — Trade assessments\n• Pricing — Fees and payment options\n• Career — Job opportunities\n• E-Learning — Online classes\n\nJust type any topic or question!",
        'language' => "Yes, I can chat in multiple languages!\n\nSelect your preferred language from the dropdown at the top of this chat. We support 20+ languages including Hindi, English, Bengali, Tamil, Telugu, Marathi, Gujarati, and more.\n\nVoice output is also available in your selected language!",
        'link' => "Our important page links:\n\n• Home: /\n• Courses: /courses\n• About Us: /about\n• E-Learning: /elearning\n• Trade Validation: /trade-validation\n• Certificate Verification: /verify-certificate\n• Gallery: /gallery\n• Login: /auth/login\n• Register: /auth/register\n\nWebsite: course.degitalservice.com",
        'duration' => "Course durations:\n\n• Diploma in Industrial Safety: 6-12 months\n• PG Diploma in Industrial Safety: 12-18 months\n• Rigging courses: 2-4 months\n• Scaffolding courses: 2-4 months\n• Specialized short courses: 1-4 weeks\n\nAll courses include practical training alongside theory. Learn at your own pace online.\n\n👉 See course details: /courses",
        'safety' => "Our training covers:\n\n• Fire Safety and Prevention\n• Construction Safety\n• Electrical Safety\n• Industrial Safety\n• First Aid and Emergency Response\n• Chemical Handling Safety\n• Permit to Work (PTW)\n• Behavior Based Safety (BBS)\n• Rigging and Lifting Safety\n• Scaffolding Safety\n\nOur courses follow international safety standards.\n\n👉 Explore courses: /courses",
        'elearning' => "Our E-Learning platform:\n\n• Video Lessons — Professional quality with multi-language audio\n• PPT Presentations — Slide-based learning\n• Study Materials — Downloadable notes\n• Live Classes — Virtual classroom sessions\n• AI Voice — 20+ language voices\n• Online Exams — Take tests from anywhere\n• Mobile Friendly — Works on any device\n\n👉 Start learning: /elearning",
        'career' => "{$siteName} graduates are in demand across industries — construction, manufacturing, oil and gas, power plants, and more.\n\nWe provide career guidance, placement support, and industry connections. Industrial safety is a growing field with good salary prospects.\n\n👉 Browse courses: /courses",
        'trade' => "Our Trade Validation programs:\n\n• Rigging: Rigger, Rigging Supervisor, Rigging Foreman\n• Scaffolding: Scaffolder, Scaffolding Supervisor, Scaffolding Inspector\n• Other Trades: Crane Operator, Gas Cutter, Carpenter, Electrician, Bar Bender, Grinder\n\nEach trade has competency assessments and certification.\n\n👉 Details: /trade-validation",
        'accreditation' => "{$siteName} is ISO Certified, AICTE Approved, and offers Government Recognized certifications that are valid across industries.\n\n👉 See accreditations: /about",
        'ceo' => "{$siteName} was founded by experienced industrial safety professionals. Our mission is to make every workplace accident-free through professional safety training.\n\nFor details about our team, visit the About page.\n\n👉 About Us: /about",
        'diploma' => "Diploma in Industrial Safety Management:\n\n• Duration: 6-12 months\n• Mode: Online + Offline\n• Certificate: Government Recognized\n\nTopics: Industrial Safety, Hazard Identification, Fire Safety, Legal Compliance, Workplace Safety, Practical Training\n\n👉 Enroll now: /courses",
        'pgdiploma' => "PG Diploma in Industrial Safety Management:\n\n• Duration: 12-18 months\n• Mode: Online + Offline\n• Certificate: Government Recognized (Advanced)\n\nTopics: Advanced Risk Management, Safety Audit, Environmental Safety, Industrial Hygiene, Emergency Planning\n\n👉 Enroll now: /courses",
        'website' => "{$siteName} website features:\n\n• E-Learning Platform — Video lessons, PPTs, study materials\n• Online Exams — MCQ-based, auto-graded\n• Digital Certificates — QR-verifiable\n• Trade Validation — Competency assessments\n• AI Chat — 24/7 instant help\n• 20+ Languages supported\n• Voice Support — Text-to-speech\n• Mobile Friendly\n\n👉 Visit: course.degitalservice.com",
        'gallery' => "Our gallery has training photos, site visits, practical sessions, and certification ceremonies.\n\n👉 View Gallery: /gallery",
    ];

    $responses = ($language === 'hi') ? $hiResponses : $enResponses;
    $enFallback = $enResponses;

    $patterns = [
        'greeting' => ['hello', 'hi ', 'hi!', 'hey', 'hii', 'hiii', 'namaste', 'namaskar', 'good morning', 'good afternoon', 'good evening', 'howdy', 'greetings',
                       'नमस्ते', 'नमस्कार', 'हेलो', 'हाय', 'हैलो', 'सुप्रभात',
                       'kaise ho', 'kaise hai', 'how are you', 'how r u', 'kaisa hai', 'kaisi ho', 'kya haal', 'kya hal', 'ssup', 'sup'],

        'website' => ['website feature', 'website kya', 'website me kya', 'site feature', 'kya kya hai website',
                      'website batao', 'platform feature', 'app feature', 'website about',
                      'your website', 'is website', 'this site', 'this website', 'ye website', 'yeh website',
                      'website ki', 'website ke', 'what is this website', 'what does this website',
                      'वेबसाइट क्या', 'वेबसाइट में क्या', 'साइट', 'प्लेटफॉर्म'],

        'diploma' => ['diploma in industrial', 'diploma course', 'diploma program', 'dism',
                      'diploma kya', 'diploma ke bare', 'diploma batao', 'diploma details',
                      'डिप्लोमा'],

        'pgdiploma' => ['pg diploma', 'pgdiploma', 'post graduate diploma', 'postgraduate diploma',
                        'pg dism', 'advanced diploma',
                        'पीजी डिप्लोमा'],

        'gallery' => ['gallery', 'photos', 'images', 'pictures', 'training photos', 'site visit photos',
                      'tasveer', 'photo dikhao', 'photo batao',
                      'तस्वीर', 'फोटो', 'गैलरी'],

        'language' => ['hindi me', 'hindi mein', 'hindi mai', 'hindi main', 'hindi men', 'baat kar', 'bat kar',
                       'speak hindi', 'talk hindi', 'respond hindi', 'reply hindi', 'chat hindi',
                       'can you speak', 'do you speak', 'in hindi',
                       'हिंदी में', 'हिन्दी में', 'हिंदी मे', 'bhasha', 'language change',
                       'apni bhasha', 'hamari bhasha', 'meri bhasha'],

        'link' => ['share link', 'share a link', 'share an link', 'send link', 'give link', 'give me link', 'share url',
                   'website link', 'page link', 'links', 'website url', 'send url', 'all links', 'all pages',
                   'link bhejo', 'link do', 'link share', 'link dedo', 'link dijiye', 'link batao',
                   'लिंक'],

        'ceo' => ['who is ceo', 'who is founder', 'who is owner', 'who founded', 'who started', 'who runs',
                  'who is director', 'who is chairman', 'about founder', 'about ceo', 'about owner',
                  'owner kaun', 'founder kaun', 'ceo kaun', 'director kaun', 'chairman kaun',
                  'malik kaun', 'kiska hai', 'kisne banaya', 'kisne chalaya',
                  'मालिक कौन', 'संस्थापक कौन', 'किसने बनाया', 'who owns'],

        'about' => ['about safecore', 'about your', 'about this', 'what is safecore', 'tell me about',
                    'what do you do', 'what does safecore', 'about academy', 'about company', 'about institution',
                    'safecore kya hai', 'ye kya hai', 'academy ke baare', 'academy ke bare',
                    'company ke baare', 'kya karte', 'aap kya karte', 'institution',
                    'सेफकोर क्या', 'अकादमी क्या', 'ये क्या है', 'आप क्या करते', 'संस्थान'],

        'courses' => ['course', 'program', 'syllabus', 'curriculum', 'what do you teach', 'what can i learn',
                      'subjects', 'kya padhate', 'kya sikhate', 'kya sikhaye', 'konsa course',
                      'kaun sa course', 'kaunsa course', 'kon sa course', 'course list', 'all courses',
                      'course batao', 'course bataiye', 'course dikhao', 'kitne course',
                      'कोर्स', 'कौन सा कोर्स', 'क्या पढ़ाते', 'क्या सिखाते', 'सिलेबस',
                      'padhai', 'padhna', 'seekhna', 'sikhna'],

        'certificate' => ['certificate', 'certification', 'certified', 'credential',
                          'sartificate', 'sertificate', 'praman patra', 'प्रमाण पत्र',
                          'certificate verify', 'verify certificate', 'certificate check',
                          'certificate milega', 'certificate kaise', 'certificate kab'],

        'exam' => ['exam', 'test', 'assessment', 'quiz', 'evaluation', 'pass mark', 'passing',
                   'pariksha', 'pareeksha', 'paper', 'marks', 'kitne marks', 'passing marks',
                   'exam kab', 'exam kaise', 'exam pattern',
                   'परीक्षा', 'पेपर', 'मार्क्स'],

        'enroll' => ['enroll', 'enrol', 'register', 'sign up', 'signup', 'admission', 'apply', 'how to start',
                     'how to join', 'how do i join', 'how can i join', 'i want to join',
                     'kaise join', 'join kaise', 'admission kaise', 'dakhila', 'bharti', 'registration',
                     'admission lena', 'course lena', 'enroll karna', 'enroll kaise',
                     'दाखिला', 'भर्ती', 'रजिस्ट्रेशन', 'कैसे जॉइन'],

        'contact' => ['contact', 'phone', 'email', 'address', 'location', 'reach', 'call', 'whatsapp', 'office',
                      'contact number', 'phone number', 'mobile number', 'helpline',
                      'sampark', 'pata', 'kahan hai', 'kahan par', 'office kahan',
                      'संपर्क', 'पता', 'कहाँ', 'फोन नंबर', 'ईमेल'],

        'trade' => ['trade', 'rigging', 'scaffolding', 'crane', 'gas cutter', 'carpenter', 'electrician',
                    'bar bender', 'grinder', 'trade validation', 'rigger', 'scaffolder',
                    'mistri', 'karigar', 'कारीगर', 'मिस्त्री', 'रिगर', 'स्कैफोल्डर'],

        'price' => ['price', 'cost', 'fee', 'fees', 'payment', 'pay', 'money', 'discount', 'offer', 'coupon',
                    'affordable', 'cheap', 'expensive', 'kitna', 'kitni', 'kharcha', 'paisa',
                    'kitne paise', 'kitne rupees', 'kitna lagega', 'kitna hoga', 'kya charges',
                    'कितना', 'कितनी', 'फीस', 'पैसा', 'खर्चा', 'रुपये', 'emi'],

        'duration' => ['duration', 'how long', 'kitne din', 'kitne month', 'kitne mahine',
                       'weeks', 'period', 'length', 'time lagna', 'samay', 'kitna time',
                       'कितने दिन', 'कितने महीने', 'अवधि', 'समय'],

        'safety' => ['industrial safety', 'fire safety', 'construction safety', 'electrical safety',
                     'workplace safety', 'osha', 'nebosh', 'suraksha', 'safety kya',
                     'chemical safety', 'occupational safety',
                     'सुरक्षा', 'औद्योगिक सुरक्षा'],

        'elearning' => ['online', 'e-learning', 'elearning', 'remote', 'virtual', 'distance',
                        'video lesson', 'live class', 'online class', 'online padhai',
                        'ghar se', 'ghar baithe', 'online seekhna', 'digital learning',
                        'ऑनलाइन', 'घर से', 'वीडियो', 'डिजिटल'],

        'career' => ['job', 'career', 'placement', 'employment', 'hire', 'salary', 'opportunity', 'naukri',
                     'rozgar', 'nokri', 'kaam', 'work milega', 'job milegi', 'placement hota',
                     'scope', 'future', 'kya scope',
                     'नौकरी', 'रोज़गार', 'काम', 'सैलरी', 'भविष्य'],

        'thanks' => ['thank', 'thanks', 'dhanyavaad', 'dhanyawad', 'shukriya', 'thnx', 'thx', 'thankyou',
                     'thank you', 'ty', 'tyvm',
                     'धन्यवाद', 'शुक्रिया', 'bahut achha', 'bohot accha', 'very good', 'great'],

        'bye' => ['bye', 'goodbye', 'see you', 'alvida', 'ok bye', 'good bye', 'tata', 'chalo',
                  'take care', 'good night',
                  'अलविदा', 'बाय', 'चलो'],

        'help' => ['help', 'support', 'assist', 'what can you do', 'options', 'menu', 'madad',
                   'kya kar sakte', 'kya bata sakte', 'sahayata', 'guide',
                   'मदद', 'सहायता', 'क्या कर सकते', 'गाइड'],

        'accreditation' => ['accreditation', 'recognized', 'approved', 'affiliation', 'iso', 'aicte',
                            'manyata', 'manyata prapt', 'approved hai', 'valid hai',
                            'government recognized', 'govt recognized', 'sarkari manyata',
                            'मान्यता', 'मान्यता प्राप्त', 'सरकारी'],
    ];

    foreach ($patterns as $key => $keywords) {
        foreach ($keywords as $keyword) {
            if (mb_strpos($msg, $keyword) !== false) {
                $resp = $responses[$key] ?? $enFallback[$key] ?? null;
                if ($resp) {
                    return ['success' => true, 'response' => $resp, 'topic' => $key];
                }
            }
        }
    }

    $suggestTopics = [
        ['label' => '📚 Our Courses', 'text' => 'What courses do you offer?'],
        ['label' => '📝 How to Enroll', 'text' => 'How to enroll in a course?'],
        ['label' => '📞 Contact Us', 'text' => 'Contact information'],
        ['label' => '💰 Pricing', 'text' => 'Course pricing and fees'],
        ['label' => '🌐 Website Info', 'text' => 'Tell me about this website'],
        ['label' => '🎓 Career', 'text' => 'Career opportunities after certification'],
    ];

    if ($language === 'hi') {
        $defaults = [
            "मुझे इस topic का जवाब नहीं मिला। मैं सिर्फ {$siteName} से जुड़े सवालों में मदद कर सकता हूँ — जैसे courses, enrollment, certificates, fees, trade validation, और career। नीचे दिए topics में से कोई चुनें!",
            "यह topic मेरे दायरे से बाहर है। मैं {$siteName} का AI Assistant हूँ और सिर्फ academy से related सवालों का जवाब दे सकता हूँ। कृपया courses, admissions, fees या certificates के बारे में पूछें।",
            "मुझे यह समझ नहीं आया। मैं सिर्फ {$siteName} की services — courses, training programs, certificates, और enrollment — के बारे में बता सकता हूँ। नीचे दिए topics try करें!",
        ];
        $suggestTopics = [
            ['label' => '📚 हमारे Courses', 'text' => 'आपके पास कौन-कौन से course हैं?'],
            ['label' => '📝 कैसे Join करें', 'text' => 'Course में कैसे join करें?'],
            ['label' => '📞 संपर्क करें', 'text' => 'Contact information'],
            ['label' => '💰 Fees', 'text' => 'Course की fees कितनी है?'],
            ['label' => '🌐 Website', 'text' => 'Website के बारे में बताओ'],
            ['label' => '🎓 Career', 'text' => 'Course करने के बाद job milegi?'],
        ];
    } else {
        $defaults = [
            "I couldn't find an answer for that. I can only help with {$siteName}-related topics — courses, enrollment, certificates, fees, trade validation, and career guidance. Try one of the topics below!",
            "That's outside my scope. I'm the {$siteName} AI Assistant and can only answer questions about our academy — courses, admissions, fees, certifications, and careers. Please try a topic below.",
            "I didn't quite understand that. I can help with {$siteName}'s services — courses, training programs, certificates, and enrollment. Choose a topic below to get started!",
        ];
    }

    return [
        'success' => true,
        'response' => $defaults[array_rand($defaults)],
        'suggestions' => $suggestTopics,
    ];
}

if ($action === 'send_message') {
    $message = trim($input['message'] ?? '');
    $sessionId = trim($input['session_id'] ?? '');
    $language = trim($input['language'] ?? $defaultLang);

    if (!isset($_SESSION['chat_rate'])) $_SESSION['chat_rate'] = [];
    $now = time();
    $_SESSION['chat_rate'] = array_filter($_SESSION['chat_rate'], fn($t) => $t > $now - 60);
    if (count($_SESSION['chat_rate']) >= 20) {
        echo json_encode(['success' => false, 'message' => 'Too many messages. Please wait a moment.']);
        exit;
    }
    $_SESSION['chat_rate'][] = $now;

    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message is required']);
        exit;
    }

    if (empty($sessionId)) {
        $sessionId = 'cs_' . bin2hex(random_bytes(8));
        $userId = $_SESSION['user_id'] ?? 'guest_' . session_id();
        $db->insert('chat_sessions', [
            'id' => $sessionId,
            'user_id' => $userId,
            'session_name' => 'Chat ' . date('M d, H:i'),
            'language' => $language,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }

    $db->insert('chat_messages', [
        'id' => 'cm_' . bin2hex(random_bytes(8)),
        'session_id' => $sessionId,
        'role' => 'user',
        'message' => $message,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    $result = callInworldAPI($message, $sessionId, $language);

    if ($result['success']) {
        $db->insert('chat_messages', [
            'id' => 'cm_' . bin2hex(random_bytes(8)),
            'session_id' => $sessionId,
            'role' => 'assistant',
            'message' => $result['response'],
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $db->update('chat_sessions', $sessionId, [
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }

    $out = [
        'success' => true,
        'session_id' => $sessionId,
        'response' => $result['response'] ?? 'Sorry, I could not process your request.',
        'bot_name' => $botName
    ];
    if (!empty($result['suggestions'])) {
        $out['suggestions'] = $result['suggestions'];
    }
    echo json_encode($out);
    exit;
}

if ($action === 'get_history') {
    $sessionId = trim($input['session_id'] ?? '');
    if (empty($sessionId)) {
        echo json_encode(['success' => true, 'messages' => [], 'bot_name' => $botName, 'welcome_message' => $welcomeMsg]);
        exit;
    }

    $messages = $db->where('chat_messages', 'session_id', $sessionId);
    usort($messages, function($a, $b) {
        return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
    });

    $formatted = [];
    foreach ($messages as $msg) {
        $formatted[] = [
            'role' => $msg['role'],
            'message' => $msg['message'],
            'created_at' => $msg['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'messages' => $formatted,
        'bot_name' => $botName,
        'welcome_message' => $welcomeMsg
    ]);
    exit;
}

if ($action === 'new_session') {
    $language = trim($input['language'] ?? $defaultLang);
    $userId = $_SESSION['user_id'] ?? 'guest_' . session_id();
    $sessionId = 'cs_' . bin2hex(random_bytes(8));

    $db->insert('chat_sessions', [
        'id' => $sessionId,
        'user_id' => $userId,
        'session_name' => 'Chat ' . date('M d, H:i'),
        'language' => $language,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ]);

    echo json_encode([
        'success' => true,
        'session_id' => $sessionId,
        'bot_name' => $botName,
        'welcome_message' => $welcomeMsg
    ]);
    exit;
}

if ($action === 'list_sessions') {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $sessions = $db->getAll('chat_sessions');
    usort($sessions, function($a, $b) {
        return strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? '');
    });

    $allMessages = $db->getAll('chat_messages');
    $msgCounts = [];
    $lastMessages = [];
    foreach ($allMessages as $msg) {
        $sid = $msg['session_id'] ?? '';
        $msgCounts[$sid] = ($msgCounts[$sid] ?? 0) + 1;
        $ts = $msg['created_at'] ?? '';
        if (!isset($lastMessages[$sid]) || $ts > ($lastMessages[$sid]['created_at'] ?? '')) {
            $lastMessages[$sid] = $msg;
        }
    }

    $result = [];
    foreach ($sessions as $sess) {
        $lastMsg = $lastMessages[$sess['id']] ?? null;
        $preview = '';
        if ($lastMsg) {
            $preview = mb_substr(strip_tags($lastMsg['message'] ?? ''), 0, 80);
            if (mb_strlen($lastMsg['message'] ?? '') > 80) $preview .= '...';
        }
        $result[] = [
            'id' => $sess['id'],
            'user_id' => $sess['user_id'],
            'session_name' => $sess['session_name'],
            'language' => $sess['language'],
            'message_count' => $msgCounts[$sess['id']] ?? 0,
            'last_message' => $preview,
            'last_message_role' => $lastMsg['role'] ?? '',
            'created_at' => $sess['created_at'],
            'updated_at' => $sess['updated_at']
        ];
    }

    echo json_encode(['success' => true, 'sessions' => $result]);
    exit;
}

if ($action === 'view_session') {
    $sessionId = trim($input['session_id'] ?? '');
    if (empty($sessionId)) {
        echo json_encode(['success' => false, 'message' => 'Session ID required']);
        exit;
    }

    $sessions = $db->where('chat_sessions', 'id', $sessionId);
    $session = !empty($sessions) ? $sessions[0] : null;

    $messages = $db->where('chat_messages', 'session_id', $sessionId);
    usort($messages, function($a, $b) {
        return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
    });

    $formatted = [];
    foreach ($messages as $msg) {
        $formatted[] = [
            'role' => $msg['role'],
            'message' => $msg['message'],
            'created_at' => $msg['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'session' => $session ? [
            'id' => $session['id'],
            'user_id' => $session['user_id'],
            'session_name' => $session['session_name'],
            'language' => $session['language'],
            'created_at' => $session['created_at'],
            'updated_at' => $session['updated_at']
        ] : null,
        'messages' => $formatted
    ]);
    exit;
}

if ($action === 'test_key') {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $testKey = trim($input['api_key'] ?? '');
    if (empty($testKey)) {
        echo json_encode(['success' => false, 'message' => 'API key is required']);
        exit;
    }

    $decoded = base64_decode($testKey, true);
    if ($decoded === false) {
        echo json_encode(['success' => false, 'message' => 'Invalid key format — must be a valid Base64 string']);
        exit;
    }

    $parts = explode(':', $decoded);
    if (count($parts) < 2) {
        echo json_encode(['success' => false, 'message' => 'Key decoded but has unexpected format. Expected workspace_key:api_secret format.']);
        exit;
    }

    $testUrls = [
        'https://api.inworld.ai/v1/',
        'https://studio.inworld.ai/v1/',
    ];

    $lastHttpCode = 0;
    $validated = false;

    foreach ($testUrls as $testUrl) {
        $ch = curl_init($testUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . $testKey,
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) continue;

        $lastHttpCode = $httpCode;

        if ($httpCode >= 200 && $httpCode < 300) {
            $validated = true;
            break;
        }
        if ($httpCode === 401 || $httpCode === 403) {
            echo json_encode(['success' => false, 'message' => 'API key rejected — authentication failed (HTTP ' . $httpCode . ')', 'http_code' => $httpCode]);
            exit;
        }
    }

    if ($validated) {
        echo json_encode(['success' => true, 'message' => 'API key is valid and authenticated!', 'http_code' => $lastHttpCode]);
    } else {
        $keyPreview = substr($testKey, 0, 12) . '...' . substr($testKey, -6);
        echo json_encode([
            'success' => true,
            'message' => "Key format valid (Base64 ✓, contains workspace:secret ✓). Key: {$keyPreview}. Save settings and test with a chat message.",
        ]);
    }
    exit;
}

if ($action === 'delete_session') {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $sessionId = trim($input['session_id'] ?? '');
    if (empty($sessionId)) {
        echo json_encode(['success' => false, 'message' => 'Session ID required']);
        exit;
    }

    $messages = $db->where('chat_messages', 'session_id', $sessionId);
    foreach ($messages as $msg) {
        $db->delete('chat_messages', $msg['id']);
    }
    $db->delete('chat_sessions', $sessionId);

    echo json_encode(['success' => true, 'message' => 'Session deleted']);
    exit;
}

if ($action === 'speak') {
    $text = trim($input['text'] ?? '');
    $language = trim($input['language'] ?? 'en');

    if (empty($text)) {
        echo json_encode(['success' => false, 'message' => 'Text is required']);
        exit;
    }

    $voiceMap = [
        'en' => 'en-US-AriaNeural', 'hi' => 'hi-IN-SwaraNeural', 'ta' => 'ta-IN-PallaviNeural',
        'te' => 'te-IN-ShrutiNeural', 'bn' => 'bn-IN-TanishaaNeural', 'mr' => 'mr-IN-AarohiNeural',
        'gu' => 'gu-IN-DhwaniNeural', 'kn' => 'kn-IN-SapnaNeural', 'ml' => 'ml-IN-SobhanaNeural',
        'ur' => 'ur-IN-GulNeural', 'pa' => 'pa-IN-AamirNeural',
        'es' => 'es-ES-ElviraNeural', 'fr' => 'fr-FR-DeniseNeural', 'de' => 'de-DE-KatjaNeural',
        'ja' => 'ja-JP-NanamiNeural', 'ko' => 'ko-KR-SunHiNeural', 'zh' => 'zh-CN-XiaoxiaoNeural',
        'ar' => 'ar-SA-ZariyahNeural', 'pt' => 'pt-BR-FranciscaNeural', 'ru' => 'ru-RU-SvetlanaNeural',
        'it' => 'it-IT-ElsaNeural', 'nl' => 'nl-NL-ColetteNeural', 'tr' => 'tr-TR-EmelNeural',
        'pl' => 'pl-PL-ZofiaNeural', 'sv' => 'sv-SE-SofieNeural',
    ];
    $voice = $voiceMap[$language] ?? 'en-US-AriaNeural';

    $audioDir = BASE_PATH . '/uploads/chat_audio';
    if (!is_dir($audioDir)) mkdir($audioDir, 0755, true);

    $hash = md5($text . $voice);
    $audioFile = $audioDir . '/chat_' . $hash . '.mp3';
    $audioUrl = '/uploads/chat_audio/chat_' . $hash . '.mp3';

    if (file_exists($audioFile) && filesize($audioFile) > 100) {
        echo json_encode(['success' => true, 'audio_url' => $audioUrl . '?t=' . filemtime($audioFile)]);
        exit;
    }

    $scriptPath = BASE_PATH . '/scripts/edge_tts_generate.py';
    $directScript = BASE_PATH . '/scripts/edge_tts_direct.py';
    $ttsResult = null;
    $ttsError = '';

    $cmdBase = sprintf(
        '%s %s %s %s %s',
        escapeshellarg(PYTHON_BIN),
        escapeshellarg($scriptPath),
        escapeshellarg($voice),
        escapeshellarg('+0%'),
        escapeshellarg($audioFile)
    );

    $disabledFns = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    $procOpenAvailable = function_exists('proc_open') && !in_array('proc_open', $disabledFns);

    if ($procOpenAvailable) {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmdBase, $descriptors, $pipes);

        if (is_resource($proc)) {
            fwrite($pipes[0], $text);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            proc_close($proc);

            $ttsResult = json_decode(trim($stdout), true);
            $ttsError = trim($stderr ?: $stdout);
        }
    }

    if ((!$ttsResult || !($ttsResult['success'] ?? false)) && !file_exists($audioFile)) {
        $directCmd = sprintf(
            '%s %s %s %s %s',
            escapeshellarg(PYTHON_BIN),
            escapeshellarg($directScript),
            escapeshellarg($voice),
            escapeshellarg('+0%'),
            escapeshellarg($audioFile)
        );

        $textFile = $audioDir . '/tmp_' . md5($text) . '.txt';
        file_put_contents($textFile, $text);

        $directCmd .= ' ' . escapeshellarg($textFile);

        $fnAvail = fn($fn) => function_exists($fn) && !in_array($fn, $disabledFns);

        if ($fnAvail('exec')) {
            $output = [];
            $retCode = 0;
            @exec($directCmd . ' 2>&1', $output, $retCode);
            $stdout = implode("\n", $output);
            $ttsResult = json_decode(trim($stdout), true);
            $ttsError = $stdout;
        } elseif ($fnAvail('shell_exec')) {
            $stdout = @shell_exec($directCmd . ' 2>&1');
            $ttsResult = json_decode(trim($stdout ?? ''), true);
            $ttsError = $stdout ?? 'shell_exec failed';
        } elseif ($fnAvail('passthru')) {
            ob_start();
            @passthru($directCmd . ' 2>&1', $retCode);
            $stdout = ob_get_clean();
            $ttsResult = json_decode(trim($stdout), true);
            $ttsError = $stdout;
        } elseif ($fnAvail('system')) {
            ob_start();
            @system($directCmd . ' 2>&1', $retCode);
            $stdout = ob_get_clean();
            $ttsResult = json_decode(trim($stdout), true);
            $ttsError = $stdout;
        }

        @unlink($textFile);
    }

    if (file_exists($audioFile) && filesize($audioFile) > 100) {
        echo json_encode(['success' => true, 'audio_url' => $audioUrl . '?t=' . time()]);
    } elseif ($ttsResult && ($ttsResult['success'] ?? false) && file_exists($audioFile) && filesize($audioFile) > 100) {
        echo json_encode(['success' => true, 'audio_url' => $audioUrl . '?t=' . time()]);
    } else {
        $err = $ttsResult['error'] ?? $ttsError ?: 'TTS process could not be started. proc_open/exec/shell_exec may be disabled on this server.';
        echo json_encode(['success' => false, 'message' => 'Voice generation failed: ' . $err]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
