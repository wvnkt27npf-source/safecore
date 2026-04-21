<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Page Content';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h4 class="mb-0"><i class="fas fa-file-edit me-2"></i>Page Content Manager</h4>
</div>

<ul class="nav nav-tabs mb-4" id="pageContentTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#homeContent" type="button" role="tab" aria-controls="homeContent" aria-selected="true">
      <i class="fas fa-home me-1"></i>Home Page
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="about-tab" data-bs-toggle="tab" data-bs-target="#aboutContent" type="button" role="tab" aria-controls="aboutContent" aria-selected="false">
      <i class="fas fa-info-circle me-1"></i>About Us
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="privacy-tab" data-bs-toggle="tab" data-bs-target="#privacyContent" type="button" role="tab" aria-controls="privacyContent" aria-selected="false">
      <i class="fas fa-shield-alt me-1"></i>Privacy Policy
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="refund-tab" data-bs-toggle="tab" data-bs-target="#refundContent" type="button" role="tab" aria-controls="refundContent" aria-selected="false">
      <i class="fas fa-undo-alt me-1"></i>Refund Policy
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contactContent" type="button" role="tab" aria-controls="contactContent" aria-selected="false">
      <i class="fas fa-envelope me-1"></i>Contact Page
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faqContent" type="button" role="tab" aria-controls="faqContent" aria-selected="false">
      <i class="fas fa-question-circle me-1"></i>FAQ
    </button>
  </li>
</ul>

<div class="tab-content" id="pageContentTabContent">

  <div class="tab-pane fade show active" id="homeContent" role="tabpanel" aria-labelledby="home-tab">
    <div class="accordion" id="homeAccordion">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeHero">
            <i class="fas fa-star me-2 text-warning"></i>Hero Section
          </button>
        </h2>
        <div id="homeHero" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="hero">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Badge Text</label>
                  <input type="text" class="form-control" name="badge_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Typewriter Texts (comma-separated)</label>
                  <input type="text" class="form-control" name="typewriter_texts">
                </div>
                <div class="col-12">
                  <label class="form-label">Description</label>
                  <textarea class="form-control" name="description" rows="3"></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">Checklist Items</label>
                  <div class="repeater-container" data-field="checklist" data-type="simple"></div>
                  <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="checklist" data-type="simple">
                    <i class="fas fa-plus me-1"></i>Add Item
                  </button>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Text</label>
                  <input type="text" class="form-control" name="cta_primary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Link</label>
                  <input type="text" class="form-control" name="cta_primary_link">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Text</label>
                  <input type="text" class="form-control" name="cta_secondary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Link</label>
                  <input type="text" class="form-control" name="cta_secondary_link">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Hero Image</label>
                  <div class="image-upload-wrap" data-field="hero_image">
                    <div class="image-preview-box">
                      <img src="" alt="Preview" class="img-preview" style="display:none;">
                      <div class="img-placeholder"><i class="fas fa-image"></i><span>No image</span></div>
                    </div>
                    <input type="file" class="form-control form-control-sm mt-2 img-file-input" accept="image/*">
                    <input type="hidden" name="hero_image" class="img-url-input">
                    <div class="upload-progress d-none mt-1"><div class="progress" style="height:4px;"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:100%"></div></div></div>
                  </div>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Hero</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeStats">
            <i class="fas fa-chart-bar me-2 text-info"></i>Hero Stats
          </button>
        </h2>
        <div id="homeStats" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="stats">
              <?php echo csrf_field(); ?>

              <div class="mb-3 p-3 border rounded" style="background:var(--bs-light);">
                <label class="form-label fw-bold mb-2 d-flex align-items-center gap-2">
                  <i class="fas fa-toggle-on text-primary"></i> Stats Mode
                </label>
                <input type="hidden" name="mode" id="statsModeHidden" value="static">
                <div class="btn-group w-100 mb-2" role="group" aria-label="Stats mode">
                  <button type="button" id="statsStaticBtn"
                    onclick="setStatsMode('static')"
                    class="btn btn-primary">
                    <i class="fas fa-pencil-alt me-2"></i>Mock (Static)
                  </button>
                  <button type="button" id="statsDynamicBtn"
                    onclick="setStatsMode('dynamic')"
                    class="btn btn-outline-success">
                    <i class="fas fa-database me-2"></i>Actual (Dynamic)
                  </button>
                </div>
                <div id="dynamicModeInfo" class="alert alert-success mb-0 py-2" style="display:none;font-size:0.82rem;">
                  <i class="fas fa-info-circle me-1"></i>
                  <strong>Dynamic mode is ON.</strong> Stats will be pulled live from the database:
                  <ul class="mb-0 mt-1 ps-3">
                    <li>Value containing <em>Student</em> → real enrolled student count</li>
                    <li>Value containing <em>Course</em> → real published course count</li>
                    <li>Value containing <em>Train/Instructor</em> → real instructor count</li>
                    <li>Value containing <em>Year</em> → years since founding (2009)</li>
                  </ul>
                  Custom values below are used as <em>fallback only</em> in dynamic mode.
                </div>
                <div id="staticModeInfo" class="alert alert-secondary mb-0 py-2" style="font-size:0.82rem;">
                  <i class="fas fa-pencil-alt me-1"></i>
                  <strong>Mock mode is ON.</strong> Stats display exactly the values you enter below.
                </div>
              </div>

              <label class="form-label fw-bold">Stats Items</label>
              <div class="repeater-container" data-field="items" data-type="object" data-fields="value,suffix,label"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="items" data-type="object" data-fields="value,suffix,label">
                <i class="fas fa-plus me-1"></i>Add Stat
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Stats</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeStrengths">
            <i class="fas fa-certificate me-2 text-success"></i>Why Choose Us (Strengths)
          </button>
        </h2>
        <div id="homeStrengths" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="strengths">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Section Badge</label>
                  <input type="text" class="form-control" name="section_badge">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
              </div>
              <label class="form-label fw-bold">Strength Items</label>
              <div class="repeater-container" data-field="items" data-type="object" data-fields="icon,title,desc"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="items" data-type="object" data-fields="icon,title,desc">
                <i class="fas fa-plus me-1"></i>Add Strength
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Strengths</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeApproach">
            <i class="fas fa-route me-2 text-primary"></i>Our Approach
          </button>
        </h2>
        <div id="homeApproach" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="approach">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label">Section Badge</label>
                  <input type="text" class="form-control" name="section_badge">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Section Subtitle</label>
                  <input type="text" class="form-control" name="section_subtitle">
                </div>
              </div>
              <label class="form-label fw-bold">Steps</label>
              <div class="repeater-container" data-field="steps" data-type="object" data-fields="icon,label,num"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="steps" data-type="object" data-fields="icon,label,num">
                <i class="fas fa-plus me-1"></i>Add Step
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Approach</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeCounter">
            <i class="fas fa-sort-numeric-up me-2 text-danger"></i>Counter Section
          </button>
        </h2>
        <div id="homeCounter" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="counter">
              <?php echo csrf_field(); ?>
              <div class="mb-3">
                <label class="form-label">Section Title</label>
                <input type="text" class="form-control" name="section_title">
              </div>
              <label class="form-label fw-bold">Counter Items</label>
              <div class="repeater-container" data-field="items" data-type="object" data-fields="icon,value,suffix,label"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="items" data-type="object" data-fields="icon,value,suffix,label">
                <i class="fas fa-plus me-1"></i>Add Counter
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Counter</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaculty">
            <i class="fas fa-users me-2 text-secondary"></i>Faculty Section
          </button>
        </h2>
        <div id="homeFaculty" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="faculty">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Section Badge</label>
                  <input type="text" class="form-control" name="section_badge">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
              </div>
              <label class="form-label fw-bold">Faculty Members</label>
              <div class="repeater-container" data-field="members" data-type="object" data-fields="name,role,initials,photo,linkedin,twitter,email"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="members" data-type="object" data-fields="name,role,initials,photo,linkedin,twitter,email">
                <i class="fas fa-plus me-1"></i>Add Member
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Faculty</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#homeCta">
            <i class="fas fa-bullhorn me-2 text-warning"></i>CTA Section
          </button>
        </h2>
        <div id="homeCta" class="accordion-collapse collapse" data-bs-parent="#homeAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="home" data-section="cta">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Subtitle</label>
                  <textarea class="form-control" name="subtitle" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Text</label>
                  <input type="text" class="form-control" name="cta_primary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Link</label>
                  <input type="text" class="form-control" name="cta_primary_link">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Text</label>
                  <input type="text" class="form-control" name="cta_secondary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Link</label>
                  <input type="text" class="form-control" name="cta_secondary_link">
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save CTA</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="tab-pane fade" id="aboutContent" role="tabpanel" aria-labelledby="about-tab">
    <div class="accordion" id="aboutAccordion">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutWho">
            <i class="fas fa-building me-2 text-primary"></i>Who We Are
          </button>
        </h2>
        <div id="aboutWho" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="whoweare">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Description 1</label>
                  <textarea class="form-control" name="description1" rows="3"></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">Description 2</label>
                  <textarea class="form-control" name="description2" rows="3"></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Image</label>
                  <div class="image-upload-wrap" data-field="image">
                    <div class="image-preview-box">
                      <img src="" alt="Preview" class="img-preview" style="display:none;">
                      <div class="img-placeholder"><i class="fas fa-image"></i><span>No image</span></div>
                    </div>
                    <input type="file" class="form-control form-control-sm mt-2 img-file-input" accept="image/*">
                    <input type="hidden" name="image" class="img-url-input">
                    <div class="upload-progress d-none mt-1"><div class="progress" style="height:4px;"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:100%"></div></div></div>
                  </div>
                </div>
              </div>
              <div class="mt-3">
                <label class="form-label fw-bold">Overlay Stats</label>
                <div class="repeater-container" data-field="overlay_stats" data-type="object" data-fields="value,label"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="overlay_stats" data-type="object" data-fields="value,label">
                  <i class="fas fa-plus me-1"></i>Add Overlay Stat
                </button>
              </div>
              <div class="mt-3">
                <label class="form-label fw-bold">Feature Cards</label>
                <div class="repeater-container" data-field="feature_cards" data-type="object" data-fields="icon,value,label"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="feature_cards" data-type="object" data-fields="icon,value,label">
                  <i class="fas fa-plus me-1"></i>Add Feature Card
                </button>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Who We Are</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutVision">
            <i class="fas fa-eye me-2 text-info"></i>Vision, Mission & Values
          </button>
        </h2>
        <div id="aboutVision" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="vision">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Vision Text</label>
                  <textarea class="form-control" name="vision_text" rows="3"></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">Mission Text</label>
                  <textarea class="form-control" name="mission_text" rows="3"></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">Values Text</label>
                  <textarea class="form-control" name="values_text" rows="3"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Vision</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutFaculty">
            <i class="fas fa-chalkboard-teacher me-2 text-success"></i>Faculty
          </button>
        </h2>
        <div id="aboutFaculty" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="faculty">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Section Subtitle</label>
                  <input type="text" class="form-control" name="section_subtitle">
                </div>
              </div>
              <label class="form-label fw-bold">Faculty Members</label>
              <div class="repeater-container" data-field="members" data-type="object" data-fields="name,role,photo,bio"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="members" data-type="object" data-fields="name,role,photo,bio">
                <i class="fas fa-plus me-1"></i>Add Faculty
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Faculty</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutMgmt">
            <i class="fas fa-user-tie me-2 text-dark"></i>Management Body
          </button>
        </h2>
        <div id="aboutMgmt" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="management">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Section Subtitle</label>
                  <input type="text" class="form-control" name="section_subtitle">
                </div>
              </div>
              <label class="form-label fw-bold">Management Members</label>
              <div class="repeater-container" data-field="members" data-type="object" data-fields="name,role,photo,desc"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="members" data-type="object" data-fields="name,role,photo,desc">
                <i class="fas fa-plus me-1"></i>Add Member
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Management</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutApproach">
            <i class="fas fa-route me-2 text-primary"></i>Our Approach
          </button>
        </h2>
        <div id="aboutApproach" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="approach">
              <?php echo csrf_field(); ?>
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Section Title</label>
                  <input type="text" class="form-control" name="section_title">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Section Subtitle</label>
                  <input type="text" class="form-control" name="section_subtitle">
                </div>
              </div>
              <label class="form-label fw-bold">Steps</label>
              <div class="repeater-container" data-field="steps" data-type="object" data-fields="step,title,icon,desc"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="steps" data-type="object" data-fields="step,title,icon,desc">
                <i class="fas fa-plus me-1"></i>Add Step
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Approach</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#aboutCta">
            <i class="fas fa-bullhorn me-2 text-warning"></i>CTA Section
          </button>
        </h2>
        <div id="aboutCta" class="accordion-collapse collapse" data-bs-parent="#aboutAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="about" data-section="cta">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Subtitle</label>
                  <textarea class="form-control" name="subtitle" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Text</label>
                  <input type="text" class="form-control" name="cta_primary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary CTA Link</label>
                  <input type="text" class="form-control" name="cta_primary_link">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Text</label>
                  <input type="text" class="form-control" name="cta_secondary_text">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Secondary CTA Link</label>
                  <input type="text" class="form-control" name="cta_secondary_link">
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save CTA</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="tab-pane fade" id="privacyContent" role="tabpanel" aria-labelledby="privacy-tab">
    <div class="accordion" id="privacyAccordion">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#privacyIntro">
            <i class="fas fa-align-left me-2 text-primary"></i>Page Introduction
          </button>
        </h2>
        <div id="privacyIntro" class="accordion-collapse collapse" data-bs-parent="#privacyAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="privacy-policy" data-section="intro">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-8">
                  <label class="form-label">Page Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Last Updated</label>
                  <input type="text" class="form-control" name="last_updated" placeholder="e.g. April 2024">
                </div>
                <div class="col-12">
                  <label class="form-label">Introduction Text</label>
                  <textarea class="form-control" name="description" rows="3"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Introduction</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#privacySections">
            <i class="fas fa-list me-2 text-info"></i>Policy Sections
          </button>
        </h2>
        <div id="privacySections" class="accordion-collapse collapse" data-bs-parent="#privacyAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="privacy-policy" data-section="sections">
              <?php echo csrf_field(); ?>
              <p class="text-muted small">Each section appears as a card on the Privacy Policy page. Use a Font Awesome class for the icon (e.g. fa-shield-alt).</p>
              <div class="repeater-container" data-field="sections" data-type="object" data-fields="icon,title,content"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="sections" data-type="object" data-fields="icon,title,content">
                <i class="fas fa-plus me-1"></i>Add Section
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Sections</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="tab-pane fade" id="refundContent" role="tabpanel" aria-labelledby="refund-tab">
    <div class="accordion" id="refundAccordion">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#refundIntro">
            <i class="fas fa-align-left me-2 text-primary"></i>Page Introduction
          </button>
        </h2>
        <div id="refundIntro" class="accordion-collapse collapse" data-bs-parent="#refundAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="refund-policy" data-section="intro">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-8">
                  <label class="form-label">Page Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Last Updated</label>
                  <input type="text" class="form-control" name="last_updated" placeholder="e.g. April 2024">
                </div>
                <div class="col-12">
                  <label class="form-label">Introduction Text</label>
                  <textarea class="form-control" name="description" rows="3"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Introduction</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#refundSections">
            <i class="fas fa-list me-2 text-info"></i>Policy Sections
          </button>
        </h2>
        <div id="refundSections" class="accordion-collapse collapse" data-bs-parent="#refundAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="refund-policy" data-section="sections">
              <?php echo csrf_field(); ?>
              <p class="text-muted small">Each section appears as a card on the Refund Policy page. Use a Font Awesome class for the icon.</p>
              <div class="repeater-container" data-field="sections" data-type="object" data-fields="icon,title,content"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="sections" data-type="object" data-fields="icon,title,content">
                <i class="fas fa-plus me-1"></i>Add Section
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Sections</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="tab-pane fade" id="contactContent" role="tabpanel" aria-labelledby="contact-tab">
    <div class="accordion" id="contactAccordion">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contactIntro">
            <i class="fas fa-align-left me-2 text-primary"></i>Page Header
          </button>
        </h2>
        <div id="contactIntro" class="accordion-collapse collapse" data-bs-parent="#contactAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="contact" data-section="intro">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Page Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Subtitle / Description</label>
                  <textarea class="form-control" name="subtitle" rows="2"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Header</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contactInfo">
            <i class="fas fa-address-card me-2 text-success"></i>Contact Information
          </button>
        </h2>
        <div id="contactInfo" class="accordion-collapse collapse" data-bs-parent="#contactAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="contact" data-section="info">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Address</label>
                  <textarea class="form-control" name="address" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Phone</label>
                  <input type="text" class="form-control" name="phone">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input type="text" class="form-control" name="email">
                </div>
                <div class="col-12">
                  <label class="form-label">Office Hours</label>
                  <input type="text" class="form-control" name="hours" placeholder="e.g. Monday – Saturday: 9:00 AM – 6:00 PM">
                </div>
                <div class="col-12">
                  <label class="form-label">Google Maps Embed URL</label>
                  <input type="text" class="form-control" name="map_embed" placeholder="https://maps.google.com/maps?q=...&output=embed">
                  <div class="form-text">Paste the embed URL from Google Maps (share > embed). Include <code>&output=embed</code> at the end.</div>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Contact Info</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contactFormSection">
            <i class="fas fa-envelope-open-text me-2 text-warning"></i>Contact Form Labels
          </button>
        </h2>
        <div id="contactFormSection" class="accordion-collapse collapse" data-bs-parent="#contactAccordion">
          <div class="accordion-body">
            <form class="section-form" data-page="contact" data-section="form">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Form Section Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Form Subtitle</label>
                  <textarea class="form-control" name="subtitle" rows="2"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Form Labels</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="tab-pane fade" id="faqContent" role="tabpanel" aria-labelledby="faq-tab">
    <div class="accordion" id="faqAccordion2">

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqIntro">
            <i class="fas fa-align-left me-2 text-primary"></i>Page Header
          </button>
        </h2>
        <div id="faqIntro" class="accordion-collapse collapse" data-bs-parent="#faqAccordion2">
          <div class="accordion-body">
            <form class="section-form" data-page="faq" data-section="intro">
              <?php echo csrf_field(); ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Page Title</label>
                  <input type="text" class="form-control" name="title">
                </div>
                <div class="col-12">
                  <label class="form-label">Subtitle / Description</label>
                  <textarea class="form-control" name="subtitle" rows="2"></textarea>
                </div>
              </div>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Header</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="accordion-item border-0 shadow-sm mb-3">
        <h2 class="accordion-header">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqItems">
            <i class="fas fa-question-circle me-2 text-accent"></i>FAQ Items (Questions &amp; Answers)
          </button>
        </h2>
        <div id="faqItems" class="accordion-collapse collapse" data-bs-parent="#faqAccordion2">
          <div class="accordion-body">
            <form class="section-form" data-page="faq" data-section="faqs">
              <?php echo csrf_field(); ?>
              <p class="text-muted small">Add questions and their answers. These appear in an accordion on the FAQ page.</p>
              <div class="repeater-container" data-field="faqs" data-type="object" data-fields="q,a"></div>
              <button type="button" class="btn btn-sm btn-outline-primary mt-2 add-repeater-btn" data-field="faqs" data-type="object" data-fields="q,a">
                <i class="fas fa-plus me-1"></i>Add FAQ Item
              </button>
              <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save FAQ Items</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>

</div>

<style>
.repeater-row {
  background: var(--bs-tertiary-bg, #f8f9fa);
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 0.5rem;
  padding: 0.75rem;
  margin-bottom: 0.5rem;
  position: relative;
}
.repeater-row .btn-remove-row {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
}
.repeater-row .row { margin-right: 2rem; }
.section-form .accordion-body { padding: 1.25rem; }
.image-upload-wrap { position: relative; }
.image-preview-box {
  width: 100%;
  max-width: 220px;
  height: 130px;
  border: 2px dashed var(--bs-border-color, #dee2e6);
  border-radius: 0.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: var(--bs-tertiary-bg, #f8f9fa);
}
.image-preview-box .img-preview {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 0.5rem;
}
.image-preview-box .img-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.8rem;
}
.image-preview-box .img-placeholder i { font-size: 1.5rem; }
.repeater-row .image-preview-box {
  max-width: 80px;
  height: 80px;
}
.repeater-row .image-preview-box .img-placeholder i { font-size: 1rem; }
.repeater-row .image-preview-box .img-placeholder span { display: none; }
.repeater-row .img-upload-inline {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
}
.repeater-row .img-upload-inline .img-file-input { max-width: 180px; }
@media (max-width: 767.98px) {
  .repeater-row .img-upload-inline .img-file-input { max-width: 100%; }
  .repeater-row .img-upload-inline { flex-direction: column; }
}
</style>

<script>
function setStatsMode(mode) {
  var hidden = document.getElementById('statsModeHidden');
  if (hidden) hidden.value = mode;
  var staticBtn = document.getElementById('statsStaticBtn');
  var dynamicBtn = document.getElementById('statsDynamicBtn');
  var dynamicInfo = document.getElementById('dynamicModeInfo');
  var staticInfo = document.getElementById('staticModeInfo');
  if (!staticBtn) return;
  if (mode === 'dynamic') {
    staticBtn.className = 'btn btn-outline-primary';
    dynamicBtn.className = 'btn btn-success';
    if (dynamicInfo) dynamicInfo.style.display = 'block';
    if (staticInfo) staticInfo.style.display = 'none';
  } else {
    staticBtn.className = 'btn btn-primary';
    dynamicBtn.className = 'btn btn-outline-success';
    if (dynamicInfo) dynamicInfo.style.display = 'none';
    if (staticInfo) staticInfo.style.display = 'block';
  }
}

document.addEventListener('DOMContentLoaded', function() {
  var csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  var pageData = { home: {}, about: {}, 'privacy-policy': {}, 'refund-policy': {}, contact: {}, faq: {} };

  var fieldLabels = {
    value: 'Value', suffix: 'Suffix', label: 'Label', icon: 'Icon (FA class)',
    title: 'Title', desc: 'Description', name: 'Name', role: 'Role',
    initials: 'Initials', num: 'Number', photo: 'Photo', bio: 'Bio',
    step: 'Step #', color: 'Color', content: 'Content', q: 'Question', a: 'Answer',
    sections: 'Sections', faqs: 'FAQ Items',
    linkedin: 'LinkedIn URL', twitter: 'Twitter URL', email: 'Email'
  };
  var imageFields = ['photo'];
  var urlFields = ['linkedin', 'twitter'];
  var emailFields = ['email'];

  function uploadImage(file, callback) {
    var formData = new FormData();
    formData.append('image', file);
    formData.append('target_folder', 'uploads');
    formData.append('csrf_token', csrfToken);
    fetch('/api/images?action=upload', { method: 'POST', body: formData })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (res.success) { callback(null, res.url || res.path); }
        else { callback(res.message || 'Upload failed'); }
      })
      .catch(function(err) { callback('Upload error'); });
  }

  function setImagePreview(wrap, url) {
    var img = wrap.querySelector('.img-preview');
    var ph = wrap.querySelector('.img-placeholder');
    var hiddenInput = wrap.querySelector('.img-url-input');
    if (url) {
      img.src = url.startsWith('/') ? url : '/' + url;
      img.style.display = 'block';
      if (ph) ph.style.display = 'none';
      if (hiddenInput) hiddenInput.value = url;
    } else {
      img.style.display = 'none';
      if (ph) ph.style.display = '';
      if (hiddenInput) hiddenInput.value = '';
    }
  }

  function bindFileInput(wrap) {
    var fileInput = wrap.querySelector('.img-file-input');
    var progress = wrap.querySelector('.upload-progress');
    if (!fileInput) return;
    fileInput.addEventListener('change', function() {
      if (!fileInput.files || !fileInput.files[0]) return;
      if (progress) progress.classList.remove('d-none');
      uploadImage(fileInput.files[0], function(err, url) {
        if (progress) progress.classList.add('d-none');
        if (err) { toastr.error(err); return; }
        setImagePreview(wrap, url);
        toastr.success('Image uploaded');
      });
    });
  }

  document.querySelectorAll('.image-upload-wrap').forEach(function(wrap) {
    bindFileInput(wrap);
  });

  function createRepeaterRow(fields, values, type) {
    var row = document.createElement('div');
    row.className = 'repeater-row';
    if (type === 'simple') {
      var input = document.createElement('input');
      input.type = 'text';
      input.className = 'form-control form-control-sm';
      input.value = values || '';
      input.setAttribute('data-simple-value', 'true');
      row.appendChild(input);
    } else {
      var fieldList = fields.split(',');
      var rowDiv = document.createElement('div');
      rowDiv.className = 'row g-2';
      fieldList.forEach(function(f) {
        var col = document.createElement('div');
        var colSize;
        if (f === 'desc' || f === 'bio' || f === 'content' || f === 'a') {
          colSize = 'col-12';
        } else if (urlFields.indexOf(f) !== -1 || emailFields.indexOf(f) !== -1) {
          colSize = 'col-md-4';
        } else if (f === 'photo') {
          colSize = 'col-md-3';
        } else if (f === 'initials') {
          colSize = 'col-md-2';
        } else {
          colSize = 'col-md-' + Math.max(2, Math.floor(12 / Math.min(fieldList.length, 4)));
        }
        col.className = colSize;
        var lbl = document.createElement('label');
        lbl.className = 'form-label small text-muted mb-0';
        lbl.textContent = fieldLabels[f] || f;
        col.appendChild(lbl);
        if (imageFields.indexOf(f) !== -1) {
          var wrap = document.createElement('div');
          wrap.className = 'image-upload-wrap';
          wrap.setAttribute('data-field', f);
          var previewBox = document.createElement('div');
          previewBox.className = 'image-preview-box';
          var imgEl = document.createElement('img');
          imgEl.className = 'img-preview';
          imgEl.alt = 'Preview';
          var phDiv = document.createElement('div');
          phDiv.className = 'img-placeholder';
          phDiv.innerHTML = '<i class="fas fa-user-circle"></i>';
          var curVal = (values && values[f]) || '';
          if (curVal) {
            imgEl.src = curVal.startsWith('/') ? curVal : '/' + curVal;
            imgEl.style.display = 'block';
            phDiv.style.display = 'none';
          } else {
            imgEl.style.display = 'none';
          }
          previewBox.appendChild(imgEl);
          previewBox.appendChild(phDiv);
          wrap.appendChild(previewBox);
          var fileInp = document.createElement('input');
          fileInp.type = 'file';
          fileInp.className = 'form-control form-control-sm mt-1 img-file-input';
          fileInp.accept = 'image/*';
          wrap.appendChild(fileInp);
          var hiddenInp = document.createElement('input');
          hiddenInp.type = 'hidden';
          hiddenInp.className = 'img-url-input';
          hiddenInp.setAttribute('data-field', f);
          hiddenInp.value = curVal;
          wrap.appendChild(hiddenInp);
          var prog = document.createElement('div');
          prog.className = 'upload-progress d-none mt-1';
          prog.innerHTML = '<div class="progress" style="height:4px;"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:100%"></div></div>';
          wrap.appendChild(prog);
          col.appendChild(wrap);
          bindFileInput(wrap);
        } else {
          var inp;
          if (f === 'desc' || f === 'bio' || f === 'a' || f === 'content') {
            inp = document.createElement('textarea');
            inp.rows = 2;
          } else {
            inp = document.createElement('input');
            if (urlFields.indexOf(f) !== -1) {
              inp.type = 'url';
              inp.placeholder = 'https://';
            } else if (emailFields.indexOf(f) !== -1) {
              inp.type = 'email';
              inp.placeholder = 'email@example.com';
            } else {
              inp.type = 'text';
            }
          }
          inp.className = 'form-control form-control-sm';
          inp.setAttribute('data-field', f);
          inp.value = (values && values[f]) || '';
          col.appendChild(inp);
        }
        rowDiv.appendChild(col);
      });
      row.appendChild(rowDiv);
    }
    var removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-sm btn-outline-danger btn-remove-row';
    removeBtn.innerHTML = '<i class="fas fa-times"></i>';
    removeBtn.addEventListener('click', function() { row.remove(); });
    row.appendChild(removeBtn);
    return row;
  }

  function addRepeaterRow(container, fields, type) {
    var row = createRepeaterRow(fields, null, type);
    container.appendChild(row);
  }

  document.querySelectorAll('.add-repeater-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var field = btn.getAttribute('data-field');
      var type = btn.getAttribute('data-type');
      var fields = btn.getAttribute('data-fields') || '';
      var container = btn.closest('form').querySelector('.repeater-container[data-field="' + field + '"]');
      if (container) addRepeaterRow(container, fields, type);
    });
  });

  function populateForm(form, data) {
    if (!data) return;
    Object.keys(data).forEach(function(key) {
      var val = data[key];
      if (Array.isArray(val)) {
        var container = form.querySelector('.repeater-container[data-field="' + key + '"]');
        if (!container) return;
        container.innerHTML = '';
        var type = container.getAttribute('data-type');
        var fields = container.getAttribute('data-fields') || '';
        val.forEach(function(item) {
          var row = createRepeaterRow(fields, item, type);
          container.appendChild(row);
        });
      } else {
        var imgWrap = form.querySelector('.image-upload-wrap[data-field="' + key + '"]');
        if (imgWrap) {
          setImagePreview(imgWrap, val || '');
        } else {
          var input = form.querySelector('[name="' + key + '"]');
          if (input) input.value = val || '';
        }
      }
    });
  }

  function collectFormData(form) {
    var data = {};
    form.querySelectorAll('input[name], textarea[name], select[name]').forEach(function(el) {
      if (el.name === 'csrf_token') return;
      data[el.name] = el.value;
    });
    form.querySelectorAll('.repeater-container').forEach(function(container) {
      var field = container.getAttribute('data-field');
      var type = container.getAttribute('data-type');
      var arr = [];
      container.querySelectorAll('.repeater-row').forEach(function(row) {
        if (type === 'simple') {
          var inp = row.querySelector('[data-simple-value]');
          if (inp && inp.value.trim()) arr.push(inp.value.trim());
        } else {
          var obj = {};
          row.querySelectorAll('[data-field]').forEach(function(inp) {
            obj[inp.getAttribute('data-field')] = inp.value;
          });
          arr.push(obj);
        }
      });
      data[field] = arr;
    });
    return data;
  }

  function loadPageContent(page) {
    SafeCore.ajaxRequest('/api/content?action=get&page=' + page, {
      method: 'GET'
    }).then(function(res) {
      if (res.success && res.data) {
        pageData[page] = res.data;
        document.querySelectorAll('.section-form[data-page="' + page + '"]').forEach(function(form) {
          var section = form.getAttribute('data-section');
          if (res.data[section]) {
            populateForm(form, res.data[section]);
            if (page === 'home' && section === 'stats') {
              var savedMode = res.data[section]['mode'] || 'static';
              setStatsMode(savedMode);
            }
          }
        });
      }
    }).catch(function(err) {
      console.error('Failed to load ' + page + ' content:', err);
    });
  }

  loadPageContent('home');
  loadPageContent('about');
  loadPageContent('privacy-policy');
  loadPageContent('refund-policy');
  loadPageContent('contact');
  loadPageContent('faq');

  document.querySelectorAll('.section-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      var page = form.getAttribute('data-page');
      var section = form.getAttribute('data-section');
      var content = collectFormData(form);
      var btn = form.querySelector('button[type="submit"]');
      var origText = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';

      SafeCore.ajaxRequest('/api/content', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'save',
          page: page,
          section: section,
          content: content,
          csrf_token: csrfToken
        })
      }).then(function(res) {
        if (res.success) {
          toastr.success('Section saved successfully!');
        } else {
          toastr.error(res.message || 'Failed to save');
        }
      }).catch(function(err) {
        toastr.error('Error saving content');
      }).finally(function() {
        btn.disabled = false;
        btn.innerHTML = origText;
      });
    });
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
