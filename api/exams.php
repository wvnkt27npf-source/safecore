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
        case 'submit':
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

            $userId = $_SESSION['user_id'];
            $examId = sanitize($input['exam_id'] ?? '');
            $answers = $input['answers'] ?? [];

            if (empty($examId)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            $module = $db->getById('modules', $exam['module_id']);
            if (!$module) {
                echo json_encode(['success' => false, 'message' => 'Module not found']);
                exit;
            }

            $enrollments = $db->where('enrollments', 'user_id', $userId);
            $enrolledCourseIds = array_column($enrollments, 'course_id');
            if (!in_array($module['course_id'], $enrolledCourseIds)) {
                echo json_encode(['success' => false, 'message' => 'Not enrolled in this course']);
                exit;
            }

            $previousResults = $db->where('exam_results', 'exam_id', $examId);
            $attemptCount = 0;
            foreach ($previousResults as $pr) {
                if (($pr['user_id'] ?? '') === $userId) $attemptCount++;
            }
            if ($attemptCount >= 3) {
                echo json_encode(['success' => false, 'message' => 'Maximum 3 attempts reached. Contact admin to reset.']);
                exit;
            }

            $allQuestions = $db->where('questions', 'exam_id', $examId);
            $score = 0;
            $totalMarks = intval($exam['total_marks']);
            $passMarks = intval($exam['pass_marks']);

            $qPerExam = intval($exam['questions_per_exam'] ?? 0);
            $questionsForGrading = $allQuestions;

            if ($qPerExam > 0 && $qPerExam < count($allQuestions) && count($allQuestions) > 0) {
                $seed = crc32($userId . '-' . $examId);
                mt_srand($seed);
                $indices = range(0, count($allQuestions) - 1);
                for ($i = count($indices) - 1; $i > 0; $i--) {
                    $j = mt_rand(0, $i);
                    $tmp = $indices[$i];
                    $indices[$i] = $indices[$j];
                    $indices[$j] = $tmp;
                }
                $indices = array_slice($indices, 0, $qPerExam);
                mt_srand();

                $questionsForGrading = [];
                foreach ($indices as $idx) {
                    $questionsForGrading[] = $allQuestions[$idx];
                }

                $actualTotal = 0;
                foreach ($questionsForGrading as $q) {
                    $actualTotal += intval($q['marks']);
                }
                $totalMarks = $actualTotal;
                $passMarks = intval(round($totalMarks * (intval($exam['pass_marks']) / max(1, intval($exam['total_marks'])))));
            }

            foreach ($questionsForGrading as $q) {
                $studentAnswer = $answers[$q['id']] ?? null;
                if ($studentAnswer !== null && intval($studentAnswer) === intval($q['correct_option'])) {
                    $score += intval($q['marks']);
                }
            }

            $status = $score >= $passMarks ? 'passed' : 'failed';

            $questionIds = array_map(function($q) { return $q['id']; }, $questionsForGrading);

            $allProctorLogs = $db->getAll('proctor_logs');
            $serverViolations = 0;
            $captureCount = 0;
            foreach ($allProctorLogs as $pl) {
                if (($pl['exam_id'] ?? '') === $examId && ($pl['user_id'] ?? '') === $userId) {
                    if (($pl['event_type'] ?? '') === 'violation') $serverViolations++;
                    if (($pl['event_type'] ?? '') === 'capture') $captureCount++;
                }
            }
            $violations = max($serverViolations, intval($input['violations'] ?? 0));

            $db->insert('exam_results', [
                'user_id' => $userId,
                'exam_id' => $examId,
                'score' => (string)$score,
                'total_marks' => (string)$totalMarks,
                'pass_marks' => (string)$passMarks,
                'status' => $status,
                'answers' => json_encode($answers),
                'question_ids' => json_encode($questionIds),
                'violations' => (string)$violations,
                'proctor_captures' => (string)$captureCount,
                'started_at' => date('Y-m-d H:i:s'),
                'completed_at' => date('Y-m-d H:i:s'),
            ]);

            global $analytics;
            if (isset($analytics)) {
                try {
                    $evtType = $status === 'passed' ? 'exam_pass' : 'exam_fail';
                    $analytics->trackEvent($evtType, $userId, ['exam_id' => $examId, 'score' => $score, 'total' => $totalMarks]);
                } catch (Throwable $e) {}
            }

            $certificateGenerated = false;
            $certificateData = null;

            if ($status === 'passed') {
                $courseId = $module['course_id'];
                $courseModules = $db->where('modules', 'course_id', $courseId);
                $allExams = [];
                foreach ($courseModules as $mod) {
                    $moduleExams = $db->where('exams', 'module_id', $mod['id']);
                    foreach ($moduleExams as $ex) {
                        if (($ex['is_active'] ?? 'true') === 'true') {
                            $allExams[] = $ex;
                        }
                    }
                }

                if (!empty($allExams)) {
                    $allPassed = true;
                    foreach ($allExams as $ex) {
                        $results = $db->where('exam_results', 'user_id', $userId);
                        $examPassed = false;
                        foreach ($results as $r) {
                            if ($r['exam_id'] === $ex['id'] && $r['status'] === 'passed') {
                                $examPassed = true;
                                break;
                            }
                        }
                        if (!$examPassed) {
                            $allPassed = false;
                            break;
                        }
                    }

                    if ($allPassed) {
                        $existingCerts = $db->where('certificates', 'user_id', $userId);
                        $alreadyHasCert = false;
                        foreach ($existingCerts as $ec) {
                            if ($ec['course_id'] === $courseId && ($ec['is_valid'] ?? 'true') === 'true') {
                                $alreadyHasCert = true;
                                break;
                            }
                        }

                        if (!$alreadyHasCert) {
                            $certNumber = generateCertNumber($db);

                            $certResult = $db->insert('certificates', [
                                'user_id' => $userId,
                                'course_id' => $courseId,
                                'certificate_number' => $certNumber,
                                'issued_at' => date('Y-m-d H:i:s'),
                                'is_valid' => 'true',
                                'pdf_url' => '',
                            ]);

                            if ($certResult) {
                                $certificateGenerated = true;
                                $certificateData = $certResult;
                            }
                        }

                        // Auto-generate marksheet if not already present
                        $existingMarksheets = $db->where('marksheets', 'student_id', $userId);
                        $alreadyHasMarksheet = false;
                        foreach ($existingMarksheets as $em) {
                            if (($em['course_id'] ?? '') === $courseId) {
                                $alreadyHasMarksheet = true;
                                break;
                            }
                        }

                        if (!$alreadyHasMarksheet) {
                            // Resolve certificate number: use newly issued cert or look up existing valid cert
                            $msCertNo = $certNumber ?? '';
                            if ($msCertNo === '') {
                                foreach ($existingCerts as $ec) {
                                    if (($ec['course_id'] ?? '') === $courseId && ($ec['is_valid'] ?? 'true') === 'true') {
                                        $msCertNo = $ec['certificate_number'] ?? '';
                                        break;
                                    }
                                }
                            }

                            // Collect all exam results for this user; pick best passed score per exam
                            $allUserResults = $db->where('exam_results', 'user_id', $userId);
                            $bestScoreByExam = [];
                            foreach ($allUserResults as $er) {
                                $eid = $er['exam_id'] ?? '';
                                if (!$eid) continue;
                                if (($er['status'] ?? '') !== 'passed') continue;
                                $sc = (int)($er['score'] ?? 0);
                                if (!isset($bestScoreByExam[$eid]) || $sc > $bestScoreByExam[$eid]) {
                                    $bestScoreByExam[$eid] = $sc;
                                }
                            }

                            // Use only include_in_marksheet exams if any are configured, else fall back to all active exams
                            $marksheetExams = array_values(array_filter($allExams, fn($e) => ($e['include_in_marksheet'] ?? 'false') === 'true'));
                            $examsForMarksheet = !empty($marksheetExams) ? $marksheetExams : $allExams;

                            // Build subject rows
                            $msSubjects = [];
                            $totalObtained = 0;
                            $totalMax = 0;
                            foreach ($examsForMarksheet as $ex) {
                                $eid = $ex['id'];
                                $obtained = $bestScoreByExam[$eid] ?? 0;
                                $maxMarks = (int)($ex['total_marks'] ?? 100);
                                $minMarks = (int)($ex['pass_marks']  ?? 33);
                                $exModule = $db->getById('modules', $ex['module_id'] ?? '');
                                $subjHead = $exModule['title'] ?? 'Theory';
                                $msSubjects[] = [
                                    'subject_name'   => $ex['title'] ?? 'Exam',
                                    'subject_head'   => $subjHead,
                                    'max_marks'      => (string)$maxMarks,
                                    'min_marks'      => (string)$minMarks,
                                    'marks_obtained' => (string)$obtained,
                                ];
                                $totalObtained += $obtained;
                                $totalMax      += $maxMarks;
                            }

                            $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
                            $resClass = 'Fail';
                            if ($percentage >= 60)      $resClass = 'First Class';
                            elseif ($percentage >= 45)  $resClass = 'Second Class';
                            elseif ($percentage >= 33)  $resClass = 'Pass';

                            $msRecord = $db->insert('marksheets', [
                                'student_id'     => $userId,
                                'course_id'      => $courseId,
                                'certificate_no' => $msCertNo,
                                'exam_type'      => 'Online',
                                'exam_date'      => date('Y-m-d'),
                                'result_class'   => $resClass,
                                'total_obtained' => (string)$totalObtained,
                                'total_max'      => (string)$totalMax,
                                'percentage'     => (string)$percentage,
                                'status'         => 'issued',
                            ]);

                            if ($msRecord) {
                                $msInsertOk = true;
                                $msInsertedSubjectIds = [];
                                foreach ($msSubjects as $s) {
                                    $ins = $db->insert('marksheet_subjects', [
                                        'marksheet_id'   => $msRecord['id'],
                                        'subject_name'   => $s['subject_name'],
                                        'subject_head'   => $s['subject_head'],
                                        'max_marks'      => $s['max_marks'],
                                        'min_marks'      => $s['min_marks'],
                                        'marks_obtained' => $s['marks_obtained'],
                                    ]);
                                    if ($ins) {
                                        $msInsertedSubjectIds[] = $ins['id'];
                                    } else {
                                        $msInsertOk = false;
                                    }
                                }

                                if ($msInsertOk) {
                                    $courseForMs = $db->getById('courses', $courseId);
                                    $cNameForMs  = $courseForMs ? ($courseForMs['title'] ?? 'Course') : 'Course';
                                    $db->insert('notifications', [
                                        'user_id'  => $userId,
                                        'type'     => 'marksheet',
                                        'title'    => 'Marksheet Ready!',
                                        'message'  => 'Your marksheet for ' . $cNameForMs . ' is ready.',
                                        'link'     => '/student/marksheets',
                                        'is_read'  => '0',
                                    ]);
                                } else {
                                    // Rollback: delete any inserted subjects and the header
                                    foreach ($msInsertedSubjectIds as $delId) {
                                        $db->delete('marksheet_subjects', $delId);
                                    }
                                    $db->delete('marksheets', $msRecord['id']);
                                }
                            }
                        }
                    }

                    // Early marksheet trigger: fire when all include_in_marksheet exams are passed
                    // (even if other non-marksheet exams are not yet complete)
                    if (!$allPassed) {
                        $msExams = array_values(array_filter($allExams, fn($e) => ($e['include_in_marksheet'] ?? 'false') === 'true'));
                        if (!empty($msExams)) {
                            $allMsPassed = true;
                            $allUserResMs = $db->where('exam_results', 'user_id', $userId);
                            foreach ($msExams as $msEx) {
                                $msExPassed = false;
                                foreach ($allUserResMs as $ur) {
                                    if (($ur['exam_id'] ?? '') === $msEx['id'] && ($ur['status'] ?? '') === 'passed') {
                                        $msExPassed = true;
                                        break;
                                    }
                                }
                                if (!$msExPassed) { $allMsPassed = false; break; }
                            }

                            if ($allMsPassed) {
                                $existingMsList = $db->where('marksheets', 'student_id', $userId);
                                $hasMsAlready = false;
                                foreach ($existingMsList as $em) {
                                    if (($em['course_id'] ?? '') === $courseId) { $hasMsAlready = true; break; }
                                }

                                if (!$hasMsAlready) {
                                    $certsForMs = $db->where('certificates', 'user_id', $userId);
                                    $msCertNoEarly = '';
                                    foreach ($certsForMs as $ec) {
                                        if (($ec['course_id'] ?? '') === $courseId && ($ec['is_valid'] ?? 'true') === 'true') {
                                            $msCertNoEarly = $ec['certificate_number'] ?? '';
                                            break;
                                        }
                                    }

                                    $allResMs = $db->where('exam_results', 'user_id', $userId);
                                    $bestMs = [];
                                    foreach ($allResMs as $er) {
                                        $eid = $er['exam_id'] ?? '';
                                        if (!$eid || ($er['status'] ?? '') !== 'passed') continue;
                                        $sc = (int)($er['score'] ?? 0);
                                        if (!isset($bestMs[$eid]) || $sc > $bestMs[$eid]) $bestMs[$eid] = $sc;
                                    }

                                    $msSubsEarly = [];
                                    $totObtEarly = 0;
                                    $totMaxEarly = 0;
                                    foreach ($msExams as $ex) {
                                        $eid = $ex['id'];
                                        $obt = $bestMs[$eid] ?? 0;
                                        $maxM = (int)($ex['total_marks'] ?? 100);
                                        $minM = (int)($ex['pass_marks'] ?? 33);
                                        $exMod = $db->getById('modules', $ex['module_id'] ?? '');
                                        $msSubsEarly[] = [
                                            'subject_name'   => $ex['title'] ?? 'Exam',
                                            'subject_head'   => $exMod['title'] ?? 'Theory',
                                            'max_marks'      => (string)$maxM,
                                            'min_marks'      => (string)$minM,
                                            'marks_obtained' => (string)$obt,
                                        ];
                                        $totObtEarly += $obt;
                                        $totMaxEarly += $maxM;
                                    }

                                    $pctEarly = $totMaxEarly > 0 ? round(($totObtEarly / $totMaxEarly) * 100, 2) : 0;
                                    $resEarly = 'Fail';
                                    if ($pctEarly >= 60) $resEarly = 'First Class';
                                    elseif ($pctEarly >= 45) $resEarly = 'Second Class';
                                    elseif ($pctEarly >= 33) $resEarly = 'Pass';

                                    $msRecEarly = $db->insert('marksheets', [
                                        'student_id'     => $userId,
                                        'course_id'      => $courseId,
                                        'certificate_no' => $msCertNoEarly,
                                        'exam_type'      => 'Online',
                                        'exam_date'      => date('Y-m-d'),
                                        'result_class'   => $resEarly,
                                        'total_obtained' => (string)$totObtEarly,
                                        'total_max'      => (string)$totMaxEarly,
                                        'percentage'     => (string)$pctEarly,
                                        'status'         => 'issued',
                                    ]);

                                    if ($msRecEarly) {
                                        $msInsOkEarly = true;
                                        $msInsIdsEarly = [];
                                        foreach ($msSubsEarly as $s) {
                                            $ins = $db->insert('marksheet_subjects', [
                                                'marksheet_id'   => $msRecEarly['id'],
                                                'subject_name'   => $s['subject_name'],
                                                'subject_head'   => $s['subject_head'],
                                                'max_marks'      => $s['max_marks'],
                                                'min_marks'      => $s['min_marks'],
                                                'marks_obtained' => $s['marks_obtained'],
                                            ]);
                                            if ($ins) { $msInsIdsEarly[] = $ins['id']; } else { $msInsOkEarly = false; }
                                        }
                                        if ($msInsOkEarly) {
                                            $cForMsEarly = $db->getById('courses', $courseId);
                                            $db->insert('notifications', [
                                                'user_id'  => $userId,
                                                'type'     => 'marksheet',
                                                'title'    => 'Marksheet Ready!',
                                                'message'  => 'Your marksheet for ' . ($cForMsEarly['title'] ?? 'Course') . ' is ready.',
                                                'link'     => '/student/marksheets',
                                                'is_read'  => '0',
                                            ]);
                                        } else {
                                            foreach ($msInsIdsEarly as $delId) $db->delete('marksheet_subjects', $delId);
                                            $db->delete('marksheets', $msRecEarly['id']);
                                        }
                                    }
                                }
                            }
                        }
                    }

                }
            }

            $examTitle = $exam['title'] ?? 'Exam';
            $db->insert('notifications', [
                'user_id' => $userId,
                'type' => 'exam_result',
                'title' => 'Exam Result: ' . ucfirst($status),
                'message' => $examTitle . ' - Score: ' . $score . '/' . $totalMarks,
                'link' => '/student/exams',
                'is_read' => '0',
            ]);

            try {
                $mailer = new Mailer($db);
                $profiles = $db->where('profiles', 'user_id', $userId);
                $profile = !empty($profiles) ? $profiles[0] : null;
                if ($profile && !empty($profile['email'])) {
                    $mailer->sendExamResult($profile['email'], $profile['name'] ?? 'Student', $examTitle, $score, $totalMarks, $status);
                }
            } catch (Throwable $e) {}

            if ($certificateGenerated) {
                $courseForCert = $db->getById('courses', $module['course_id'] ?? '');
                $courseName = $courseForCert ? ($courseForCert['title'] ?? 'Course') : 'Course';
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'certificate',
                    'title' => 'Certificate Earned!',
                    'message' => 'Your certificate for this course is ready to download',
                    'link' => '/student/certificates',
                    'is_read' => '0',
                ]);

                try {
                    if ($profile && !empty($profile['email'])) {
                        $mailer->sendCertificateReady($profile['email'], $profile['name'] ?? 'Student', $courseName, $certificateData['certificate_number'] ?? '');
                    }
                } catch (Throwable $e) {}
            }

            $responseData = [
                'score' => $score,
                'total_marks' => $totalMarks,
                'pass_marks' => $passMarks,
                'status' => $status,
            ];

            if ($certificateGenerated) {
                $responseData['certificate_generated'] = true;
                $responseData['certificate_id'] = $certificateData['id'] ?? '';
                $responseData['certificate_number'] = $certificateData['certificate_number'] ?? '';
            }

            echo json_encode([
                'success' => true,
                'message' => 'Exam submitted successfully',
                'data' => $responseData,
            ]);
            break;

        case 'get-questions':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $examId = sanitize($input['exam_id'] ?? '');
            if (empty($examId)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            $questions = $db->where('questions', 'exam_id', $examId);

            if (empty($questions)) {
                echo json_encode(['success' => true, 'message' => 'No questions available', 'data' => [
                    'exam' => $exam, 'questions' => [], 'total_in_bank' => 0, 'questions_selected' => 0,
                ]]);
                break;
            }

            $userId = $_SESSION['user_id'] ?? 'guest';
            $seed = crc32($userId . '-' . $examId);
            mt_srand($seed);
            $indices = range(0, count($questions) - 1);
            for ($i = count($indices) - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                $tmp = $indices[$i];
                $indices[$i] = $indices[$j];
                $indices[$j] = $tmp;
            }

            $qPerExam = intval($exam['questions_per_exam'] ?? 0);
            if ($qPerExam > 0 && $qPerExam < count($questions)) {
                $indices = array_slice($indices, 0, $qPerExam);
            }

            $selectedQuestions = [];
            foreach ($indices as $idx) {
                $selectedQuestions[] = $questions[$idx];
            }
            mt_srand();

            global $analytics;
            if (isset($analytics)) {
                try { $analytics->trackEvent('exam_start', $userId, ['exam_id' => $examId, 'exam_title' => $exam['title'] ?? '']); } catch (Throwable $e) {}
            }

            $safeQuestions = array_map(function ($q) {
                return [
                    'id' => $q['id'],
                    'question_text' => $q['question_text'],
                    'question_text_hi' => $q['question_text_hi'] ?? '',
                    'options' => $q['options'],
                    'marks' => $q['marks'],
                ];
            }, $selectedQuestions);

            echo json_encode(['success' => true, 'message' => 'Questions retrieved', 'data' => [
                'exam' => $exam,
                'questions' => array_values($safeQuestions),
                'total_in_bank' => count($questions),
                'questions_selected' => count($safeQuestions),
            ]]);
            break;

        case 'results':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $examId = sanitize($input['exam_id'] ?? '');

            if (empty($examId)) {
                $results = $db->where('exam_results', 'user_id', $userId);
            } else {
                $allResults = $db->where('exam_results', 'exam_id', $examId);
                $results = array_values(array_filter($allResults, function ($r) use ($userId) {
                    return $r['user_id'] === $userId;
                }));
            }

            echo json_encode(['success' => true, 'message' => 'Results retrieved', 'data' => $results]);
            break;

        case 'get-exam':
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $exam = $db->getById('exams', $id);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Exam retrieved', 'data' => $exam]);
            break;

        case 'get-question':
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Question ID is required']);
                exit;
            }

            $question = $db->getById('questions', $id);
            if (!$question) {
                echo json_encode(['success' => false, 'message' => 'Question not found']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Question retrieved', 'data' => $question]);
            break;

        case 'get-questions-admin':
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $examId = sanitize($input['exam_id'] ?? '');
            if (empty($examId)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            $questions = $db->where('questions', 'exam_id', $examId);

            echo json_encode(['success' => true, 'exam_title' => $exam['title'] ?? '', 'questions' => array_values($questions)]);
            break;

        case 'create-exam':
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

            $result = $db->insert('exams', [
                'module_id' => sanitize($input['module_id'] ?? ''),
                'title' => sanitize($input['title'] ?? ''),
                'title_hi' => sanitize($input['title_hi'] ?? ''),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '30'),
                'pass_marks' => sanitize($input['pass_marks'] ?? '0'),
                'total_marks' => sanitize($input['total_marks'] ?? '0'),
                'questions_per_exam' => sanitize($input['questions_per_exam'] ?? '0'),
                'include_in_marksheet' => ($input['include_in_marksheet'] ?? 'false') === 'true' ? 'true' : 'false',
                'is_active' => $input['is_active'] ?? 'true',
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Exam created successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create exam']);
            }
            break;

        case 'update-exam':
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

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $result = $db->update('exams', $id, [
                'module_id' => sanitize($input['module_id'] ?? ''),
                'title' => sanitize($input['title'] ?? ''),
                'title_hi' => sanitize($input['title_hi'] ?? ''),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '30'),
                'pass_marks' => sanitize($input['pass_marks'] ?? '0'),
                'total_marks' => sanitize($input['total_marks'] ?? '0'),
                'questions_per_exam' => sanitize($input['questions_per_exam'] ?? '0'),
                'include_in_marksheet' => ($input['include_in_marksheet'] ?? 'false') === 'true' ? 'true' : 'false',
                'is_active' => $input['is_active'] ?? 'true',
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Exam updated successfully' : 'Failed to update exam']);
            break;

        case 'delete-exam':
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

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $questions = $db->where('questions', 'exam_id', $id);
            foreach ($questions as $q) {
                $db->delete('questions', $q['id']);
            }

            $result = $db->delete('exams', $id);
            echo json_encode(['success' => $result, 'message' => $result ? 'Exam deleted successfully' : 'Failed to delete exam']);
            break;

        case 'add-question':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $options = $input['options'] ?? '';
            if (is_string($options)) {
                $decoded = json_decode($options, true);
                if ($decoded) $options = $decoded;
            }
            if (is_array($options) && !isset($options[0])) {
                $options = json_encode([$options['A'] ?? $options['a'] ?? '', $options['B'] ?? $options['b'] ?? '', $options['C'] ?? $options['c'] ?? '', $options['D'] ?? $options['d'] ?? '']);
            } elseif (is_array($options)) {
                $options = json_encode($options);
            }

            $correctOpt = sanitize($input['correct_option'] ?? '');
            $correctMap = ['A' => '0', 'B' => '1', 'C' => '2', 'D' => '3'];
            if (isset($correctMap[$correctOpt])) {
                $correctOpt = $correctMap[$correctOpt];
            }

            $result = $db->insert('questions', [
                'exam_id' => sanitize($input['exam_id'] ?? ''),
                'question_text' => sanitize($input['question_text'] ?? ''),
                'question_text_hi' => sanitize($input['question_text_hi'] ?? ''),
                'options' => $options,
                'correct_option' => $correctOpt,
                'marks' => sanitize($input['marks'] ?? '1'),
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Question added successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add question']);
            }
            break;

        case 'update-question':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Question ID is required']);
                exit;
            }

            $options = $input['options'] ?? '';
            if (is_string($options)) {
                $decoded = json_decode($options, true);
                if ($decoded) $options = $decoded;
            }
            if (is_array($options) && !isset($options[0])) {
                $options = json_encode([$options['A'] ?? $options['a'] ?? '', $options['B'] ?? $options['b'] ?? '', $options['C'] ?? $options['c'] ?? '', $options['D'] ?? $options['d'] ?? '']);
            } elseif (is_array($options)) {
                $options = json_encode($options);
            }

            $correctOpt = sanitize($input['correct_option'] ?? '');
            $correctMap = ['A' => '0', 'B' => '1', 'C' => '2', 'D' => '3'];
            if (isset($correctMap[$correctOpt])) {
                $correctOpt = $correctMap[$correctOpt];
            }

            $result = $db->update('questions', $id, [
                'question_text' => sanitize($input['question_text'] ?? ''),
                'question_text_hi' => sanitize($input['question_text_hi'] ?? ''),
                'options' => $options,
                'correct_option' => $correctOpt,
                'marks' => sanitize($input['marks'] ?? '1'),
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Question updated successfully' : 'Failed to update question']);
            break;

        case 'delete-question':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Question ID is required']);
                exit;
            }

            $result = $db->delete('questions', $id);
            echo json_encode(['success' => $result, 'message' => $result ? 'Question deleted successfully' : 'Failed to delete question']);
            break;

        case 'get-attempts':
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $examId = sanitize($input['exam_id'] ?? '');
            if (empty($examId)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
                exit;
            }

            $allResults = $db->where('exam_results', 'exam_id', $examId);
            $studentData = [];
            foreach ($allResults as $r) {
                $uid = $r['user_id'] ?? '';
                if (!isset($studentData[$uid])) {
                    $profile = $db->where('profiles', 'user_id', $uid);
                    $profile = !empty($profile) ? $profile[0] : [];
                    $studentData[$uid] = [
                        'user_id' => $uid,
                        'name' => $profile['name'] ?? 'Unknown',
                        'email' => $profile['email'] ?? '',
                        'attempt_count' => 0,
                        'best_score' => 0,
                        'total_marks' => intval($r['total_marks'] ?? 0),
                        'best_status' => 'failed',
                        'attempts' => [],
                    ];
                }
                $studentData[$uid]['attempt_count']++;
                $score = intval($r['score'] ?? 0);
                if ($score > $studentData[$uid]['best_score']) {
                    $studentData[$uid]['best_score'] = $score;
                    $studentData[$uid]['total_marks'] = intval($r['total_marks'] ?? 0);
                }
                if (($r['status'] ?? '') === 'passed') {
                    $studentData[$uid]['best_status'] = 'passed';
                }
                $vCount = intval($r['violations'] ?? 0);
                if (!isset($studentData[$uid]['total_violations'])) {
                    $studentData[$uid]['total_violations'] = 0;
                }
                $studentData[$uid]['total_violations'] += $vCount;
                $studentData[$uid]['attempts'][] = [
                    'id' => $r['id'],
                    'score' => $score,
                    'total_marks' => intval($r['total_marks'] ?? 0),
                    'status' => $r['status'] ?? '',
                    'violations' => $vCount,
                    'completed_at' => $r['completed_at'] ?? $r['created_at'] ?? '',
                ];
            }

            $allProctorLogs = $db->getAll('proctor_logs');
            foreach ($studentData as $uid => &$sd) {
                $hasProcImages = false;
                foreach ($allProctorLogs as $pl) {
                    if (($pl['exam_id'] ?? '') === $examId && ($pl['user_id'] ?? '') === $uid && ($pl['event_type'] ?? '') === 'capture') {
                        $hasProcImages = true;
                        break;
                    }
                }
                $sd['has_proctor_data'] = $hasProcImages;
            }
            unset($sd);

            usort($studentData, function($a, $b) { return $b['attempt_count'] - $a['attempt_count']; });

            echo json_encode(['success' => true, 'data' => array_values($studentData)]);
            break;

        case 'reset-attempts':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $examId = sanitize($input['exam_id'] ?? '');
            $userId = sanitize($input['user_id'] ?? '');

            if (empty($examId) || empty($userId)) {
                echo json_encode(['success' => false, 'message' => 'Exam ID and User ID required']);
                exit;
            }

            $allResults = $db->where('exam_results', 'exam_id', $examId);
            $deleted = 0;
            foreach ($allResults as $r) {
                if (($r['user_id'] ?? '') === $userId) {
                    $db->delete('exam_results', $r['id']);
                    $deleted++;
                }
            }

            echo json_encode(['success' => true, 'message' => "Reset $deleted attempt(s) successfully"]);
            break;

        case 'upload-proctor-image':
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

            $userId = $_SESSION['user_id'];
            $examId = sanitize($input['exam_id'] ?? '');
            $imageData = $input['image'] ?? '';

            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }
            $module = $db->getById('modules', $exam['module_id'] ?? '');
            if ($module) {
                $enrollments = $db->where('enrollments', 'user_id', $userId);
                $enrolledCourseIds = array_column($enrollments, 'course_id');
                if (!in_array($module['course_id'], $enrolledCourseIds)) {
                    echo json_encode(['success' => false, 'message' => 'Not enrolled']);
                    exit;
                }
            }

            if (empty($examId) || empty($imageData)) {
                echo json_encode(['success' => false, 'message' => 'Missing exam_id or image']);
                exit;
            }

            $imgDir = BASE_PATH . '/uploads/proctor_images/' . basename($examId) . '/' . basename($userId);
            if (!is_dir($imgDir)) mkdir($imgDir, 0755, true);

            $previousResults = $db->where('exam_results', 'exam_id', $examId);
            $attemptNum = 1;
            foreach ($previousResults as $pr) {
                if (($pr['user_id'] ?? '') === $userId) $attemptNum++;
            }

            $timestamp = date('Ymd_His');
            $filename = 'cap_' . $attemptNum . '_' . $timestamp . '.jpg';
            $filePath = $imgDir . '/' . $filename;

            $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
            $decoded = base64_decode($base64);
            if ($decoded === false) {
                echo json_encode(['success' => false, 'message' => 'Invalid image data']);
                exit;
            }
            file_put_contents($filePath, $decoded);

            $relPath = '/uploads/proctor_images/' . basename($examId) . '/' . basename($userId) . '/' . $filename;

            $db->insert('proctor_logs', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'attempt_number' => (string)$attemptNum,
                'image_path' => $relPath,
                'event_type' => 'capture',
                'event_detail' => $input['event_detail'] ?? 'periodic_capture',
                'captured_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => true, 'message' => 'Image captured']);
            break;

        case 'log-proctor-event':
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

            $userId = $_SESSION['user_id'];
            $examId = sanitize($input['exam_id'] ?? '');
            $eventType = sanitize($input['event_type'] ?? 'violation');
            $eventDetail = sanitize($input['event_detail'] ?? '');

            if (empty($examId)) {
                echo json_encode(['success' => false, 'message' => 'Missing exam_id']);
                exit;
            }

            $previousResults = $db->where('exam_results', 'exam_id', $examId);
            $attemptNum = 1;
            foreach ($previousResults as $pr) {
                if (($pr['user_id'] ?? '') === $userId) $attemptNum++;
            }

            $db->insert('proctor_logs', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'attempt_number' => (string)$attemptNum,
                'image_path' => '',
                'event_type' => $eventType,
                'event_detail' => $eventDetail,
                'captured_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => true, 'message' => 'Event logged']);
            break;

        case 'get-proctor-data':
            if (!$auth->isLoggedIn() || (($_SESSION['role'] ?? '') !== 'admin' && ($_SESSION['role'] ?? '') !== 'instructor')) {
                echo json_encode(['success' => false, 'message' => 'Access required']);
                exit;
            }

            $examId = sanitize($input['exam_id'] ?? '');
            $userId = sanitize($input['user_id'] ?? '');

            if (empty($examId) || empty($userId)) {
                echo json_encode(['success' => false, 'message' => 'exam_id and user_id required']);
                exit;
            }

            $allLogs = $db->getAll('proctor_logs');
            $captures = [];
            $violations = [];
            foreach ($allLogs as $log) {
                if (($log['exam_id'] ?? '') !== $examId || ($log['user_id'] ?? '') !== $userId) continue;
                if (($log['event_type'] ?? '') === 'capture' && !empty($log['image_path'])) {
                    $captures[] = [
                        'image_path' => $log['image_path'],
                        'captured_at' => $log['captured_at'] ?? '',
                        'attempt_number' => $log['attempt_number'] ?? '',
                        'event_detail' => $log['event_detail'] ?? '',
                    ];
                } else {
                    $violations[] = [
                        'event_type' => $log['event_type'] ?? '',
                        'event_detail' => $log['event_detail'] ?? '',
                        'captured_at' => $log['captured_at'] ?? '',
                        'attempt_number' => $log['attempt_number'] ?? '',
                    ];
                }
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'captures' => $captures,
                    'violations' => $violations,
                    'total_captures' => count($captures),
                    'total_violations' => count($violations),
                ]
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
