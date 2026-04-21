<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'update-site':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $settings = $db->getAll('site_settings');
            $updateData = [
                'site_name' => sanitize($input['site_name'] ?? ''),
                'contact_email' => sanitize($input['contact_email'] ?? ''),
                'contact_phone' => sanitize($input['contact_phone'] ?? ''),
                'contact_address' => sanitize($input['contact_address'] ?? ''),
                'location_map_url' => sanitize($input['location_map_url'] ?? ''),
                'active_theme' => sanitize($input['active_theme'] ?? ''),
                'require_email_verification' => $input['require_email_verification'] ?? 'false',
                'home_content' => sanitize($input['home_content'] ?? ''),
                'about_content' => sanitize($input['about_content'] ?? ''),
                'social_links' => sanitize($input['social_links'] ?? ''),
                'seo_title' => sanitize($input['seo_title'] ?? ''),
                'seo_description' => sanitize($input['seo_description'] ?? ''),
                'seo_keywords' => sanitize($input['seo_keywords'] ?? ''),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $logoUrl = uploadFile($_FILES['logo'], 'img', ['image/jpeg', 'image/png', 'image/gif']);
                if ($logoUrl) {
                    $updateData['logo_url'] = $logoUrl;
                }
            }

            if (!empty($settings)) {
                $result = $db->update('site_settings', $settings[0]['id'], $updateData);
            } else {
                $result = $db->insert('site_settings', $updateData);
            }

            if ($result) { ActivityLog::log('settings', 'Site settings updated', 'settings', ''); }
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Site settings updated successfully' : 'Failed to update settings']);
            break;

        case 'update-payment':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $settings = $db->getAll('payment_settings');
            $updateData = [
                'gateway_name' => sanitize($input['gateway_name'] ?? ''),
                'api_key' => sanitize($input['api_key'] ?? ''),
                'api_secret' => sanitize($input['api_secret'] ?? ''),
                'is_active' => $input['is_active'] ?? 'false',
                'mode' => sanitize($input['mode'] ?? 'test'),
            ];

            if (!empty($settings)) {
                $result = $db->update('payment_settings', $settings[0]['id'], $updateData);
            } else {
                $result = $db->insert('payment_settings', $updateData);
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Payment settings updated successfully' : 'Failed to update settings']);
            break;

        case 'update-email':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $settings = $db->getAll('email_settings');
            $updateData = [
                'smtp_host' => sanitize($input['smtp_host'] ?? ''),
                'smtp_port' => sanitize($input['smtp_port'] ?? ''),
                'smtp_user' => sanitize($input['smtp_user'] ?? ''),
                'smtp_password' => sanitize($input['smtp_password'] ?? ''),
                'from_email' => sanitize($input['from_email'] ?? ''),
                'from_name' => sanitize($input['from_name'] ?? ''),
                'is_active' => $input['is_active'] ?? 'false',
            ];

            if (!empty($settings)) {
                $result = $db->update('email_settings', $settings[0]['id'], $updateData);
            } else {
                $result = $db->insert('email_settings', $updateData);
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Email settings updated successfully' : 'Failed to update settings']);
            break;

        case 'update-whatsapp':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $settings = $db->getAll('whatsapp_settings');
            $updateData = [
                'provider' => sanitize($input['provider'] ?? ''),
                'api_url' => sanitize($input['api_url'] ?? ''),
                'api_token' => sanitize($input['api_token'] ?? ''),
                'instance_id' => sanitize($input['instance_id'] ?? ''),
                'is_active' => $input['is_active'] ?? 'false',
            ];

            if (!empty($settings)) {
                $result = $db->update('whatsapp_settings', $settings[0]['id'], $updateData);
            } else {
                $result = $db->insert('whatsapp_settings', $updateData);
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'WhatsApp settings updated successfully' : 'Failed to update settings']);
            break;

        case 'get-site':
            $settings = $db->getAll('site_settings');
            $data = !empty($settings) ? $settings[0] : [];
            echo json_encode(['success' => true, 'message' => 'Site settings retrieved', 'data' => $data]);
            break;

        case 'save-idcard':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $rawCustom = $input['id_card_customization'] ?? '';
            $decoded   = json_decode($rawCustom, true);
            if (!is_array($decoded)) {
                echo json_encode(['success' => false, 'message' => 'Invalid payload']);
                exit;
            }
            $allowedTpls = ['classic','green','black','maroon','gold'];
            $tplVal = in_array($decoded['tpl'] ?? '', $allowedTpls, true) ? $decoded['tpl'] : 'classic';
            /* Sanitize every text field before persisting */
            $cleanCustom = [
                'tpl'        => $tplVal,
                'cardType'   => strip_tags($decoded['cardType']   ?? ''),
                'tagline'    => strip_tags($decoded['tagline']    ?? ''),
                'regNo'      => strip_tags($decoded['regNo']      ?? ''),
                'signatory'  => strip_tags($decoded['signatory']  ?? ''),
                'signatory2' => strip_tags($decoded['signatory2'] ?? ''),
                'statement'  => strip_tags($decoded['statement']  ?? ''),
            ];
            $settings = $db->getAll('site_settings');
            $idcardData = [
                'id_card_customization' => json_encode($cleanCustom),
                'id_card_template'      => $tplVal,
                'id_card_reg_no'        => sanitize($cleanCustom['regNo']),
                'id_card_statement'     => sanitize($cleanCustom['statement']),
            ];
            if (!empty($settings)) {
                $result = $db->update('site_settings', $settings[0]['id'], $idcardData);
            } else {
                $result = $db->insert('site_settings', $idcardData);
            }
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'ID card settings saved' : 'Failed to save']);
            break;

        case 'save-wing-labels':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $settings = $db->getAll('site_settings');
            $wingData = [
                'wing_academic_label' => sanitize($input['wing_academic_label'] ?? 'Academic'),
                'wing_vocational_label' => sanitize($input['wing_vocational_label'] ?? 'Vocational'),
            ];
            if (!empty($settings)) {
                $result = $db->update('site_settings', $settings[0]['id'], $wingData);
            } else {
                $result = $db->insert('site_settings', $wingData);
            }
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Wing names updated' : 'Failed to update']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
