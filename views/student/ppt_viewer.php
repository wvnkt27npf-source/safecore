<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
global $db, $auth, $lang;
if (!isset($isEnrolled)) {
    $auth->requireAuth('student');
    $user = $auth->getCurrentUser();
    $userId = $_SESSION['user_id'];

    $lessonId = $routeParams['id'] ?? '';
    $lesson = $db->getById('lessons', $lessonId);

    if (!$lesson) {
        flash('error', 'Lesson not found.');
        redirect('/student/courses');
    }

    $module = $db->getById('modules', $lesson['module_id']);
    $courseId = $module ? $module['course_id'] : '';
    $course = $courseId ? $db->getById('courses', $courseId) : null;

    $enrollment = $db->where('enrollments', 'user_id', $userId);
    $isEnrolled = false;
    foreach ($enrollment as $e) {
        if ($e['course_id'] === $courseId) {
            $isEnrolled = true;
            break;
        }
    }

    if (!$isEnrolled) {
        flash('error', 'You are not enrolled in this course.');
        redirect('/student/courses');
    }
}

$lessonTitle = $lesson['title'];
$viewType = $_GET['type'] ?? '';
$pageTitle = $lessonTitle . ($viewType === 'builder' ? ' - Slide Video' : ($viewType === 'ppt' ? ' - PPT Presentation' : ' - Video'));

ob_start();
?>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Noto+Sans:wght@400;700&family=Noto+Sans+Devanagari:wght@400;700&family=Noto+Sans+Tamil:wght@400;700&family=Noto+Sans+Bengali:wght@400;700&family=Noto+Sans+Telugu:wght@400;700&family=Noto+Sans+Gujarati:wght@400;700&family=Noto+Sans+Kannada:wght@400;700&family=Noto+Sans+Malayalam:wght@400;700&family=Noto+Sans+Gurmukhi:wght@400;700&family=Noto+Sans+Oriya:wght@400;700&family=Noto+Sans+Arabic:wght@400;700&family=Noto+Sans+Sinhala:wght@400;700&display=swap" rel="stylesheet">
<style>
@font-face {
  font-family: 'Poppins';
  src: url('/assets/fonts/Poppins-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Poppins';
  src: url('/assets/fonts/Poppins-Bold.ttf') format('truetype');
  font-weight: 700;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Devanagari';
  src: url('/assets/fonts/NotoSansDevanagari-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Tamil';
  src: url('/assets/fonts/NotoSansTamil-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Bengali';
  src: url('/assets/fonts/NotoSansBengali-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Telugu';
  src: url('/assets/fonts/NotoSansTelugu-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Gujarati';
  src: url('/assets/fonts/NotoSansGujarati-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Kannada';
  src: url('/assets/fonts/NotoSansKannada-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Malayalam';
  src: url('/assets/fonts/NotoSansMalayalam-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Gurmukhi';
  src: url('/assets/fonts/NotoSansGurmukhi-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Oriya';
  src: url('/assets/fonts/NotoSansOriya-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Arabic';
  src: url('/assets/fonts/NotoSansArabic-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Sinhala';
  src: url('/assets/fonts/NotoSansSinhala-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans Thai';
  src: url('/assets/fonts/NotoSansThai-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans JP';
  src: url('/assets/fonts/NotoSansJP-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans KR';
  src: url('/assets/fonts/NotoSansKR-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: 'Noto Sans SC';
  src: url('/assets/fonts/NotoSansSC-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
  font-display: swap;
}
.ppt-slideshow-wrapper {
  position: relative;
  background: #0a0f1e;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 32px rgba(0,0,0,0.45);
  min-height: 500px;
}
.ppt-slide-container {
  position: relative;
  width: 100%;
  padding-top: 56.25%;
  background: linear-gradient(160deg, #0d1533 0%, #111827 100%);
}
.ppt-slide-container img {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  object-fit: contain;
  transition: opacity 0.6s ease;
}
.ppt-slide-container img.slide-hidden {
  opacity: 0;
}
.ppt-slide-container img.slide-visible {
  opacity: 1;
}
.ppt-buffering-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 5;
  pointer-events: none;
}
.ppt-buffering-spinner {
  width: 52px;
  height: 52px;
  border: 3px solid rgba(255,255,255,0.1);
  border-top-color: rgba(255,255,255,0.85);
  border-radius: 50%;
  animation: bufferSpin 0.8s linear infinite;
  box-shadow: 0 0 20px rgba(0,0,0,0.3);
}
@keyframes bufferSpin {
  to { transform: rotate(360deg); }
}
.ppt-controls-overlay {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: linear-gradient(transparent, rgba(0,0,0,0.85));
  padding: 40px 20px 15px;
  transition: opacity 0.3s;
  opacity: 0;
  z-index: 10;
}
.ppt-slideshow-wrapper.controls-visible .ppt-controls-overlay,
.ppt-controls-overlay.always-show {
  opacity: 1;
}
.ppt-slideshow-wrapper.hide-cursor {
  cursor: none;
}
.ppt-progress-bar {
  width: 100%;
  height: 4px;
  background: rgba(255,255,255,0.15);
  border-radius: 2px;
  cursor: pointer;
  margin-bottom: 10px;
  position: relative;
  transition: height 0.15s;
}
.ppt-progress-bar:hover {
  height: 7px;
}
.ppt-progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #6366f1, #a855f7);
  border-radius: 2px;
  width: 0%;
  transition: none;
  position: relative;
  z-index: 2;
}
.ppt-progress-fill::after {
  content: '';
  position: absolute;
  right: -5px;
  top: 50%;
  transform: translateY(-50%) scale(0);
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #818cf8;
  transition: transform 0.15s;
  box-shadow: 0 0 8px rgba(129,140,248,0.7);
}
.ppt-progress-bar:hover .ppt-progress-fill::after {
  transform: translateY(-50%) scale(1);
}
.ppt-progress-buffer {
  position: absolute;
  top: 0;
  left: 0;
  height: 100%;
  background: rgba(255,255,255,0.12);
  border-radius: 2px;
  width: 0%;
  transition: width 0.5s ease;
  z-index: 1;
}
.ppt-control-btn {
  background: none;
  border: none;
  color: #fff;
  font-size: 1.1rem;
  padding: 6px 10px;
  cursor: pointer;
  opacity: 0.9;
  transition: opacity 0.2s, transform 0.2s;
}
.ppt-control-btn:hover {
  opacity: 1;
  transform: scale(1.1);
}
.ppt-control-btn:disabled {
  opacity: 0.3;
  cursor: not-allowed;
  transform: none;
}
.ppt-slide-counter {
  color: rgba(255,255,255,0.8);
  font-size: 0.85rem;
}
.ppt-time-display {
  color: rgba(255,255,255,0.7);
  font-size: 0.8rem;
  font-variant-numeric: tabular-nums;
}
.ppt-lang-screen {
  width: 100%;
  min-height: 500px;
  background: linear-gradient(135deg, #0d1533 0%, #0f2756 50%, #1a3a6e 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10;
}
.ppt-lang-card {
  background: rgba(255,255,255,0.08);
  backdrop-filter: blur(20px);
  border-radius: 16px;
  padding: 40px;
  text-align: center;
  max-width: 450px;
  width: 90%;
  border: 1px solid rgba(255,255,255,0.1);
}
.ppt-lang-card h3 {
  color: #fff;
  margin-bottom: 8px;
  font-weight: 600;
}
.ppt-lang-card p {
  color: rgba(255,255,255,0.6);
  margin-bottom: 24px;
  font-size: 0.95rem;
}
.ppt-lang-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
  margin-bottom: 24px;
  max-height: 300px;
  overflow-y: auto;
}
.ppt-lang-option {
  background: rgba(255,255,255,0.06);
  border: 2px solid transparent;
  border-radius: 10px;
  padding: 10px 14px;
  color: #fff;
  cursor: pointer;
  transition: all 0.2s;
  text-align: left;
  font-size: 0.9rem;
}
.ppt-lang-option:hover {
  background: rgba(255,255,255,0.12);
  border-color: rgba(99,102,241,0.5);
}
.ppt-lang-option.selected {
  background: rgba(99,102,241,0.2);
  border-color: #6366f1;
}
.ppt-lang-select {
  width: 100%;
  padding: 10px 14px;
  background: rgba(255,255,255,0.08);
  border: 2px solid rgba(255,255,255,0.15);
  border-radius: 10px;
  color: #fff;
  font-size: 0.95rem;
  cursor: pointer;
  outline: none;
  appearance: none;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23aaa' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 12px center;
}
.ppt-lang-select:focus {
  border-color: #6366f1;
  background-color: rgba(255,255,255,0.12);
}
.ppt-lang-select option {
  background: #1a1a2e;
  color: #fff;
  padding: 8px;
}
.ppt-start-btn {
  background: linear-gradient(135deg, #6366f1, #4f46e5);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 12px 40px;
  font-size: 1.1rem;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
  font-weight: 600;
}
.ppt-start-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 18px rgba(99,102,241,0.5);
}
.audio-wave {
  display: inline-flex;
  align-items: flex-end;
  gap: 2px;
  height: 16px;
}
.audio-wave span {
  display: block;
  width: 3px;
  background: #a5b4fc;
  border-radius: 2px;
  animation: wave 1s ease-in-out infinite;
}
.audio-wave span:nth-child(2) { animation-delay: 0.15s; }
.audio-wave span:nth-child(3) { animation-delay: 0.3s; }
.audio-wave span:nth-child(4) { animation-delay: 0.45s; }
@keyframes wave {
  0%, 100% { height: 4px; }
  50% { height: 14px; }
}
.ppt-loading-screen {
  width: 100%;
  min-height: 500px;
  background: linear-gradient(160deg, #0d1533 0%, #111827 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 20;
}
.ppt-preparing-screen {
  width: 100%;
  min-height: 500px;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 15;
  overflow: hidden;
}
.preparing-bg-slide {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  object-fit: contain;
  opacity: 0.12;
  filter: blur(4px);
  animation: preparingPulse 3s ease-in-out infinite;
}
@keyframes preparingPulse {
  0%, 100% { opacity: 0.12; transform: scale(1); }
  50% { opacity: 0.18; transform: scale(1.02); }
}
.preparing-card {
  position: relative;
  z-index: 2;
  background: rgba(0,0,0,0.65);
  backdrop-filter: blur(24px);
  border-radius: 20px;
  padding: 44px 40px;
  text-align: center;
  max-width: 400px;
  width: 85%;
  border: 1px solid rgba(255,255,255,0.08);
  box-shadow: 0 8px 40px rgba(0,0,0,0.4);
}
.preparing-icon-ring {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  border: 3px solid rgba(99,102,241,0.3);
  border-top-color: #6366f1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  animation: prepSpin 1.2s linear infinite;
  margin-bottom: 20px;
}
.preparing-icon-ring i {
  font-size: 1.3rem;
  color: #818cf8;
  animation: prepSpin 1.2s linear infinite reverse;
}
@keyframes prepSpin {
  to { transform: rotate(360deg); }
}
.preparing-progress {
  width: 100%;
  height: 6px;
  background: rgba(255,255,255,0.1);
  border-radius: 3px;
  margin-top: 24px;
  overflow: hidden;
}
.preparing-progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #6366f1, #8b5cf6);
  border-radius: 3px;
  width: 0%;
  transition: width 0.5s ease;
}
.preparing-slide-label {
  color: rgba(255,255,255,0.45);
  font-size: 0.78rem;
  margin-top: 14px;
  letter-spacing: 0.3px;
}
.ppt-html-slide {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 4;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  padding: 4% 4%;
  box-sizing: border-box;
  overflow-y: auto;
  overflow-x: hidden;
  font-family: 'Poppins', 'Noto Sans', 'Noto Sans Devanagari', 'Noto Sans Tamil', 'Noto Sans Bengali', 'Noto Sans Telugu', 'Noto Sans Gujarati', 'Noto Sans Kannada', 'Noto Sans Malayalam', 'Noto Sans Gurmukhi', 'Noto Sans Oriya', 'Noto Sans Arabic', 'Noto Sans Sinhala', 'Noto Sans Thai', 'Noto Sans JP', 'Noto Sans KR', 'Noto Sans SC', system-ui, -apple-system, 'Segoe UI', sans-serif;
  --ppt-font-scale: 1;
}
.ppt-caption-panel {
  background: rgba(0, 0, 0, 0.75);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  padding: 12px 20px;
  max-height: 40%;
  overflow-y: auto;
  width: 100%;
  box-sizing: border-box;
}
.ppt-caption-title {
  font-size: calc(clamp(0.9rem, 2vw, 1.2rem) * var(--ppt-font-scale, 1));
  font-weight: 700;
  color: #fff;
  margin-bottom: 4px;
  line-height: 1.3;
}
.ppt-caption-body {
  font-size: calc(clamp(0.75rem, 1.6vw, 1rem) * var(--ppt-font-scale, 1));
  color: rgba(255,255,255,0.92);
  line-height: 1.5;
  white-space: pre-wrap;
  word-wrap: break-word;
}
.ppt-html-slide .html-slide-title {
  font-size: calc(clamp(1.4rem, 3.2vw, 2.2rem) * var(--ppt-font-scale, 1));
  font-weight: 700;
  color: var(--slide-title-color, #fff);
  margin-bottom: 0.4em;
  line-height: 1.3;
  letter-spacing: 0.01em;
  text-shadow: 0 2px 8px rgba(0,0,0,0.3);
  flex-shrink: 0;
  width: 100%;
}
.ppt-html-slide .html-slide-divider {
  width: 60%;
  height: 3px;
  background: linear-gradient(90deg, #6366f1, #a855f7, transparent);
  margin-bottom: 0.6em;
  border: none;
  flex-shrink: 0;
  border-radius: 2px;
}
.ppt-html-slide .html-slide-body {
  font-size: calc(clamp(0.9rem, 2vw, 1.2rem) * var(--ppt-font-scale, 1));
  font-weight: 400;
  color: var(--slide-body-text-color, rgba(225,235,250,0.95));
  line-height: 1.7;
  letter-spacing: 0.01em;
  white-space: pre-wrap;
  word-wrap: break-word;
}
.ppt-html-slide .html-slide-body.slide-rich-body {
  white-space: normal;
}
.ppt-html-slide .slide-rich-body strong, .ppt-html-slide .slide-rich-body b { font-weight: 700; }
.ppt-html-slide .slide-rich-body em, .ppt-html-slide .slide-rich-body i { font-style: italic; }
.ppt-html-slide .slide-rich-body u { text-decoration: underline; }
.ppt-html-slide .slide-rich-body s { text-decoration: line-through; }
.ppt-html-slide .slide-rich-body h2, .ppt-html-slide .slide-rich-body h3 { color: var(--slide-title-color, #fff); margin: 0.4em 0 0.2em; font-weight: 700; }
.ppt-html-slide .slide-rich-body a { color: #93c5fd; text-decoration: underline; }
.ppt-html-slide .slide-rich-body ul, .ppt-html-slide .slide-rich-body ol { margin: 0.3em 0 0.3em 1.6em; padding: 0; }
.ppt-html-slide .slide-rich-body li { margin-bottom: 0.25em; color: var(--slide-body-text-color, rgba(225,235,250,0.95)); line-height: 1.6; }
.ppt-html-slide .slide-rich-body li::marker { color: var(--slide-bullet-color, #fbbf24); font-weight: 700; }
.ppt-html-slide .slide-rich-body blockquote { border-left: 3px solid #93c5fd; margin: 0.5em 0; padding: 0.2em 0.8em; opacity: 0.85; }
.ppt-html-slide .slide-rich-body code { background: rgba(255,255,255,0.15); border-radius: 3px; padding: 0 4px; font-family: monospace; font-size: 0.9em; }
.ppt-html-slide .slide-rich-body p { margin: 0 0 0.35em; }
.ppt-fontsize-btn {
  font-size: 0.8rem !important;
  padding: 4px 7px !important;
  opacity: 0.85;
}
.ppt-fontsize-btn:hover { opacity: 1; }
.ppt-fontscale-display {
  color: rgba(255,255,255,0.65);
  font-size: 0.72rem;
  min-width: 2.4rem;
  text-align: center;
  font-variant-numeric: tabular-nums;
  user-select: none;
}
.ppt-html-slide .html-slide-num {
  position: absolute;
  top: 12px;
  right: 16px;
  font-size: 0.75rem;
  color: var(--slide-num-color, rgba(180,195,220,0.7));
}
.ppt-html-slide .html-slide-split {
  display: flex;
  flex-wrap: wrap;
  flex: 1 1 auto;
  width: 100%;
  overflow: hidden;
  gap: 1rem;
}
.ppt-html-slide .html-slide-text-col {
  flex: 1 1 300px;
  min-width: 0;
  overflow-y: auto;
  box-sizing: border-box;
}
.ppt-html-slide .html-slide-img-col {
  flex: 1 1 250px;
  max-height: 50vh;
  min-height: 150px;
  align-self: stretch;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.ppt-html-slide .html-slide-full-img {
  display: block;
  flex: 1 1 auto;
  min-height: 0;
  width: 100%;
  object-fit: contain;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.4);
}
.ppt-html-slide .html-slide-uploaded-img {
  display: block;
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.4);
}
.ppt-html-slide .html-slide-bullets {
  list-style: none;
  padding: 0;
  margin: 0.2em 0;
}
.ppt-html-slide .html-slide-bullets li {
  font-size: calc(clamp(0.9rem, 2vw, 1.15rem) * var(--ppt-font-scale, 1));
  color: var(--slide-body-text-color, rgba(225,235,250,0.95));
  line-height: 1.65;
  padding: 0.2em 0 0.2em 1.6em;
  position: relative;
  letter-spacing: 0.01em;
}
.ppt-html-slide .html-slide-bullets li::before {
  content: var(--slide-bullet-marker, '\2022');
  position: absolute;
  left: 0.25em;
  color: var(--slide-bullet-color, #fbbf24);
  font-weight: 700;
  font-size: 1.15em;
  line-height: 1.55;
}
.ppt-html-slide .html-slide-bullets.ls-decimal { counter-reset: slide-li 0; }
.ppt-html-slide .html-slide-bullets.ls-decimal li::before {
  counter-increment: slide-li;
  content: counter(slide-li, decimal) '.';
  font-size: 0.95em;
}
.ppt-html-slide .html-slide-bullets.ls-lower-alpha { counter-reset: slide-li 0; }
.ppt-html-slide .html-slide-bullets.ls-lower-alpha li::before {
  counter-increment: slide-li;
  content: counter(slide-li, lower-alpha) ')';
  font-size: 0.95em;
}
.ppt-html-slide .html-slide-bullets.ls-upper-alpha { counter-reset: slide-li 0; }
.ppt-html-slide .html-slide-bullets.ls-upper-alpha li::before {
  counter-increment: slide-li;
  content: counter(slide-li, upper-alpha) ')';
  font-size: 0.95em;
}
.ppt-html-slide .html-slide-bullets.ls-lower-roman { counter-reset: slide-li 0; }
.ppt-html-slide .html-slide-bullets.ls-lower-roman li::before {
  counter-increment: slide-li;
  content: counter(slide-li, lower-roman) '.';
  font-size: 0.95em;
}
.ppt-subtitle-bar {
  position: absolute;
  bottom: 80px;
  left: 50%;
  transform: translateX(-50%);
  max-width: 90%;
  width: 90%;
  background: rgba(0,0,0,0.78);
  color: #fff;
  padding: 12px 22px;
  border-radius: 8px;
  font-family: 'Poppins', 'Noto Sans', 'Noto Sans Devanagari', 'Noto Sans Tamil', 'Noto Sans Bengali', 'Noto Sans Telugu', 'Noto Sans Gujarati', 'Noto Sans Kannada', 'Noto Sans Malayalam', 'Noto Sans Gurmukhi', 'Noto Sans Oriya', 'Noto Sans Arabic', 'Noto Sans Sinhala', 'Noto Sans Thai', 'Noto Sans JP', 'Noto Sans KR', 'Noto Sans SC', system-ui, sans-serif;
  font-size: calc(1rem * var(--ppt-subtitle-scale, 1));
  line-height: 1.6;
  text-align: center;
  z-index: 8;
  backdrop-filter: blur(6px);
  display: none;
  max-height: calc(200px * var(--ppt-subtitle-scale, 1));
  overflow-y: auto;
  word-wrap: break-word;
  white-space: pre-line;
}
.ppt-subtitle-bar.visible {
  display: block;
}
.ppt-download-btn {
  background: linear-gradient(135deg, #1cc88a, #169a6a);
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 12px 40px;
  font-size: 1rem;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
  font-weight: 600;
  margin-top: 12px;
}
.ppt-download-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(28,200,138,0.4);
}
.ppt-download-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}
.ppt-download-btn.offline-saved {
  background: linear-gradient(135deg, #28a745, #1e7e34);
}
.ppt-download-progress {
  margin-top: 15px;
  display: none;
}
.ppt-download-progress.active {
  display: block;
}
.ppt-download-progress .progress {
  height: 6px;
  background: rgba(255,255,255,0.15);
  border-radius: 3px;
  overflow: hidden;
}
.ppt-download-progress .progress-bar {
  background: linear-gradient(90deg, #1cc88a, #36b9cc);
  transition: width 0.3s ease;
}
.ppt-download-status {
  color: rgba(255,255,255,0.6);
  font-size: 0.8rem;
  margin-top: 8px;
}

@media (max-width: 991.98px) {
  .ppt-slideshow-wrapper {
    min-height: auto;
    border-radius: 8px;
    margin: 0 -0.75rem;
    width: calc(100% + 1.5rem);
  }
  .ppt-slide-container {
    padding-top: 62%;
  }
  .ppt-lang-screen,
  .ppt-loading-screen,
  .ppt-preparing-screen {
    min-height: 300px;
  }
  .ppt-lang-card {
    padding: 24px 18px;
    max-width: 100%;
    width: 92%;
    border-radius: 14px;
  }
  .ppt-lang-card h3 {
    font-size: 1.15rem;
  }
  .ppt-lang-card p {
    font-size: 0.85rem;
    margin-bottom: 16px;
  }
  .ppt-lang-grid {
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    max-height: 200px;
    margin-bottom: 16px;
  }
  .ppt-lang-option {
    padding: 8px 10px;
    font-size: 0.8rem;
    border-radius: 8px;
  }
  .ppt-start-btn {
    padding: 10px 28px;
    font-size: 0.95rem;
    border-radius: 8px;
    width: 100%;
  }
  .ppt-download-btn {
    padding: 10px 28px;
    font-size: 0.9rem;
    border-radius: 8px;
    width: 100%;
  }
  .preparing-card {
    padding: 28px 24px;
    max-width: 92%;
    border-radius: 16px;
  }
  .preparing-icon-ring {
    width: 50px;
    height: 50px;
    margin-bottom: 14px;
  }
  .preparing-icon-ring i {
    font-size: 1rem;
  }
  .ppt-controls-overlay {
    padding: 30px 10px 10px;
  }
  .ppt-control-btn {
    font-size: 1rem;
    padding: 6px 8px;
  }
  .ppt-slide-counter {
    font-size: 0.72rem;
  }
  .ppt-time-display {
    font-size: 0.7rem;
  }
  .ppt-subtitle-bar {
    bottom: 65px;
    max-width: 95%;
    width: 95%;
    font-size: calc(0.85rem * var(--ppt-subtitle-scale, 1));
    padding: 8px 14px;
    max-height: 150px;
    border-radius: 6px;
  }
  .ppt-html-slide {
    padding: 3% 4%;
    overflow-y: auto !important;
  }
  .ppt-html-slide .html-slide-title {
    font-size: calc(clamp(0.95rem, 4vw, 1.4rem) * var(--ppt-font-scale, 1));
    margin-bottom: 0.25em;
  }
  .ppt-html-slide .html-slide-body {
    font-size: calc(clamp(0.75rem, 2.5vw, 0.95rem) * var(--ppt-font-scale, 1));
    line-height: 1.45;
  }
  .ppt-html-slide .html-slide-divider {
    margin-bottom: 0.35em;
  }
  .ppt-html-slide .html-slide-num {
    font-size: 0.65rem;
    top: 8px;
    right: 10px;
  }
  .ppt-html-slide .html-slide-split {
    flex-direction: column !important;
    flex-wrap: nowrap !important;
    overflow-y: auto !important;
    gap: 0.5em !important;
  }
  .ppt-html-slide .html-slide-text-col {
    flex: 0 0 auto !important;
    width: 100% !important;
    min-width: 100% !important;
    overflow-y: visible !important;
    margin-bottom: 0.3em;
  }
  .ppt-html-slide .html-slide-img-col {
    flex: 0 0 auto !important;
    width: 100% !important;
    min-width: 100% !important;
    max-height: 35vh !important;
    min-height: 100px !important;
  }
  .ppt-html-slide .html-slide-full-img {
    max-height: 55vh;
  }
  .ppt-html-slide .html-slide-uploaded-img {
    max-height: 25vh !important;
    max-width: 70% !important;
    margin: 0 auto;
  }
  .ppt-buffering-spinner {
    width: 36px;
    height: 36px;
  }
  .ppt-progress-fill::after {
    width: 10px;
    height: 10px;
    right: -4px;
  }
}

@media (max-width: 575.98px) {
  .ppt-html-slide .html-slide-title {
    font-size: calc(clamp(0.85rem, 4vw, 1.15rem) * var(--ppt-font-scale, 1)) !important;
    margin-bottom: 0.2em;
  }
  .ppt-html-slide .html-slide-body {
    font-size: calc(clamp(0.7rem, 2.5vw, 0.85rem) * var(--ppt-font-scale, 1)) !important;
    line-height: 1.4;
  }
  .ppt-html-slide .html-slide-uploaded-img {
    max-height: 20vh !important;
    max-width: 65% !important;
  }
  .ppt-slideshow-wrapper {
    border-radius: 0;
    margin: 0 -0.75rem;
    width: calc(100% + 1.5rem);
  }
  .ppt-slide-container {
    padding-top: 68%;
  }
  .ppt-controls-overlay {
    padding: 24px 8px 8px;
  }
  .ppt-control-btn {
    font-size: 0.9rem;
    padding: 5px 6px;
  }
  .ppt-time-display {
    font-size: 0.65rem;
  }
  .ppt-slide-counter {
    font-size: 0.65rem;
  }
  .audio-wave {
    height: 12px;
  }
  .audio-wave span {
    width: 2px;
  }
  .ppt-subtitle-bar {
    bottom: 55px;
    font-size: calc(0.78rem * var(--ppt-subtitle-scale, 1));
    padding: 6px 10px;
    max-height: 120px;
  }
  .ppt-lang-grid {
    max-height: 160px;
  }
}
</style>

<div class="container-fluid px-lg-4 px-2">
  <div class="d-flex align-items-center gap-2 mb-2 mb-md-3">
    <a href="/student/courses/<?php echo sanitize($courseId); ?>?lesson=<?php echo sanitize($lessonId); ?>" class="btn btn-sm btn-outline-secondary flex-shrink-0">
      <i class="fas fa-arrow-left"></i>
    </a>
    <h4 class="fw-bold mb-0 text-truncate" style="font-size:clamp(0.95rem, 3vw, 1.5rem);">
      <i class="fas fa-play-circle text-primary me-1 me-md-2"></i><?php echo sanitize($lessonTitle); ?>
    </h4>
  </div>

  <div class="ppt-slideshow-wrapper" id="slideshowWrapper">
    <div class="ppt-loading-screen" id="loadingScreen">
      <div class="text-center">
        <div class="spinner-border text-primary mb-3" role="status" style="width:3rem;height:3rem;"></div>
        <p class="text-white-50">Loading video...</p>
      </div>
    </div>

    <?php
      $hasBuilderJson = file_exists(BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json');
      $hasPptUrl = !empty($lesson['ppt_url']);

      $requestedType = $_GET['type'] ?? '';
      if ($requestedType === 'builder' && $hasBuilderJson) {
        $contentType = 'builder';
      } elseif ($requestedType === 'ppt' && $hasPptUrl) {
        $contentType = 'ppt';
      } else {
        $pptAudioDir = BASE_PATH . '/uploads/ppt_audio/' . basename($lessonId);
        $builderAudioDir = BASE_PATH . '/uploads/builder_audio/' . basename($lessonId);
        $pptAudioCount = is_dir($pptAudioDir) ? count(glob($pptAudioDir . '/*/slide_*.mp3')) : 0;
        $builderAudioCount = is_dir($builderAudioDir) ? count(glob($builderAudioDir . '/*/slide_*.mp3')) : 0;

        if ($hasPptUrl && $hasBuilderJson) {
          $contentType = ($pptAudioCount >= $builderAudioCount) ? 'ppt' : 'builder';
        } elseif ($hasBuilderJson) {
          $contentType = 'builder';
        } else {
          $contentType = 'ppt';
        }
      }

      $pptLanguages = [];
      $pptAudioBase = BASE_PATH . '/uploads/ppt_audio/' . basename($lessonId);
      $builderAudioBase = BASE_PATH . '/uploads/builder_audio/' . basename($lessonId);
      if ($contentType === 'builder') {
        $builderLangsFromDb = array_filter(array_map('trim', explode('|', $lesson['builder_languages'] ?? '')));
        foreach ($builderLangsFromDb as $lc) {
          $langDir = $builderAudioBase . '/' . $lc;
          if (is_dir($langDir) && count(glob($langDir . '/slide_*.mp3')) > 0) {
            if (!in_array($lc, $pptLanguages)) {
              $pptLanguages[] = $lc;
            }
          }
        }
      } else {
        $pptLangsFromDb = array_filter(array_map('trim', explode('|', $lesson['ppt_languages'] ?? '')));
        foreach ($pptLangsFromDb as $lc) {
          $langDir = $pptAudioBase . '/' . $lc;
          if (is_dir($langDir) && count(glob($langDir . '/slide_*.mp3')) > 0) {
            if (!in_array($lc, $pptLanguages)) {
              $pptLanguages[] = $lc;
            }
          }
        }
      }
      $pptLanguages = array_values($pptLanguages);

      $builderVideoLinks = [];
      if ($contentType === 'builder' && !empty($lesson['builder_video_links'])) {
        $decoded = json_decode($lesson['builder_video_links'], true);
        if (is_array($decoded)) $builderVideoLinks = $decoded;
      }
    ?>
    <div class="ppt-lang-screen" id="langScreen" style="display:none;">
      <div class="ppt-lang-card" style="max-width:480px;">
        <h3><i class="fas fa-language me-2"></i>Select Language</h3>
        <p style="margin-bottom:1.2rem;color:rgba(255,255,255,0.6);">Choose your preferred languages</p>

        <div style="display:flex;flex-direction:column;gap:1rem;margin-bottom:1.5rem;">
          <div>
            <label for="viewLangSelect" style="color:#90caf9;font-size:0.85rem;font-weight:600;margin-bottom:0.3rem;display:block;">
              <i class="fas fa-eye me-1"></i> Slide Language
            </label>
            <select id="viewLangSelect" class="ppt-lang-select"></select>
          </div>
          <div>
            <label for="audioLangSelect" style="color:#a5d6a7;font-size:0.85rem;font-weight:600;margin-bottom:0.3rem;display:block;">
              <i class="fas fa-headphones me-1"></i> Audio Language
            </label>
            <select id="audioLangSelect" class="ppt-lang-select"></select>
          </div>
        </div>

        <button class="ppt-start-btn" id="startPresentationBtn">
          <i class="fas fa-play me-2"></i>Start Video
        </button>

        <div style="text-align:center;margin-top:0.8rem;">
          <a href="#" id="requestLangLink" onclick="openLangRequestModal();return false;" style="color:#90caf9;font-size:0.8rem;text-decoration:underline;">
            <i class="fas fa-plus-circle me-1"></i>Can't find your language? Request it
          </a>
        </div>

        <div style="display:flex;gap:0.5rem;margin-top:0.5rem;">
          <button class="ppt-download-btn" id="downloadVideoBtn" style="flex:1;">
            <i class="fas fa-cloud-download-alt me-2"></i>Save for Offline
          </button>
          <button class="ppt-download-btn" id="removeOfflineBtn" style="flex:1;display:none;background:#dc3545;">
            <i class="fas fa-trash-alt me-2"></i>Remove from Offline
          </button>
        </div>
        <div class="ppt-download-progress" id="downloadProgress">
          <div class="progress">
            <div class="progress-bar" id="downloadProgressBar" style="width:0%"></div>
          </div>
          <div class="ppt-download-status" id="downloadStatus">Preparing...</div>
        </div>
      </div>
    </div>

    <div id="langRequestModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.7);align-items:center;justify-content:center;">
      <div style="background:#1a237e;border-radius:12px;padding:1.5rem;max-width:420px;width:90%;color:#fff;box-shadow:0 8px 32px rgba(0,0,0,0.4);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
          <h5 style="margin:0;font-size:1.1rem;"><i class="fas fa-language me-2"></i>Request a Language</h5>
          <button onclick="closeLangRequestModal()" style="background:none;border:none;color:#fff;font-size:1.2rem;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <div style="margin-bottom:1rem;">
          <label style="color:#90caf9;font-size:0.8rem;font-weight:600;margin-bottom:0.3rem;display:block;">Language</label>
          <select id="requestLangDropdown" style="width:100%;padding:8px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);background:#0d1442;color:#fff;font-size:0.9rem;"></select>
        </div>
        <div style="margin-bottom:1rem;">
          <label style="color:#90caf9;font-size:0.8rem;font-weight:600;margin-bottom:0.3rem;display:block;">Message (optional)</label>
          <textarea id="requestLangMessage" rows="2" placeholder="Any additional details..." style="width:100%;padding:8px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);background:#0d1442;color:#fff;font-size:0.85rem;resize:vertical;"></textarea>
        </div>
        <button id="submitLangRequestBtn" onclick="submitLangRequest()" style="width:100%;padding:10px;border-radius:8px;border:none;background:linear-gradient(135deg,#1565c0,#42a5f5);color:#fff;font-weight:600;cursor:pointer;font-size:0.9rem;">
          <i class="fas fa-paper-plane me-2"></i>Submit Request
        </button>
        <div id="langRequestSuccess" style="display:none;text-align:center;margin-top:0.8rem;color:#a5d6a7;font-size:0.85rem;">
          <i class="fas fa-check-circle me-1"></i>Request submitted! The admin will review it.
        </div>
      </div>
    </div>

    <div class="ppt-video-link-screen" id="videoLinkScreen" style="display:none;position:absolute;inset:0;z-index:20;background:#0a0a1e;flex-direction:column;align-items:stretch;justify-content:flex-start;">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:rgba(0,0,0,0.6);">
        <span id="videoLinkLangLabel" style="color:#90caf9;font-size:0.85rem;font-weight:600;"></span>
        <button onclick="closeVideoLinkScreen()" style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;padding:4px 8px;"><i class="fas fa-arrow-left me-1"></i>Back</button>
      </div>
      <div style="flex:1;position:relative;display:flex;align-items:center;justify-content:center;">
        <video id="videoLinkPlayer" controls playsinline style="max-width:100%;max-height:100%;width:100%;height:100%;object-fit:contain;display:none;"></video>
        <iframe id="videoLinkIframe" style="width:100%;height:100%;border:0;display:none;" allowfullscreen allow="autoplay; encrypted-media"></iframe>
        <div id="videoLinkFallback" style="display:none;text-align:center;padding:2rem;">
          <i class="fas fa-exclamation-circle" style="font-size:2rem;color:#ef5350;margin-bottom:1rem;display:block;"></i>
          <p style="color:#fff;margin-bottom:1rem;">Unable to embed this video.<br>Open it in a new tab instead.</p>
          <a id="videoLinkFallbackAnchor" href="#" target="_blank" rel="noopener" class="btn btn-primary"><i class="fas fa-external-link-alt me-2"></i>Open Video</a>
        </div>
      </div>
    </div>

    <div class="ppt-preparing-screen" id="preparingScreen" style="display:none;">
      <img class="preparing-bg-slide" id="preparingBgSlide" src="" alt="">
      <div class="preparing-card">
        <div class="preparing-icon-ring">
          <i class="fas fa-play"></i>
        </div>
        <h5 class="text-white mb-1" style="font-weight:600;">Preparing Your Video</h5>
        <p class="mb-0" id="preparingText" style="color:rgba(255,255,255,0.55);font-size:0.9rem;">Generating audio for slides...</p>
        <div class="preparing-progress">
          <div class="preparing-progress-fill" id="preparingProgressFill"></div>
        </div>
        <p class="preparing-slide-label" id="preparingDetail"></p>
      </div>
    </div>

    <div class="ppt-slide-container" id="slideContainer" style="display:none;">
      <img id="slideImageA" class="slide-visible" src="" alt="Slide">
      <img id="slideImageB" class="slide-hidden" src="" alt="Slide">
      <div class="ppt-html-slide" id="htmlSlideOverlay" style="display:none;"></div>
      <div class="ppt-subtitle-bar" id="subtitleBar"></div>
      <div class="ppt-buffering-overlay" id="bufferingOverlay" style="display:none;">
        <div class="ppt-buffering-spinner"></div>
      </div>
    </div>

    <div class="ppt-controls-overlay" id="controlsOverlay" style="display:none;">
      <div class="ppt-progress-bar" id="slideProgressBar">
        <div class="ppt-progress-buffer" id="slideProgressBuffer"></div>
        <div class="ppt-progress-fill" id="slideProgressFill" style="width:0%"></div>
      </div>
      <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-1">
          <button class="ppt-control-btn" id="prevSlideBtn" title="Previous">
            <i class="fas fa-step-backward"></i>
          </button>
          <button class="ppt-control-btn" id="playPauseBtn" title="Play/Pause">
            <i class="fas fa-play" id="playIcon"></i>
          </button>
          <button class="ppt-control-btn" id="nextSlideBtn" title="Next">
            <i class="fas fa-step-forward"></i>
          </button>
          <span class="ppt-time-display ms-2" id="timeDisplay">0:00 / 0:00</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="ppt-slide-counter" id="slideCounter">1 / 1</div>
          <div class="audio-wave" id="audioWave" style="display:none;">
            <span></span><span></span><span></span><span></span>
          </div>
          <div class="d-flex align-items-center gap-0" style="border:1px solid rgba(255,255,255,0.18);border-radius:6px;overflow:hidden;">
            <button class="ppt-control-btn ppt-fontsize-btn" id="fontSizeDownBtn" title="Decrease font size" style="border-radius:0;border-right:1px solid rgba(255,255,255,0.12);">A<sup style="font-size:0.6rem;">-</sup></button>
            <span class="ppt-fontscale-display" id="fontScaleDisplay">100%</span>
            <button class="ppt-control-btn ppt-fontsize-btn" id="fontSizeUpBtn" title="Increase font size" style="border-radius:0;border-left:1px solid rgba(255,255,255,0.12);">A<sup style="font-size:0.6rem;">+</sup></button>
          </div>
          <button class="ppt-control-btn ppt-fontsize-btn" id="fontSizeDefaultBtn" title="Set as default font size" style="font-size:0.75rem !important;padding:4px 8px !important;border:1px solid rgba(255,255,255,0.18);border-radius:6px;">
            <i class="fas fa-save" style="font-size:0.75rem;"></i>
          </button>
          <button class="ppt-control-btn ppt-speed-btn" id="speedBtn" title="Playback speed" style="font-size:0.75rem !important;padding:4px 8px !important;border:1px solid rgba(255,255,255,0.18);border-radius:6px;min-width:38px;text-align:center;">
            1x
          </button>
          <button class="ppt-control-btn" id="fullscreenBtn" title="Fullscreen">
            <i class="fas fa-expand"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <div id="pptError" style="display:none;" class="text-center py-5">
    <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
    <p class="text-muted" id="pptErrorMsg">Unable to load video.</p>
    <a href="/student/courses/<?php echo sanitize($courseId); ?>?lesson=<?php echo sanitize($lessonId); ?>" class="btn btn-primary">
      <i class="fas fa-arrow-left me-1"></i>Back to Lesson
    </a>
  </div>
</div>

<audio id="audioPlayer" preload="none"></audio>

<script>
var LESSON_ID = '<?php echo addslashes($lessonId); ?>';
var CONTENT_TYPE = '<?php echo $contentType; ?>';
var csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '<?php echo csrf_token(); ?>';
var PPT_LANGUAGES = <?php echo json_encode(array_values($pptLanguages)); ?>;
var BUILDER_VIDEO_LINKS = <?php echo json_encode($builderVideoLinks); ?>;
var STUDENT_PREF_LANG = '<?php echo addslashes($_SESSION['lang'] ?? 'en'); ?>';
function getAudioBase(langCode) {
  return CONTENT_TYPE === 'builder' ? '/uploads/builder_audio/' : '/uploads/ppt_audio/';
}

function getLangContentType(langCode) {
  return CONTENT_TYPE;
}

var ALL_LANGUAGES = [
  {code:'en', label:'English'}, {code:'hi', label:'\u0939\u093F\u0928\u094D\u0926\u0940 (Hindi)'},
  {code:'ta', label:'\u0BA4\u0BAE\u0BBF\u0BB4\u0BCD (Tamil)'}, {code:'te', label:'\u0C24\u0C46\u0C32\u0C41\u0C17\u0C41 (Telugu)'},
  {code:'bn', label:'\u09AC\u09BE\u0982\u09B2\u09BE (Bengali)'}, {code:'mr', label:'\u092E\u0930\u09BE\u0920\u0940 (Marathi)'},
  {code:'gu', label:'\u0A97\u0AC1\u0A9C\u0AB0\u0ABE\u0AA4\u0AC0 (Gujarati)'}, {code:'kn', label:'\u0C95\u0CA8\u0CCD\u0CA8\u0CA1 (Kannada)'},
  {code:'ml', label:'\u0D2E\u0D32\u0D2F\u0D3E\u0D33\u0D02 (Malayalam)'}, {code:'pa', label:'\u0A2A\u0A70\u0A1C\u0A3E\u0A2C\u0A40 (Punjabi)'},
  {code:'or', label:'\u0B13\u0B21\u0B3C\u0B3F\u0B06 (Odia)'}, {code:'as', label:'\u0985\u09B8\u09AE\u09C0\u09AF\u09BC\u09BE (Assamese)'},
  {code:'ur', label:'\u0627\u0631\u062F\u0648 (Urdu)'}, {code:'ne', label:'\u0928\u0947\u092A\u093E\u0932\u0940 (Nepali)'},
  {code:'si', label:'\u0DC3\u0DD2\u0D82\u0DC4\u0DBD (Sinhala)'}, {code:'ar', label:'\u0627\u0644\u0639\u0631\u0628\u064A\u0629 (Arabic)'},
  {code:'fr', label:'Fran\u00e7ais (French)'}, {code:'es', label:'Espa\u00f1ol (Spanish)'},
  {code:'de', label:'Deutsch (German)'}, {code:'zh', label:'\u4E2D\u6587 (Chinese)'}
];

function openLangRequestModal() {
  var modal = document.getElementById('langRequestModal');
  var dropdown = document.getElementById('requestLangDropdown');
  dropdown.innerHTML = '';
  var availableCodes = PPT_LANGUAGES;
  ALL_LANGUAGES.forEach(function(l) {
    if (availableCodes.indexOf(l.code) === -1) {
      var opt = document.createElement('option');
      opt.value = l.code;
      opt.textContent = l.label;
      dropdown.appendChild(opt);
    }
  });
  if (dropdown.options.length === 0) {
    var opt = document.createElement('option');
    opt.value = '';
    opt.textContent = 'All languages are already available';
    dropdown.appendChild(opt);
  }
  document.getElementById('requestLangMessage').value = '';
  document.getElementById('langRequestSuccess').style.display = 'none';
  document.getElementById('submitLangRequestBtn').disabled = false;
  modal.style.display = 'flex';
}

function closeLangRequestModal() {
  document.getElementById('langRequestModal').style.display = 'none';
}

function submitLangRequest() {
  var lang = document.getElementById('requestLangDropdown').value;
  var message = document.getElementById('requestLangMessage').value.trim();
  var btn = document.getElementById('submitLangRequestBtn');
  if (!lang) { return; }
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
  fetch('/api/lang_requests', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'submit', lesson_id: LESSON_ID, requested_lang: lang, message: message, csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) {
      document.getElementById('langRequestSuccess').style.display = 'block';
      btn.innerHTML = '<i class="fas fa-check me-2"></i>Submitted';
      setTimeout(function() { closeLangRequestModal(); }, 2000);
    } else {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Request';
      if (typeof toastr !== 'undefined') toastr.error(d.message || 'Failed to submit');
      else alert(d.message || 'Failed to submit');
    }
  }).catch(function(e) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Request';
    if (typeof toastr !== 'undefined') toastr.error('Error: ' + e.message);
  });
}

var VIDEO_LINK_LANGS = {};
var langGridBuilt = false;
function buildLangGrid() {
  if (langGridBuilt) return;
  langGridBuilt = true;
  VIDEO_LINK_LANGS = {};
  var viewSelect = document.getElementById('viewLangSelect');
  var audioSelect = document.getElementById('audioLangSelect');
  viewSelect.innerHTML = '';
  audioSelect.innerHTML = '';
  var langs = PPT_LANGUAGES.length > 0
    ? ALL_LANGUAGES.filter(function(l) { return PPT_LANGUAGES.indexOf(l.code) !== -1; })
    : [];

  if (CONTENT_TYPE === 'builder' && BUILDER_VIDEO_LINKS && typeof BUILDER_VIDEO_LINKS === 'object') {
    Object.keys(BUILDER_VIDEO_LINKS).forEach(function(code) {
      var url = BUILDER_VIDEO_LINKS[code];
      if (url) VIDEO_LINK_LANGS[code] = url;
    });
  }

  var hasAudio = langs.length > 0;
  var hasVideoLinks = Object.keys(VIDEO_LINK_LANGS).length > 0;

  if (!hasAudio && !hasVideoLinks) {
    var noOpt = document.createElement('option');
    noOpt.textContent = 'No languages available';
    noOpt.disabled = true;
    viewSelect.appendChild(noOpt);
    audioSelect.appendChild(noOpt.cloneNode(true));
    var startBtn = document.getElementById('startPresentationBtn');
    if (startBtn) startBtn.style.display = 'none';
    var dlBtn = document.getElementById('downloadVideoBtn');
    if (dlBtn) dlBtn.style.display = 'none';
    return;
  }

  var urlLang = (new URLSearchParams(window.location.search)).get('lang') || '';
  var validUrlLang = urlLang && (langs.some(function(l) { return l.code === urlLang; }) || VIDEO_LINK_LANGS[urlLang]);
  var prefLangAvailable = STUDENT_PREF_LANG && langs.some(function(l) { return l.code === STUDENT_PREF_LANG; });
  var defaultCode = validUrlLang ? urlLang : (prefLangAvailable ? STUDENT_PREF_LANG : (langs.length > 0 ? langs[0].code : Object.keys(VIDEO_LINK_LANGS)[0]));

  // Slide Language always includes English (original) even if not in PPT_LANGUAGES
  var viewLangs = langs.slice();
  var englishInfo = ALL_LANGUAGES.find(function(l) { return l.code === 'en'; });
  if (!viewLangs.some(function(l) { return l.code === 'en'; }) && englishInfo) {
    viewLangs.unshift(englishInfo);
  }

  viewLangs.forEach(function(l) {
    var vOpt = document.createElement('option');
    vOpt.value = l.code;
    vOpt.textContent = l.label;
    if (l.code === defaultCode) vOpt.selected = true;
    viewSelect.appendChild(vOpt);
  });

  langs.forEach(function(l) {
    var aOpt = document.createElement('option');
    aOpt.value = l.code;
    aOpt.textContent = l.label;
    if (l.code === defaultCode) aOpt.selected = true;
    audioSelect.appendChild(aOpt);
  });

  Object.keys(VIDEO_LINK_LANGS).forEach(function(code) {
    var lInfo = ALL_LANGUAGES.find(function(l) { return l.code === code; });
    var isAlsoAudio = PPT_LANGUAGES.indexOf(code) !== -1;

    if (!isAlsoAudio) {
      var label = (lInfo ? lInfo.label : code) + ' \u25b6 (Video)';
      var aOpt = document.createElement('option');
      aOpt.value = code;
      aOpt.textContent = label;
      if (code === defaultCode) aOpt.selected = true;
      audioSelect.appendChild(aOpt);

      if (!hasAudio) {
        var vOpt = document.createElement('option');
        vOpt.value = code;
        vOpt.textContent = lInfo ? lInfo.label : code;
        if (code === defaultCode) vOpt.selected = true;
        viewSelect.appendChild(vOpt);
      }
    }
  });

  selectedViewLang = defaultCode;
  selectedAudioLang = defaultCode;
  selectedLang = defaultCode;
  setTimeout(function() { updateSaveButton(); }, 0);
}

function showVideoLinkScreen(langCode, url) {
  document.getElementById('langScreen').style.display = 'none';
  var screen = document.getElementById('videoLinkScreen');
  screen.style.display = 'flex';

  var lInfo = ALL_LANGUAGES.find(function(l) { return l.code === langCode; });
  var lLabel = lInfo ? lInfo.label : langCode;
  document.getElementById('videoLinkLangLabel').textContent = lLabel;

  var player = document.getElementById('videoLinkPlayer');
  var iframeEl = document.getElementById('videoLinkIframe');
  var fallback = document.getElementById('videoLinkFallback');
  player.style.display = 'none';
  iframeEl.style.display = 'none';
  fallback.style.display = 'none';
  player.src = '';
  iframeEl.src = '';

  var embedUrl = null;
  var ytMatch = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
  if (ytMatch) {
    embedUrl = 'https://www.youtube.com/embed/' + ytMatch[1] + '?autoplay=1&rel=0';
  } else {
    var vmMatch = url.match(/vimeo\.com\/(\d+)/);
    if (vmMatch) embedUrl = 'https://player.vimeo.com/video/' + vmMatch[1] + '?autoplay=1';
  }

  if (embedUrl) {
    iframeEl.src = embedUrl;
    iframeEl.style.display = 'block';
  } else if (/\.(mp4|webm|ogg|mov)(\?|$)/i.test(url)) {
    player.src = url;
    player.style.display = 'block';
    player.play().catch(function() {});
  } else {
    document.getElementById('videoLinkFallbackAnchor').href = url;
    fallback.style.display = 'flex';
    fallback.style.flexDirection = 'column';
    fallback.style.alignItems = 'center';
  }
}

function closeVideoLinkScreen() {
  var screen = document.getElementById('videoLinkScreen');
  screen.style.display = 'none';
  var player = document.getElementById('videoLinkPlayer');
  player.pause();
  player.src = '';
  document.getElementById('videoLinkIframe').src = '';
  document.getElementById('langScreen').style.display = 'flex';
}

var slideImages = [];
var slideTexts = [];
var audioCache = {};
var currentSlide = 0;
var selectedLang = 'en';
var selectedViewLang = 'en';
var selectedAudioLang = 'en';
var isPlaying = false;
var autoPlayTimer = null;
var isAudioPlaying = false;
var activeImgSlot = 'A';
var prefetchingSlides = {};
var prefetchQueue = [];
var isPrefetching = false;
var slideDurations = [];
var totalElapsed = 0;
var progressAnimFrame = null;
var slideStartTime = 0;
var currentSlideDuration = 0;
var PRELOAD_COUNT = 5;
var PREFETCH_AHEAD = 5;
var DEFAULT_SLIDE_DURATION = 4;

var translatedTexts = [];
var hasTranslatedSlides = false;
var useHtmlSlides = false;
var isDownloading = false;
var htmlSlideOverlay = document.getElementById('htmlSlideOverlay');
var htmlSlideBgColors = [
  'linear-gradient(135deg, #0f2756 0%, #1a4b8c 100%)',
  'linear-gradient(135deg, #0a3320 0%, #126640 100%)',
  'linear-gradient(135deg, #2c1654 0%, #5b21b6 100%)',
  'linear-gradient(135deg, #0a2e40 0%, #0d5c80 100%)',
  'linear-gradient(135deg, #3b0a0a 0%, #7c1d1d 100%)',
  'linear-gradient(135deg, #1a2340 0%, #2d3f6e 100%)',
  'linear-gradient(135deg, #0f3310 0%, #1a6b20 100%)',
];

var wrapper = document.getElementById('slideshowWrapper');
var audioPlayer = document.getElementById('audioPlayer');
var slideImageA = document.getElementById('slideImageA');
var slideImageB = document.getElementById('slideImageB');
var slideCounter = document.getElementById('slideCounter');
var playIcon = document.getElementById('playIcon');
var prevBtn = document.getElementById('prevSlideBtn');
var nextBtn = document.getElementById('nextSlideBtn');
var playPauseBtn = document.getElementById('playPauseBtn');
var progressFill = document.getElementById('slideProgressFill');
var progressBuffer = document.getElementById('slideProgressBuffer');
var audioWave = document.getElementById('audioWave');
var bufferingOverlay = document.getElementById('bufferingOverlay');
var timeDisplay = document.getElementById('timeDisplay');
var subtitleBar = document.getElementById('subtitleBar');

document.getElementById('viewLangSelect').addEventListener('change', function() {
  selectedViewLang = this.value;
  updateSaveButton();
});

document.getElementById('audioLangSelect').addEventListener('change', function() {
  selectedAudioLang = this.value;
  selectedLang = this.value;
  updateSaveButton();
});

document.getElementById('startPresentationBtn').addEventListener('click', async function() {
  var videoUrl = VIDEO_LINK_LANGS[selectedAudioLang];
  var hasAudioForLang = PPT_LANGUAGES.indexOf(selectedAudioLang) !== -1;
  if (videoUrl && !hasAudioForLang) {
    showVideoLinkScreen(selectedAudioLang, videoUrl);
    return;
  }

  document.getElementById('langScreen').style.display = 'none';
  var prepScreen = document.getElementById('preparingScreen');
  prepScreen.style.display = 'flex';
  prepScreen.style.background = '#1a1a2e';
  if (slideImages.length > 0) {
    document.getElementById('preparingBgSlide').src = slideImages[0];
  }

  hasTranslatedSlides = false;
  useHtmlSlides = false;
  selectedLang = selectedAudioLang;

  if (CONTENT_TYPE === 'builder') {
    useHtmlSlides = true;
  }

  if (selectedViewLang && selectedViewLang !== 'en') {
    if (CONTENT_TYPE === 'builder') {
      // Builder slides have custom visual designs — always use HTML text overlay.
      // Fetch translated text and apply it on top of the original slide images.
      await fetchTranslations(selectedViewLang);
      if (translatedTexts.length > 0) {
        useHtmlSlides = true;
      }
    } else {
      // PPT type: Step 1 — check for pre-generated translated slide images
      try {
        var langImgRes = await fetch('/api/ppt?action=get-slide-images&lesson_id=' + encodeURIComponent(LESSON_ID) + '&lang=' + encodeURIComponent(selectedViewLang) + '&type=' + encodeURIComponent(CONTENT_TYPE));
        var langImgData = await langImgRes.json();
        if (langImgData.success && langImgData.data && langImgData.data.lang_matched && langImgData.data.images && langImgData.data.images.length > 0) {
          slideImages = langImgData.data.images;
          hasTranslatedSlides = true;
        }
      } catch(e) {}

      // PPT type: Step 2 — generate translated slide images server-side if not found
      if (!hasTranslatedSlides) {
        try {
          document.getElementById('preparingDetail').textContent = 'Translating slides to ' + selectedViewLang + '...';
          document.getElementById('preparingProgressFill').style.width = '20%';
          var genRes = await fetch('/api/ppt', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': (typeof csrfToken !== 'undefined' ? csrfToken : '')},
            body: JSON.stringify({action: 'generate-translated-slides', lesson_id: LESSON_ID, lang: selectedViewLang, type: CONTENT_TYPE})
          });
          var genData = await genRes.json();
          document.getElementById('preparingProgressFill').style.width = '80%';
          if (genData.success && genData.data && genData.data.images && genData.data.images.length > 0) {
            // Merge returned translated images with original English slideImages as fallback
            var transMap = {};
            genData.data.images.forEach(function(img) {
              var m = img.match(/slide-(\d+)\.png/i);
              if (m) transMap[parseInt(m[1])] = img + '?v=' + Date.now();
            });
            var merged = slideImages.map(function(engImg) {
              var m = engImg.match(/slide-(\d+)\.png/i);
              if (m && transMap[parseInt(m[1])]) return transMap[parseInt(m[1])];
              return engImg;
            });
            slideImages = merged.length > 0 ? merged : genData.data.images;
            hasTranslatedSlides = true;
          }
        } catch(e) {}
      }
    }
  }

  preloadAudioThenStart();
});

async function fetchTranslations(lang) {
  try {
    var res = await fetch('/api/ppt?action=translate-slides&lesson_id=' + encodeURIComponent(LESSON_ID) + '&lang=' + encodeURIComponent(lang) + '&type=' + encodeURIComponent(CONTENT_TYPE));
    var data = await res.json();
    if (data.success && data.data && data.data.translations) {
      translatedTexts = data.data.translations;
    }
  } catch(e) {}
}

function updateSubtitle(index) {
  subtitleBar.classList.remove('visible');
  subtitleBar.textContent = '';
}

function openOfflineDB() {
  return new Promise(function(resolve, reject) {
    var req = indexedDB.open('SafeCoreOffline', 2);
    req.onupgradeneeded = function(e) {
      var db = e.target.result;
      if (!db.objectStoreNames.contains('lessons')) {
        db.createObjectStore('lessons', { keyPath: 'id' });
      }
    };
    req.onsuccess = function(e) { resolve(e.target.result); };
    req.onerror = function(e) { reject(e.target.error); };
  });
}

async function fetchAsBlob(url) {
  var res = await fetch(url);
  return await res.blob();
}

async function checkOfflineStatus() {
  try {
    var db = await openOfflineDB();
    var tx = db.transaction('lessons', 'readonly');
    var store = tx.objectStore('lessons');
    var key = LESSON_ID + '_' + CONTENT_TYPE + '_' + (selectedViewLang || 'en') + '_' + (selectedAudioLang || selectedLang || 'en');
    return new Promise(function(resolve) {
      var req = store.get(key);
      req.onsuccess = function() {
        if (req.result) { resolve(true); return; }
        var oldKey = LESSON_ID + '_' + (selectedViewLang || 'en') + '_' + (selectedAudioLang || selectedLang || 'en');
        var req2 = store.get(oldKey);
        req2.onsuccess = function() { resolve(!!req2.result); };
        req2.onerror = function() { resolve(false); };
      };
      req.onerror = function() { resolve(false); };
    });
  } catch(e) { return false; }
}

async function updateSaveButton() {
  var btn = document.getElementById('downloadVideoBtn');
  var removeBtn = document.getElementById('removeOfflineBtn');
  if (!btn) return;
  var saved = await checkOfflineStatus();
  if (saved) {
    btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Saved Offline';
    btn.classList.add('offline-saved');
    if (removeBtn) removeBtn.style.display = 'inline-flex';
  } else {
    btn.innerHTML = '<i class="fas fa-cloud-download-alt me-2"></i>Save for Offline';
    btn.classList.remove('offline-saved');
    if (removeBtn) removeBtn.style.display = 'none';
  }
}

document.getElementById('downloadVideoBtn').addEventListener('click', async function() {
  if (isDownloading) return;

  var btn = this;
  var saved = await checkOfflineStatus();
  if (saved) {
    if (!confirm('This lesson is already saved offline. Save again?')) return;
  }

  isDownloading = true;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
  var progressDiv = document.getElementById('downloadProgress');
  var progressBar = document.getElementById('downloadProgressBar');
  var statusText = document.getElementById('downloadStatus');
  progressDiv.classList.add('active');

  statusText.textContent = 'Generating audio for all slides...';
  progressBar.style.width = '5%';

  try {
    var genRes = await fetch('/api/ppt', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ action: 'generate-all', lesson_id: LESSON_ID, lang: selectedLang, type: getLangContentType(selectedLang), csrf_token: csrfToken })
    });
    var genData = await genRes.json();

    if (!genData.success) {
      statusText.textContent = 'Error: ' + (genData.message || 'Failed to generate audio');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-cloud-download-alt me-2"></i>Save for Offline';
      isDownloading = false;
      return;
    }

    if (genData.data && genData.data.failed > 0) {
      var totalWithText = genData.data.total - (genData.data.results || []).filter(function(r) { return r.status === 'skipped'; }).length;
      if (genData.data.failed >= totalWithText) {
        var errDetail = genData.data.first_error || 'Unknown error';
        statusText.textContent = 'Audio generation failed: ' + errDetail;
        if (typeof toastr !== 'undefined') toastr.error(errDetail, 'Audio Error', {timeOut: 8000});
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-cloud-download-alt me-2"></i>Save for Offline';
        isDownloading = false;
        return;
      }
    }

    progressBar.style.width = '20%';
    statusText.textContent = 'Saving slide images...';

    var offlineSlides = [];
    var totalSlides = slideImages.length;

    for (var si = 0; si < totalSlides; si++) {
      var pct = 20 + Math.round((si / totalSlides) * 40);
      progressBar.style.width = pct + '%';
      statusText.textContent = 'Saving slide ' + (si + 1) + ' of ' + totalSlides + '...';
      try {
        var imgBlob = await fetchAsBlob(slideImages[si]);
        var slideEntry = {
          imageBlob: imgBlob,
          text: slideTexts[si] || {}
        };

        var audioBase = getAudioBase(selectedLang);
        var audioUrl = audioBase + LESSON_ID + '/' + selectedLang + '/slide_' + si + '.mp3';
        try {
          var audioBlob = await fetchAsBlob(audioUrl);
          if (audioBlob.size > 0 && audioBlob.type.indexOf('audio') !== -1) {
            slideEntry.audioBlob = audioBlob;
          }
        } catch(ae) {}

        offlineSlides.push(slideEntry);
      } catch(ie) {
        offlineSlides.push({ text: slideTexts[si] || {} });
      }
    }

    progressBar.style.width = '80%';
    statusText.textContent = 'Saving translations...';

    var offlineTranslations = [];
    var offlineViewLang = selectedViewLang || 'en';
    var offlineAudioLang = selectedAudioLang || selectedLang || 'en';
    if (offlineViewLang && offlineViewLang !== 'en') {
      try {
        var tRes = await fetch('/api/ppt?action=translate-slides&lesson_id=' + encodeURIComponent(LESSON_ID) + '&lang=' + encodeURIComponent(offlineViewLang) + '&type=' + encodeURIComponent(CONTENT_TYPE));
        var tData = await tRes.json();
        if (tData.success && tData.data && tData.data.translations) {
          offlineTranslations = tData.data.translations;
        }
      } catch(te) {}
    }

    progressBar.style.width = '90%';
    statusText.textContent = 'Saving to offline storage...';

    var offlineData = {
      id: LESSON_ID + '_' + CONTENT_TYPE + '_' + offlineViewLang + '_' + offlineAudioLang,
      lessonId: LESSON_ID,
      lang: offlineAudioLang,
      viewLang: offlineViewLang,
      audioLang: offlineAudioLang,
      contentType: CONTENT_TYPE,
      lessonTitle: document.querySelector('h4.fw-bold') ? document.querySelector('h4.fw-bold').textContent.trim() : 'Lesson',
      slides: offlineSlides,
      translations: offlineTranslations,
      savedAt: new Date().toISOString(),
      totalSlides: totalSlides
    };

    var db = await openOfflineDB();
    var tx = db.transaction('lessons', 'readwrite');
    var store = tx.objectStore('lessons');
    store.put(offlineData);
    await new Promise(function(resolve, reject) {
      tx.oncomplete = resolve;
      tx.onerror = function() { reject(tx.error); };
    });

    progressBar.style.width = '100%';
    statusText.textContent = 'Saved! Available offline now.';
    btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Saved Offline';
    btn.classList.add('offline-saved');

    if (typeof toastr !== 'undefined') {
      toastr.success('Lesson saved for offline viewing', 'Offline Ready');
    }

    setTimeout(function() {
      btn.disabled = false;
      progressDiv.classList.remove('active');
      isDownloading = false;
    }, 2000);

  } catch (e) {
    statusText.textContent = 'Error: ' + e.message;
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-cloud-download-alt me-2"></i>Save for Offline';
    isDownloading = false;
  }
});

document.getElementById('removeOfflineBtn').addEventListener('click', async function() {
  var removeBtn = this;
  if (!confirm('Remove this lesson from offline storage?')) return;
  try {
    var db = await openOfflineDB();
    var key = LESSON_ID + '_' + CONTENT_TYPE + '_' + (selectedViewLang || 'en') + '_' + (selectedAudioLang || selectedLang || 'en');
    var tx = db.transaction('lessons', 'readwrite');
    var store = tx.objectStore('lessons');
    store.delete(key);
    var oldKey = LESSON_ID + '_' + (selectedViewLang || 'en') + '_' + (selectedAudioLang || selectedLang || 'en');
    store.delete(oldKey);
    await new Promise(function(resolve, reject) {
      tx.oncomplete = resolve;
      tx.onerror = function() { reject(tx.error); };
    });
    if (typeof toastr !== 'undefined') {
      toastr.info('Lesson removed from offline storage', 'Offline Removed');
    }
    updateSaveButton();
  } catch(e) {
    if (typeof toastr !== 'undefined') {
      toastr.error('Failed to remove: ' + e.message, 'Error');
    }
  }
});

updateSaveButton();

function allFirstSlidesAreCached() {
  var cached = audioCache[selectedLang] || [];
  var count = 0;
  for (var i = 0; i < slideTexts.length && count < PRELOAD_COUNT; i++) {
    if (slideTexts[i] && slideTexts[i].text && slideTexts[i].text.trim()) {
      if (cached.indexOf(i) === -1) return false;
      count++;
    }
  }
  return true;
}

async function preloadAudioThenStart() {
  if (!slideTexts || slideTexts.length === 0 || slideImages.length === 0) {
    document.getElementById('preparingText').textContent = 'Starting...';
    document.getElementById('preparingProgressFill').style.width = '100%';
    document.getElementById('preparingDetail').textContent = '';
    setTimeout(finishPreloading, 300);
    return;
  }

  if (allFirstSlidesAreCached()) {
    document.getElementById('preparingText').textContent = 'Starting...';
    document.getElementById('preparingProgressFill').style.width = '100%';
    document.getElementById('preparingDetail').textContent = 'Audio ready';
    setTimeout(finishPreloading, 300);
    return;
  }

  var slidesToPreload = [];
  var maxSlides = Math.min(slideTexts.length, slideImages.length);
  for (var i = 0; i < maxSlides && slidesToPreload.length < PRELOAD_COUNT; i++) {
    if (slideTexts[i] && slideTexts[i].text && slideTexts[i].text.trim()) {
      slidesToPreload.push(i);
    }
  }

  if (slidesToPreload.length === 0) {
    document.getElementById('preparingText').textContent = 'Starting...';
    document.getElementById('preparingProgressFill').style.width = '100%';
    document.getElementById('preparingDetail').textContent = '';
    setTimeout(finishPreloading, 300);
    return;
  }

  var total = slidesToPreload.length;
  var completed = 0;
  var preloadFailed = 0;
  var firstPreloadError = '';

  document.getElementById('preparingDetail').textContent = 'Preparing slide 1 of ' + total + '...';
  document.getElementById('preparingProgressFill').style.width = '0%';

  for (var s = 0; s < slidesToPreload.length; s++) {
    var slideIdx = slidesToPreload[s];
    var cached = audioCache[selectedLang] || [];
    if (cached.indexOf(slideIdx) !== -1) {
      completed++;
      document.getElementById('preparingDetail').textContent = completed < total
        ? 'Preparing slide ' + (completed + 1) + ' of ' + total + '...'
        : 'All slides ready!';
      document.getElementById('preparingProgressFill').style.width = (completed / total * 100) + '%';
      continue;
    }

    try {
      var res = await fetch('/api/ppt', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
          action: 'generate-audio',
          lesson_id: LESSON_ID,
          slide_index: slideIdx,
          lang: selectedLang,
          type: getLangContentType(selectedLang),
          csrf_token: csrfToken
        })
      });
      var data = await res.json();
      if (data.success && data.data && data.data.audio_url) {
        if (!audioCache[selectedLang]) audioCache[selectedLang] = [];
        if (audioCache[selectedLang].indexOf(slideIdx) === -1) audioCache[selectedLang].push(slideIdx);
      } else {
        preloadFailed++;
        if (!firstPreloadError && data.message) firstPreloadError = data.message;
      }
    } catch (e) {
      preloadFailed++;
      if (!firstPreloadError) firstPreloadError = 'Connection error';
    }
    completed++;
    var detailText = completed < total
      ? 'Preparing slide ' + (completed + 1) + ' of ' + total + '...'
      : 'All slides ready!';
    if (preloadFailed > 0) {
      detailText += ' (' + preloadFailed + ' failed)';
    }
    document.getElementById('preparingDetail').textContent = detailText;
    document.getElementById('preparingProgressFill').style.width = (completed / total * 100) + '%';
  }

  if (preloadFailed > 0 && preloadFailed >= total) {
    var errNote = firstPreloadError || 'Audio generation failed';
    document.getElementById('preparingText').textContent = 'Audio Error';
    document.getElementById('preparingDetail').textContent = errNote;
    document.getElementById('preparingProgressFill').style.width = '100%';
    document.getElementById('preparingProgressFill').style.background = '#e74a3b';
    setTimeout(finishPreloading, 2000);
    return;
  }

  finishPreloading();
}

function finishPreloading() {
  document.getElementById('preparingScreen').style.display = 'none';
  document.getElementById('slideContainer').style.display = 'block';
  document.getElementById('controlsOverlay').style.display = 'block';
  wrapper.classList.add('controls-visible');
  startPresentation();
  showControls();
}

var offlineData = null;
var isOfflineMode = false;

async function tryLoadOffline() {
  try {
    var db = await openOfflineDB();
    var tx = db.transaction('lessons', 'readonly');
    var store = tx.objectStore('lessons');
    return new Promise(function(resolve) {
      var cursor = store.openCursor();
      var allForLesson = [];
      cursor.onsuccess = function(e) {
        var c = e.target.result;
        if (c) {
          if (c.value.lessonId === LESSON_ID) allForLesson.push(c.value);
          c.continue();
        } else {
          if (allForLesson.length === 0) { resolve(null); return; }
          var urlLang = (new URLSearchParams(window.location.search)).get('lang') || '';
          var match = null;
          if (urlLang) {
            match = allForLesson.find(function(r) { return r.lang === urlLang; });
          }
          if (!match) match = allForLesson[0];
          resolve(match);
        }
      };
      cursor.onerror = function() { resolve(null); };
    });
  } catch(e) { return null; }
}

function blobToUrl(blob) {
  return URL.createObjectURL(blob);
}

async function loadPresentation() {
  try {
    var res = await fetch('/api/ppt?action=get-slide-images&lesson_id=' + encodeURIComponent(LESSON_ID) + '&type=' + encodeURIComponent(CONTENT_TYPE));
    if (!res.ok) throw new Error('Server returned ' + res.status);
    var data = await res.json();
    if (data.success && data.data.images.length > 0) {
      var cacheBust = '?v=' + Date.now();
      slideImages = data.data.images.map(function(u) { return u + cacheBust; });
      slideTexts = data.data.slides || [];
      audioCache = data.data.cached_audio || {};

      buildLangGrid();

      slideDurations = [];
      for (var i = 0; i < slideImages.length; i++) {
        slideDurations.push(DEFAULT_SLIDE_DURATION);
      }

      var preloadCount = 0;
      var totalToPreload = Math.min(PRELOAD_COUNT, slideImages.length);
      slideImages.slice(0, totalToPreload).forEach(function(src) {
        var img = new Image();
        img.onload = img.onerror = function() {
          preloadCount++;
          if (preloadCount >= totalToPreload) {
            document.getElementById('loadingScreen').style.display = 'none';
            document.getElementById('langScreen').style.display = 'flex';
          }
        };
        img.src = src;
      });
    } else {
      showError(data.message || 'No slide images found. Please ask your instructor to re-upload the file.');
    }
  } catch (err) {
    var saved = await tryLoadOffline();
    if (saved && saved.slides && saved.slides.length > 0) {
      isOfflineMode = true;
      offlineData = saved;
      slideImages = [];
      slideTexts = [];
      for (var oi = 0; oi < saved.slides.length; oi++) {
        var sl = saved.slides[oi];
        if (sl.imageBlob) {
          slideImages.push(blobToUrl(sl.imageBlob));
        }
        slideTexts.push(sl.text || {});
      }
      if (saved.translations && saved.translations.length > 0) {
        translatedTexts = saved.translations;
        useHtmlSlides = true;
      }
      selectedLang = saved.lang || 'en';
      slideDurations = [];
      for (var di = 0; di < slideImages.length; di++) {
        slideDurations.push(DEFAULT_SLIDE_DURATION);
      }
      document.getElementById('loadingScreen').style.display = 'none';
      document.getElementById('langScreen').style.display = 'none';
      document.getElementById('slideContainer').style.display = 'block';
      document.getElementById('controlsOverlay').style.display = 'block';
      startPresentation();
      showControls();
      if (typeof toastr !== 'undefined') {
        toastr.info('Playing from offline storage', 'Offline Mode');
      }
    } else {
      showError('You are offline. Save this lesson for offline viewing first.');
    }
  }
}

function showError(msg) {
  document.getElementById('loadingScreen').style.display = 'none';
  document.getElementById('langScreen').style.display = 'none';
  document.getElementById('slideshowWrapper').style.display = 'none';
  document.getElementById('pptError').style.display = 'block';
  document.getElementById('pptErrorMsg').textContent = msg;
}

function startPresentation() {
  showSlide(0, true);
  isPlaying = true;
  playIcon.className = 'fas fa-pause';
  totalElapsed = 0;
  updateTimeDisplay();
  playCurrentSlideAudio();
}

function preloadSlideImage(index) {
  if (index < 0 || index >= slideImages.length) return;
  var img = new Image();
  img.src = slideImages[index];
}

function translateSlideContent(el, slideIdx) {
  var lang = (selectedViewLang && selectedViewLang !== 'en') ? selectedViewLang : ((typeof getCurrentLang === 'function') ? getCurrentLang() : (localStorage.getItem('sc_lang') || 'en'));
  if (lang === 'en' || !el) return;

  var items = [];
  var hasTTS = translatedTexts && translatedTexts.length > slideIdx && translatedTexts[slideIdx] && translatedTexts[slideIdx].trim();

  if (!hasTTS) {
    var titleEl = el.querySelector('.html-slide-title');
    if (titleEl) {
      var tt = titleEl.textContent.trim();
      if (tt.length >= 2) items.push({el: titleEl, text: tt});
    }
  }

  el.querySelectorAll('.html-slide-bullets li').forEach(function(li) {
    var t = li.textContent.trim();
    if (t.length >= 2) items.push({el: li, text: t});
  });

  if (!hasTTS) {
    var bodyEl = el.querySelector('.html-slide-body');
    if (bodyEl) {
      var bt = bodyEl.textContent.trim();
      if (bt.length >= 2) items.push({el: bodyEl, text: bt});
    }
  }

  if (!items.length) return;

  var texts = items.map(function(i) { return i.text; });
  fetch('/api/translate', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({texts: texts, sl: 'en', tl: lang})
  }).then(function(r) { return r.json(); }).then(function(data) {
    if (!data.translations) return;
    items.forEach(function(item, i) {
      var trans = data.translations[i];
      if (trans && trans !== item.text) {
        item.el.textContent = trans;
      }
    });
  }).catch(function(e) { console.warn('Slide translation error:', e); });
}

function renderHtmlSlide(index) {
  var slideData = (slideTexts && slideTexts[index]) ? slideTexts[index] : null;
  var text = '';
  if (translatedTexts && translatedTexts.length > index && translatedTexts[index] && translatedTexts[index].trim()) {
    text = translatedTexts[index];
  } else if (slideData && slideData.text) {
    text = slideData.text;
  }

  var title = '';
  var bodyLines = [];

  if (CONTENT_TYPE === 'builder' && slideData) {
    title = (slideData.title || '').trim();
    var descText = (slideData.description || '').trim();
    // Apply pre-fetched translations (from fetchTranslations) to title and description
    if (translatedTexts && translatedTexts.length > index && translatedTexts[index] && translatedTexts[index].trim()) {
      var tParts = translatedTexts[index].split('\n');
      if (tParts[0] && tParts[0].trim()) title = tParts[0].trim();
      if (tParts.length > 1) {
        var tDesc = tParts.slice(1).join('\n').trim();
        if (tDesc) descText = tDesc;
      }
    }
    var descIsHtml = descText && /<[a-z][\s\S]*>/i.test(descText);
    if (descText && !descIsHtml) {
      bodyLines = descText.split('\n').map(function(l) { return l.trim(); }).filter(function(l) { return l !== ''; });
    } else if (descIsHtml) {
      bodyLines = [descText]; /* rendered as raw HTML below */
    }
    var hasBulletsCheck = Array.isArray(slideData.bullets) && slideData.bullets.some(function(b) { return b && b.trim(); });
    if (!title && bodyLines.length === 0 && !hasBulletsCheck) {
      htmlSlideOverlay.style.display = 'none';
      slideImageA.src = slideImages[index] || '';
      slideImageA.className = 'slide-visible';
      slideImageB.className = 'slide-hidden';
      return;
    }
  } else {
    if (!text.trim()) {
      htmlSlideOverlay.style.display = 'none';
      slideImageA.src = slideImages[index] || '';
      slideImageA.className = 'slide-visible';
      slideImageB.className = 'slide-hidden';
      return;
    }
    var lines = text.split('\n');
    var foundTitle = false;
    for (var li = 0; li < lines.length; li++) {
      var line = lines[li].trim();
      if (!line) {
        if (foundTitle) bodyLines.push('');
        continue;
      }
      if (!foundTitle) {
        title = line;
        foundTitle = true;
      } else {
        bodyLines.push(line);
      }
    }
  }

  var bg = htmlSlideBgColors[index % htmlSlideBgColors.length];
  var slideTitleColor = '#ffffff';
  var slideBulletColor = '#fbbf24';
  var slideListStyle = 'bullet';
  var slideBgIsLight = false;
  if (slideTexts && slideTexts[index]) {
    var sd = slideTexts[index];
    if (sd.bg_color) {
      var c = sd.bg_color;
      bg = 'linear-gradient(135deg, ' + c + ' 0%, ' + adjustColor(c, +35) + ' 100%)';
      var r = parseInt(c.substr(1,2),16), g = parseInt(c.substr(3,2),16), b = parseInt(c.substr(5,2),16);
      var lum = (0.299*r + 0.587*g + 0.114*b) / 255;
      slideBgIsLight = lum > 0.55;
    }
    if (sd.title_color) {
      slideTitleColor = sd.title_color;
    } else if (slideBgIsLight) {
      slideTitleColor = '#1a1a2e';
    }
    if (sd.bullet_color) slideBulletColor = sd.bullet_color;
    else if (slideBgIsLight) slideBulletColor = '#6366f1';
    if (sd.list_style) slideListStyle = sd.list_style;
  }
  var bulletListClass = 'html-slide-bullets';
  if (slideListStyle !== 'bullet') bulletListClass += ' ls-' + slideListStyle;

  if (CONTENT_TYPE === 'ppt') {
    var html = '<div class="ppt-caption-panel">';
    if (title) {
      html += '<div class="ppt-caption-title">' + escapeHtml(title) + '</div>';
    }
    if (bodyLines.length > 0) {
      html += '<div class="ppt-caption-body">' + escapeHtml(bodyLines.join('\n')) + '</div>';
    }
    html += '</div>';
  } else {
    var slideImg = (slideTexts && slideTexts[index]) ? (slideTexts[index].image || '') : '';
    var hasImage = slideImg && slideImg.trim().length > 0;
    var rawBullets = (slideTexts && slideTexts[index] && Array.isArray(slideTexts[index].bullets)) ? slideTexts[index].bullets : [];
    var slideBullets = rawBullets.filter(function(b) { return b && b.trim().length > 0; });
    var hasBullets = slideBullets.length > 0;

    if (hasImage) {
      var html = '<div class="html-slide-num">Slide ' + (index + 1) + '</div>';
      if (title) {
        html += '<div class="html-slide-title">' + escapeHtml(title) + '</div>';
        html += '<hr class="html-slide-divider">';
      }
      var hasTextContent = hasBullets || bodyLines.length > 0;
      if (hasTextContent) {
        html += '<div class="html-slide-split">';
        html += '<div class="html-slide-text-col">';
        if (hasBullets) {
          html += '<ul class="' + bulletListClass + '">';
          slideBullets.forEach(function(b) {
            html += '<li>' + escapeHtml(b) + '</li>';
          });
          html += '</ul>';
        } else {
          html += '<div class="html-slide-body slide-rich-body">' + (descIsHtml ? bodyLines[0] : escapeHtml(bodyLines.join('\n'))) + '</div>';
        }
        html += '</div>';
        html += '<div class="html-slide-img-col">';
        html += '<img src="' + escapeHtml(slideImg) + '" alt="Slide image" class="html-slide-uploaded-img">';
        html += '</div>';
        html += '</div>';
      } else {
        html += '<img src="' + escapeHtml(slideImg) + '" alt="Slide image" class="html-slide-full-img">';
      }
    } else {
      var html = '<div class="html-slide-num">Slide ' + (index + 1) + '</div>';
      if (title) {
        html += '<div class="html-slide-title">' + escapeHtml(title) + '</div>';
        html += '<hr class="html-slide-divider">';
      }
      if (hasBullets) {
        html += '<ul class="' + bulletListClass + '">';
        slideBullets.forEach(function(b) {
          html += '<li>' + escapeHtml(b) + '</li>';
        });
        html += '</ul>';
      } else if (bodyLines.length > 0) {
        html += '<div class="html-slide-body slide-rich-body">' + (descIsHtml ? bodyLines[0] : escapeHtml(bodyLines.join('\n'))) + '</div>';
      }
    }
  }

  htmlSlideOverlay.innerHTML = html;
  translateSlideContent(htmlSlideOverlay, index);
  if (CONTENT_TYPE === 'ppt') {
    htmlSlideOverlay.style.background = 'transparent';
    htmlSlideOverlay.style.justifyContent = 'flex-end';
    htmlSlideOverlay.style.padding = '0';
  } else {
    htmlSlideOverlay.style.background = bg;
    htmlSlideOverlay.style.justifyContent = 'flex-start';
    htmlSlideOverlay.style.padding = '4% 4%';
    htmlSlideOverlay.style.setProperty('--slide-title-color', slideTitleColor);
    htmlSlideOverlay.style.setProperty('--slide-bullet-color', slideBulletColor);
    if (slideBgIsLight) {
      htmlSlideOverlay.style.setProperty('--slide-body-text-color', '#1a1a2e');
      htmlSlideOverlay.style.setProperty('--slide-num-color', 'rgba(60,60,80,0.55)');
    } else {
      htmlSlideOverlay.style.setProperty('--slide-body-text-color', 'rgba(225,235,250,0.95)');
      htmlSlideOverlay.style.setProperty('--slide-num-color', 'rgba(180,195,220,0.7)');
    }
  }
  htmlSlideOverlay.style.display = 'flex';
  if (typeof applyFontScale === 'function') applyFontScale();
}

function escapeHtml(str) {
  var div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

function adjustColor(hex, amount) {
  hex = hex.replace('#', '');
  var r = Math.max(0, Math.min(255, parseInt(hex.substring(0,2), 16) + amount));
  var g = Math.max(0, Math.min(255, parseInt(hex.substring(2,4), 16) + amount));
  var b = Math.max(0, Math.min(255, parseInt(hex.substring(4,6), 16) + amount));
  return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
}

function showSlide(index, immediate) {
  if (index < 0 || index >= slideImages.length) return;
  clearAutoAdvance();
  stopProgressAnimation();
  currentSlide = index;

  for (var p = 1; p <= PREFETCH_AHEAD; p++) {
    preloadSlideImage(index + p);
  }

  if (useHtmlSlides) {
    if (CONTENT_TYPE === 'ppt') {
      htmlSlideOverlay.style.display = 'none';
      slideImageA.src = slideImages[index];
      slideImageA.className = 'slide-visible';
      slideImageB.className = 'slide-hidden';
      activeImgSlot = 'A';
    } else {
      slideImageA.className = 'slide-hidden';
      slideImageB.className = 'slide-hidden';
      renderHtmlSlide(index);
    }
  } else {
    htmlSlideOverlay.style.display = 'none';
    if (immediate) {
      slideImageA.src = slideImages[index];
      slideImageA.className = 'slide-visible';
      slideImageB.className = 'slide-hidden';
      activeImgSlot = 'A';
    } else {
      var currentImg = activeImgSlot === 'A' ? slideImageA : slideImageB;
      var nextImg = activeImgSlot === 'A' ? slideImageB : slideImageA;

      nextImg.src = slideImages[index];
      nextImg.className = 'slide-visible';
      currentImg.className = 'slide-hidden';
      activeImgSlot = activeImgSlot === 'A' ? 'B' : 'A';
    }
  }

  slideCounter.textContent = (index + 1) + ' / ' + slideImages.length;
  prevBtn.disabled = index === 0;
  nextBtn.disabled = index === slideImages.length - 1;

  updateSubtitle(index);
  updateBufferBar();
  hideBuffering();
}

function updateBufferBar() {
  var cached = audioCache[selectedLang] || [];
  var buffered = 0;
  for (var i = 0; i < slideImages.length; i++) {
    var hasText = slideTexts[i] && slideTexts[i].text && slideTexts[i].text.trim();
    if (!hasText || cached.indexOf(i) !== -1) {
      buffered++;
    } else {
      break;
    }
  }
  progressBuffer.style.width = (buffered / slideImages.length * 100) + '%';
}

function showBuffering() {
  bufferingOverlay.style.display = 'flex';
}

function hideBuffering() {
  bufferingOverlay.style.display = 'none';
}

function clearAutoAdvance() {
  if (autoPlayTimer) {
    clearTimeout(autoPlayTimer);
    autoPlayTimer = null;
  }
}

function formatTime(sec) {
  var m = Math.floor(sec / 60);
  var s = Math.floor(sec % 60);
  return m + ':' + (s < 10 ? '0' : '') + s;
}

function getEstimatedTotalDuration() {
  var total = 0;
  for (var i = 0; i < slideDurations.length; i++) {
    total += slideDurations[i];
  }
  return total;
}

function getElapsedBeforeSlide(index) {
  var t = 0;
  for (var i = 0; i < index && i < slideDurations.length; i++) {
    t += slideDurations[i];
  }
  return t;
}

function updateTimeDisplay() {
  var totalDur = getEstimatedTotalDuration();
  timeDisplay.textContent = formatTime(totalElapsed) + ' / ' + formatTime(totalDur);
}

function startProgressAnimation(duration) {
  stopProgressAnimation();
  currentSlideDuration = duration;
  slideStartTime = performance.now();

  var slideBaseProgress = getElapsedBeforeSlide(currentSlide);
  var totalDur = getEstimatedTotalDuration();

  function animate() {
    if (!isPlaying) return;
    var now = performance.now();
    var elapsed = (now - slideStartTime) / 1000;
    var fraction = Math.min(elapsed / duration, 1);
    var overallProgress = (slideBaseProgress + fraction * duration) / totalDur;
    progressFill.style.width = (overallProgress * 100) + '%';

    totalElapsed = slideBaseProgress + elapsed;
    updateTimeDisplay();

    if (fraction < 1) {
      progressAnimFrame = requestAnimationFrame(animate);
    }
  }
  progressAnimFrame = requestAnimationFrame(animate);
}

function stopProgressAnimation() {
  if (progressAnimFrame) {
    cancelAnimationFrame(progressAnimFrame);
    progressAnimFrame = null;
  }
}

function scheduleNextSlide() {
  clearAutoAdvance();
  if (!isPlaying) return;
  if (currentSlide >= slideImages.length - 1) {
    isPlaying = false;
    playIcon.className = 'fas fa-play';
    totalElapsed = getEstimatedTotalDuration();
    updateTimeDisplay();
    progressFill.style.width = '100%';
    audioWave.style.display = 'none';
    showControls();
    return;
  }
  showSlide(currentSlide + 1, false);
  playCurrentSlideAudio();
}

function enqueuePrefetch(fromSlide) {
  for (var i = fromSlide + 1; i <= Math.min(fromSlide + PREFETCH_AHEAD, slideTexts.length - 1); i++) {
    var key = selectedLang + '_' + i;
    if (prefetchingSlides[key]) continue;
    var cached = audioCache[selectedLang] || [];
    if (cached.indexOf(i) !== -1) continue;
    var sd = slideTexts[i];
    if (!sd || !sd.text || !sd.text.trim()) continue;

    var alreadyQueued = false;
    for (var q = 0; q < prefetchQueue.length; q++) {
      if (prefetchQueue[q] === i) { alreadyQueued = true; break; }
    }
    if (!alreadyQueued) {
      prefetchQueue.push(i);
    }
  }
  processPrefetchQueue();
}

function processPrefetchQueue() {
  if (isPrefetching) return;
  if (prefetchQueue.length === 0) return;

  var idx = prefetchQueue.shift();
  var cached = audioCache[selectedLang] || [];
  if (cached.indexOf(idx) !== -1) {
    processPrefetchQueue();
    return;
  }

  var key = selectedLang + '_' + idx;
  prefetchingSlides[key] = true;
  isPrefetching = true;

  fetch('/api/ppt', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
      action: 'generate-audio',
      lesson_id: LESSON_ID,
      slide_index: idx,
      lang: selectedLang,
      type: getLangContentType(selectedLang),
      csrf_token: csrfToken
    })
  }).then(function(res) { return res.json(); })
    .then(function(data) {
      if (data.success && data.data && data.data.audio_url) {
        if (!audioCache[selectedLang]) audioCache[selectedLang] = [];
        if (audioCache[selectedLang].indexOf(idx) === -1) audioCache[selectedLang].push(idx);
        updateBufferBar();
      }
    })
    .catch(function() {})
    .finally(function() {
      delete prefetchingSlides[key];
      isPrefetching = false;
      processPrefetchQueue();
    });
}

async function playCurrentSlideAudio() {
  if (!isPlaying) return;

  audioPlayer.pause();
  audioPlayer.src = '';
  isAudioPlaying = false;

  if (!isOfflineMode) enqueuePrefetch(currentSlide);

  var slideIndex = currentSlide;
  var slideData = slideTexts[slideIndex];
  var text = slideData ? slideData.text : '';

  if (isOfflineMode && offlineData && offlineData.slides[slideIndex] && offlineData.slides[slideIndex].audioBlob) {
    var offAudioUrl = blobToUrl(offlineData.slides[slideIndex].audioBlob);
    audioPlayer.src = offAudioUrl;
    audioPlayer.load();
    audioWave.style.display = 'inline-flex';
    isAudioPlaying = true;
    audioPlayer.play().catch(function() {});
    return;
  }

  if (!text || !text.trim()) {
    audioWave.style.display = 'none';
    slideDurations[slideIndex] = DEFAULT_SLIDE_DURATION;
    startProgressAnimation(DEFAULT_SLIDE_DURATION);
    autoPlayTimer = setTimeout(function() {
      if (isPlaying && currentSlide === slideIndex) {
        if (currentSlide < slideImages.length - 1) {
          showSlide(currentSlide + 1, false);
          playCurrentSlideAudio();
        } else {
          isPlaying = false;
          playIcon.className = 'fas fa-play';
          totalElapsed = getEstimatedTotalDuration();
          updateTimeDisplay();
          progressFill.style.width = '100%';
        }
      }
    }, DEFAULT_SLIDE_DURATION * 1000);
    return;
  }

  if (isOfflineMode) {
    audioWave.style.display = 'none';
    slideDurations[slideIndex] = DEFAULT_SLIDE_DURATION;
    startProgressAnimation(DEFAULT_SLIDE_DURATION);
    autoPlayTimer = setTimeout(function() {
      if (isPlaying && currentSlide === slideIndex) {
        scheduleNextSlide();
      }
    }, DEFAULT_SLIDE_DURATION * 1000);
    return;
  }

  var cached = audioCache[selectedLang] || [];
  if (cached.indexOf(slideIndex) !== -1) {
    var url = '/api/ppt?action=get-audio&lesson_id=' + encodeURIComponent(LESSON_ID) +
              '&slide_index=' + slideIndex + '&lang=' + encodeURIComponent(selectedLang) +
              '&type=' + encodeURIComponent(getLangContentType(selectedLang));
    audioPlayer.src = url;
    audioPlayer.load();
    audioWave.style.display = 'inline-flex';
    isAudioPlaying = true;
    audioPlayer.play().catch(function() {});
    return;
  }

  showBuffering();

  try {
    var res = await fetch('/api/ppt', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        action: 'generate-audio',
        lesson_id: LESSON_ID,
        slide_index: slideIndex,
        lang: selectedLang,
        type: getLangContentType(selectedLang),
        csrf_token: csrfToken
      })
    });
    var data = await res.json();

    if (currentSlide !== slideIndex || !isPlaying) return;

    hideBuffering();

    if (data.success && data.data && data.data.audio_url) {
      if (!audioCache[selectedLang]) audioCache[selectedLang] = [];
      if (audioCache[selectedLang].indexOf(slideIndex) === -1) audioCache[selectedLang].push(slideIndex);
      updateBufferBar();

      audioPlayer.src = data.data.audio_url;
      audioPlayer.load();
      audioWave.style.display = 'inline-flex';
      isAudioPlaying = true;
      audioPlayer.play().catch(function() {});
    } else {
      var errMsg = data.message || 'Audio unavailable';
      if (typeof toastr !== 'undefined') toastr.warning('Slide ' + (slideIndex + 1) + ': ' + errMsg);
      slideDurations[slideIndex] = DEFAULT_SLIDE_DURATION;
      startProgressAnimation(DEFAULT_SLIDE_DURATION);
      autoPlayTimer = setTimeout(function() {
        if (isPlaying && currentSlide === slideIndex) {
          scheduleNextSlide();
        }
      }, DEFAULT_SLIDE_DURATION * 1000);
    }
  } catch (err) {
    if (currentSlide === slideIndex && isPlaying) {
      hideBuffering();
      if (typeof toastr !== 'undefined') toastr.warning('Slide ' + (slideIndex + 1) + ': Connection error');
      slideDurations[slideIndex] = DEFAULT_SLIDE_DURATION;
      startProgressAnimation(DEFAULT_SLIDE_DURATION);
      autoPlayTimer = setTimeout(function() {
        scheduleNextSlide();
      }, DEFAULT_SLIDE_DURATION * 1000);
    }
  }
}

audioPlayer.addEventListener('loadedmetadata', function() {
  if (audioPlayer.duration && isFinite(audioPlayer.duration)) {
    slideDurations[currentSlide] = audioPlayer.duration;
    startProgressAnimation(audioPlayer.duration);
    updateTimeDisplay();
  }
});

audioPlayer.addEventListener('ended', function() {
  isAudioPlaying = false;
  audioWave.style.display = 'none';
  stopProgressAnimation();
  scheduleNextSlide();
});

audioPlayer.addEventListener('error', function() {
  isAudioPlaying = false;
  audioWave.style.display = 'none';
  stopProgressAnimation();
  if (typeof toastr !== 'undefined') toastr.warning('Slide ' + (currentSlide + 1) + ': Audio playback error', '', {timeOut: 3000});
  if (isPlaying) {
    slideDurations[currentSlide] = DEFAULT_SLIDE_DURATION;
    startProgressAnimation(DEFAULT_SLIDE_DURATION);
    autoPlayTimer = setTimeout(function() {
      scheduleNextSlide();
    }, DEFAULT_SLIDE_DURATION * 1000);
  }
});

var pausedWithAudio = false;
var pausedNoAudioRemaining = 0;

playPauseBtn.addEventListener('click', function() {
  if (isPlaying) {
    isPlaying = false;
    playIcon.className = 'fas fa-play';
    pausedWithAudio = false;
    pausedNoAudioRemaining = 0;
    if (audioPlayer.src && !audioPlayer.paused && !audioPlayer.ended) {
      pausedWithAudio = true;
      audioPlayer.pause();
    } else if (autoPlayTimer) {
      var elapsed = (performance.now() - slideStartTime) / 1000;
      pausedNoAudioRemaining = Math.max(0, currentSlideDuration - elapsed);
    }
    clearAutoAdvance();
    stopProgressAnimation();
    audioWave.style.display = 'none';
  } else {
    isPlaying = true;
    playIcon.className = 'fas fa-pause';
    if (pausedWithAudio && audioPlayer.src && audioPlayer.paused && audioPlayer.currentTime > 0) {
      pausedWithAudio = false;
      audioWave.style.display = 'inline-flex';
      isAudioPlaying = true;
      audioPlayer.play().catch(function() {});
    } else if (pausedNoAudioRemaining > 0) {
      var remaining = pausedNoAudioRemaining;
      pausedNoAudioRemaining = 0;
      startProgressAnimation(remaining);
      autoPlayTimer = setTimeout(function() {
        if (isPlaying) scheduleNextSlide();
      }, remaining * 1000);
    } else {
      playCurrentSlideAudio();
    }
  }
});

prevBtn.addEventListener('click', function() {
  if (currentSlide > 0) {
    audioPlayer.pause();
    audioPlayer.src = '';
    isAudioPlaying = false;
    stopProgressAnimation();
    totalElapsed = getElapsedBeforeSlide(currentSlide - 1);
    showSlide(currentSlide - 1, false);
    if (isPlaying) playCurrentSlideAudio();
  }
});

nextBtn.addEventListener('click', function() {
  if (currentSlide < slideImages.length - 1) {
    audioPlayer.pause();
    audioPlayer.src = '';
    isAudioPlaying = false;
    stopProgressAnimation();
    totalElapsed = getElapsedBeforeSlide(currentSlide + 1);
    showSlide(currentSlide + 1, false);
    if (isPlaying) playCurrentSlideAudio();
  }
});

document.getElementById('slideProgressBar').addEventListener('click', function(e) {
  var rect = this.getBoundingClientRect();
  var pct = (e.clientX - rect.left) / rect.width;
  var totalDur = getEstimatedTotalDuration();
  var idx = 0;
  if (totalDur > 0) {
    var targetTime = pct * totalDur;
    var accumulated = 0;
    for (var i = 0; i < slideDurations.length; i++) {
      if (accumulated + slideDurations[i] > targetTime) { idx = i; break; }
      accumulated += slideDurations[i];
      if (i === slideDurations.length - 1) idx = i;
    }
  } else {
    idx = Math.floor(pct * slideImages.length);
  }
  idx = Math.max(0, Math.min(idx, slideImages.length - 1));
  audioPlayer.pause();
  audioPlayer.src = '';
  isAudioPlaying = false;
  stopProgressAnimation();
  totalElapsed = getElapsedBeforeSlide(idx);
  showSlide(idx, false);
  if (isPlaying) playCurrentSlideAudio();
});

document.getElementById('fullscreenBtn').addEventListener('click', function() {
  var wrapper = document.getElementById('slideshowWrapper');
  if (document.fullscreenElement) {
    document.exitFullscreen();
  } else {
    wrapper.requestFullscreen().catch(function() {});
  }
});

var pptFontScale = parseFloat(localStorage.getItem('ppt_font_scale') || '1.0');
var fontScaleDisplay = document.getElementById('fontScaleDisplay');
function applyFontScale() {
  htmlSlideOverlay.style.setProperty('--ppt-font-scale', pptFontScale);
  subtitleBar.style.setProperty('--ppt-subtitle-scale', pptFontScale);
  fontScaleDisplay.textContent = Math.round(pptFontScale * 100) + '%';
}
applyFontScale();
document.getElementById('fontSizeDownBtn').addEventListener('click', function() {
  pptFontScale = Math.max(0.5, Math.round((pptFontScale - 0.1) * 10) / 10);
  applyFontScale();
});
document.getElementById('fontSizeUpBtn').addEventListener('click', function() {
  pptFontScale = Math.min(2.0, Math.round((pptFontScale + 0.1) * 10) / 10);
  applyFontScale();
});
document.getElementById('fontSizeDefaultBtn').addEventListener('click', function() {
  localStorage.setItem('ppt_font_scale', pptFontScale);
  if (typeof toastr !== 'undefined') {
    toastr.success('Font size saved as default (' + Math.round(pptFontScale * 100) + '%)');
  }
});

var pptSpeedOptions = [0.75, 1, 1.25, 1.5, 2];
var pptSpeedIndex = parseInt(localStorage.getItem('ppt_speed_index') || '1');
if (isNaN(pptSpeedIndex) || pptSpeedIndex < 0 || pptSpeedIndex >= pptSpeedOptions.length) pptSpeedIndex = 1;
var speedBtn = document.getElementById('speedBtn');
function applySpeed() {
  audioPlayer.playbackRate = pptSpeedOptions[pptSpeedIndex];
  speedBtn.textContent = pptSpeedOptions[pptSpeedIndex] + 'x';
}
applySpeed();
audioPlayer.addEventListener('play', function() {
  audioPlayer.playbackRate = pptSpeedOptions[pptSpeedIndex];
});
speedBtn.addEventListener('click', function() {
  pptSpeedIndex = (pptSpeedIndex + 1) % pptSpeedOptions.length;
  applySpeed();
  localStorage.setItem('ppt_speed_index', pptSpeedIndex);
  if (typeof toastr !== 'undefined') {
    toastr.info('Speed: ' + pptSpeedOptions[pptSpeedIndex] + 'x');
  }
});

document.addEventListener('keydown', function(e) {
  if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT' || e.target.tagName === 'TEXTAREA') return;
  if (e.key === 'ArrowLeft' && currentSlide > 0) { prevBtn.click(); }
  if (e.key === 'ArrowRight' && currentSlide < slideImages.length - 1) { nextBtn.click(); }
  if (e.key === ' ') { e.preventDefault(); playPauseBtn.click(); }
  if (e.key === 'f' || e.key === 'F') { document.getElementById('fullscreenBtn').click(); }
});

var controlsHideTimer = null;

function showControls() {
  wrapper.classList.add('controls-visible');
  wrapper.classList.remove('hide-cursor');
  clearTimeout(controlsHideTimer);
  if (isPlaying) {
    controlsHideTimer = setTimeout(function() {
      wrapper.classList.remove('controls-visible');
      wrapper.classList.add('hide-cursor');
    }, 3000);
  }
}

wrapper.addEventListener('mousemove', showControls);
wrapper.addEventListener('mouseenter', showControls);
wrapper.addEventListener('mouseleave', function() {
  clearTimeout(controlsHideTimer);
  wrapper.classList.remove('controls-visible');
  wrapper.classList.remove('hide-cursor');
});

var touchStartX = 0;
var touchStartY = 0;
wrapper.addEventListener('touchstart', function(e) {
  touchStartX = e.touches[0].clientX;
  touchStartY = e.touches[0].clientY;
  showControls();
}, {passive: true});
wrapper.addEventListener('touchend', function(e) {
  var dx = e.changedTouches[0].clientX - touchStartX;
  var dy = e.changedTouches[0].clientY - touchStartY;
  if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 40) {
    if (dx < 0 && currentSlide < slideImages.length - 1) {
      nextBtn.click();
    } else if (dx > 0 && currentSlide > 0) {
      prevBtn.click();
    }
  }
  showControls();
}, {passive: true});

playPauseBtn.addEventListener('click', function() {
  setTimeout(function() {
    if (!isPlaying) {
      wrapper.classList.add('controls-visible');
      wrapper.classList.remove('hide-cursor');
      clearTimeout(controlsHideTimer);
    } else {
      showControls();
    }
  }, 50);
});

(function() {
  var params = new URLSearchParams(window.location.search);
  if (params.get('offline') === '1') {
    (async function() {
      var reqViewLang = params.get('viewLang') || 'en';
      var reqAudioLang = params.get('audioLang') || params.get('lang') || 'en';
      try {
        var db = await openOfflineDB();
        var tx = db.transaction('lessons', 'readonly');
        var store = tx.objectStore('lessons');
        var saved = await new Promise(function(resolve) {
          var newKey = LESSON_ID + '_' + CONTENT_TYPE + '_' + reqViewLang + '_' + reqAudioLang;
          var req = store.get(newKey);
          req.onsuccess = function() {
            if (req.result) { resolve(req.result); return; }
            var oldKey = LESSON_ID + '_' + reqViewLang + '_' + reqAudioLang;
            var req2 = store.get(oldKey);
            req2.onsuccess = function() {
              if (req2.result) { resolve(req2.result); return; }
              var cursor = store.openCursor();
              var allForLesson = [];
              cursor.onsuccess = function(e) {
                var c = e.target.result;
                if (c) {
                  if (c.value.lessonId === LESSON_ID) allForLesson.push(c.value);
                  c.continue();
                } else {
                  resolve(allForLesson[0] || null);
                }
              };
              cursor.onerror = function() { resolve(null); };
            };
            req2.onerror = function() { resolve(null); };
          };
          req.onerror = function() { resolve(null); };
        });

        if (saved && saved.slides && saved.slides.length > 0) {
          isOfflineMode = true;
          offlineData = saved;
          slideImages = [];
          slideTexts = [];
          for (var i = 0; i < saved.slides.length; i++) {
            var sl = saved.slides[i];
            if (sl.imageBlob) slideImages.push(blobToUrl(sl.imageBlob));
            slideTexts.push(sl.text || {});
          }
          if (saved.translations && saved.translations.length > 0) {
            translatedTexts = saved.translations;
            useHtmlSlides = true;
          }
          selectedLang = saved.audioLang || saved.lang || 'en';
          selectedViewLang = saved.viewLang || 'en';
          selectedAudioLang = selectedLang;
          slideDurations = [];
          for (var d = 0; d < slideImages.length; d++) slideDurations.push(DEFAULT_SLIDE_DURATION);
          document.getElementById('loadingScreen').style.display = 'none';
          document.getElementById('langScreen').style.display = 'none';
          document.getElementById('slideContainer').style.display = 'block';
          document.getElementById('controlsOverlay').style.display = 'block';
          startPresentation();
          showControls();
          if (typeof toastr !== 'undefined') {
            toastr.info('Playing from offline storage', 'Offline Mode');
          }
          return;
        }
      } catch(e) {
        console.error('Offline load error:', e);
      }
      loadPresentation();
    })();
  } else {
    loadPresentation();
  }
})();

window.addEventListener('load', function() {
  if (typeof setGoogleTranslateLang === 'function') {
    var _origSetLang = window.setGoogleTranslateLang;
    window.setGoogleTranslateLang = function(langCode) {
      _origSetLang(langCode);
      setTimeout(function() {
        if (typeof renderHtmlSlide === 'function' && typeof currentSlide !== 'undefined' && CONTENT_TYPE !== 'ppt') {
          renderHtmlSlide(currentSlide);
          if (langCode !== 'en') {
            setTimeout(function() {
              translateSlideContent(document.getElementById('html-slide-overlay'), currentSlide);
            }, 100);
          }
        }
      }, langCode === 'en' ? 50 : 400);
    };
  }
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
