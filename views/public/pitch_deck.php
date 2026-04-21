<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SafeCore Safety Academy — ElevenLabs Grant Application</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Georgia&family=Inter:wght@400;500;600&display=swap');
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:#fff;color:#222;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
@page{size:A4 portrait;margin:18mm 20mm;}
.page{max-width:700px;margin:0 auto;padding:40px 32px;line-height:1.7;}
@media print{.page{padding:0;}.no-print{display:none !important;}}

h1{font-family:Georgia,serif;font-size:22px;font-weight:normal;color:#111;margin-bottom:4px;}
.subtitle{font-size:13px;color:#555;margin-bottom:28px;}
h2{font-size:14px;font-weight:600;color:#111;margin-top:26px;margin-bottom:8px;padding-bottom:4px;border-bottom:1px solid #ddd;}
p{font-size:12.5px;color:#333;margin-bottom:10px;}
ul{font-size:12.5px;color:#333;padding-left:20px;margin-bottom:10px;}
li{margin-bottom:4px;}
strong{font-weight:600;color:#111;}
a{color:#1a6be0;text-decoration:none;}

.two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:12px 0 16px;}
.col-box{padding:14px 16px;border-radius:6px;font-size:11.5px;line-height:1.65;}
.col-box.left{background:#fafafa;border:1px solid #e5e5e5;}
.col-box.right{background:#f7faf7;border:1px solid #d5e8d5;}
.col-box h3{font-size:12px;font-weight:600;margin-bottom:6px;}
.col-box ul{padding-left:16px;margin:0;font-size:11.5px;}
.col-box li{margin-bottom:3px;}

.stats{display:flex;gap:20px;margin:12px 0 16px;flex-wrap:wrap;}
.stat-item{font-size:12px;color:#444;}
.stat-item strong{font-size:16px;color:#111;display:block;}

.footer-line{margin-top:30px;padding-top:12px;border-top:1px solid #ddd;font-size:10.5px;color:#888;text-align:center;}

.print-btn{position:fixed;bottom:20px;right:20px;background:#333;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;font-family:'Inter',sans-serif;}
.print-btn:hover{background:#111;}
</style>
</head>
<body>

<button class="print-btn no-print" onclick="window.print()">Save as PDF</button>

<div class="page">

<h1>SafeCore Safety Academy</h1>
<div class="subtitle">ElevenLabs Grants Application — Supporting Document</div>

<h2>About Us</h2>
<p>SafeCore Safety Academy is an online learning platform focused on industrial safety training. We started because we saw a real gap — most safety training in India is conducted in English, but the workers who need it most speak Hindi, Tamil, Telugu, Bengali, and dozens of other regional languages. When people don't fully understand safety instructions, accidents happen.</p>
<p>We built a full learning management system where instructors can create courses, upload PowerPoint lessons, conduct exams, issue certificates, and hold live classes. The platform is live at <a href="https://course.degitalservice.com">course.degitalservice.com</a> and is actively used by students and instructors.</p>

<h2>How We Use ElevenLabs</h2>
<p>ElevenLabs is at the heart of what makes our platform different. When an instructor uploads a PowerPoint presentation, our system takes the text from each slide and sends it to the ElevenLabs API to generate natural-sounding voice narration. We use the <strong>eleven_multilingual_v2</strong> model, which lets us produce audio in over 30 languages from a single lesson.</p>
<p>This means an instructor can create one lesson, and a student in Tamil Nadu hears it in Tamil, a student in Rajasthan hears it in Hindi, and someone in the Middle East hears it in Arabic. The voice quality is what makes this work — it sounds like a real person teaching, not a robot reading text. For safety training, that difference matters because engagement directly affects retention and compliance.</p>
<p>We also cache the generated audio on students' devices so they can study offline. Many of our users work at remote construction sites or factories where internet is unreliable, so this offline capability is essential.</p>

<div class="two-col">
  <div class="col-box left">
    <h3>The Problem</h3>
    <ul>
      <li>48,000+ workplace deaths annually in India</li>
      <li>Safety training materials mostly in English only</li>
      <li>22+ official languages across India's workforce</li>
      <li>Remote sites with poor or no internet</li>
      <li>Traditional training is expensive and hard to scale</li>
    </ul>
  </div>
  <div class="col-box right">
    <h3>What We Built</h3>
    <ul>
      <li>AI-narrated lessons in 30+ languages</li>
      <li>Upload PPT, get instant multilingual audio</li>
      <li>Offline playback for remote locations</li>
      <li>Affordable, mobile-friendly e-learning</li>
      <li>Full LMS with exams, certificates, live classes</li>
    </ul>
  </div>
</div>

<h2>Platform Overview</h2>
<div class="stats">
  <div class="stat-item"><strong>10+</strong> Safety courses</div>
  <div class="stat-item"><strong>37+</strong> PPT lessons</div>
  <div class="stat-item"><strong>30+</strong> Languages supported</div>
  <div class="stat-item"><strong>6</strong> Accreditations</div>
</div>
<p>We hold accreditations and partnerships with AICTE, ISO 9001:2015, NSDC, DGFASLI, NEBOSH, and IOSH. Our courses cover fire safety, industrial hygiene, construction safety, electrical safety, and other areas required for professional safety certifications.</p>
<p>Beyond the PPT audio system, the platform includes an AI chat assistant for safety Q&A, assignment management, payment processing, WhatsApp notifications, certificate generation with QR verification, and multi-language UI support.</p>

<h2>Our Team</h2>
<p>We're a small team of 2-3 people. The core development is handled by one full-stack developer managing the PHP backend, frontend, and all AI integrations including ElevenLabs and our chat system. We also have safety training instructors who create the course content and PPT materials. We're lean by necessity — which is also why API costs are our biggest constraint right now.</p>

<h2>What the Grant Would Mean for Us</h2>
<p>Right now, we're limited in how many lessons we can convert to audio because of API costs. We have 37+ lessons and 30+ supported languages, but generating audio for every combination adds up quickly. The ElevenLabs grant would let us:</p>
<ul>
  <li><strong>Cover all lessons in all languages</strong> — right now we generate audio on-demand to manage costs, but having everything pre-generated would dramatically improve the student experience</li>
  <li><strong>Reach regional language speakers</strong> — Tamil, Telugu, Bengali, Marathi, Gujarati — these are the languages spoken by the workers who need safety training most</li>
  <li><strong>Add voice to our AI chat assistant</strong> — currently text-only responses, but ElevenLabs voices would make it interactive and more accessible to workers with lower literacy</li>
  <li><strong>Experiment with instructor voice cloning</strong> — so students hear their actual instructor's voice in any language, building trust and familiarity</li>
</ul>
<p>We're not a large company with VC funding. We're a small team trying to make safety training accessible to people who need it. ElevenLabs' technology is genuinely the thing that makes our multilingual approach possible, and the grant would help us reach the scale where it can make a real difference.</p>

<div class="footer-line">
  SafeCore Safety Academy &nbsp;&middot;&nbsp; <a href="https://course.degitalservice.com">course.degitalservice.com</a> &nbsp;&middot;&nbsp; Live &amp; Operational
</div>

</div>
</body>
</html>