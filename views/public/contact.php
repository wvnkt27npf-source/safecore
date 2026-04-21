<?php
global $lang, $db;
$pageTitle = 'Contact Us';
$pageDescription = 'Get in touch with SafeCore Safety Academy. Contact us for admissions, course enquiries, and support.';

$_pageContent = $db->where('page_content', 'page', 'contact');
$_pageData = [];
foreach ($_pageContent as $_pc) {
    $_pageData[$_pc['section']] = json_decode($_pc['content'], true);
}

$_introData   = $_pageData['intro']   ?? [];
$_infoData    = $_pageData['info']    ?? [];
$_formData    = $_pageData['form']    ?? [];

$_introTitle    = $_introData['title']       ?? 'Contact Us';
$_introSubtitle = $_introData['subtitle']    ?? 'We\'re here to help. Reach out to us for any enquiries about admissions, courses, or general information.';

$_address     = $_infoData['address']      ?? 'SafeCore Safety Academy, Gorakhpur, Uttar Pradesh, India';
$_phone       = $_infoData['phone']        ?? '+91-XXXXX-XXXXX';
$_email       = $_infoData['email']        ?? 'info@safecoresafety.com';
$_hours       = $_infoData['hours']        ?? 'Monday – Saturday: 9:00 AM – 6:00 PM';
$_mapEmbed    = $_infoData['map_embed']    ?? 'https://maps.google.com/maps?q=26.7750992,83.406048&z=16&output=embed';

$_formTitle   = $_formData['title']        ?? 'Send Us a Message';
$_formSubtitle = $_formData['subtitle']   ?? 'Fill in the form below and we\'ll get back to you within 24 hours.';

ob_start();
?>

<section class="py-4 sc-hero-gradient-anim" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-white py-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><i class="fas fa-home me-1"></i>Home</a></li>
          <li class="breadcrumb-item text-white active">Contact Us</li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-0"><i class="fas fa-envelope me-2"></i><?php echo sanitize($_introTitle); ?></h1>
      <p class="mb-0 opacity-75 mt-1"><?php echo sanitize($_introSubtitle); ?></p>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">

    <div class="row g-4 mb-5">
      <div class="col-md-3 col-sm-6" data-reveal="zoom-in" data-reveal-delay="100">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width:70px;height:70px;background:rgba(var(--sc-primary-rgb),0.1);">
            <i class="fas fa-map-marker-alt fa-xl" style="color:var(--sc-primary);"></i>
          </div>
          <h6 class="fw-bold mb-1">Address</h6>
          <p class="text-muted small mb-0"><?php echo nl2br(sanitize($_address)); ?></p>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" data-reveal="zoom-in" data-reveal-delay="200">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width:70px;height:70px;background:rgba(var(--sc-accent-rgb),0.1);">
            <i class="fas fa-phone fa-xl" style="color:var(--sc-accent);"></i>
          </div>
          <h6 class="fw-bold mb-1">Phone</h6>
          <p class="text-muted small mb-0"><a href="tel:<?php echo sanitize(preg_replace('/[^+0-9]/', '', $_phone)); ?>" class="text-decoration-none text-muted"><?php echo sanitize($_phone); ?></a></p>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" data-reveal="zoom-in" data-reveal-delay="300">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width:70px;height:70px;background:rgba(46,125,50,0.1);">
            <i class="fas fa-envelope fa-xl" style="color:var(--sc-success);"></i>
          </div>
          <h6 class="fw-bold mb-1">Email</h6>
          <p class="text-muted small mb-0"><a href="mailto:<?php echo sanitize($_email); ?>" class="text-decoration-none text-muted"><?php echo sanitize($_email); ?></a></p>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" data-reveal="zoom-in" data-reveal-delay="400">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width:70px;height:70px;background:rgba(var(--sc-info-rgb),0.1);">
            <i class="fas fa-clock fa-xl" style="color:var(--sc-info);"></i>
          </div>
          <h6 class="fw-bold mb-1">Office Hours</h6>
          <p class="text-muted small mb-0"><?php echo nl2br(sanitize($_hours)); ?></p>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6" data-reveal="fade-right">
        <div class="sc-card shadow-sm p-4 h-100">
          <h4 class="fw-bold mb-1"><?php echo sanitize($_formTitle); ?></h4>
          <p class="text-muted small mb-4"><?php echo sanitize($_formSubtitle); ?></p>
          <form id="contactForm" novalidate>
            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" required placeholder="Your name">
              </div>
              <div class="col-sm-6">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" name="email" required placeholder="you@email.com">
              </div>
              <div class="col-sm-6">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="form-control" name="phone" placeholder="+91-XXXXX-XXXXX">
              </div>
              <div class="col-sm-6">
                <label class="form-label">Subject <span class="text-danger">*</span></label>
                <select class="form-select" name="subject" required>
                  <option value="">Select a subject</option>
                  <option>Admission Enquiry</option>
                  <option>Course Information</option>
                  <option>Certificate Verification</option>
                  <option>Payment / Refund</option>
                  <option>Technical Support</option>
                  <option>Other</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Message <span class="text-danger">*</span></label>
                <textarea class="form-control" name="message" rows="5" required placeholder="Write your message here..."></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane me-2"></i>Send Message</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-6" data-reveal="fade-left" data-reveal-delay="200">
        <div class="sc-card shadow-sm overflow-hidden h-100" style="min-height:400px;">
          <iframe
            src="<?php echo sanitize($_mapEmbed); ?>"
            width="100%" height="100%"
            style="border:0;display:block;min-height:400px;"
            allowfullscreen="" loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            title="SafeCore Safety Academy Location">
          </iframe>
        </div>
      </div>
    </div>

  </div>
</section>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var form = this;
  var btn  = form.querySelector('button[type="submit"]');

  var name    = form.querySelector('[name="name"]').value.trim();
  var email   = form.querySelector('[name="email"]').value.trim();
  var phone   = form.querySelector('[name="phone"]').value.trim();
  var subject = form.querySelector('[name="subject"]').value.trim();
  var message = form.querySelector('[name="message"]').value.trim();

  if (!name || !email || !subject || !message) {
    if (typeof toastr !== 'undefined') toastr.warning('Please fill in all required fields.');
    return;
  }
  if (phone && !/^[+0-9][0-9\s\-().]{6,19}$/.test(phone)) {
    if (typeof toastr !== 'undefined') toastr.warning('Please enter a valid phone number.');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';

  fetch('/api/contact', {
    method:  'POST',
    headers: {'Content-Type': 'application/json'},
    body:    JSON.stringify({action:'submit', name:name, email:email, phone:phone, subject:subject, message:message})
  })
  .then(function(r){ return r.json(); })
  .then(function(d) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send Message';
    if (d.success) {
      if (typeof toastr !== 'undefined') toastr.success(d.message);
      form.reset();
    } else {
      if (typeof toastr !== 'undefined') toastr.error(d.message || 'Something went wrong. Please try again.');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send Message';
    if (typeof toastr !== 'undefined') toastr.error('Network error. Please check your connection and try again.');
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
