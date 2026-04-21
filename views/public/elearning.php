<?php
global $db, $auth, $lang;
$pageTitle = $lang->get('nav.elearning') ?: 'E-Learning';
$pageDescription = 'Access SafeCore e-learning platform - study safety courses online with video lectures, PPT slides, exams, and earn certified certificates.';
$courses = $db->getAll('courses');
$onlineCourses = array_filter($courses, function($c) {
    return ($c['is_active'] === 'true' || $c['is_active'] === '1') &&
           ($c['mode'] === 'online' || $c['mode'] === 'hybrid') &&
           in_array(strtolower($c['wing'] ?? ''), ['academic', 'vocational']);
});
$isHindi = $lang->getCurrentLang() === 'hi';
ob_start();
?>

<style>
.el-hero {
    background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.92), rgba(var(--sc-primary-rgb), 0.85)), url('/assets/images/elearning_hero.webp');
    background-size: cover;
    background-position: center;
    color: #fff;
    padding: 3.5rem 0 3rem;
    position: relative;
    overflow: hidden;
}
.el-hero::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}
.el-hero .breadcrumb-item a { color: rgba(255,255,255,0.7); text-decoration: none; }
.el-hero .breadcrumb-item a:hover { color: #fff; }
.el-hero .breadcrumb-item.active { color: rgba(255,255,255,0.9); }
.el-hero .breadcrumb-item + .breadcrumb-item::before { color: rgba(255,255,255,0.5); }

.el-pipeline {
    background: var(--sc-card-bg);
    padding: 4rem 0;
    position: relative;
}
.el-pipeline-title {
    text-align: center;
    margin-bottom: 3rem;
}
.el-pipeline-title h2 {
    font-weight: 700;
    color: var(--sc-text);
    margin-bottom: 0.5rem;
}
.el-pipeline-title p {
    color: var(--sc-text-muted);
    font-size: 1.05rem;
}
.el-pipeline-title .title-bar {
    width: 60px;
    height: 4px;
    background: var(--sc-gradient-accent);
    border-radius: 2px;
    margin: 0.75rem auto 0;
}

.el-steps-wrapper {
    position: relative;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 0 1rem;
}
.el-steps-wrapper::before {
    content: '';
    position: absolute;
    top: 40px;
    left: 7%;
    right: 7%;
    height: 4px;
    background: linear-gradient(90deg, var(--sc-primary), var(--sc-accent), var(--sc-secondary), var(--sc-accent), var(--sc-primary));
    border-radius: 2px;
    z-index: 0;
}
.el-step {
    position: relative;
    z-index: 1;
    text-align: center;
    flex: 1;
    max-width: 140px;
}
.el-step-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.6rem;
    color: #fff;
    position: relative;
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    transition: var(--sc-transition);
}
.el-step:hover .el-step-circle {
    transform: scale(1.12);
    box-shadow: 0 8px 30px rgba(0,0,0,0.25);
}
.el-step-circle .step-num {
    position: absolute;
    top: -6px;
    right: -6px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--sc-gradient-accent);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(var(--sc-accent-rgb), 0.4);
}
.el-step-label {
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--sc-text);
    margin-bottom: 0.25rem;
}
.el-step-desc {
    font-size: 0.78rem;
    color: var(--sc-text-muted);
    line-height: 1.3;
}
.el-step:nth-child(1) .el-step-circle { background: linear-gradient(135deg, #1a237e, #283593); }
.el-step:nth-child(2) .el-step-circle { background: linear-gradient(135deg, #0d47a1, #1565c0); }
.el-step:nth-child(3) .el-step-circle { background: linear-gradient(135deg, #00695c, #00897b); }
.el-step:nth-child(4) .el-step-circle { background: linear-gradient(135deg, #e65100, #f57c00); }
.el-step:nth-child(5) .el-step-circle { background: linear-gradient(135deg, #4a148c, #7b1fa2); }
.el-step:nth-child(6) .el-step-circle { background: linear-gradient(135deg, #b71c1c, #e53935); }
.el-step:nth-child(7) .el-step-circle { background: linear-gradient(135deg, #1b5e20, #2e7d32); }

@media (max-width: 991.98px) {
    .el-steps-wrapper {
        flex-direction: column;
        align-items: center;
        gap: 0;
        padding: 0;
    }
    .el-steps-wrapper::before {
        top: 0;
        bottom: 0;
        left: 50%;
        right: auto;
        width: 4px;
        height: 100%;
        transform: translateX(-50%);
    }
    .el-step {
        display: flex;
        align-items: center;
        text-align: left;
        max-width: 100%;
        width: 100%;
        gap: 1.25rem;
        padding: 1rem 0;
    }
    .el-step-circle {
        margin: 0;
        flex-shrink: 0;
        width: 65px;
        height: 65px;
        font-size: 1.3rem;
    }
    .el-step-text {
        flex: 1;
        background: var(--sc-card-bg);
        border: 1px solid var(--sc-border);
        border-radius: var(--sc-radius);
        padding: 0.75rem 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
}

.el-reg-card {
    background: var(--sc-card-bg);
    border: 1px solid var(--sc-border);
    border-radius: var(--sc-radius-lg);
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}
.el-reg-header {
    background: var(--sc-gradient-primary);
    color: #fff;
    padding: 1.25rem 1.5rem;
}
.el-reg-header h4 {
    font-weight: 700;
    margin: 0;
    font-size: 1.15rem;
}

.el-course-card {
    border: 1px solid var(--sc-border);
    border-radius: var(--sc-radius-lg);
    overflow: hidden;
    background: var(--sc-card-bg);
    transition: var(--sc-transition);
}
.el-course-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.12);
}
.el-course-thumb {
    height: 180px;
    background: var(--sc-gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}
.el-course-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.el-course-thumb .thumb-icon {
    font-size: 3.5rem;
    color: rgba(255,255,255,0.3);
}

.el-feature-card {
    background: var(--sc-card-bg);
    border: 1px solid var(--sc-border);
    border-radius: var(--sc-radius-lg);
    padding: 2rem 1.5rem;
    text-align: center;
    transition: var(--sc-transition);
    height: 100%;
}
.el-feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}
.el-feature-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.25rem;
    font-size: 1.6rem;
    color: #fff;
}

.el-cta {
    background: var(--sc-gradient-dark);
    color: #fff;
    padding: 4rem 0;
    position: relative;
    overflow: hidden;
}
.el-cta::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    border-radius: 50%;
    background: rgba(var(--sc-accent-rgb), 0.08);
    pointer-events: none;
}
.el-cta::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -5%;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    background: rgba(var(--sc-primary-rgb), 0.1);
    pointer-events: none;
}

@keyframes el-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(var(--sc-accent-rgb), 0.4); }
    50% { box-shadow: 0 0 0 12px rgba(var(--sc-accent-rgb), 0); }
}
@media (max-width: 575.98px) {
    .el-hero .display-5 { font-size: 1.6rem; }
    .el-hero .lead { font-size: 0.95rem; }
    .el-cta .display-6 { font-size: 1.5rem; }
    .el-cta .btn-lg { padding: 0.6rem 1.25rem; font-size: 0.95rem; }
    .el-reg-header h4 { font-size: 1rem; }
    .el-feature-icon { width: 56px; height: 56px; font-size: 1.3rem; }
}
</style>

<section class="el-hero sc-hero-gradient-anim">
    <div class="container position-relative" style="z-index:1;">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-3">
                <li class="breadcrumb-item"><a href="/"><i class="fas fa-home me-1"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
                <li class="breadcrumb-item active"><?php echo sanitize($lang->get('nav.elearning')); ?></li>
            </ol>
        </nav>
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold mb-3">
                    <i class="fas fa-laptop-code me-3"></i><?php echo sanitize($pageTitle); ?>
                </h1>
                <p class="lead mb-0 opacity-90">
                    <i class="fas fa-globe me-2"></i><?php echo $isHindi ? 'कहीं भी, कभी भी सीखें - अपनी गति से सुरक्षा प्रशिक्षण' : 'Learn Anywhere, Anytime - Safety Training at Your Own Pace'; ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <?php if ($auth->isLoggedIn()): ?>
                <a href="/student/dashboard" class="btn btn-sc-accent btn-lg">
                    <i class="fas fa-tachometer-alt me-2"></i><?php echo $isHindi ? 'डैशबोर्ड' : 'Go to Dashboard'; ?>
                </a>
                <?php else: ?>
                <a href="/auth/register" class="btn btn-sc-accent btn-lg">
                    <i class="fas fa-user-plus me-2"></i><?php echo $isHindi ? 'अभी पंजीकरण करें' : 'Register Now'; ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="el-pipeline">
    <div class="container">
        <div class="el-pipeline-title">
            <h2><i class="fas fa-route me-2" style="color:var(--sc-accent);"></i><?php echo $isHindi ? 'ई-लर्निंग प्रक्रिया' : 'How E-Learning Works'; ?></h2>
            <p><?php echo $isHindi ? 'सरल 7 चरणों में अपना प्रशिक्षण पूरा करें' : 'Complete your training in 7 simple steps'; ?></p>
            <div class="title-bar"></div>
        </div>

        <div class="el-steps-wrapper">
            <?php
            $steps = [
                ['icon' => 'fa-user-plus', 'label' => $isHindi ? 'पंजीकरण' : 'Register', 'desc' => $isHindi ? 'नाम, मोबाइल, ईमेल भरें' : 'Fill name, mobile, email'],
                ['icon' => 'fa-credit-card', 'label' => $isHindi ? 'भुगतान' : 'Payment', 'desc' => $isHindi ? 'कोर्स शुल्क का भुगतान करें' : 'Pay course fees'],
                ['icon' => 'fa-key', 'label' => $isHindi ? 'क्रेडेंशियल प्राप्त करें' : 'Get Credentials', 'desc' => $isHindi ? 'यूजर ID और पासवर्ड प्राप्त करें' : 'Receive User ID & Password'],
                ['icon' => 'fa-play-circle', 'label' => $isHindi ? 'वीडियो देखें' : 'Watch Videos', 'desc' => $isHindi ? 'लॉगिन करें और वीडियो देखें' : 'Login and watch course videos'],
                ['icon' => 'fa-book-reader', 'label' => $isHindi ? 'नोट्स पढ़ें' : 'Read Notes', 'desc' => $isHindi ? 'अध्ययन सामग्री पढ़ें' : 'Study notes and materials'],
                ['icon' => 'fa-clipboard-check', 'label' => $isHindi ? 'परीक्षा दें' : 'Take Exam', 'desc' => $isHindi ? 'MCQ प्रश्नों के उत्तर दें' : 'Answer MCQ questions'],
                ['icon' => 'fa-certificate', 'label' => $isHindi ? 'प्रमाणपत्र प्राप्त करें' : 'Get Certificate', 'desc' => $isHindi ? 'PDF प्रमाणपत्र डाउनलोड करें' : 'Download PDF certificate'],
            ];
            foreach ($steps as $i => $step): ?>
            <div class="el-step" data-reveal="zoom-in" data-reveal-delay="<?php echo (($i + 1) * 100); ?>">
                <div class="el-step-circle">
                    <i class="fas <?php echo $step['icon']; ?>"></i>
                    <span class="step-num"><?php echo $i + 1; ?></span>
                </div>
                <div class="el-step-text">
                    <div class="el-step-label"><?php echo sanitize($step['label']); ?></div>
                    <div class="el-step-desc"><?php echo sanitize($step['desc']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5" style="background: var(--sc-body-bg);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7" data-reveal="fade-up">
                <div class="el-reg-card">
                    <div class="el-reg-header d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2">
                        <h4><i class="fas fa-user-plus me-2"></i><?php echo $isHindi ? 'ई-लर्निंग के लिए पंजीकरण करें' : 'Register for E-Learning'; ?></h4>
                        <span class="badge bg-warning text-dark"><i class="fas fa-graduation-cap me-1"></i><?php echo $isHindi ? 'कुल 40 प्रशिक्षण कार्यक्रम' : 'Total 40 training programs available'; ?></span>
                    </div>
                    <div class="p-4">
                        <p class="text-muted mb-3"><?php echo $isHindi ? 'ई-लर्निंग कोर्स के लिए पंजीकरण करें। अपना खाता बनाएं और तुरंत सीखना शुरू करें।' : 'Register for E-Learning courses. Create your account and start learning immediately.'; ?></p>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <?php if ($auth->isLoggedIn()): ?>
                            <a href="/student/courses" class="btn btn-sc-primary btn-lg">
                                <i class="fas fa-arrow-right me-2"></i><?php echo $isHindi ? 'मेरे कोर्स देखें' : 'My Courses'; ?>
                            </a>
                            <?php else: ?>
                            <a href="/auth/register" class="btn btn-sc-primary btn-lg">
                                <i class="fas fa-arrow-right me-2"></i><?php echo $isHindi ? 'ई-लर्निंग के लिए पंजीकरण करें' : 'Register for E-Learning'; ?>
                            </a>
                            <?php endif; ?>
                            <small class="text-muted"><i class="fas fa-shield-alt me-1"></i><?php echo $isHindi ? 'आपकी जानकारी सुरक्षित है' : 'Your information is secure'; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><i class="fas fa-globe me-2" style="color:var(--sc-accent);"></i><?php echo $isHindi ? 'उपलब्ध ई-लर्निंग पाठ्यक्रम' : 'Available E-Learning Courses'; ?></h2>
            <p class="text-muted"><?php echo $isHindi ? 'अपने करियर को आगे बढ़ाने के लिए सही कोर्स चुनें' : 'Choose the right course to advance your career'; ?></p>
            <div style="width:60px;height:4px;background:var(--sc-gradient-accent);border-radius:2px;margin:0.75rem auto 0;"></div>
        </div>

        <?php
        $awarenessIds = ['c6', 'c7', 'c8', 'c9', 'c10'];
        $awarenessIconMap = [
            'c6' => 'fa-award',
            'c7' => 'fa-building',
            'c8' => 'fa-cogs',
            'c9' => 'fa-hard-hat',
            'c10' => 'fa-shield-alt',
        ];
        $awarenessCourses = array_filter($courses, function($c) use ($awarenessIds) {
            return in_array($c['id'], $awarenessIds) && ($c['is_active'] === 'true' || $c['is_active'] === '1');
        });
        ?>

        <?php if (!empty($onlineCourses)): ?>
        <div class="row g-4 mb-5">
            <?php foreach ($onlineCourses as $courseIdx => $course):
                $title = $course['title'];
                $desc = $course['description'];
                $profiles = $db->where('profiles', 'user_id', $course['instructor_id']);
                $instructorName = !empty($profiles) ? $profiles[0]['name'] : 'TBA';
            ?>
            <div class="col-md-6 col-lg-4" data-reveal="fade-up" data-reveal-delay="<?php echo (($courseIdx + 1) * 100); ?>">
                <div class="el-course-card sc-card-hover-advanced h-100 d-flex flex-column">
                    <div class="el-course-thumb">
                        <?php if (!empty($course['thumbnail_url'])): ?>
                            <img src="<?php echo sanitize($course['thumbnail_url']); ?>" alt="<?php echo sanitize($title); ?>" loading="lazy">
                        <?php else: ?>
                            <i class="fas fa-book-open thumb-icon"></i>
                        <?php endif; ?>
                        <span class="badge bg-success position-absolute top-0 end-0 m-2 px-3 py-2"><?php echo sanitize(ucfirst($course['mode'])); ?></span>
                        <?php if (!empty($course['is_featured']) && $course['is_featured'] === 'true'): ?>
                            <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2 px-2 py-1"><i class="fas fa-star me-1"></i><?php echo $isHindi ? 'विशेष' : 'Featured'; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="sc-badge sc-badge-primary mb-2 align-self-start"><?php echo sanitize(ucfirst($course['wing'] ?? 'General')); ?></span>
                        <h5 class="fw-bold mb-2"><?php echo sanitize($title); ?></h5>
                        <p class="text-muted small flex-grow-1 mb-2"><?php echo sanitize(substr($desc ?? '', 0, 120)); ?>...</p>
                        <div class="d-flex justify-content-between align-items-center text-muted small mb-3">
                            <span><i class="fas fa-clock me-1"></i><?php echo sanitize($course['duration'] ?? 'TBA'); ?></span>
                            <span><i class="fas fa-user me-1"></i><?php echo sanitize($instructorName); ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold fs-5" style="color:var(--sc-primary);"><?php echo formatCurrency($course['fees']); ?></span>
                            <a href="/courses/<?php echo sanitize($course['id']); ?>" class="btn btn-sc-primary btn-sm">
                                <i class="fas fa-arrow-right me-1"></i><?php echo $isHindi ? 'विवरण देखें' : 'View Details'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="alert alert-info border-0 shadow-sm mb-5">
            <i class="fas fa-info-circle me-2"></i><?php echo $isHindi ? 'कोई ऑनलाइन पाठ्यक्रम उपलब्ध नहीं है।' : 'No online courses available at the moment.'; ?>
        </div>
        <?php endif; ?>

        <h4 class="fw-bold mb-4"><i class="fas fa-star me-2" style="color:var(--sc-accent);"></i><?php echo $isHindi ? 'विशेष जागरूकता प्रशिक्षण कार्यक्रम' : 'Featured Awareness Training Programs'; ?></h4>
        <div class="row g-4">
            <?php $fpIdx = 0; foreach ($awarenessCourses as $ac):
                $acTitle = $isHindi ? ($ac['title_hi'] ?: $ac['title']) : $ac['title'];
                $acDesc = $isHindi ? ($ac['description_hi'] ?: $ac['description']) : $ac['description'];
                $acIcon = $awarenessIconMap[$ac['id']] ?? 'fa-graduation-cap';
            ?>
            <div class="col-md-6 col-lg-4" data-reveal="fade-up" data-reveal-delay="<?php echo (($fpIdx + 1) * 100); ?>">
                <div class="el-course-card sc-card-hover-advanced h-100 d-flex flex-column">
                    <div class="el-course-thumb" style="height:140px; background: var(--sc-gradient-dark);">
                        <i class="fas <?php echo $acIcon; ?> thumb-icon"></i>
                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2 px-2 py-1"><i class="fas fa-star me-1"></i><?php echo $isHindi ? 'विशेष' : 'Featured'; ?></span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <h6 class="fw-bold mb-2"><?php echo sanitize($acTitle); ?></h6>
                        <p class="text-muted small flex-grow-1 mb-2"><?php echo sanitize(substr($acDesc, 0, 100)); ?>...</p>
                        <div class="mt-auto">
                            <div class="d-flex align-items-center text-muted small mb-3">
                                <span><i class="fas fa-clock me-1"></i><?php echo sanitize($ac['duration']); ?></span>
                                <span class="fw-bold ms-auto" style="color:var(--sc-primary);"><?php echo formatCurrency($ac['fees']); ?></span>
                            </div>
                            <a href="/courses/<?php echo sanitize($ac['id']); ?>" class="btn btn-sc-outline btn-sm w-100">
                                <i class="fas fa-arrow-right me-1"></i><?php echo $isHindi ? 'विवरण देखें' : 'View Details'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php $fpIdx++; endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5" style="background: var(--sc-body-bg);">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><i class="fas fa-th-large me-2" style="color:var(--sc-accent);"></i><?php echo $isHindi ? 'प्लेटफॉर्म की विशेषताएं' : 'Platform Features'; ?></h2>
            <p class="text-muted"><?php echo $isHindi ? 'हमारे ई-लर्निंग प्लेटफॉर्म की मुख्य विशेषताएं' : 'Key features of our e-learning platform'; ?></p>
            <div style="width:60px;height:4px;background:var(--sc-gradient-accent);border-radius:2px;margin:0.75rem auto 0;"></div>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3" data-reveal="fade-up" data-reveal-delay="100">
                <div class="el-feature-card sc-card-hover-advanced">
                    <div class="el-feature-icon" style="background: linear-gradient(135deg, #1a237e, #283593);">
                        <i class="fas fa-video"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo $isHindi ? 'वीडियो लेक्चर' : 'Video Lectures'; ?></h5>
                    <p class="text-muted small mb-0"><?php echo $isHindi ? 'विशेषज्ञ प्रशिक्षकों द्वारा HD वीडियो लेक्चर' : 'HD video lectures by expert instructors'; ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-reveal="fade-up" data-reveal-delay="200">
                <div class="el-feature-card sc-card-hover-advanced">
                    <div class="el-feature-icon" style="background: linear-gradient(135deg, #c62828, #e53935);">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo $isHindi ? 'अध्ययन सामग्री' : 'Study Materials'; ?></h5>
                    <p class="text-muted small mb-0"><?php echo $isHindi ? 'डाउनलोड करने योग्य PDF नोट्स और संसाधन' : 'Downloadable PDF notes & resources'; ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-reveal="fade-up" data-reveal-delay="300">
                <div class="el-feature-card sc-card-hover-advanced">
                    <div class="el-feature-icon" style="background: linear-gradient(135deg, #1b5e20, #2e7d32);">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo $isHindi ? 'ऑनलाइन परीक्षा' : 'Online Exams'; ?></h5>
                    <p class="text-muted small mb-0"><?php echo $isHindi ? 'MCQ आधारित मूल्यांकन और ग्रेडिंग' : 'MCQ-based assessments & grading'; ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3" data-reveal="fade-up" data-reveal-delay="400">
                <div class="el-feature-card sc-card-hover-advanced">
                    <div class="el-feature-icon" style="background: linear-gradient(135deg, #e65100, #f57c00);">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo $isHindi ? 'प्रमाणपत्र' : 'Certificates'; ?></h5>
                    <p class="text-muted small mb-0"><?php echo $isHindi ? 'सत्यापन योग्य डिजिटल प्रमाणपत्र' : 'Verifiable digital certificates'; ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="el-cta">
    <div class="container text-center position-relative" style="z-index:1;" data-reveal="zoom-in">
        <h2 class="display-6 fw-bold mb-3"><?php echo $isHindi ? 'सीखना शुरू करने के लिए तैयार?' : 'Ready to Start Learning?'; ?></h2>
        <p class="lead opacity-75 mb-4 mx-auto" style="max-width:600px;"><?php echo $isHindi ? 'आज ही पंजीकरण करें और अपना सुरक्षा प्रशिक्षण शुरू करें' : 'Register today and begin your safety training journey with expert-led courses'; ?></p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if ($auth->isLoggedIn()): ?>
            <a href="/student/dashboard" class="btn btn-sc-accent btn-lg px-4 py-3 sc-btn-advanced">
                <i class="fas fa-tachometer-alt me-2"></i><?php echo $isHindi ? 'डैशबोर्ड' : 'Go to Dashboard'; ?>
            </a>
            <?php else: ?>
            <a href="/auth/register" class="btn btn-sc-accent btn-lg px-4 py-3 sc-btn-advanced">
                <i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('nav.register') ?: ($isHindi ? 'पंजीकरण करें' : 'Register')); ?>
            </a>
            <?php endif; ?>
            <a href="/courses" class="btn btn-outline-light btn-lg px-4 py-3 sc-btn-advanced">
                <i class="fas fa-book me-2"></i><?php echo sanitize($lang->get('nav.courses') ?: ($isHindi ? 'सभी पाठ्यक्रम' : 'Browse Courses')); ?>
            </a>
        </div>
    </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
