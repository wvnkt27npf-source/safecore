var SC_LANGUAGES = [
  {code: 'en', name: 'English', flag: '🇬🇧'},
  {code: 'hi', name: 'हिंदी', flag: '🇮🇳'},
  {code: 'ta', name: 'தமிழ்', flag: '🇮🇳'},
  {code: 'te', name: 'తెలుగు', flag: '🇮🇳'},
  {code: 'bn', name: 'বাংলা', flag: '🇮🇳'},
  {code: 'mr', name: 'मराठी', flag: '🇮🇳'},
  {code: 'gu', name: 'ગુજરાતી', flag: '🇮🇳'},
  {code: 'kn', name: 'ಕನ್ನಡ', flag: '🇮🇳'},
  {code: 'ml', name: 'മലയാളം', flag: '🇮🇳'},
  {code: 'pa', name: 'ਪੰਜਾਬੀ', flag: '🇮🇳'},
  {code: 'ur', name: 'اردو', flag: '🇵🇰'},
  {code: 'ar', name: 'العربية', flag: '🇸🇦'},
  {code: 'fr', name: 'Français', flag: '🇫🇷'},
  {code: 'es', name: 'Español', flag: '🇪🇸'},
  {code: 'de', name: 'Deutsch', flag: '🇩🇪'},
  {code: 'zh-CN', name: '中文', flag: '🇨🇳'},
  {code: 'ja', name: '日本語', flag: '🇯🇵'},
  {code: 'ko', name: '한국어', flag: '🇰🇷'},
  {code: 'pt', name: 'Português', flag: '🇧🇷'},
  {code: 'ru', name: 'Русский', flag: '🇷🇺'}
];

var _scTranslating = false;
var _scOriginalTexts = new Map();

function getCurrentLang() {
  return localStorage.getItem('sc_lang') || 'en';
}

function setCurrentLang(langCode) {
  localStorage.setItem('sc_lang', langCode);
}

function getTextNodes(root) {
  var nodes = [];
  var walker = document.createTreeWalker(
    root,
    NodeFilter.SHOW_TEXT,
    {
      acceptNode: function(node) {
        if (!node.textContent.trim()) return NodeFilter.FILTER_REJECT;
        var parent = node.parentElement;
        if (!parent) return NodeFilter.FILTER_REJECT;
        var tag = parent.tagName;
        if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'CODE', 'PRE', 'TEXTAREA', 'INPUT'].indexOf(tag) !== -1) {
          return NodeFilter.FILTER_REJECT;
        }
        if (parent.closest('.sc-lang-dropdown') || parent.closest('.sc-lang-menu')) {
          return NodeFilter.FILTER_REJECT;
        }
        if (parent.classList && (parent.classList.contains('notranslate') || parent.getAttribute('translate') === 'no')) {
          return NodeFilter.FILTER_REJECT;
        }
        if (parent.closest('[translate="no"]') || parent.closest('.notranslate')) {
          return NodeFilter.FILTER_REJECT;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    }
  );
  while (walker.nextNode()) {
    nodes.push(walker.currentNode);
  }
  return nodes;
}

function getTranslatableAttrs(root) {
  var attrs = [];
  root.querySelectorAll('[placeholder], [title], [data-bs-original-title]').forEach(function(el) {
    if (el.closest('.sc-lang-dropdown') || el.closest('.sc-lang-menu') || el.closest('.notranslate')) return;
    if (el.placeholder) attrs.push({el: el, attr: 'placeholder', text: el.placeholder});
    if (el.title) attrs.push({el: el, attr: 'title', text: el.title});
  });
  return attrs;
}

function getCacheKey(lang) {
  return 'sc_trans_' + lang + '_' + location.pathname;
}

function getCachedTranslations(lang) {
  try {
    var data = localStorage.getItem(getCacheKey(lang));
    if (data) {
      var parsed = JSON.parse(data);
      if (parsed._ts && (Date.now() - parsed._ts) < 86400000) {
        return parsed.data;
      }
      localStorage.removeItem(getCacheKey(lang));
    }
  } catch(e) {}
  return null;
}

function setCachedTranslations(lang, map) {
  try {
    localStorage.setItem(getCacheKey(lang), JSON.stringify({data: map, _ts: Date.now()}));
  } catch(e) {}
}

function showTranslatingIndicator() {
  var existing = document.getElementById('sc-translating-indicator');
  if (existing) existing.remove();
  var div = document.createElement('div');
  div.id = 'sc-translating-indicator';
  div.innerHTML = '<i class="fas fa-language fa-spin me-2"></i>Translating...';
  div.style.cssText = 'position:fixed;top:10px;left:50%;transform:translateX(-50%);z-index:99999;background:var(--sc-primary,#1e3a5f);color:#fff;padding:8px 20px;border-radius:20px;font-family:Poppins,sans-serif;font-size:13px;box-shadow:0 4px 15px rgba(0,0,0,0.2);';
  document.body.appendChild(div);
}

function hideTranslatingIndicator() {
  var el = document.getElementById('sc-translating-indicator');
  if (el) el.remove();
}

async function translatePage(langCode) {
  if (_scTranslating) return;
  if (langCode === 'en') {
    restoreOriginal();
    return;
  }
  _scTranslating = true;
  showTranslatingIndicator();

  var textNodes = getTextNodes(document.body);
  var attrItems = getTranslatableAttrs(document.body);
  var allTexts = [];
  var nodeMap = [];

  textNodes.forEach(function(node) {
    var text = node.textContent.trim();
    if (text.length < 2) return;
    if (/^[\d\s\.\,\:\;\!\?\@\#\$\%\^\&\*\(\)\-\_\+\=\[\]\{\}\|\\\/\<\>\~\`]+$/.test(text)) return;
    if (!_scOriginalTexts.has(node)) {
      _scOriginalTexts.set(node, node.textContent);
    }
    allTexts.push(text);
    nodeMap.push({type: 'text', node: node, original: node.textContent});
  });

  attrItems.forEach(function(item) {
    var key = item.el.tagName + '_' + item.attr + '_' + item.text;
    if (!_scOriginalTexts.has(key)) {
      _scOriginalTexts.set(key, item.text);
    }
    allTexts.push(item.text);
    nodeMap.push({type: 'attr', el: item.el, attr: item.attr, original: item.text});
  });

  if (allTexts.length === 0) {
    _scTranslating = false;
    hideTranslatingIndicator();
    return;
  }

  var cached = getCachedTranslations(langCode);
  if (cached) {
    applyTranslations(nodeMap, allTexts, cached, langCode);
    _scTranslating = false;
    hideTranslatingIndicator();
    return;
  }

  try {
    var batchSize = 50;
    var translated = {};

    for (var i = 0; i < allTexts.length; i += batchSize) {
      var batch = allTexts.slice(i, i + batchSize);
      var uniqueBatch = batch.filter(function(t) { return !translated.hasOwnProperty(t); });
      if (uniqueBatch.length === 0) continue;

      var resp = await fetch('/api/translate', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({texts: uniqueBatch, sl: 'en', tl: langCode})
      });

      if (!resp.ok) throw new Error('Translation API error');
      var data = await resp.json();

      if (data.translations && data.translations.length === uniqueBatch.length) {
        uniqueBatch.forEach(function(text, idx) {
          translated[text] = data.translations[idx];
        });
      }
    }

    setCachedTranslations(langCode, translated);
    applyTranslations(nodeMap, allTexts, translated, langCode);
  } catch(e) {
    console.error('Translation error:', e);
  }

  _scTranslating = false;
  hideTranslatingIndicator();
}

function applyTranslations(nodeMap, allTexts, translationMap, langCode) {
  nodeMap.forEach(function(item, idx) {
    var origText = allTexts[idx];
    var trans = translationMap[origText];
    if (!trans || trans === origText) return;

    if (item.type === 'text') {
      var original = item.original;
      var leadingSpace = original.match(/^\s*/)[0];
      var trailingSpace = original.match(/\s*$/)[0];
      item.node.textContent = leadingSpace + trans + trailingSpace;
    } else if (item.type === 'attr') {
      item.el.setAttribute(item.attr, trans);
    }
  });

  if (langCode === 'ar' || langCode === 'ur') {
    document.documentElement.setAttribute('dir', 'rtl');
  } else {
    document.documentElement.removeAttribute('dir');
  }
}

function restoreOriginal() {
  _scOriginalTexts.forEach(function(original, key) {
    if (key instanceof Node) {
      key.textContent = original;
    } else if (typeof key === 'string') {
      var parts = key.split('_');
      if (parts.length >= 3) {
        var attr = parts[1];
        var text = parts.slice(2).join('_');
        document.querySelectorAll('[' + attr + ']').forEach(function(el) {
          if (_scOriginalTexts.has(key)) {
            el.setAttribute(attr, original);
          }
        });
      }
    }
  });
  _scOriginalTexts.clear();
  document.documentElement.removeAttribute('dir');
}

function setGoogleTranslateLang(langCode) {
  setCurrentLang(langCode);
  updateDropdownDisplay(langCode);
  if (langCode === 'en') {
    restoreOriginal();
  } else {
    translatePage(langCode);
  }
}

function updateDropdownDisplay(langCode) {
  var langObj = SC_LANGUAGES.find(function(l){return l.code === langCode}) || SC_LANGUAGES[0];
  document.querySelectorAll('.sc-lang-selected').forEach(function(el) {
    el.innerHTML = '<i class="fas fa-globe me-1"></i>' + langObj.flag + ' ' + langObj.name;
  });
  document.querySelectorAll('.sc-lang-item').forEach(function(el) {
    el.classList.toggle('active', el.dataset.lang === langCode);
  });
}

function buildCustomDropdowns() {
  var currentLang = getCurrentLang();
  var currentLangObj = SC_LANGUAGES.find(function(l){return l.code === currentLang}) || SC_LANGUAGES[0];

  document.querySelectorAll('.sc-gtranslate-wrap').forEach(function(wrap) {
    if (wrap.querySelector('.sc-lang-dropdown')) return;
    wrap.innerHTML = '';

    var dropdown = document.createElement('div');
    dropdown.className = 'dropdown sc-lang-dropdown notranslate';
    dropdown.setAttribute('translate', 'no');
    dropdown.innerHTML =
      '<button class="sc-lang-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">' +
        '<span class="sc-lang-selected"><i class="fas fa-globe me-1"></i>' + currentLangObj.flag + ' ' + currentLangObj.name + '</span>' +
      '</button>' +
      '<ul class="dropdown-menu dropdown-menu-end sc-lang-menu">' +
        '<li><h6 class="dropdown-header"><i class="fas fa-language me-1"></i>Select Language</h6></li>' +
        '<li><hr class="dropdown-divider"></li>' +
        '<li><h6 class="dropdown-header small text-muted">Indian Languages</h6></li>' +
        SC_LANGUAGES.slice(0, 10).map(function(l) {
          return '<li><a class="dropdown-item sc-lang-item' + (l.code === currentLang ? ' active' : '') + '" href="#" data-lang="' + l.code + '" onclick="setGoogleTranslateLang(\'' + l.code + '\');return false;">' + l.flag + ' ' + l.name + '</a></li>';
        }).join('') +
        '<li><hr class="dropdown-divider"></li>' +
        '<li><h6 class="dropdown-header small text-muted">International</h6></li>' +
        SC_LANGUAGES.slice(10).map(function(l) {
          return '<li><a class="dropdown-item sc-lang-item' + (l.code === currentLang ? ' active' : '') + '" href="#" data-lang="' + l.code + '" onclick="setGoogleTranslateLang(\'' + l.code + '\');return false;">' + l.flag + ' ' + l.name + '</a></li>';
        }).join('') +
      '</ul>';

    wrap.appendChild(dropdown);
  });
}

(function() {
  var style = document.createElement('style');
  style.textContent =
    '.sc-lang-dropdown { display:inline-block; }' +
    '.sc-lang-btn { font-family:"Poppins",sans-serif; font-size:13px; padding:5px 12px; border:1px solid rgba(255,255,255,0.3); border-radius:8px; background:rgba(255,255,255,0.1); color:#fff; cursor:pointer; transition:all 0.3s ease; white-space:nowrap; }' +
    '.sc-lang-btn:hover { background:rgba(255,255,255,0.2); border-color:rgba(255,255,255,0.5); color:#fff; }' +
    '.sc-lang-btn:focus { box-shadow:0 0 0 2px rgba(255,165,0,0.3); color:#fff; }' +
    '[data-bs-theme="light"] .sc-navbar .sc-lang-btn, .sc-topbar .sc-lang-btn { border:1px solid #dee2e6; background:#f8f9fa; color:#333; }' +
    '[data-bs-theme="light"] .sc-navbar .sc-lang-btn:hover, .sc-topbar .sc-lang-btn:hover { background:#e9ecef; border-color:#adb5bd; color:#333; }' +
    '.sc-lang-menu { max-height:400px; overflow-y:auto; min-width:200px; font-family:"Poppins",sans-serif; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.15); padding:8px; }' +
    '.sc-lang-item { padding:6px 12px; border-radius:6px; font-size:13px; transition:all 0.2s; }' +
    '.sc-lang-item:hover { background:var(--sc-primary,#1e3a5f); color:#fff !important; }' +
    '.sc-lang-item.active { background:var(--sc-primary,#1e3a5f); color:#fff !important; font-weight:600; }';
  document.head.appendChild(style);

  document.addEventListener('DOMContentLoaded', function() {
    buildCustomDropdowns();
    var savedLang = getCurrentLang();
    if (savedLang && savedLang !== 'en') {
      setTimeout(function() {
        translatePage(savedLang);
      }, 300);
    }
  });
})();
