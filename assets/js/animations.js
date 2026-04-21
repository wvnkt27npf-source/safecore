const SCAnimations = {
  init() {
    this.initScrollReveal();
    this.initCounters();
    this.initProgressLine();
    this.initTiltCards();
    this.initMagneticButtons();
    this.initParallaxElements();
    this.initNavbarScrollEffect();
    this.initSmoothScroll();
    this.initCursorGlow();
    this.initStaggerContainers();
    this.initHeroParticles();
    this.initTextTypewriter();
  },

  initScrollReveal() {
    const elements = document.querySelectorAll('[data-reveal]');
    if (!elements.length) return;

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    elements.forEach(el => observer.observe(el));
  },

  initStaggerContainers() {
    const containers = document.querySelectorAll('.sc-stagger-container');
    if (!containers.length) return;

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    containers.forEach(c => observer.observe(c));
  },

  initCounters() {
    const counters = document.querySelectorAll('.sc-counter');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && !entry.target.dataset.counted) {
          entry.target.dataset.counted = 'true';
          this.animateCounter(entry.target);
        }
      });
    }, { threshold: 0.3 });

    counters.forEach(c => observer.observe(c));
  },

  animateCounter(el) {
    const target = parseInt(el.dataset.target, 10);
    const duration = 2000;
    const start = performance.now();

    const easeOutExpo = (t) => t === 1 ? 1 : 1 - Math.pow(2, -10 * t);

    const step = (now) => {
      const elapsed = now - start;
      const progress = Math.min(elapsed / duration, 1);
      const value = Math.floor(easeOutExpo(progress) * target);
      el.textContent = value.toLocaleString();
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = target.toLocaleString();
    };
    requestAnimationFrame(step);
  },

  initProgressLine() {
    let line = document.querySelector('.sc-progress-line');
    if (!line) {
      line = document.createElement('div');
      line.className = 'sc-progress-line';
      document.body.prepend(line);
    }
    window.addEventListener('scroll', () => {
      const scrollTop = window.scrollY;
      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      const pct = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
      line.style.width = pct + '%';
    }, { passive: true });
  },

  initTiltCards() {
    if (window.matchMedia('(hover: none)').matches) return;
    const cards = document.querySelectorAll('.sc-tilt-card');
    cards.forEach(card => {
      const inner = card.querySelector('.sc-tilt-inner') || card;
      card.addEventListener('mousemove', (e) => {
        const rect = card.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width;
        const y = (e.clientY - rect.top) / rect.height;
        const rotateX = (0.5 - y) * 8;
        const rotateY = (x - 0.5) * 8;
        inner.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
        const shine = card.querySelector('.sc-tilt-shine');
        if (shine) {
          shine.style.setProperty('--mouse-x', (x * 100) + '%');
          shine.style.setProperty('--mouse-y', (y * 100) + '%');
        }
      });
      card.addEventListener('mouseleave', () => {
        inner.style.transform = 'perspective(800px) rotateX(0) rotateY(0)';
      });
    });
  },

  initMagneticButtons() {
    if (window.matchMedia('(hover: none)').matches) return;
    const btns = document.querySelectorAll('.sc-magnetic-btn');
    btns.forEach(btn => {
      btn.addEventListener('mousemove', (e) => {
        const rect = btn.getBoundingClientRect();
        const x = e.clientX - rect.left - rect.width / 2;
        const y = e.clientY - rect.top - rect.height / 2;
        btn.style.transform = `translate(${x * 0.2}px, ${y * 0.2}px)`;
      });
      btn.addEventListener('mouseleave', () => {
        btn.style.transform = 'translate(0, 0)';
      });
    });
  },

  initParallaxElements() {
    if (window.innerWidth < 992) return;
    const elements = document.querySelectorAll('[data-parallax]');
    if (!elements.length) return;
    window.addEventListener('scroll', () => {
      const scrollY = window.scrollY;
      elements.forEach(el => {
        const speed = parseFloat(el.dataset.parallax) || 0.3;
        const rect = el.getBoundingClientRect();
        const offset = (rect.top + window.scrollY - window.innerHeight / 2) * speed;
        el.style.transform = `translateY(${-offset * 0.1}px)`;
      });
    }, { passive: true });
  },

  initNavbarScrollEffect() {
    const navbar = document.querySelector('.sc-navbar');
    if (!navbar) return;
    let lastScroll = 0;
    const isMobile = window.innerWidth < 992;
    window.addEventListener('scroll', () => {
      const scrollY = window.scrollY;
      if (scrollY > 50) {
        navbar.style.padding = '0.3rem 0';
        navbar.style.boxShadow = '0 4px 20px rgba(0,0,0,0.12)';
      } else {
        navbar.style.padding = '0.6rem 0';
        navbar.style.boxShadow = 'var(--sc-navbar-shadow)';
      }
      if (!isMobile) {
        if (scrollY > lastScroll && scrollY > 300) {
          navbar.style.transform = 'translateY(-100%)';
        } else {
          navbar.style.transform = 'translateY(0)';
        }
      }
      lastScroll = scrollY;
    }, { passive: true });
  },

  initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(a => {
      a.addEventListener('click', (e) => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  },

  initCursorGlow() {
    if (window.matchMedia('(hover: none)').matches) return;
    if (window.innerWidth < 992) return;
    let glow = document.querySelector('.sc-cursor-glow');
    if (!glow) {
      glow = document.createElement('div');
      glow.className = 'sc-cursor-glow';
      document.body.appendChild(glow);
    }
    let posX = 0, posY = 0, mouseX = 0, mouseY = 0;
    document.addEventListener('mousemove', (e) => {
      mouseX = e.clientX;
      mouseY = e.clientY;
    });
    const tick = () => {
      posX += (mouseX - posX) * 0.08;
      posY += (mouseY - posY) * 0.08;
      glow.style.left = posX + 'px';
      glow.style.top = posY + 'px';
      requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  },

  initHeroParticles() {
    const container = document.querySelector('.sc-hero-particles');
    if (!container) return;
    const count = window.innerWidth < 768 ? 6 : 20;
    for (let i = 0; i < count; i++) {
      const p = document.createElement('div');
      p.className = 'sc-particle';
      p.style.left = Math.random() * 100 + '%';
      p.style.top = Math.random() * 100 + '%';
      p.style.setProperty('--dur', (6 + Math.random() * 8) + 's');
      p.style.setProperty('--delay', (Math.random() * 5) + 's');
      p.style.setProperty('--tx', (Math.random() * 100 - 50) + 'px');
      p.style.setProperty('--ty', -(100 + Math.random() * 200) + 'px');
      p.style.width = (3 + Math.random() * 5) + 'px';
      p.style.height = p.style.width;
      container.appendChild(p);
    }
  },

  initTextTypewriter() {
    const el = document.querySelector('.sc-typewriter');
    if (!el) return;
    const texts = (el.dataset.texts || '').split('|');
    if (!texts.length) return;
    let idx = 0, charIdx = 0, deleting = false;
    const speed = 80, delSpeed = 40, pause = 2000;

    const type = () => {
      const current = texts[idx];
      if (!deleting) {
        el.textContent = current.substring(0, charIdx + 1);
        charIdx++;
        if (charIdx === current.length) {
          deleting = true;
          setTimeout(type, pause);
          return;
        }
      } else {
        el.textContent = current.substring(0, charIdx - 1);
        charIdx--;
        if (charIdx === 0) {
          deleting = false;
          idx = (idx + 1) % texts.length;
        }
      }
      setTimeout(type, deleting ? delSpeed : speed);
    };
    type();
  }
};

document.addEventListener('DOMContentLoaded', () => SCAnimations.init());
