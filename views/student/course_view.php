<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];

$courseId = $routeParams['id'] ?? '';
$course = $db->getById('courses', $courseId);

if (!$course) {
    flash('error', 'Course not found.');
    redirect('/student/courses');
}

$enrollment = $db->where('enrollments', 'user_id', $userId);
$isEnrolled = false;
$enrollmentStatus = '';
foreach ($enrollment as $e) {
    if ($e['course_id'] === $courseId) {
        $isEnrolled = true;
        $enrollmentStatus = $e['payment_status'] ?? 'paid';
        break;
    }
}

if (!$isEnrolled) {
    flash('error', 'You are not enrolled in this course.');
    redirect('/student/courses');
}

if ($enrollmentStatus === 'pending') {
    flash('error', 'Your payment is pending admin approval. You cannot access course content until your payment is verified.');
    redirect('/student/payments');
}

$courseTitle = $course['title'];
$pageTitle = $courseTitle;

$modules = $db->where('modules', 'course_id', $courseId);
$modules = $db->orderBy($modules, 'order_index', 'asc');

$allProgress = $db->where('student_progress', 'user_id', $userId);
$completedLessonIds = [];
foreach ($allProgress as $p) {
    if (($p['is_completed'] ?? '') === 'true') {
        $completedLessonIds[] = $p['lesson_id'];
    }
}

$allLessons = [];
$totalLessons = 0;
$completedCount = 0;
foreach ($modules as &$mod) {
    $lessons = $db->where('lessons', 'module_id', $mod['id']);
    $lessons = $db->orderBy($lessons, 'order_index', 'asc');
    $mod['lessons'] = $lessons;
    foreach ($lessons as $lesson) {
        $allLessons[] = $lesson;
        $totalLessons++;
        if (in_array($lesson['id'], $completedLessonIds)) {
            $completedCount++;
        }
    }
}
unset($mod);

$progress = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

$selectedLessonId = $_GET['lesson'] ?? '';
$selectedLesson = null;
$selectedIndex = -1;

if ($selectedLessonId) {
    foreach ($allLessons as $idx => $l) {
        if ($l['id'] === $selectedLessonId) {
            $selectedLesson = $l;
            $selectedIndex = $idx;
            break;
        }
    }
}

if (!$selectedLesson && !empty($allLessons)) {
    foreach ($allLessons as $idx => $l) {
        if (!in_array($l['id'], $completedLessonIds)) {
            $selectedLesson = $l;
            $selectedIndex = $idx;
            break;
        }
    }
    if (!$selectedLesson) {
        $selectedLesson = $allLessons[0];
        $selectedIndex = 0;
    }
}

$prevLesson = $selectedIndex > 0 ? $allLessons[$selectedIndex - 1] : null;
$nextLesson = ($selectedIndex >= 0 && $selectedIndex < count($allLessons) - 1) ? $allLessons[$selectedIndex + 1] : null;

ob_start();
?>

<style>
.sc-content-accordion .accordion-item {
  background: transparent;
  border-bottom: 1px solid rgba(0,0,0,0.08) !important;
}
.sc-content-accordion .accordion-item:last-child {
  border-bottom: none !important;
}
.sc-acc-btn {
  background: #fff !important;
  box-shadow: none !important;
  padding: 16px 20px;
  font-size: 0.95rem;
  transition: background 0.2s;
}
.sc-acc-btn:not(.collapsed) {
  background: #f0f7ff !important;
  color: #1a1a2e;
}
.sc-acc-btn::after {
  margin-left: 0 !important;
  flex-shrink: 0;
}
.sc-acc-btn .badge {
  font-weight: 500;
  font-size: 0.72rem;
}
.sc-content-accordion .accordion-body {
  padding: 16px;
}
.study-material-content h1,.study-material-content h2,.study-material-content h3 { margin-top: 1rem; margin-bottom: 0.5rem; }
.study-material-content ul,.study-material-content ol { padding-left: 1.5rem; }
.study-material-content blockquote { border-left: 4px solid #dee2e6; padding-left: 1rem; color: var(--bs-secondary-color); }
.study-material-content pre { background: rgba(0,0,0,0.05); padding: 0.75rem; border-radius: 6px; overflow-x: auto; }
.study-material-content a { color: var(--bs-link-color); }
.study-material-content {
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
}
.sc-pdf-viewer {
  position: relative;
  background: #2d2d2d;
  border-radius: 10px;
  overflow: hidden;
  max-height: 80vh;
  overflow-y: auto;
  text-align: center;
  user-select: none;
  -webkit-user-select: none;
}
.sc-pdf-lang-menu {
  max-height: 320px;
  overflow-y: auto;
  min-width: 180px;
  font-size: 13px;
}
.sc-pdf-viewer canvas {
  max-width: 100%;
  height: auto !important;
  display: block;
  margin: 0 auto;
}
.sc-pdf-controls {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 10px 16px;
  background: rgba(0,0,0,0.85);
  backdrop-filter: blur(8px);
  gap: 4px;
}
.sc-pdf-viewer:fullscreen {
  max-height: none;
  overflow-y: auto;
  background: #1a1a1a;
}
.sc-pdf-viewer:fullscreen canvas {
  max-width: 90%;
  margin: 20px auto;
}
.sc-pdf-viewer:fullscreen .sc-pdf-controls {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 10;
}
@media (max-width: 575.98px) {
  .sc-pdf-viewer { max-height: 60vh; border-radius: 8px; }
  .sc-pdf-controls { padding: 8px 10px; gap: 2px; }
  .sc-pdf-controls .btn { padding: 4px 8px; font-size: 0.75rem; }
  .sc-lesson-nav { flex-direction: column; gap: 0.5rem; }
  .sc-lesson-nav > div { width: 100%; text-align: center; }
  .sc-lesson-nav .btn { width: 100%; }
}
</style>
<div class="container-fluid">
  <div class="d-flex align-items-center gap-2 mb-3">
    <a href="/student/courses" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i></a>
    <h4 class="fw-bold mb-0"><?php echo sanitize($courseTitle); ?></h4>
  </div>

  <div class="mb-3">
    <div class="d-flex justify-content-between small text-muted mb-1">
      <span><?php echo sanitize($lang->get('courses.progress')); ?>: <?php echo $completedCount; ?>/<?php echo $totalLessons; ?> <?php echo sanitize($lang->get('courses.lessons')); ?></span>
      <span><?php echo $progress; ?>%</span>
    </div>
    <div class="progress" style="height:8px;">
      <div class="progress-bar bg-success" style="width:<?php echo $progress; ?>%"></div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-4 col-xl-3">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h6 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('courses.course_content')); ?></h6>
        </div>
        <div class="card-body p-0">
          <div class="accordion accordion-flush" id="moduleAccordion">
            <?php foreach ($modules as $mIdx => $mod): ?>
              <?php
                $modTitle = $mod['title'];
                $hasSelected = false;
                foreach ($mod['lessons'] as $l) {
                    if ($selectedLesson && $l['id'] === $selectedLesson['id']) {
                        $hasSelected = true;
                        break;
                    }
                }
              ?>
              <div class="accordion-item">
                <h2 class="accordion-header">
                  <button class="accordion-button <?php echo $hasSelected ? '' : 'collapsed'; ?> fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#mod_<?php echo $mIdx; ?>">
                    <?php echo sanitize($modTitle); ?>
                  </button>
                </h2>
                <div id="mod_<?php echo $mIdx; ?>" class="accordion-collapse collapse <?php echo $hasSelected ? 'show' : ''; ?>" data-bs-parent="#moduleAccordion">
                  <div class="list-group list-group-flush">
                    <?php foreach ($mod['lessons'] as $lesson): ?>
                      <?php
                        $lessonTitle = $lesson['title'];
                        $isCompleted = in_array($lesson['id'], $completedLessonIds);
                        $isActive = $selectedLesson && $lesson['id'] === $selectedLesson['id'];
                      ?>
                      <a href="/student/courses/<?php echo sanitize($courseId); ?>?lesson=<?php echo sanitize($lesson['id']); ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2 small <?php echo $isActive ? 'active' : ''; ?>">
                        <?php if ($isCompleted): ?>
                          <i class="fas fa-check-circle text-success"></i>
                        <?php else: ?>
                          <i class="far fa-circle text-muted"></i>
                        <?php endif; ?>
                        <span class="flex-grow-1"><?php echo sanitize($lessonTitle); ?></span>
                        <?php if (!empty($lesson['duration_minutes'])): ?>
                          <span class="badge bg-light text-muted"><?php echo sanitize($lesson['duration_minutes']); ?>m</span>
                        <?php endif; ?>
                      </a>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8 col-xl-9">
      <?php if ($selectedLesson): ?>
        <?php
          $lessonTitle = $selectedLesson['title'];
          $isLessonCompleted = in_array($selectedLesson['id'], $completedLessonIds);
        ?>
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent border-0">
            <h5 class="mb-0 fw-semibold"><?php echo sanitize($lessonTitle); ?></h5>
          </div>
          <div class="card-body p-0">
            <?php
              $hasVideo = !empty($selectedLesson['video_url']);
              $hasPdf = !empty($selectedLesson['pdf_url']);
              $hasPpt = !empty($selectedLesson['ppt_url']);
              $hasBuilder = file_exists(BASE_PATH . '/uploads/ppt_data/' . basename($selectedLesson['id']) . '_builder.json');
              $hasSlides = $hasPpt || $hasBuilder;
              $hasStudyHtml = file_exists(BASE_PATH . '/uploads/study_content/' . basename($selectedLesson['id']) . '.html');
              $hasAny = $hasVideo || $hasPdf || $hasSlides || $hasStudyHtml;
              $contentIdx = 0;
            ?>
            <?php if ($hasAny): ?>
            <div class="accordion sc-content-accordion" id="lessonContentAccordion">

              <?php if ($hasVideo): ?>
              <?php
                $videoUrl = $selectedLesson['video_url'];
                $isUploadedVideo = str_starts_with($videoUrl, '/uploads/');
                $embedUrl = '';
                if (!$isUploadedVideo) {
                    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $videoUrl, $vMatch)) {
                        $embedUrl = 'https://www.youtube.com/embed/' . $vMatch[1];
                    } elseif (preg_match('/vimeo\.com\/(\d+)/', $videoUrl, $vMatch)) {
                        $embedUrl = 'https://player.vimeo.com/video/' . $vMatch[1];
                    } else {
                        $embedUrl = $videoUrl;
                    }
                }
                $contentIdx++;
              ?>
              <div class="accordion-item border-0">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed sc-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVideo">
                    <i class="fas fa-video text-primary me-2"></i>
                    <span class="fw-semibold">Video Lecture</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary ms-auto me-2 small"><?php echo sanitize($selectedLesson['duration_minutes'] ?? ''); ?>min</span>
                  </button>
                </h2>
                <div id="collapseVideo" class="accordion-collapse collapse" data-bs-parent="#lessonContentAccordion">
                  <div class="accordion-body">
                    <?php if ($isUploadedVideo): ?>
                      <div class="rounded overflow-hidden">
                        <video controls controlslist="nodownload" style="width:100%;max-height:500px;background:#000;border-radius:8px;">
                          <source src="<?php echo sanitize($videoUrl); ?>" type="video/mp4">
                          Your browser does not support the video tag.
                        </video>
                      </div>
                    <?php else: ?>
                      <div class="ratio ratio-16x9 rounded overflow-hidden">
                        <iframe src="<?php echo sanitize($embedUrl); ?>" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($hasPdf): ?>
              <?php $contentIdx++; ?>
              <div class="accordion-item border-0">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed sc-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePdf">
                    <i class="fas fa-file-pdf text-danger me-2"></i>
                    <span class="fw-semibold">PDF Study Material</span>
                  </button>
                </h2>
                <div id="collapsePdf" class="accordion-collapse collapse" data-bs-parent="#lessonContentAccordion">
                  <div class="accordion-body p-2">
                    <div class="sc-pdf-viewer" id="pdfViewerWrap"
                         oncontextmenu="return false;"
                         onselectstart="return false;"
                         ondragstart="return false;">
                      <canvas id="pdfCanvas" style="user-select:none;-webkit-user-select:none;pointer-events:none;"></canvas>
                      <div class="sc-pdf-controls" id="pdfControls">
                        <button class="btn btn-sm btn-outline-light" id="pdfPrevPage"><i class="fas fa-chevron-left"></i></button>
                        <span class="text-white small mx-2" id="pdfPageInfo">1 / 1</span>
                        <button class="btn btn-sm btn-outline-light" id="pdfNextPage"><i class="fas fa-chevron-right"></i></button>
                        <button class="btn btn-sm btn-outline-light ms-3" id="pdfZoomOut" title="Zoom Out"><i class="fas fa-search-minus"></i></button>
                        <button class="btn btn-sm btn-outline-light" id="pdfZoomIn" title="Zoom In"><i class="fas fa-search-plus"></i></button>
                        <div class="dropdown ms-3" id="pdfTranslateDropdown">
                          <button class="btn btn-sm btn-outline-warning dropdown-toggle" type="button" data-bs-toggle="dropdown" title="Translate PDF text">
                            <i class="fas fa-language"></i>
                          </button>
                          <ul class="dropdown-menu dropdown-menu-end sc-pdf-lang-menu">
                            <li><h6 class="dropdown-header"><i class="fas fa-language me-1"></i>PDF Language</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header small text-muted">Indian Languages</h6></li>
                            <?php
                              $pdfLangs = [
                                ['en','English','🇬🇧'],['hi','हिंदी','🇮🇳'],['ta','தமிழ்','🇮🇳'],
                                ['te','తెలుగు','🇮🇳'],['bn','বাংলা','🇮🇳'],['mr','मराठी','🇮🇳'],
                                ['gu','ગુજરાતી','🇮🇳'],['kn','ಕನ್ನಡ','🇮🇳'],['ml','മലയാളം','🇮🇳'],['pa','ਪੰਜਾਬੀ','🇮🇳']
                              ];
                              foreach ($pdfLangs as $pl) {
                                  echo '<li><a class="dropdown-item sc-pdf-lang-item" href="#" data-lang="' . $pl[0] . '">' . $pl[2] . ' ' . htmlspecialchars($pl[1]) . '</a></li>';
                              }
                            ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header small text-muted">International</h6></li>
                            <?php
                              $pdfLangsIntl = [
                                ['ur','اردو','🇵🇰'],['ar','العربية','🇸🇦'],['fr','Français','🇫🇷'],
                                ['es','Español','🇪🇸'],['de','Deutsch','🇩🇪'],['zh-CN','中文','🇨🇳'],
                                ['ja','日本語','🇯🇵'],['ko','한국어','🇰🇷'],['pt','Português','🇧🇷'],['ru','Русский','🇷🇺']
                              ];
                              foreach ($pdfLangsIntl as $pl) {
                                  echo '<li><a class="dropdown-item sc-pdf-lang-item" href="#" data-lang="' . $pl[0] . '">' . $pl[2] . ' ' . htmlspecialchars($pl[1]) . '</a></li>';
                              }
                            ?>
                          </ul>
                        </div>
                        <button class="btn btn-sm btn-outline-light ms-2" id="pdfFullscreen" title="Fullscreen"><i class="fas fa-expand"></i></button>
                      </div>
                      <div id="pdfTranslateOverlay" style="display:none;position:absolute;bottom:60px;left:0;right:0;background:rgba(0,0,0,0.82);color:#fff;padding:10px 16px;font-size:12px;line-height:1.7;max-height:180px;overflow-y:auto;text-align:left;white-space:pre-wrap;word-break:break-word;"></div>
                    </div>
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
                    <script>
                    (function(){
                      var pdfLoaded = false;
                      var url = '/api/pdf-serve?lesson_id=<?php echo urlencode($selectedLesson['id']); ?>';
                      var pdfDoc = null, pageNum = 1, pageCount = 0, scale = 1.5;
                      var pdfPageTexts = {};
                      var pdfTransLang = 'en';

                      var wrap = document.getElementById('pdfViewerWrap');
                      wrap.addEventListener('keydown', function(e) {
                        var blocked = ['c','x','a','s','p','u'];
                        if ((e.ctrlKey || e.metaKey) && blocked.indexOf(e.key.toLowerCase()) !== -1) {
                          e.preventDefault(); e.stopPropagation();
                        }
                      }, true);
                      document.addEventListener('keydown', function(e) {
                        if (!document.getElementById('pdfViewerWrap').matches(':focus-within')) return;
                        var blocked = ['c','x','a','s','p','u'];
                        if ((e.ctrlKey || e.metaKey) && blocked.indexOf(e.key.toLowerCase()) !== -1) {
                          e.preventDefault();
                        }
                      });

                      function showFallback() {
                        wrap.textContent = '';
                        var d = document.createElement('div');
                        d.className = 'text-center py-4';
                        var p = document.createElement('p');
                        p.className = 'text-muted mb-2';
                        p.textContent = 'Could not load PDF viewer';
                        d.appendChild(p);
                        wrap.appendChild(d);
                      }

                      function renderPage(num) {
                        pdfDoc.getPage(num).then(function(page) {
                          var viewport = page.getViewport({ scale: scale });
                          var canvas = document.getElementById('pdfCanvas');
                          var ctx = canvas.getContext('2d');
                          canvas.height = viewport.height;
                          canvas.width = viewport.width;
                          page.render({ canvasContext: ctx, viewport: viewport });
                          document.getElementById('pdfPageInfo').textContent = num + ' / ' + pageCount;
                          if (pdfTransLang !== 'en') {
                            extractAndTranslate(num, pdfTransLang);
                          } else {
                            document.getElementById('pdfTranslateOverlay').style.display = 'none';
                          }
                          page.getTextContent().then(function(tc) {
                            pdfPageTexts[num] = tc.items.map(function(i) { return i.str; }).join(' ');
                          });
                        });
                      }

                      function extractAndTranslate(num, lang) {
                        var overlay = document.getElementById('pdfTranslateOverlay');
                        function doTranslate(text) {
                          if (!text || !text.trim()) { overlay.style.display = 'none'; return; }
                          overlay.style.display = 'block';
                          overlay.textContent = 'Translating…';
                          fetch('/api/translate', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({texts: [text.substring(0, 2000)], sl: 'en', tl: lang})
                          }).then(function(r) { return r.json(); }).then(function(d) {
                            if (d.translations && d.translations[0]) {
                              overlay.textContent = d.translations[0];
                            } else {
                              overlay.style.display = 'none';
                            }
                          }).catch(function() { overlay.style.display = 'none'; });
                        }
                        if (pdfPageTexts[num]) {
                          doTranslate(pdfPageTexts[num]);
                        } else if (pdfDoc) {
                          pdfDoc.getPage(num).then(function(page) {
                            page.getTextContent().then(function(tc) {
                              var text = tc.items.map(function(i) { return i.str; }).join(' ');
                              pdfPageTexts[num] = text;
                              doTranslate(text);
                            });
                          });
                        }
                      }

                      function initPdf() {
                        if (pdfLoaded) return;
                        pdfLoaded = true;
                        if (typeof pdfjsLib === 'undefined') { showFallback(); return; }
                        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                        pdfjsLib.getDocument(url).promise.then(function(pdf) {
                          pdfDoc = pdf;
                          pageCount = pdf.numPages;
                          renderPage(1);
                        }).catch(function(err) {
                          console.error('PDF load error:', err);
                          showFallback();
                        });
                        document.getElementById('pdfPrevPage').addEventListener('click', function() { if (pageNum <= 1) return; pageNum--; renderPage(pageNum); });
                        document.getElementById('pdfNextPage').addEventListener('click', function() { if (pageNum >= pageCount) return; pageNum++; renderPage(pageNum); });
                        document.getElementById('pdfZoomIn').addEventListener('click', function() { scale = Math.min(scale + 0.25, 4); renderPage(pageNum); });
                        document.getElementById('pdfZoomOut').addEventListener('click', function() { scale = Math.max(scale - 0.25, 0.5); renderPage(pageNum); });
                        document.getElementById('pdfFullscreen').addEventListener('click', function() {
                          if (wrap.requestFullscreen) wrap.requestFullscreen();
                          else if (wrap.webkitRequestFullscreen) wrap.webkitRequestFullscreen();
                        });
                        document.querySelectorAll('.sc-pdf-lang-item').forEach(function(a) {
                          a.addEventListener('click', function(e) {
                            e.preventDefault();
                            pdfTransLang = this.dataset.lang;
                            document.querySelectorAll('.sc-pdf-lang-item').forEach(function(x) { x.classList.remove('active'); });
                            this.classList.add('active');
                            if (pdfTransLang === 'en') {
                              document.getElementById('pdfTranslateOverlay').style.display = 'none';
                            } else {
                              extractAndTranslate(pageNum, pdfTransLang);
                            }
                          });
                        });
                      }

                      var pdfCollapse = document.getElementById('collapsePdf');
                      if (pdfCollapse) {
                        pdfCollapse.addEventListener('shown.bs.collapse', initPdf);
                      }
                    })();
                    </script>
                  </div>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($hasPpt || $hasBuilder): ?>
              <?php $contentIdx++; ?>
              <div class="accordion-item border-0">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed sc-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePpt">
                    <i class="fas fa-chalkboard text-warning me-2"></i>
                    <span class="fw-semibold">Presentation / Slides</span>
                  </button>
                </h2>
                <div id="collapsePpt" class="accordion-collapse collapse" data-bs-parent="#lessonContentAccordion">
                  <div class="accordion-body p-0">
                    <div class="list-group list-group-flush">
                      <?php if ($hasPpt): ?>
                      <a href="/student/lessons/<?php echo sanitize($selectedLesson['id']); ?>/ppt?type=ppt" class="list-group-item list-group-item-action d-flex align-items-center py-3 px-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;background:rgba(255,152,0,0.1);flex-shrink:0;">
                          <i class="fas fa-file-powerpoint text-warning"></i>
                        </div>
                        <div class="flex-grow-1">
                          <div class="fw-semibold">PPT Presentation</div>
                          <small class="text-muted">PowerPoint slides with audio narration</small>
                        </div>
                        <i class="fas fa-play-circle text-primary fs-5"></i>
                      </a>
                      <?php endif; ?>
                      <?php if ($hasBuilder): ?>
                      <a href="/student/lessons/<?php echo sanitize($selectedLesson['id']); ?>/ppt?type=builder" class="list-group-item list-group-item-action d-flex align-items-center py-3 px-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;background:rgba(0,188,212,0.1);flex-shrink:0;">
                          <i class="fas fa-photo-video text-info"></i>
                        </div>
                        <div class="flex-grow-1">
                          <div class="fw-semibold">Slide Builder Video</div>
                          <small class="text-muted">Custom slides with audio narration</small>
                        </div>
                        <i class="fas fa-play-circle text-info fs-5"></i>
                      </a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($hasStudyHtml): ?>
              <?php $contentIdx++; ?>
              <?php
                require_once BASE_PATH . '/lib/StudyHtmlSanitizer.php';
                $studyHtmlRaw     = file_get_contents(BASE_PATH . '/uploads/study_content/' . basename($selectedLesson['id']) . '.html');
                $studyHtmlContent = sanitizeStudyHtml($studyHtmlRaw);
              ?>
              <div class="accordion-item border-0">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed sc-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapseStudy">
                    <i class="fas fa-book-open text-success me-2"></i>
                    <span class="fw-semibold">Study Material</span>
                  </button>
                </h2>
                <div id="collapseStudy" class="accordion-collapse collapse" data-bs-parent="#lessonContentAccordion">
                  <div class="accordion-body">
                    <div class="d-flex align-items-center justify-content-end mb-2 gap-2">
                      <label class="form-label mb-0 small text-muted"><i class="fas fa-language me-1"></i>Translate:</label>
                      <select id="studyTransLang" class="form-select form-select-sm" style="width:160px;" onchange="translateStudyMaterial(this.value)">
                        <option value="en">-- Original --</option>
                        <option value="es">Spanish</option>
                        <option value="fr">French</option>
                        <option value="de">German</option>
                        <option value="zh">Chinese</option>
                        <option value="ar">Arabic</option>
                        <option value="pt">Portuguese</option>
                        <option value="ru">Russian</option>
                        <option value="ja">Japanese</option>
                        <option value="ko">Korean</option>
                        <option value="hi">Hindi</option>
                        <option value="vi">Vietnamese</option>
                        <option value="tl">Filipino</option>
                      </select>
                    </div>
                    <div id="studyMaterialBody" class="study-material-content" style="line-height:1.7;font-size:0.95rem;">
                      <?php echo $studyHtmlContent; ?>
                    </div>
                  </div>
                </div>
              </div>
              <?php endif; ?>

            </div>
            <?php else: ?>
              <div class="text-center py-5">
                <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                <p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>
              </div>
            <?php endif; ?>
          </div>
          <div class="card-footer bg-transparent d-flex justify-content-between align-items-center sc-lesson-nav">
            <div>
              <?php if ($prevLesson): ?>
                <a href="/student/courses/<?php echo sanitize($courseId); ?>?lesson=<?php echo sanitize($prevLesson['id']); ?>" class="btn btn-outline-secondary">
                  <i class="fas fa-arrow-left me-1"></i><?php echo sanitize($lang->get('common.previous')); ?>
                </a>
              <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
              <?php if (!$isLessonCompleted): ?>
                <button class="btn btn-success" id="markCompleteBtn" data-lesson-id="<?php echo sanitize($selectedLesson['id']); ?>" data-course-id="<?php echo sanitize($courseId); ?>">
                  <i class="fas fa-check me-1"></i><?php echo sanitize($lang->get('common.completed')); ?>
                </button>
              <?php else: ?>
                <span class="btn btn-outline-success disabled"><i class="fas fa-check-circle me-1"></i><?php echo sanitize($lang->get('common.completed')); ?></span>
              <?php endif; ?>
            </div>
            <div>
              <?php if ($nextLesson): ?>
                <a href="/student/courses/<?php echo sanitize($courseId); ?>?lesson=<?php echo sanitize($nextLesson['id']); ?>" class="btn btn-primary">
                  <?php echo sanitize($lang->get('common.next')); ?><i class="fas fa-arrow-right ms-1"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
            <p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
      <h5 class="mb-0 fw-semibold"><i class="fas fa-comments me-2 text-primary"></i>Discussion Forum</h5>
      <span class="badge bg-light text-dark border" id="discussionCountBadge">0 questions</span>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <textarea class="form-control" id="discussionInput" rows="2" placeholder="Ask a question or start a discussion..." maxlength="2000"></textarea>
      </div>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <small class="text-muted"><span id="discussionCharCount">0</span>/2000</small>
        <button class="btn btn-sm btn-sc-primary" id="postDiscussionBtn">
          <i class="fas fa-paper-plane me-1"></i>Post Question
        </button>
      </div>
      <div id="discussionsList">
        <div class="text-center py-3 text-muted">
          <i class="fas fa-spinner fa-spin me-1"></i>Loading discussions...
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-transparent border-0">
      <h5 class="mb-0 fw-semibold"><i class="fas fa-star me-2 text-warning"></i>Rate This Course</h5>
    </div>
    <div class="card-body">
      <div id="reviewSection">
        <div class="mb-3">
          <label class="form-label fw-semibold">Your Rating</label>
          <div id="starRating" class="d-flex gap-1" style="font-size:1.5rem;cursor:pointer;">
            <i class="far fa-star" data-rating="1"></i>
            <i class="far fa-star" data-rating="2"></i>
            <i class="far fa-star" data-rating="3"></i>
            <i class="far fa-star" data-rating="4"></i>
            <i class="far fa-star" data-rating="5"></i>
          </div>
          <input type="hidden" id="selectedRating" value="0">
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Your Review (optional)</label>
          <textarea class="form-control" id="reviewText" rows="3" placeholder="Share your experience with this course..."></textarea>
        </div>
        <button class="btn btn-sc-primary" id="submitReviewBtn">
          <i class="fas fa-paper-plane me-1"></i>Submit Review
        </button>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
      <h5 class="mb-0 fw-semibold"><i class="fas fa-comments me-2"></i>Student Reviews</h5>
      <span class="badge bg-light text-dark border" id="reviewCountBadge"></span>
    </div>
    <div class="card-body" id="reviewsList">
      <div class="text-center py-3 text-muted">
        <i class="fas fa-spinner fa-spin me-1"></i>Loading reviews...
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const markBtn = document.getElementById('markCompleteBtn');
  if (markBtn) {
    markBtn.addEventListener('click', function() {
      const lessonId = this.dataset.lessonId;
      const courseId = this.dataset.courseId;
      SafeCore.ajaxRequest('/api/progress', {
        method: 'POST',
        body: JSON.stringify({
          action: 'mark_complete',
          lesson_id: lessonId,
          course_id: courseId
        })
      }).then(data => {
        if (data.success) {
          toastr.success(data.message || 'Lesson completed!');
          setTimeout(() => location.reload(), 1000);
        } else {
          toastr.error(data.message || 'Error');
        }
      });
    });
  }

  var courseId = '<?php echo sanitize($courseId); ?>';
  var starRating = document.getElementById('starRating');
  var ratingInput = document.getElementById('selectedRating');
  var stars = starRating.querySelectorAll('i');

  function setStars(rating) {
    stars.forEach(function(s) {
      var r = parseInt(s.dataset.rating);
      s.className = r <= rating ? 'fas fa-star text-warning' : 'far fa-star text-muted';
    });
    ratingInput.value = rating;
  }

  stars.forEach(function(star) {
    star.addEventListener('click', function() {
      setStars(parseInt(this.dataset.rating));
    });
    star.addEventListener('mouseenter', function() {
      var r = parseInt(this.dataset.rating);
      stars.forEach(function(s) {
        var sr = parseInt(s.dataset.rating);
        s.className = sr <= r ? 'fas fa-star text-warning' : 'far fa-star text-muted';
      });
    });
  });

  starRating.addEventListener('mouseleave', function() {
    var current = parseInt(ratingInput.value) || 0;
    setStars(current);
  });

  fetch('/api/reviews?action=check&course_id=' + courseId)
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.success && d.has_review) {
        setStars(parseInt(d.data.rating) || 0);
        document.getElementById('reviewText').value = d.data.review_text || '';
        document.getElementById('submitReviewBtn').innerHTML = '<i class="fas fa-edit me-1"></i>Update Review';
      }
    });

  document.getElementById('submitReviewBtn').addEventListener('click', function() {
    var rating = parseInt(ratingInput.value);
    if (rating < 1 || rating > 5) {
      toastr.error('Please select a rating (1-5 stars)');
      return;
    }
    var reviewText = document.getElementById('reviewText').value.trim();
    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Submitting...';

    SafeCore.ajaxRequest('/api/reviews', {
      method: 'POST',
      body: JSON.stringify({
        action: 'submit',
        course_id: courseId,
        rating: rating,
        review_text: reviewText
      })
    }).then(function(data) {
      btn.disabled = false;
      if (data.success) {
        toastr.success(data.message);
        btn.innerHTML = '<i class="fas fa-edit me-1"></i>Update Review';
        loadReviews();
      } else {
        toastr.error(data.message || 'Error');
        btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Submit Review';
      }
    });
  });

  function renderStars(rating) {
    var html = '';
    for (var i = 1; i <= 5; i++) {
      html += i <= rating ? '<i class="fas fa-star text-warning"></i>' : '<i class="far fa-star text-muted"></i>';
    }
    return html;
  }

  function loadReviews() {
    fetch('/api/reviews?action=get_course_reviews&course_id=' + courseId)
      .then(function(r) { return r.json(); })
      .then(function(d) {
        var container = document.getElementById('reviewsList');
        var badge = document.getElementById('reviewCountBadge');
        if (d.success && d.data.length > 0) {
          badge.textContent = d.data.length + ' review' + (d.data.length > 1 ? 's' : '');
          var html = '';
          d.data.forEach(function(review) {
            var initial = (review.user_name || 'S').charAt(0).toUpperCase();
            var avatar = review.avatar_url
              ? '<img src="' + review.avatar_url + '" class="rounded-circle" style="width:40px;height:40px;object-fit:cover;">'
              : '<div class="rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:var(--sc-gradient-primary);color:#fff;font-weight:600;">' + initial + '</div>';
            html += '<div class="d-flex gap-3 mb-3 pb-3 border-bottom">';
            html += '<div class="flex-shrink-0">' + avatar + '</div>';
            html += '<div class="flex-grow-1">';
            html += '<div class="d-flex justify-content-between align-items-start">';
            html += '<div><strong>' + (review.user_name || 'Student') + '</strong><div>' + renderStars(review.rating) + '</div></div>';
            html += '<small class="text-muted">' + (review.created_at || '') + '</small>';
            html += '</div>';
            if (review.review_text) {
              html += '<p class="mb-0 mt-1 text-muted">' + review.review_text + '</p>';
            }
            html += '</div></div>';
          });
          container.innerHTML = html;
        } else {
          badge.textContent = '0 reviews';
          container.innerHTML = '<div class="text-center py-3 text-muted"><i class="fas fa-comment-slash me-1"></i>No reviews yet. Be the first to review!</div>';
        }
      });
  }

  loadReviews();

  var discussionInput = document.getElementById('discussionInput');
  var discussionCharCount = document.getElementById('discussionCharCount');

  discussionInput.addEventListener('input', function() {
    discussionCharCount.textContent = this.value.length;
  });

  document.getElementById('postDiscussionBtn').addEventListener('click', function() {
    var content = discussionInput.value.trim();
    if (!content) {
      toastr.error('Please enter your question');
      return;
    }
    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Posting...';

    SafeCore.ajaxRequest('/api/discussions', {
      method: 'POST',
      body: JSON.stringify({
        action: 'post',
        course_id: courseId,
        content: content,
        parent_id: ''
      })
    }).then(function(data) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Post Question';
      if (data.success) {
        toastr.success(data.message);
        discussionInput.value = '';
        discussionCharCount.textContent = '0';
        loadDiscussions();
      } else {
        toastr.error(data.message || 'Error');
      }
    });
  });

  function postReply(parentId) {
    var input = document.getElementById('replyInput_' + parentId);
    if (!input) return;
    var content = input.value.trim();
    if (!content) {
      toastr.error('Please enter your reply');
      return;
    }
    SafeCore.ajaxRequest('/api/discussions', {
      method: 'POST',
      body: JSON.stringify({
        action: 'post',
        course_id: courseId,
        content: content,
        parent_id: parentId
      })
    }).then(function(data) {
      if (data.success) {
        toastr.success(data.message);
        loadDiscussions();
      } else {
        toastr.error(data.message || 'Error');
      }
    });
  }

  function toggleUpvote(discussionId) {
    SafeCore.ajaxRequest('/api/discussions', {
      method: 'POST',
      body: JSON.stringify({
        action: 'upvote',
        discussion_id: discussionId
      })
    }).then(function(data) {
      if (data.success) {
        loadDiscussions();
      } else {
        toastr.error(data.message || 'Error');
      }
    });
  }

  function deleteDiscussion(discussionId) {
    if (!confirm('Are you sure you want to delete this?')) return;
    SafeCore.ajaxRequest('/api/discussions', {
      method: 'POST',
      body: JSON.stringify({
        action: 'delete',
        discussion_id: discussionId
      })
    }).then(function(data) {
      if (data.success) {
        toastr.success(data.message);
        loadDiscussions();
      } else {
        toastr.error(data.message || 'Error');
      }
    });
  }

  function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  function timeAgo(dateStr) {
    if (!dateStr) return '';
    var now = new Date();
    var date = new Date(dateStr);
    var diff = Math.floor((now - date) / 1000);
    if (diff < 60) return 'just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
    return dateStr.split(' ')[0];
  }

  function renderDiscussionItem(item, isReply) {
    var initial = (item.user_name || 'U').charAt(0).toUpperCase();
    var avatar = item.avatar_url
      ? '<img src="' + escapeHtml(item.avatar_url) + '" class="rounded-circle" style="width:' + (isReply ? '30' : '36') + 'px;height:' + (isReply ? '30' : '36') + 'px;object-fit:cover;">'
      : '<div class="rounded-circle d-flex align-items-center justify-content-center" style="width:' + (isReply ? '30' : '36') + 'px;height:' + (isReply ? '30' : '36') + 'px;background:var(--sc-gradient-primary);color:#fff;font-weight:600;font-size:' + (isReply ? '0.7' : '0.85') + 'rem;">' + initial + '</div>';

    var roleBadge = '';
    if (item.user_role === 'instructor') {
      roleBadge = ' <span class="badge bg-info text-white" style="font-size:0.65rem;">Instructor</span>';
    } else if (item.user_role === 'admin') {
      roleBadge = ' <span class="badge bg-danger text-white" style="font-size:0.65rem;">Admin</span>';
    }

    var upvoteClass = item.has_upvoted ? 'btn-primary' : 'btn-outline-secondary';
    var html = '<div class="d-flex gap-2 ' + (isReply ? 'ms-4 mt-2' : 'mb-3 pb-3 border-bottom') + '">';
    html += '<div class="flex-shrink-0">' + avatar + '</div>';
    html += '<div class="flex-grow-1">';
    html += '<div class="d-flex justify-content-between align-items-start">';
    html += '<div><strong class="small">' + escapeHtml(item.user_name || 'Unknown') + '</strong>' + roleBadge + ' <small class="text-muted">' + timeAgo(item.created_at) + '</small></div>';
    html += '<div class="d-flex gap-1">';
    html += '<button class="btn btn-sm ' + upvoteClass + ' py-0 px-1" onclick="toggleUpvote(\'' + item.id + '\')" style="font-size:0.75rem;" title="Upvote"><i class="fas fa-thumbs-up"></i> ' + item.upvotes + '</button>';
    if (item.is_own) {
      html += '<button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="deleteDiscussion(\'' + item.id + '\')" style="font-size:0.75rem;" title="Delete"><i class="fas fa-trash"></i></button>';
    }
    html += '</div></div>';
    html += '<p class="mb-1 small" style="white-space:pre-wrap;">' + escapeHtml(item.content) + '</p>';
    return html;
  }

  function loadDiscussions() {
    fetch('/api/discussions?action=list&course_id=' + courseId)
      .then(function(r) { return r.json(); })
      .then(function(d) {
        var container = document.getElementById('discussionsList');
        var badge = document.getElementById('discussionCountBadge');
        if (d.success && d.data.length > 0) {
          badge.textContent = d.data.length + ' question' + (d.data.length > 1 ? 's' : '');
          var html = '';
          d.data.forEach(function(q) {
            html += renderDiscussionItem(q, false);
            if (q.replies && q.replies.length > 0) {
              q.replies.forEach(function(r) {
                html += renderDiscussionItem(r, true);
                html += '</div></div>';
              });
            }
            html += '<div class="mt-1">';
            html += '<div class="d-flex gap-2 ms-4">';
            html += '<input type="text" class="form-control form-control-sm" id="replyInput_' + q.id + '" placeholder="Write a reply..." maxlength="2000">';
            html += '<button class="btn btn-sm btn-outline-primary flex-shrink-0" onclick="postReply(\'' + q.id + '\')"><i class="fas fa-reply"></i></button>';
            html += '</div></div>';
            html += '</div></div>';
          });
          container.innerHTML = html;
        } else {
          badge.textContent = '0 questions';
          container.innerHTML = '<div class="text-center py-3 text-muted"><i class="fas fa-comment-dots me-1"></i>No discussions yet. Be the first to ask a question!</div>';
        }
      });
  }

  loadDiscussions();

  var studyEl = document.getElementById('studyMaterialBody');
  if (studyEl) {
    studyEl.addEventListener('contextmenu', function(e) { e.preventDefault(); return false; });
    studyEl.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && (e.key === 'c' || e.key === 'a' || e.key === 'C' || e.key === 'A')) {
        e.preventDefault();
      }
    });
    studyEl.addEventListener('dragstart', function(e) { e.preventDefault(); return false; });
  }

  var studyOriginalHtml = null;
  var studyTranslating = false;

  window.translateStudyMaterial = function(lang) {
    var body = document.getElementById('studyMaterialBody');
    if (!body) return;
    if (studyOriginalHtml === null) studyOriginalHtml = body.innerHTML;
    if (lang === 'en') {
      body.innerHTML = studyOriginalHtml;
      return;
    }
    if (studyTranslating) return;
    body.innerHTML = studyOriginalHtml;
    studyTranslating = true;

    var walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT, {
      acceptNode: function(node) {
        if (node.nodeValue && node.nodeValue.trim() && node.parentNode.nodeName !== 'SCRIPT' && node.parentNode.nodeName !== 'STYLE') {
          return NodeFilter.FILTER_ACCEPT;
        }
        return NodeFilter.FILTER_SKIP;
      }
    });
    var nodes = [], texts = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
      texts.push(walker.currentNode.nodeValue);
    }
    if (!texts.length) { studyTranslating = false; return; }

    var origSelect = document.getElementById('studyTransLang');
    if (origSelect) origSelect.disabled = true;
    var spinner = document.createElement('span');
    spinner.id = 'studyTransSpinner';
    spinner.innerHTML = ' <i class="fas fa-spinner fa-spin text-muted small"></i>';
    if (origSelect && origSelect.parentNode) origSelect.parentNode.appendChild(spinner);

    var CHUNK = 80;
    var chunks = [];
    for (var i = 0; i < texts.length; i += CHUNK) {
      chunks.push({ batch: texts.slice(i, i + CHUNK), startIdx: i });
    }

    Promise.all(chunks.map(function(c) {
      return fetch('/api/translate', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({texts: c.batch, sl: 'en', tl: lang})
      }).then(function(r) { return r.json(); })
        .then(function(d) { return { startIdx: c.startIdx, translations: d.translations || [] }; })
        .catch(function() { return { startIdx: c.startIdx, translations: [] }; });
    }))
    .then(function(results) {
      results.forEach(function(res) {
        res.translations.forEach(function(t, j) {
          var node = nodes[res.startIdx + j];
          if (node) node.nodeValue = t;
        });
      });
    })
    .catch(function() {})
    .finally(function() {
      studyTranslating = false;
      if (origSelect) origSelect.disabled = false;
      var sp = document.getElementById('studyTransSpinner');
      if (sp) sp.remove();
    });
  };

});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
