<?php
/**
 * Seed script: Diploma in Industrial Safety Management
 * Verifies Task #18 (auto-generate marksheet on course completion).
 *
 * Access: /tools/seed-diploma-test (admin only)
 * Idempotent: safe to run multiple times.
 */

require_once __DIR__ . '/../config.php';

if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;">';
    echo '<h2 style="color:#dc3545">Access Denied</h2>';
    echo '<p>Admin login required to access this tool.</p>';
    echo '<a href="/auth/login">Login as Admin</a>';
    echo '</body></html>';
    exit;
}

// ─── CONSTANTS ──────────────────────────────────────────────────────────────
const STUDENT_ID  = 'student_user';
const COURSE_ID   = 'c_diploma_ism';
const MOD_TH      = 'dism_mod_th';
const MOD_OR      = 'dism_mod_or';
const MOD_TW      = 'dism_mod_tw';
const MOD_SW      = 'dism_mod_sw';

// Exam IDs
$examDefs = [
    // [id, module_id, title, total_marks, pass_marks, questions_per_exam, seed_score]
    ['dism_e_th1', MOD_TH, 'Industrial Safety Management',                         100, 50, 5, 60],
    ['dism_e_th2', MOD_TH, 'Safety in Engineering Industries',                      100, 50, 5, 62],
    ['dism_e_th3', MOD_TH, 'Construction Safety',                                   100, 50, 5, 63],
    ['dism_e_th4', MOD_TH, 'Chemical and Process Safety Management',                100, 50, 5, 65],
    ['dism_e_th5', MOD_TH, 'Environmental Management',                              100, 50, 5, 60],
    ['dism_e_th6', MOD_TH, 'Quality Control in Occupational Safety and Health',     100, 50, 5, 62],
    ['dism_e_th7', MOD_TH, 'Safety, Health and Environmental Legislation',          100, 50, 5, 63],
    ['dism_e_th8', MOD_TH, 'Industrial Hygiene and Occupational Health',            100, 50, 5, 64],
    ['dism_e_or1', MOD_OR, 'Industrial Safety Management',                           50, 25, 5, 38],
    ['dism_e_or2', MOD_OR, 'Safety in Engineering Industries',                       50, 25, 5, 37],
    ['dism_e_or3', MOD_OR, 'Project',                                                50, 25, 5, 38],
    ['dism_e_tw1', MOD_TW, 'Project',                                                50, 25, 5, 38],
    ['dism_e_sw1', MOD_SW, 'Sessional',                                             100, 50, 5, 53],
];

// MCQ template questions (5 per exam — shared template, different prefix per exam)
$questionTemplates = [
    ['text' => 'Which of the following is a key principle of this subject?',
     'options' => ['Ignore hazards', 'Identify and control hazards', 'Avoid documentation', 'Work without supervision'],
     'correct' => 1],
    ['text' => 'The primary legislation governing this area in India is:',
     'options' => ['Companies Act 2013', 'Factories Act 1948', 'Income Tax Act', 'Contract Act 1872'],
     'correct' => 1],
    ['text' => 'Which authority enforces workplace safety regulations?',
     'options' => ['RBI', 'SEBI', 'DGFASLI / Factory Inspectorate', 'IRDA'],
     'correct' => 2],
    ['text' => 'What does PPE stand for in safety context?',
     'options' => ['Personal Protection Equipment', 'Personal Protective Equipment', 'Professional Protective Equipment', 'Primary Prevention Equipment'],
     'correct' => 1],
    ['text' => 'Risk assessment involves:',
     'options' => ['Only measuring temperature', 'Identifying hazards and evaluating risks', 'Writing reports only', 'Hiring more workers'],
     'correct' => 1],
];

$log     = [];
$errors  = [];
$created = [];

// ─── HELPER ─────────────────────────────────────────────────────────────────
function seedLog(string $msg, array &$log): void {
    $log[] = $msg;
}
function seedCheck(string $table, string $field, string $value, &$db): ?array {
    $rows = $db->where($table, $field, $value);
    return $rows[0] ?? null;
}

// ─── 1. COURSE ───────────────────────────────────────────────────────────────
$existingCourse = $db->getById('courses', COURSE_ID);
if ($existingCourse) {
    seedLog('SKIP  Course already exists: ' . $existingCourse['title'], $log);
} else {
    $r = $db->insert('courses', [
        'id'          => COURSE_ID,
        'title'       => 'Diploma in Industrial Safety Management',
        'title_hi'    => 'औद्योगिक सुरक्षा प्रबंधन में डिप्लोमा',
        'description' => 'One-year diploma programme covering all aspects of industrial safety management including theory, oral, term work, and sessional components.',
        'wing'        => 'academic',
        'mode'        => 'offline',
        'duration'    => 'One Year',
        'fees'        => '25000',
        'eligibility' => '12th Pass',
        'is_active'   => 'true',
        'is_featured'  => 'true',
        'instructor_id' => 'inst1',
        'thumbnail_url' => '/assets/images/course_industrial_safety.webp',
        'venue'       => 'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur',
    ]);
    if ($r) {
        seedLog('CREATE Course: Diploma in Industrial Safety Management (ID: ' . COURSE_ID . ')', $log);
        $created['course'] = COURSE_ID;
    } else {
        $errors[] = 'Failed to create course';
    }
}

// ─── 2. MODULES ─────────────────────────────────────────────────────────────
$moduleDefs = [
    [MOD_TH, 'TH', 'Theory component — written papers for 8 subjects',  0],
    [MOD_OR, 'OR', 'Oral/Viva component — oral examination',             1],
    [MOD_TW, 'TW', 'Term Work — project and practical assessment',       2],
    [MOD_SW, 'SW', 'Sessional Work — continuous internal assessment',    3],
];
foreach ($moduleDefs as [$mid, $title, $desc, $order]) {
    $existing = $db->getById('modules', $mid);
    if ($existing) {
        seedLog("SKIP  Module already exists: {$title}", $log);
    } else {
        $r = $db->insert('modules', [
            'id'                   => $mid,
            'course_id'            => COURSE_ID,
            'title'                => $title,
            'description'          => $desc,
            'order_index'          => (string)$order,
            'is_locked_by_default' => 'false',
        ]);
        if ($r) {
            seedLog("CREATE Module: {$title} (ID: {$mid})", $log);
            $created['modules'][] = $mid;
        } else {
            $errors[] = "Failed to create module {$mid}";
        }
    }
}

// ─── 3. EXAMS + QUESTIONS ───────────────────────────────────────────────────
foreach ($examDefs as [$eid, $modId, $examTitle, $totalMarks, $passMarks, $qCount, $seedScore]) {
    $existing = $db->getById('exams', $eid);
    if ($existing) {
        seedLog("SKIP  Exam already exists: {$examTitle} [{$eid}]", $log);
    } else {
        $marksPerQ = (int)($totalMarks / $qCount);
        $r = $db->insert('exams', [
            'id'                => $eid,
            'module_id'         => $modId,
            'title'             => $examTitle,
            'duration_minutes'  => '30',
            'pass_marks'        => (string)$passMarks,
            'total_marks'       => (string)$totalMarks,
            'questions_per_exam' => (string)$qCount,
            'is_active'         => 'true',
        ]);
        if ($r) {
            seedLog("CREATE Exam: {$examTitle} [{$eid}] max={$totalMarks} pass={$passMarks}", $log);
            $created['exams'][] = $eid;
            // Create 5 questions for this exam
            foreach ($questionTemplates as $qi => $qt) {
                $qid = 'dism_q_' . $eid . '_' . ($qi + 1);
                $existingQ = $db->getById('questions', $qid);
                if (!$existingQ) {
                    $db->insert('questions', [
                        'id'            => $qid,
                        'exam_id'       => $eid,
                        'question_text' => '[' . $examTitle . '] ' . $qt['text'],
                        'options'       => json_encode($qt['options']),
                        'correct_option' => (string)$qt['correct'],
                        'marks'         => (string)$marksPerQ,
                    ]);
                }
            }
            seedLog("  +5 questions created for exam {$eid}", $log);
        } else {
            $errors[] = "Failed to create exam {$eid}";
        }
    }
}

// ─── 4. ENROLLMENT ──────────────────────────────────────────────────────────
$allEnrolls = $db->where('enrollments', 'user_id', STUDENT_ID);
$alreadyEnrolled = false;
foreach ($allEnrolls as $en) {
    if (($en['course_id'] ?? '') === COURSE_ID) { $alreadyEnrolled = true; break; }
}
if ($alreadyEnrolled) {
    seedLog('SKIP  Student already enrolled in course', $log);
} else {
    $r = $db->insert('enrollments', [
        'id'             => 'dism_enroll_01',
        'user_id'        => STUDENT_ID,
        'course_id'      => COURSE_ID,
        'status'         => 'active',
        'payment_status' => 'paid',
    ]);
    if ($r) {
        seedLog('CREATE Enrollment: student_user → ' . COURSE_ID, $log);
        $created['enrollment'] = 'dism_enroll_01';
    } else {
        $errors[] = 'Failed to create enrollment';
    }
}

// ─── 5. EXAM RESULTS ────────────────────────────────────────────────────────
// Check if all exam results already exist
$allResults = $db->where('exam_results', 'user_id', STUDENT_ID);
$passedExamIds = [];
foreach ($allResults as $r) {
    if (($r['status'] ?? '') === 'passed') {
        $passedExamIds[$r['exam_id']] = true;
    }
}

$examResultsCreated = 0;
foreach ($examDefs as [$eid, $modId, $examTitle, $totalMarks, $passMarks, $qCount, $seedScore]) {
    if (isset($passedExamIds[$eid])) {
        seedLog("SKIP  Exam result already exists (passed): {$eid}", $log);
        continue;
    }
    $rid = 'dism_er_' . $eid;
    $existingR = $db->getById('exam_results', $rid);
    if ($existingR) {
        seedLog("SKIP  Exam result row already exists: {$rid}", $log);
        continue;
    }
    // Build a dummy answers object (all correct)
    $answers = [];
    for ($qi = 1; $qi <= $qCount; $qi++) {
        $qid = 'dism_q_' . $eid . '_' . $qi;
        $answers[$qid] = (string)$questionTemplates[$qi - 1]['correct'];
    }
    $r = $db->insert('exam_results', [
        'id'          => $rid,
        'user_id'     => STUDENT_ID,
        'exam_id'     => $eid,
        'score'       => (string)$seedScore,
        'total_marks' => (string)$totalMarks,
        'pass_marks'  => (string)$passMarks,
        'status'      => 'passed',
        'answers'     => json_encode($answers),
        'started_at'  => date('Y-m-d H:i:s'),
        'completed_at' => date('Y-m-d H:i:s'),
    ]);
    if ($r) {
        seedLog("CREATE ExamResult: {$examTitle} [{$eid}] score={$seedScore}/{$totalMarks} (PASSED)", $log);
        $examResultsCreated++;
    } else {
        $errors[] = "Failed to create exam result for {$eid}";
    }
}

// ─── 6. AUTO-MARKSHEET GENERATION ──────────────────────────────────────────
$existingMs = $db->where('marksheets', 'student_id', STUDENT_ID);
$alreadyHasMarksheet = false;
$existingMsRecord = null;
foreach ($existingMs as $em) {
    if (($em['course_id'] ?? '') === COURSE_ID) {
        $alreadyHasMarksheet = true;
        $existingMsRecord = $em;
        break;
    }
}

$generatedMarksheetId = null;

if ($alreadyHasMarksheet) {
    $generatedMarksheetId = $existingMsRecord['id'];
    seedLog('SKIP  Marksheet already exists: ' . $generatedMarksheetId, $log);
} else {
    // Collect all course exams (active)
    $courseModules  = $db->where('modules', 'course_id', COURSE_ID);
    $allCourseExams = [];
    foreach ($courseModules as $mod) {
        $modExams = $db->where('exams', 'module_id', $mod['id']);
        foreach ($modExams as $ex) {
            if (($ex['is_active'] ?? 'true') === 'true') {
                $allCourseExams[] = $ex;
            }
        }
    }

    // Verify all are passed
    $freshResults = $db->where('exam_results', 'user_id', STUDENT_ID);
    $bestScoreByExam = [];
    foreach ($freshResults as $er) {
        $eid2 = $er['exam_id'] ?? '';
        if (!$eid2 || ($er['status'] ?? '') !== 'passed') continue;
        $sc = (int)($er['score'] ?? 0);
        if (!isset($bestScoreByExam[$eid2]) || $sc > $bestScoreByExam[$eid2]) {
            $bestScoreByExam[$eid2] = $sc;
        }
    }

    $allPassed = true;
    $notPassed = [];
    foreach ($allCourseExams as $ex) {
        if (!isset($bestScoreByExam[$ex['id']])) {
            $allPassed = false;
            $notPassed[] = $ex['title'] ?? $ex['id'];
        }
    }

    if (!$allPassed) {
        $errors[] = 'Not all exams passed — missing: ' . implode(', ', $notPassed);
        seedLog('ERROR Not all exams passed: ' . implode(', ', $notPassed), $log);
    } else {
        // Resolve certificate number from existing valid certs
        $msCertNo = '';
        $existingCerts = $db->where('certificates', 'user_id', STUDENT_ID);
        foreach ($existingCerts as $ec) {
            if (($ec['course_id'] ?? '') === COURSE_ID && ($ec['is_valid'] ?? 'true') === 'true') {
                $msCertNo = $ec['certificate_number'] ?? '';
                break;
            }
        }
        // If no cert exists, use a placeholder
        if ($msCertNo === '') {
            $msCertNo = '001/26-27';
        }

        // Build subject rows
        $msSubjects    = [];
        $totalObtained = 0;
        $totalMax      = 0;
        foreach ($allCourseExams as $ex) {
            $eid2    = $ex['id'];
            $obtained = $bestScoreByExam[$eid2] ?? 0;
            $maxM    = (int)($ex['total_marks'] ?? 100);
            $minM    = (int)($ex['pass_marks']  ?? 33);
            $exMod   = $db->getById('modules', $ex['module_id'] ?? '');
            $subjHead = $exMod['title'] ?? 'Theory';
            $msSubjects[] = [
                'subject_name'   => $ex['title'] ?? 'Exam',
                'subject_head'   => $subjHead,
                'max_marks'      => (string)$maxM,
                'min_marks'      => (string)$minM,
                'marks_obtained' => (string)$obtained,
            ];
            $totalObtained += $obtained;
            $totalMax      += $maxM;
        }

        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
        $resClass   = 'Fail';
        if ($percentage >= 60)     $resClass = 'First Class';
        elseif ($percentage >= 45) $resClass = 'Second Class';
        elseif ($percentage >= 33) $resClass = 'Pass';

        $msRecord = $db->insert('marksheets', [
            'id'             => 'dism_ms_01',
            'student_id'     => STUDENT_ID,
            'course_id'      => COURSE_ID,
            'certificate_no' => $msCertNo,
            'exam_type'      => 'Final Year',
            'exam_date'      => date('Y-m-d'),
            'result_class'   => $resClass,
            'total_obtained' => (string)$totalObtained,
            'total_max'      => (string)$totalMax,
            'percentage'     => (string)$percentage,
            'status'         => 'issued',
        ]);

        if ($msRecord) {
            $msOk  = true;
            $delIds = [];
            foreach ($msSubjects as $si => $s) {
                $subjId = 'dism_mss_' . str_pad((string)($si + 1), 2, '0', STR_PAD_LEFT);
                $ins = $db->insert('marksheet_subjects', [
                    'id'             => $subjId,
                    'marksheet_id'   => $msRecord['id'],
                    'subject_name'   => $s['subject_name'],
                    'subject_head'   => $s['subject_head'],
                    'max_marks'      => $s['max_marks'],
                    'min_marks'      => $s['min_marks'],
                    'marks_obtained' => $s['marks_obtained'],
                ]);
                if ($ins) { $delIds[] = $ins['id']; }
                else { $msOk = false; }
            }
            if ($msOk) {
                $generatedMarksheetId = $msRecord['id'];
                seedLog("CREATE Marksheet: {$msRecord['id']} | {$totalObtained}/{$totalMax} | {$percentage}% | {$resClass}", $log);
                seedLog("  → " . count($msSubjects) . " subject rows inserted", $log);
                // Notification
                $db->insert('notifications', [
                    'user_id' => STUDENT_ID,
                    'type'    => 'marksheet',
                    'title'   => 'Marksheet Ready!',
                    'message' => 'Your marksheet for Diploma in Industrial Safety Management is ready.',
                    'link'    => '/student/marksheets',
                    'is_read' => '0',
                ]);
            } else {
                foreach ($delIds as $did) { $db->delete('marksheet_subjects', $did); }
                $db->delete('marksheets', $msRecord['id']);
                $errors[] = 'Marksheet subject insert failed — rolled back';
            }
        } else {
            $errors[] = 'Failed to insert marksheet header';
        }
    }
}

// ─── VERIFICATION SUMMARY ───────────────────────────────────────────────────
$verCourse    = $db->getById('courses', COURSE_ID);
$verModules   = $db->where('modules', 'course_id', COURSE_ID);
$verExams     = [];
foreach ($verModules as $mod) {
    $exs = $db->where('exams', 'module_id', $mod['id']);
    foreach ($exs as $ex) { $verExams[] = $ex; }
}
$verEnrolls   = $db->where('enrollments', 'user_id', STUDENT_ID);
$isEnrolled   = false;
foreach ($verEnrolls as $en) {
    if (($en['course_id'] ?? '') === COURSE_ID) { $isEnrolled = true; break; }
}
$verResults   = $db->where('exam_results', 'user_id', STUDENT_ID);
$passedCount  = 0;
foreach ($verResults as $r) {
    foreach ($verExams as $ex) {
        if ($r['exam_id'] === $ex['id'] && $r['status'] === 'passed') { $passedCount++; break; }
    }
}
$verMs        = $db->where('marksheets', 'student_id', STUDENT_ID);
$msForCourse  = null;
foreach ($verMs as $ms) {
    if (($ms['course_id'] ?? '') === COURSE_ID) { $msForCourse = $ms; break; }
}
$verSubjects  = $msForCourse ? $db->where('marksheet_subjects', 'marksheet_id', $msForCourse['id']) : [];

// Count questions for all course exams
$verQuestions = 0;
foreach ($verExams as $ex) {
    $qs = $db->where('questions', 'exam_id', $ex['id']);
    $verQuestions += count($qs);
}
$expectedQuestions = count($verExams) * 5;

$verProfile   = $db->where('profiles', 'user_id', STUDENT_ID);
$profile      = $verProfile[0] ?? [];

$ok = count($errors) === 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Diploma ISM — Seed & Verify</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    body { font-family: 'Segoe UI', sans-serif; background: #f4f6fa; color: #222; margin: 0; padding: 20px; }
    .container { max-width: 900px; margin: 0 auto; }
    h1 { font-size: 22px; color: #1a237e; border-bottom: 2px solid #1a237e; padding-bottom: 8px; margin-bottom: 20px; }
    .card { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.08); padding: 20px; margin-bottom: 18px; }
    .card h2 { font-size: 15px; margin: 0 0 12px; color: #333; }
    .check-item { display: flex; align-items: center; gap: 10px; padding: 5px 0; border-bottom: 1px solid #f0f0f0; font-size: 13.5px; }
    .check-item:last-child { border-bottom: none; }
    .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; }
    .ok   { background: #e8f5e9; color: #1b5e20; }
    .skip { background: #fff8e1; color: #e65100; }
    .err  { background: #ffebee; color: #b71c1c; }
    .info { background: #e3f2fd; color: #0d47a1; }
    .log-box { background: #1e1e2e; color: #a9dc76; font-family: monospace; font-size: 12px; padding: 14px; border-radius: 6px; overflow-x: auto; max-height: 280px; overflow-y: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table th { background: #1a237e; color: #fff; padding: 6px 10px; text-align: left; }
    table td { padding: 5px 10px; border-bottom: 1px solid #eee; }
    table tr:hover td { background: #f5f5f5; }
    .big-result { font-size: 28px; font-weight: 800; }
    .btn { display: inline-block; padding: 8px 20px; background: #1a237e; color: #fff; border-radius: 5px; text-decoration: none; font-size: 13px; margin-right: 8px; }
    .btn-outline { background: #fff; color: #1a237e; border: 1px solid #1a237e; }
    .summary-banner { padding: 14px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 15px; font-weight: 600; }
    .banner-ok  { background: #e8f5e9; color: #1b5e20; border-left: 5px solid #43a047; }
    .banner-err { background: #ffebee; color: #b71c1c; border-left: 5px solid #e53935; }
  </style>
</head>
<body>
<div class="container">
  <h1>&#128203; Diploma in Industrial Safety Management — Seed &amp; Verify</h1>

  <!-- Summary Banner -->
  <?php if ($ok): ?>
    <div class="summary-banner banner-ok">&#10003; All seed operations completed successfully. Marksheet verification is ready.</div>
  <?php else: ?>
    <div class="summary-banner banner-err">&#10007; Some operations had errors. See details below.</div>
  <?php endif; ?>

  <!-- Checklist -->
  <div class="card">
    <h2>&#128270; Verification Checklist</h2>
    <div class="check-item">
      <span class="badge <?php echo $verCourse ? 'ok' : 'err'; ?>"><?php echo $verCourse ? '✓' : '✗'; ?></span>
      <span>Course: Diploma in Industrial Safety Management (ID: <?php echo COURSE_ID; ?>)</span>
      <?php if ($verCourse): ?><span class="badge info"><?php echo sanitize($verCourse['wing']); ?> / <?php echo sanitize($verCourse['duration']); ?></span><?php endif; ?>
    </div>
    <div class="check-item">
      <span class="badge <?php echo count($verModules) >= 4 ? 'ok' : 'err'; ?>"><?php echo count($verModules) >= 4 ? '✓' : '✗'; ?></span>
      <span>Modules: <?php echo count($verModules); ?>/4 created (TH, OR, TW, SW)</span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo count($verExams) >= 13 ? 'ok' : 'err'; ?>"><?php echo count($verExams) >= 13 ? '✓' : '✗'; ?></span>
      <span>Exams: <?php echo count($verExams); ?>/13 created</span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo $verQuestions >= $expectedQuestions ? 'ok' : 'err'; ?>"><?php echo $verQuestions >= $expectedQuestions ? '✓' : '✗'; ?></span>
      <span>MCQ Questions: <?php echo $verQuestions; ?>/<?php echo $expectedQuestions; ?> created (5 per exam)</span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo $isEnrolled ? 'ok' : 'err'; ?>"><?php echo $isEnrolled ? '✓' : '✗'; ?></span>
      <span>Student enrollment: <?php echo sanitize($profile['name'] ?? 'student_user'); ?> (Reg: <?php echo sanitize($profile['registration_number'] ?? '-'); ?>)</span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo $passedCount >= 13 ? 'ok' : 'err'; ?>"><?php echo $passedCount >= 13 ? '✓' : '✗'; ?></span>
      <span>Passed exam results: <?php echo $passedCount; ?>/13</span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo $msForCourse ? 'ok' : 'err'; ?>"><?php echo $msForCourse ? '✓' : '✗'; ?></span>
      <span>Marksheet auto-generated:
        <?php if ($msForCourse): ?>
          ID <?php echo sanitize($msForCourse['id']); ?> |
          <strong><?php echo sanitize($msForCourse['total_obtained']); ?>/<?php echo sanitize($msForCourse['total_max']); ?></strong> |
          <strong><?php echo sanitize($msForCourse['percentage']); ?>%</strong> |
          <strong><?php echo sanitize($msForCourse['result_class']); ?></strong>
        <?php else: ?>
          Not found
        <?php endif; ?>
      </span>
    </div>
    <div class="check-item">
      <span class="badge <?php echo count($verSubjects) >= 13 ? 'ok' : 'err'; ?>"><?php echo count($verSubjects) >= 13 ? '✓' : '✗'; ?></span>
      <span>Marksheet subject rows: <?php echo count($verSubjects); ?>/13</span>
    </div>
  </div>

  <?php if ($msForCourse): ?>
  <!-- Result Summary -->
  <div class="card" style="text-align:center;">
    <h2>&#127941; Result Summary</h2>
    <div class="big-result" style="color:<?php
      $rc = $msForCourse['result_class'] ?? '';
      echo str_contains($rc,'First') ? '#1b5e20' : (str_contains($rc,'Second') ? '#0d47a1' : (str_contains($rc,'Pass') ? '#e65100' : '#b71c1c'));
    ?>;"><?php echo sanitize($rc); ?></div>
    <div style="font-size:18px;color:#555;margin:6px 0;">
      <?php echo (int)$msForCourse['total_obtained']; ?> / <?php echo (int)$msForCourse['total_max']; ?> marks
      &nbsp;&bull;&nbsp; <?php echo number_format((float)$msForCourse['percentage'], 2); ?>%
    </div>
    <div style="margin-top:14px;">
      <a href="/student/marksheets/<?php echo sanitize($msForCourse['id']); ?>" class="btn" target="_blank">&#128203; View Marksheet (Student)</a>
      <a href="/admin/marksheets/<?php echo sanitize($msForCourse['id']); ?>/print" class="btn btn-outline" target="_blank">&#128424; Admin Print</a>
      <a href="/admin/marksheets" class="btn btn-outline">&#8592; Admin Marksheets List</a>
    </div>
  </div>

  <!-- Subject Rows Table -->
  <div class="card">
    <h2>&#128196; Marksheet Subject Rows (<?php echo count($verSubjects); ?> rows)</h2>
    <table>
      <thead>
        <tr>
          <th>Subject Title</th>
          <th>Head</th>
          <th>Max</th>
          <th>Min</th>
          <th>Obtained</th>
          <th>Pass?</th>
        </tr>
      </thead>
      <tbody>
        <?php
        usort($verSubjects, fn($a, $b) => strcmp($a['subject_head'] ?? '', $b['subject_head'] ?? ''));
        foreach ($verSubjects as $s):
          $obt  = (int)($s['marks_obtained'] ?? 0);
          $min  = (int)($s['min_marks'] ?? 0);
          $pass = $obt >= $min;
        ?>
        <tr>
          <td><?php echo sanitize($s['subject_name'] ?? ''); ?></td>
          <td><strong><?php echo sanitize($s['subject_head'] ?? ''); ?></strong></td>
          <td><?php echo (int)($s['max_marks'] ?? 0); ?></td>
          <td><?php echo $min; ?></td>
          <td style="font-weight:700;color:<?php echo $pass ? '#1b5e20' : '#b71c1c'; ?>;"><?php echo $obt; ?></td>
          <td><?php echo $pass ? '<span class="badge ok">PASS</span>' : '<span class="badge err">FAIL</span>'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:#e8eaf6;font-weight:700;">
          <td colspan="2">Grand Total</td>
          <td><?php echo (int)($msForCourse['total_max'] ?? 0); ?></td>
          <td></td>
          <td><?php echo (int)($msForCourse['total_obtained'] ?? 0); ?></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>

  <!-- Errors -->
  <?php if (!empty($errors)): ?>
  <div class="card" style="border-left:4px solid #e53935;">
    <h2 style="color:#b71c1c;">&#10007; Errors</h2>
    <?php foreach ($errors as $e): ?>
      <div class="check-item"><span class="badge err">ERR</span><?php echo sanitize($e); ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Seed Log -->
  <div class="card">
    <h2>&#128220; Seed Log</h2>
    <div class="log-box"><?php foreach ($log as $l) echo htmlspecialchars($l) . "\n"; ?></div>
  </div>

  <div style="margin-top:10px;">
    <a href="/tools/seed-diploma-test" class="btn btn-outline">&#8635; Re-run (idempotent)</a>
    <a href="/admin/dashboard" class="btn btn-outline">&#8592; Admin Dashboard</a>
  </div>
</div>
</body>
</html>
