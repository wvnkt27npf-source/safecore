<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

function getRazorpaySettings($db) {
    $settings = $db->where('payment_settings', 'gateway_name', 'razorpay');
    return !empty($settings) ? $settings[0] : null;
}

function razorpayRequest($endpoint, $apiKey, $apiSecret, $data = null, $method = 'POST') {
    $url = 'https://api.razorpay.com/v1/' . ltrim($endpoint, '/');
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $apiKey . ':' . $apiSecret);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    if ($method === 'POST' && $data !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error) {
        return ['error' => $error, 'http_code' => 0];
    }
    $decoded = json_decode($response, true);
    $decoded['http_code'] = $httpCode;
    return $decoded;
}

try {
    switch ($action) {
        case 'create-order':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Please login to make a payment']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $courseId = sanitize($input['course_id'] ?? '');
            $tradeId = sanitize($input['trade_id'] ?? '');
            $couponCode = sanitize($input['coupon_code'] ?? '');
            $isTrade = !empty($tradeId);

            if (empty($courseId) && empty($tradeId)) {
                echo json_encode(['success' => false, 'message' => 'Course or Trade ID is required']);
                exit;
            }

            if ($isTrade) {
                $trade = $db->getById('trades', $tradeId);
                if (!$trade) {
                    echo json_encode(['success' => false, 'message' => 'Trade not found']);
                    exit;
                }
                $itemTitle = $trade['title'] ?? 'Trade';
                $itemFees = floatval($trade['fees'] ?? 0);
            } else {
                $course = $db->getById('courses', $courseId);
                if (!$course) {
                    echo json_encode(['success' => false, 'message' => 'Course not found']);
                    exit;
                }
                $itemTitle = $course['title'] ?? 'Course';
                $itemFees = floatval($course['fees'] ?? 0);
            }

            $userId = $_SESSION['user_id'];
            $existing = $db->where('enrollments', 'user_id', $userId);
            foreach ($existing as $e) {
                if ($isTrade) {
                    if (($e['trade_id'] ?? '') === $tradeId && ($e['payment_status'] ?? '') === 'paid') {
                        echo json_encode(['success' => false, 'message' => 'You are already enrolled and paid for this trade']);
                        exit;
                    }
                } else {
                    if ($e['course_id'] === $courseId && ($e['payment_status'] ?? '') === 'paid') {
                        echo json_encode(['success' => false, 'message' => 'You are already enrolled and paid for this course']);
                        exit;
                    }
                }
            }

            $amount = $itemFees;
            $discountAmount = 0;

            if (!empty($couponCode)) {
                $coupons = $db->getAll('coupons');
                $coupon = null;
                foreach ($coupons as $c) {
                    if (strtoupper($c['code']) === strtoupper($couponCode)) {
                        $coupon = $c;
                        break;
                    }
                }
                if ($coupon && ($coupon['is_active'] ?? '') === 'true') {
                    if (($coupon['discount_type'] ?? '') === 'percentage') {
                        $discountAmount = round($amount * floatval($coupon['discount_value']) / 100, 2);
                    } else {
                        $discountAmount = min(floatval($coupon['discount_value'] ?? 0), $amount);
                    }
                    $amount = max(0, $amount - $discountAmount);
                }
            }

            if ($amount <= 0) {
                $enrollment = null;
                $existingEnrollments = $db->where('enrollments', 'user_id', $userId);
                foreach ($existingEnrollments as $e) {
                    if ($isTrade) {
                        if (($e['trade_id'] ?? '') === $tradeId) { $enrollment = $e; break; }
                    } else {
                        if ($e['course_id'] === $courseId) { $enrollment = $e; break; }
                    }
                }

                if ($enrollment) {
                    $db->update('enrollments', $enrollment['id'], ['payment_status' => 'paid']);
                } else {
                    $enrollData = [
                        'user_id' => $userId,
                        'course_id' => $isTrade ? '' : $courseId,
                        'trade_id' => $isTrade ? $tradeId : '',
                        'trade_name' => $isTrade ? $itemTitle : '',
                        'status' => 'active',
                        'payment_status' => 'paid',
                        'enrolled_at' => date('Y-m-d H:i:s'),
                    ];
                    $enrollment = $db->insert('enrollments', $enrollData);
                }

                $db->insert('payments', [
                    'user_id' => $userId,
                    'enrollment_id' => $enrollment['id'] ?? '',
                    'course_id' => $isTrade ? '' : $courseId,
                    'trade_id' => $isTrade ? $tradeId : '',
                    'amount' => '0',
                    'original_amount' => (string)$itemFees,
                    'discount_amount' => (string)$discountAmount,
                    'coupon_code' => $couponCode,
                    'payment_method' => 'coupon',
                    'transaction_id' => 'FREE_' . strtoupper(bin2hex(random_bytes(4))),
                    'razorpay_order_id' => '',
                    'razorpay_payment_id' => '',
                    'razorpay_signature' => '',
                    'status' => 'completed',
                    'receipt_number' => 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                ]);

                if (!empty($couponCode) && $coupon) {
                    $newUsedCount = intval($coupon['used_count'] ?? 0) + 1;
                    $db->update('coupons', $coupon['id'], ['used_count' => (string)$newUsedCount]);
                    $db->insert('coupon_usage', [
                        'coupon_id' => $coupon['id'],
                        'user_id' => $userId,
                        'course_id' => $isTrade ? '' : $courseId,
                        'discount_amount' => (string)$discountAmount,
                        'used_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'enrollment',
                    'title' => 'Enrolled Successfully',
                    'message' => 'You have been enrolled in ' . $itemTitle . ' (Free with coupon)',
                    'link' => '/student/courses',
                    'is_read' => '0',
                ]);

                $redirectUrl = $isTrade ? '/student/courses' : '/student/courses/' . $courseId;
                echo json_encode([
                    'success' => true,
                    'message' => 'Enrolled successfully with coupon!',
                    'data' => ['free' => true, 'redirect' => $redirectUrl],
                ]);
                exit;
            }

            $razorpay = getRazorpaySettings($db);
            if (!$razorpay || ($razorpay['is_active'] ?? 'false') !== 'true') {
                echo json_encode(['success' => false, 'message' => 'Payment gateway is not configured. Please contact admin.']);
                exit;
            }

            $receiptId = 'rcpt_' . strtoupper(bin2hex(random_bytes(6)));
            $amountInPaise = (int)round($amount * 100);

            $profiles = $db->where('profiles', 'user_id', $userId);
            $profile = !empty($profiles) ? $profiles[0] : [];

            $orderNotes = [
                'user_id' => $userId,
                'item_title' => $itemTitle,
                'coupon_code' => $couponCode,
                'discount_amount' => (string)$discountAmount,
            ];
            if ($isTrade) {
                $orderNotes['trade_id'] = $tradeId;
            } else {
                $orderNotes['course_id'] = $courseId;
            }

            $orderData = [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => $receiptId,
                'notes' => $orderNotes,
            ];

            $orderResponse = razorpayRequest('orders', $razorpay['api_key'], $razorpay['api_secret'], $orderData);

            if (!isset($orderResponse['id'])) {
                $errorMsg = $orderResponse['error']['description'] ?? $orderResponse['error'] ?? 'Failed to create payment order';
                echo json_encode(['success' => false, 'message' => $errorMsg]);
                exit;
            }

            $responseData = [
                'order_id' => $orderResponse['id'],
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'key' => $razorpay['api_key'],
                'course_title' => $itemTitle,
                'prefill' => [
                    'name' => $profile['name'] ?? '',
                    'email' => $profile['email'] ?? '',
                    'contact' => $profile['mobile'] ?? '',
                ],
                'original_amount' => $itemFees,
                'discount_amount' => $discountAmount,
                'final_amount' => $amount,
                'coupon_code' => $couponCode,
            ];
            if ($isTrade) {
                $responseData['trade_id'] = $tradeId;
            } else {
                $responseData['course_id'] = $courseId;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Order created',
                'data' => $responseData,
            ]);
            break;

        case 'verify-payment':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $razorpayPaymentId = sanitize($input['razorpay_payment_id'] ?? '');
            $razorpayOrderId = sanitize($input['razorpay_order_id'] ?? '');
            $razorpaySignature = sanitize($input['razorpay_signature'] ?? '');
            $courseId = sanitize($input['course_id'] ?? '');
            $tradeId = sanitize($input['trade_id'] ?? '');
            $couponCode = sanitize($input['coupon_code'] ?? '');
            $isTrade = !empty($tradeId);

            if (empty($razorpayPaymentId) || empty($razorpayOrderId) || empty($razorpaySignature)) {
                echo json_encode(['success' => false, 'message' => 'Payment verification data is incomplete']);
                exit;
            }

            $razorpay = getRazorpaySettings($db);
            if (!$razorpay) {
                echo json_encode(['success' => false, 'message' => 'Payment gateway not configured']);
                exit;
            }

            $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $razorpay['api_secret']);

            if (!hash_equals($generatedSignature, $razorpaySignature)) {
                echo json_encode(['success' => false, 'message' => 'Payment verification failed. Signature mismatch.']);
                exit;
            }

            $paymentDetails = razorpayRequest('payments/' . $razorpayPaymentId, $razorpay['api_key'], $razorpay['api_secret'], null, 'GET');

            $userId = $_SESSION['user_id'];

            if ($isTrade) {
                $trade = $db->getById('trades', $tradeId);
                $itemName = $trade ? ($trade['title'] ?? 'a trade') : 'a trade';
                $originalAmount = floatval($trade['fees'] ?? 0);
            } else {
                $course = $db->getById('courses', $courseId);
                $itemName = $course ? ($course['title'] ?? 'a course') : 'a course';
                $originalAmount = floatval($course['fees'] ?? 0);
            }

            $paidAmount = isset($paymentDetails['amount']) ? ($paymentDetails['amount'] / 100) : 0;
            $paymentMethod = $paymentDetails['method'] ?? 'razorpay';

            $discountAmount = 0;
            if (!empty($couponCode)) {
                $coupons = $db->getAll('coupons');
                foreach ($coupons as $c) {
                    if (strtoupper($c['code']) === strtoupper($couponCode)) {
                        if (($c['discount_type'] ?? '') === 'percentage') {
                            $discountAmount = round($originalAmount * floatval($c['discount_value']) / 100, 2);
                        } else {
                            $discountAmount = min(floatval($c['discount_value'] ?? 0), $originalAmount);
                        }
                        $newUsedCount = intval($c['used_count'] ?? 0) + 1;
                        $db->update('coupons', $c['id'], ['used_count' => (string)$newUsedCount]);
                        $db->insert('coupon_usage', [
                            'coupon_id' => $c['id'],
                            'user_id' => $userId,
                            'course_id' => $isTrade ? '' : $courseId,
                            'discount_amount' => (string)$discountAmount,
                            'used_at' => date('Y-m-d H:i:s'),
                        ]);
                        break;
                    }
                }
            }

            $enrollment = null;
            $existingEnrollments = $db->where('enrollments', 'user_id', $userId);
            foreach ($existingEnrollments as $e) {
                if ($isTrade) {
                    if (($e['trade_id'] ?? '') === $tradeId) { $enrollment = $e; break; }
                } else {
                    if ($e['course_id'] === $courseId) { $enrollment = $e; break; }
                }
            }

            if ($enrollment) {
                $db->update('enrollments', $enrollment['id'], ['payment_status' => 'paid', 'status' => 'active']);
            } else {
                $enrollment = $db->insert('enrollments', [
                    'user_id' => $userId,
                    'course_id' => $isTrade ? '' : $courseId,
                    'trade_id' => $isTrade ? $tradeId : '',
                    'trade_name' => $isTrade ? $itemName : '',
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'enrolled_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $receiptNumber = 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $paymentRecord = $db->insert('payments', [
                'user_id' => $userId,
                'enrollment_id' => $enrollment['id'] ?? '',
                'course_id' => $isTrade ? '' : $courseId,
                'trade_id' => $isTrade ? $tradeId : '',
                'amount' => (string)$paidAmount,
                'original_amount' => (string)$originalAmount,
                'discount_amount' => (string)$discountAmount,
                'coupon_code' => $couponCode,
                'payment_method' => $paymentMethod,
                'transaction_id' => $razorpayPaymentId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $razorpaySignature,
                'status' => 'completed',
                'receipt_number' => $receiptNumber,
            ]);

            $notifLink = $isTrade ? '/student/courses' : '/student/courses/' . $courseId;
            $db->insert('notifications', [
                'user_id' => $userId,
                'type' => 'payment',
                'title' => 'Payment Successful',
                'message' => 'Payment of ₹' . number_format($paidAmount, 2) . ' for ' . $itemName . ' received. Receipt: ' . $receiptNumber,
                'link' => $notifLink,
                'is_read' => '0',
            ]);

            $db->insert('notifications', [
                'user_id' => $userId,
                'type' => 'enrollment',
                'title' => 'Enrolled Successfully',
                'message' => 'You have been enrolled in ' . $itemName,
                'link' => '/student/courses',
                'is_read' => '0',
            ]);

            global $analytics;
            if (isset($analytics)) {
                try { $analytics->trackEvent('payment', $userId, ['amount' => $paidAmount, 'method' => $paymentMethod, 'item' => $isTrade ? $tradeId : $courseId]); } catch (Throwable $e) {}
                try { $analytics->trackEvent('enrollment', $userId, ['item' => $isTrade ? $tradeId : $courseId, 'name' => $itemName]); } catch (Throwable $e) {}
            }

            ActivityLog::log('payment', 'Payment of ₹' . number_format($paidAmount, 2) . ' received for ' . $itemName . ' (Receipt: ' . $receiptNumber . ')', 'payment', $paymentRecord['id'] ?? '');
            $redirectUrl = $isTrade ? '/student/courses' : '/student/courses/' . $courseId;
            echo json_encode([
                'success' => true,
                'message' => 'Payment verified and enrollment successful!',
                'data' => [
                    'payment_id' => $paymentRecord['id'] ?? '',
                    'receipt_number' => $receiptNumber,
                    'amount' => $paidAmount,
                    'course_title' => $itemName,
                    'redirect' => $redirectUrl,
                ],
            ]);
            break;

        case 'receipt':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $paymentId = sanitize($input['payment_id'] ?? '');
            if (empty($paymentId)) {
                echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
                exit;
            }

            $payment = $db->getById('payments', $paymentId);
            if (!$payment) {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
                exit;
            }

            $role = $_SESSION['role'] ?? '';
            $userId = $_SESSION['user_id'];
            if ($role !== 'admin' && ($payment['user_id'] ?? '') !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Access denied']);
                exit;
            }

            $profiles = $db->where('profiles', 'user_id', $payment['user_id'] ?? '');
            $profile = !empty($profiles) ? $profiles[0] : [];

            $courseId = $payment['course_id'] ?? '';
            $rcptTradeId = $payment['trade_id'] ?? '';
            $rcptItemTitle = 'N/A';

            if (!empty($rcptTradeId)) {
                $rcptTrade = $db->getById('trades', $rcptTradeId);
                $rcptItemTitle = $rcptTrade ? ($rcptTrade['title'] ?? 'Trade') : 'Trade';
            } else {
                if (empty($courseId)) {
                    $enrollments = $db->getAll('enrollments');
                    foreach ($enrollments as $e) {
                        if (($e['id'] ?? '') === ($payment['enrollment_id'] ?? '')) {
                            $courseId = $e['course_id'] ?? '';
                            break;
                        }
                    }
                }
                $course = $db->getById('courses', $courseId);
                $rcptItemTitle = $course ? ($course['title'] ?? 'N/A') : 'N/A';
            }

            $receiptData = [
                'receipt_number' => $payment['receipt_number'] ?? 'N/A',
                'payment_id' => $payment['id'] ?? '',
                'transaction_id' => $payment['transaction_id'] ?? '',
                'razorpay_order_id' => $payment['razorpay_order_id'] ?? '',
                'date' => $payment['created_at'] ?? '',
                'student_name' => $profile['name'] ?? 'N/A',
                'student_email' => $profile['email'] ?? 'N/A',
                'student_mobile' => $profile['mobile'] ?? 'N/A',
                'course_title' => $rcptItemTitle,
                'original_amount' => $payment['original_amount'] ?? $payment['amount'] ?? '0',
                'discount_amount' => $payment['discount_amount'] ?? '0',
                'coupon_code' => $payment['coupon_code'] ?? '',
                'amount_paid' => $payment['amount'] ?? '0',
                'payment_method' => $payment['payment_method'] ?? '',
                'status' => $payment['status'] ?? '',
            ];

            echo json_encode(['success' => true, 'data' => $receiptData]);
            break;

        case 'refund':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Only admin can process refunds']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $paymentId = sanitize($input['payment_id'] ?? '');
            $refundAmount = floatval($input['refund_amount'] ?? 0);
            $refundReason = sanitize($input['reason'] ?? '');

            if (empty($paymentId)) {
                echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
                exit;
            }

            $payment = $db->getById('payments', $paymentId);
            if (!$payment) {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
                exit;
            }

            if (($payment['status'] ?? '') === 'refunded') {
                echo json_encode(['success' => false, 'message' => 'This payment has already been refunded']);
                exit;
            }

            if (($payment['status'] ?? '') !== 'completed') {
                echo json_encode(['success' => false, 'message' => 'Only completed payments can be refunded']);
                exit;
            }

            $paidAmount = floatval($payment['amount'] ?? 0);
            if ($refundAmount <= 0) {
                $refundAmount = $paidAmount;
            }
            if ($refundAmount > $paidAmount) {
                echo json_encode(['success' => false, 'message' => 'Refund amount cannot exceed paid amount']);
                exit;
            }

            $razorpayPaymentId = $payment['razorpay_payment_id'] ?? $payment['transaction_id'] ?? '';
            $refundSuccess = false;
            $refundId = '';

            if (!empty($razorpayPaymentId) && strpos($razorpayPaymentId, 'pay_') === 0) {
                $razorpay = getRazorpaySettings($db);
                if ($razorpay && ($razorpay['is_active'] ?? 'false') === 'true') {
                    $refundData = [
                        'amount' => (int)round($refundAmount * 100),
                        'notes' => [
                            'reason' => $refundReason,
                            'refunded_by' => $_SESSION['user_id'],
                        ],
                    ];
                    $refundResponse = razorpayRequest('payments/' . $razorpayPaymentId . '/refund', $razorpay['api_key'], $razorpay['api_secret'], $refundData);

                    if (isset($refundResponse['id'])) {
                        $refundSuccess = true;
                        $refundId = $refundResponse['id'];
                    } else {
                        $errorMsg = $refundResponse['error']['description'] ?? 'Razorpay refund failed';
                        echo json_encode(['success' => false, 'message' => $errorMsg]);
                        exit;
                    }
                }
            } else {
                $refundSuccess = true;
                $refundId = 'MANUAL_' . strtoupper(bin2hex(random_bytes(4)));
            }

            if ($refundSuccess) {
                $isFullRefund = ($refundAmount >= $paidAmount);
                $db->update('payments', $paymentId, [
                    'status' => $isFullRefund ? 'refunded' : 'partial_refund',
                    'refund_id' => $refundId,
                    'refund_amount' => (string)$refundAmount,
                    'refund_reason' => $refundReason,
                    'refunded_at' => date('Y-m-d H:i:s'),
                ]);

                if ($isFullRefund && !empty($payment['enrollment_id'])) {
                    $db->update('enrollments', $payment['enrollment_id'], ['payment_status' => 'refunded']);
                }

                $db->insert('notifications', [
                    'user_id' => $payment['user_id'] ?? '',
                    'type' => 'refund',
                    'title' => 'Payment Refunded',
                    'message' => 'A refund of ₹' . number_format($refundAmount, 2) . ' has been processed.' . (!empty($refundReason) ? ' Reason: ' . $refundReason : ''),
                    'link' => '/student/courses',
                    'is_read' => '0',
                ]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Refund of ₹' . number_format($refundAmount, 2) . ' processed successfully',
                    'data' => ['refund_id' => $refundId],
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Refund processing failed']);
            }
            break;

        case 'manual-payment-submit':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Please login to make a payment']);
                exit;
            }

            $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $courseId = sanitize($_POST['course_id'] ?? '');
            $tradeId = sanitize($_POST['trade_id'] ?? '');
            $transactionId = sanitize($_POST['transaction_id'] ?? '');
            $paymentDate = sanitize($_POST['payment_date'] ?? '');
            $couponCode = sanitize($_POST['coupon_code'] ?? '');
            $isTrade = !empty($tradeId);

            if (empty($courseId) && empty($tradeId)) {
                echo json_encode(['success' => false, 'message' => 'Course or Trade ID and Transaction ID/UTR are required']);
                exit;
            }
            if (empty($transactionId)) {
                echo json_encode(['success' => false, 'message' => 'Transaction ID/UTR is required']);
                exit;
            }

            if ($isTrade) {
                $trade = $db->getById('trades', $tradeId);
                if (!$trade) {
                    echo json_encode(['success' => false, 'message' => 'Trade not found']);
                    exit;
                }
                $itemTitle = $trade['title'] ?? 'Trade';
                $itemFees = floatval($trade['fees'] ?? 0);
            } else {
                $course = $db->getById('courses', $courseId);
                if (!$course) {
                    echo json_encode(['success' => false, 'message' => 'Course not found']);
                    exit;
                }
                $itemTitle = $course['title'] ?? 'Course';
                $itemFees = floatval($course['fees'] ?? 0);
            }

            $userId = $_SESSION['user_id'];
            $existing = $db->where('enrollments', 'user_id', $userId);
            foreach ($existing as $e) {
                if ($isTrade) {
                    if (($e['trade_id'] ?? '') === $tradeId && ($e['payment_status'] ?? '') === 'paid') {
                        echo json_encode(['success' => false, 'message' => 'You are already enrolled and paid for this trade']);
                        exit;
                    }
                } else {
                    if ($e['course_id'] === $courseId && ($e['payment_status'] ?? '') === 'paid') {
                        echo json_encode(['success' => false, 'message' => 'You are already enrolled and paid for this course']);
                        exit;
                    }
                }
            }

            $existingManual = $db->where('payments', 'user_id', $userId);
            foreach ($existingManual as $ep) {
                $matchId = $isTrade ? (($ep['trade_id'] ?? '') === $tradeId) : (($ep['course_id'] ?? '') === $courseId);
                if ($matchId && ($ep['payment_method'] ?? '') === 'manual' && ($ep['status'] ?? '') === 'pending') {
                    echo json_encode(['success' => false, 'message' => 'You already have a pending manual payment. Please wait for admin approval.']);
                    exit;
                }
            }

            $proofUrl = '';
            if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
                $proofUrl = uploadFile($_FILES['payment_proof'], 'payment_proofs', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf']);
                if (!$proofUrl) {
                    echo json_encode(['success' => false, 'message' => 'Failed to upload payment proof. Allowed: JPG, PNG, GIF, WebP, PDF (max 10MB)']);
                    exit;
                }
            }

            $amount = $itemFees;
            $discountAmount = 0;
            if (!empty($couponCode)) {
                $coupons = $db->getAll('coupons');
                foreach ($coupons as $c) {
                    if (strtoupper($c['code']) === strtoupper($couponCode)) {
                        if (($c['is_active'] ?? '') === 'true') {
                            if (($c['discount_type'] ?? '') === 'percentage') {
                                $discountAmount = round($amount * floatval($c['discount_value']) / 100, 2);
                            } else {
                                $discountAmount = min(floatval($c['discount_value'] ?? 0), $amount);
                            }
                            $amount = max(0, $amount - $discountAmount);
                        }
                        break;
                    }
                }
            }

            $enrollment = null;
            $existingEnrollments = $db->where('enrollments', 'user_id', $userId);
            foreach ($existingEnrollments as $e) {
                if ($isTrade) {
                    if (($e['trade_id'] ?? '') === $tradeId) { $enrollment = $e; break; }
                } else {
                    if ($e['course_id'] === $courseId) { $enrollment = $e; break; }
                }
            }

            if (!$enrollment) {
                $enrollmentData = $db->insert('enrollments', [
                    'user_id' => $userId,
                    'course_id' => $isTrade ? '' : $courseId,
                    'trade_id' => $isTrade ? $tradeId : '',
                    'trade_name' => $isTrade ? $itemTitle : '',
                    'status' => 'active',
                    'payment_status' => 'pending',
                    'enrolled_at' => date('Y-m-d H:i:s'),
                ]);
                $enrollmentId = is_array($enrollmentData) ? ($enrollmentData['id'] ?? '') : (string)$enrollmentData;
                if (empty($enrollmentId)) {
                    $freshEnrollments = $db->where('enrollments', 'user_id', $userId);
                    foreach ($freshEnrollments as $fe) {
                        if ($isTrade) {
                            if (($fe['trade_id'] ?? '') === $tradeId) { $enrollmentId = $fe['id']; break; }
                        } else {
                            if ($fe['course_id'] === $courseId) { $enrollmentId = $fe['id']; break; }
                        }
                    }
                }
            } else {
                $enrollmentId = $enrollment['id'] ?? '';
                $db->update('enrollments', $enrollmentId, ['payment_status' => 'pending']);
            }

            $receiptNumber = 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $paymentRecord = $db->insert('payments', [
                'user_id' => $userId,
                'enrollment_id' => $enrollmentId,
                'course_id' => $isTrade ? '' : $courseId,
                'trade_id' => $isTrade ? $tradeId : '',
                'amount' => (string)$amount,
                'original_amount' => (string)$itemFees,
                'discount_amount' => (string)$discountAmount,
                'coupon_code' => $couponCode,
                'payment_method' => 'manual',
                'transaction_id' => $transactionId,
                'razorpay_order_id' => $proofUrl,
                'razorpay_payment_id' => $paymentDate,
                'razorpay_signature' => '',
                'status' => 'pending',
                'receipt_number' => $receiptNumber,
            ]);

            $db->insert('notifications', [
                'user_id' => $userId,
                'type' => 'payment',
                'title' => 'Manual Payment Submitted',
                'message' => 'Your manual payment for ' . $itemTitle . ' has been submitted and is pending admin approval.',
                'link' => '/student/courses',
                'is_read' => '0',
            ]);

            $admins = $db->where('user_roles', 'role', 'admin');
            foreach ($admins as $admin) {
                $db->insert('notifications', [
                    'user_id' => $admin['user_id'] ?? '',
                    'type' => 'payment',
                    'title' => 'New Manual Payment',
                    'message' => 'A new manual payment for ' . $itemTitle . ' requires approval. UTR: ' . $transactionId,
                    'link' => '/admin/payments?status=pending',
                    'is_read' => '0',
                ]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Payment proof submitted successfully! Your enrollment will be activated once admin verifies the payment.',
            ]);
            break;

        case 'approve-manual-payment':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Only admin can approve payments']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $paymentId = sanitize($input['payment_id'] ?? '');
            if (empty($paymentId)) {
                echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
                exit;
            }

            $payment = $db->getById('payments', $paymentId);
            if (!$payment) {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
                exit;
            }

            if (($payment['status'] ?? '') !== 'pending' || ($payment['payment_method'] ?? '') !== 'manual') {
                echo json_encode(['success' => false, 'message' => 'This payment cannot be approved']);
                exit;
            }

            $db->update('payments', $paymentId, ['status' => 'completed']);

            $enrollmentId = $payment['enrollment_id'] ?? '';
            if (!empty($enrollmentId)) {
                $db->update('enrollments', $enrollmentId, ['payment_status' => 'paid', 'status' => 'active']);
            }

            $couponCode = $payment['coupon_code'] ?? '';
            if (!empty($couponCode)) {
                $coupons = $db->getAll('coupons');
                foreach ($coupons as $c) {
                    if (strtoupper($c['code']) === strtoupper($couponCode)) {
                        $newUsedCount = intval($c['used_count'] ?? 0) + 1;
                        $db->update('coupons', $c['id'], ['used_count' => (string)$newUsedCount]);
                        $db->insert('coupon_usage', [
                            'coupon_id' => $c['id'],
                            'user_id' => $payment['user_id'] ?? '',
                            'course_id' => $payment['course_id'] ?? '',
                            'discount_amount' => $payment['discount_amount'] ?? '0',
                            'used_at' => date('Y-m-d H:i:s'),
                        ]);
                        break;
                    }
                }
            }

            $courseId = $payment['course_id'] ?? '';
            $payTradeId = $payment['trade_id'] ?? '';
            if (!empty($payTradeId)) {
                $payTrade = $db->getById('trades', $payTradeId);
                $itemName = $payTrade ? ($payTrade['title'] ?? 'a trade') : 'a trade';
                $notifLink = '/student/courses';
            } else {
                $course = $db->getById('courses', $courseId);
                $itemName = $course ? ($course['title'] ?? 'a course') : 'a course';
                $notifLink = '/student/courses/' . $courseId;
            }

            $db->insert('notifications', [
                'user_id' => $payment['user_id'] ?? '',
                'type' => 'payment',
                'title' => 'Payment Approved',
                'message' => 'Your manual payment for ' . $itemName . ' has been approved. You are now enrolled!',
                'link' => $notifLink,
                'is_read' => '0',
            ]);

            echo json_encode(['success' => true, 'message' => 'Payment approved and student enrolled successfully']);
            break;

        case 'reject-manual-payment':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Only admin can reject payments']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $paymentId = sanitize($input['payment_id'] ?? '');
            $rejectReason = sanitize($input['reason'] ?? '');

            if (empty($paymentId)) {
                echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
                exit;
            }

            $payment = $db->getById('payments', $paymentId);
            if (!$payment) {
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
                exit;
            }

            if (($payment['status'] ?? '') !== 'pending' || ($payment['payment_method'] ?? '') !== 'manual') {
                echo json_encode(['success' => false, 'message' => 'This payment cannot be rejected']);
                exit;
            }

            $db->update('payments', $paymentId, [
                'status' => 'failed',
                'refund_reason' => $rejectReason,
            ]);

            $enrollmentId = $payment['enrollment_id'] ?? '';
            if (!empty($enrollmentId)) {
                $db->update('enrollments', $enrollmentId, ['payment_status' => 'unpaid']);
            }

            $courseId = $payment['course_id'] ?? '';
            $rejTradeId = $payment['trade_id'] ?? '';
            if (!empty($rejTradeId)) {
                $rejTrade = $db->getById('trades', $rejTradeId);
                $rejItemName = $rejTrade ? ($rejTrade['title'] ?? 'a trade') : 'a trade';
            } else {
                $course = $db->getById('courses', $courseId);
                $rejItemName = $course ? ($course['title'] ?? 'a course') : 'a course';
            }

            $db->insert('notifications', [
                'user_id' => $payment['user_id'] ?? '',
                'type' => 'payment',
                'title' => 'Payment Rejected',
                'message' => 'Your manual payment for ' . $rejItemName . ' has been rejected.' . (!empty($rejectReason) ? ' Reason: ' . $rejectReason : ''),
                'link' => '/student/courses',
                'is_read' => '0',
            ]);

            echo json_encode(['success' => true, 'message' => 'Payment rejected successfully']);
            break;

        case 'list':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $role = $_SESSION['role'] ?? '';
            $userId = $_SESSION['user_id'];

            if ($role === 'admin') {
                $payments = $db->getAll('payments');
            } else {
                $payments = $db->where('payments', 'user_id', $userId);
            }

            $payments = $db->orderBy($payments, 'created_at', 'desc');
            echo json_encode(['success' => true, 'data' => $payments]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
