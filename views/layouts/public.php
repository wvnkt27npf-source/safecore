<?php
global $auth, $lang, $siteSettings;
$_seoBaseUrl = getBaseUrl();
$_seoCurrentUrl = $_seoBaseUrl . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$_seoSiteTitle = $siteSettings['seo_title'] ?? $lang->get('site_name');
$_seoSiteDesc = $siteSettings['seo_description'] ?? $lang->get('home.hero_subtitle');
$_seoSiteKeywords = $siteSettings['seo_keywords'] ?? 'safety training, industrial safety, safety certification, safety academy, occupational safety, workplace safety, safety courses';
$_seoTitle = sanitize(($pageTitle ?? $_seoSiteTitle) . ' - ' . $_seoSiteTitle);
$_seoDesc = sanitize($pageDescription ?? $_seoSiteDesc);
$_seoDefOg = $siteSettings['default_og_image'] ?? '';
$_seoImage = $pageImage ?? ($_seoDefOg ? $_seoBaseUrl . $_seoDefOg : $_seoBaseUrl . '/assets/images/training_classroom.webp');
$_ga4Id = $siteSettings['ga4_id'] ?? '';
$_gtmId = $siteSettings['gtm_id'] ?? '';
$_gscVerification = $siteSettings['gsc_verification'] ?? '';
$_fbPixelId = $siteSettings['fb_pixel_id'] ?? '';
$_customHeadScripts = $siteSettings['custom_head_scripts'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang->getCurrentLang(); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
  <meta name="description" content="<?php echo $_seoDesc; ?>">
  <meta name="author" content="SafeCore Safety Academy">
  <meta name="keywords" content="<?php echo sanitize($_seoSiteKeywords); ?>">
  <meta name="robots" content="index, follow">
  <?php if ($_gscVerification): ?>
  <meta name="google-site-verification" content="<?php echo sanitize($_gscVerification); ?>">
  <?php endif; ?>
  <link rel="canonical" href="<?php echo $_seoCurrentUrl; ?>">
  <meta property="og:type" content="<?php echo $pageOgType ?? 'website'; ?>">
  <meta property="og:url" content="<?php echo $_seoCurrentUrl; ?>">
  <meta property="og:title" content="<?php echo $_seoTitle; ?>">
  <meta property="og:description" content="<?php echo $_seoDesc; ?>">
  <meta property="og:image" content="<?php echo sanitize($_seoImage); ?>">
  <meta property="og:site_name" content="SafeCore Safety Academy">
  <meta property="og:locale" content="<?php echo $lang->getCurrentLang(); ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo $_seoTitle; ?>">
  <meta name="twitter:description" content="<?php echo $_seoDesc; ?>">
  <meta name="twitter:image" content="<?php echo sanitize($_seoImage); ?>">
  <title><?php echo $_seoTitle; ?></title>
  <?php if ($_gtmId): ?>
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo sanitize($_gtmId); ?>');</script>
  <?php endif; ?>
  <?php if ($_ga4Id): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo sanitize($_ga4Id); ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo sanitize($_ga4Id); ?>');</script>
  <?php endif; ?>
  <?php if ($_fbPixelId): ?>
  <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?php echo sanitize($_fbPixelId); ?>');fbq('track','PageView');</script>
  <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=<?php echo sanitize($_fbPixelId); ?>&ev=PageView&noscript=1"/></noscript>
  <?php endif; ?>
  <?php if ($_customHeadScripts): echo $_customHeadScripts; endif; ?>
  <link rel="icon" type="image/x-icon" href="<?php echo asset('assets/img/favicon.ico'); ?>">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#1a237e">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="SafeCore">
  <link rel="apple-touch-icon" href="/assets/icons/icon-192x192.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
  <link href="<?php echo asset('assets/css/style.css'); ?>" rel="stylesheet">
  <link href="<?php echo asset('assets/css/animations.css'); ?>" rel="stylesheet">
  <script>
    (function(){
      const t = localStorage.getItem('sc-theme') || 'light';
      document.documentElement.setAttribute('data-bs-theme', t);
      const st = localStorage.getItem('sc-site-theme') || 'classic';
      document.documentElement.setAttribute('data-sc-theme', st);
    })();
  </script>
</head>
<body>
  <?php if ($_gtmId): ?>
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo sanitize($_gtmId); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <?php endif; ?>
  <?php include BASE_PATH . '/views/partials/header.php'; ?>

  <main>
    <?php echo $content ?? ''; ?>
  </main>

  <?php include BASE_PATH . '/views/partials/footer.php'; ?>

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "EducationalOrganization",
    "name": "SafeCore Safety Academy",
    "url": "<?php echo $_seoBaseUrl; ?>",
    "logo": "<?php echo $_seoBaseUrl; ?>/assets/icons/icon-512x512.png",
    "description": "<?php echo $_seoDesc; ?>",
    "sameAs": [],
    "contactPoint": {
      "@type": "ContactPoint",
      "contactType": "customer service"
    },
    "offers": {
      "@type": "Offer",
      "category": "Industrial Safety Training"
    }
  }
  </script>

  <?php
  $_breadcrumbPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
  $_breadcrumbParts = array_filter(explode('/', $_breadcrumbPath));
  if (!empty($_breadcrumbParts)):
  ?>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      {"@type": "ListItem", "position": 1, "name": "Home", "item": "<?php echo $_seoBaseUrl; ?>"}
      <?php
      $bcUrl = $_seoBaseUrl;
      $pos = 2;
      foreach ($_breadcrumbParts as $part) {
          $bcUrl .= '/' . $part;
          $bcName = ucfirst(str_replace(['-', '_'], ' ', $part));
          echo ',{"@type":"ListItem","position":' . $pos . ',"name":"' . sanitize($bcName) . '","item":"' . $bcUrl . '"}';
          $pos++;
      }
      ?>
    ]
  }
  </script>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="<?php echo asset('assets/js/app.js'); ?>"></script>
  <script src="<?php echo asset('assets/js/animations.js'); ?>"></script>
  <script src="<?php echo asset('assets/js/gtranslate.js'); ?>"></script>
  <?php
    $flashMessages = getFlash();
    if (!empty($flashMessages)):
  ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      SafeCore.showFlash(<?php echo json_encode($flashMessages); ?>);
    });
  </script>
  <?php endif; ?>
  <?php include BASE_PATH . '/views/partials/whatsapp_button.php'; ?>
</body>
</html>
