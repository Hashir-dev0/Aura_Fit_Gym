(function () {
  'use strict';

  // Mobile menu
  const hamburger = document.getElementById('hamburger');
  const nav = document.getElementById('nav');

  if (hamburger && nav) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('active');
      nav.classList.toggle('open');
    });

    nav.querySelectorAll('.nav__link').forEach((link) => {
      link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        nav.classList.remove('open');
      });
    });
  }

  // Header scroll
  const header = document.getElementById('header');
  if (header) {
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 50);
    });
  }

  // Active nav on scroll
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav__link');

  if (sections.length && navLinks.length) {
    window.addEventListener('scroll', () => {
      let current = '';
      sections.forEach((section) => {
        const top = section.offsetTop - 120;
        if (window.scrollY >= top) current = section.getAttribute('id');
      });
      navLinks.forEach((link) => {
        link.classList.remove('active');
        if (link.getAttribute('href')?.includes('#' + current)) {
          link.classList.add('active');
        }
      });
    });
  }

  // Progress bars animation
  const progressFills = document.querySelectorAll('.progress-item__fill');
  if (progressFills.length) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const fill = entry.target;
            const width = fill.dataset.width || '0';
            fill.style.width = width + '%';
            observer.unobserve(fill);
          }
        });
      },
      { threshold: 0.3 }
    );
    progressFills.forEach((el) => observer.observe(el));
  }

  // Schedule from MySQL API
  const scheduleBody = document.getElementById('scheduleBody');
  const filterBtns = document.querySelectorAll('.filter-btn');

  async function loadSchedule(category) {
    if (!scheduleBody) return;

    scheduleBody.innerHTML = '<tr><td colspan="8" class="schedule__loading">Loading schedule…</td></tr>';

    try {
      const res = await fetch('api/schedule.php?category=' + encodeURIComponent(category));
      const data = await res.json();

      if (!data.success) {
        scheduleBody.innerHTML = '<tr><td colspan="8" class="schedule__loading">Schedule unavailable. Import database/schema.sql</td></tr>';
        return;
      }

      let html = '';
      data.days.forEach((day) => {
        html += '<tr><td>' + day + '</td>';
        data.slots.forEach((slot) => {
          const cls = data.grid[day][slot];
          const hasClass = cls && cls !== '—';
          html += '<td class="' + (hasClass ? 'has-class' : '') + '">' + cls + '</td>';
        });
        html += '</tr>';
      });
      scheduleBody.innerHTML = html;
    } catch {
      scheduleBody.innerHTML = '<tr><td colspan="8" class="schedule__loading">Could not load schedule. Start PHP server and MySQL.</td></tr>';
    }
  }

  if (scheduleBody) {
    loadSchedule('all');

    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        loadSchedule(btn.dataset.filter);
      });
    });
  }

  // Scroll reveal
  const revealEls = document.querySelectorAll('.reveal');
  if (revealEls.length) {
    const revealObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('revealed');
            revealObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    );
    revealEls.forEach((el) => revealObserver.observe(el));
  }

  // Contact message character count
  const messageField = document.getElementById('contactMessage');
  const messageCount = document.getElementById('messageCount');
  if (messageField && messageCount) {
    const maxLen = messageField.getAttribute('maxlength') || '500';
    const updateCount = () => {
      const len = messageField.value.length;
      messageCount.textContent = len + ' / ' + maxLen;
      messageCount.classList.toggle('contact-field__count--warn', len >= Number(maxLen) * 0.9);
    };
    messageField.addEventListener('input', updateCount);
    updateCount();
  }

  // Auto-hide flash
  const flash = document.getElementById('flash');
  if (flash) {
    setTimeout(() => {
      flash.style.opacity = '0';
      flash.style.transition = 'opacity 0.5s';
      setTimeout(() => flash.remove(), 500);
    }, 4000);
  }

  // Rotating quote ticker
  const quoteTicker = document.getElementById('quoteTicker');
  const quotesDataEl = document.getElementById('auraQuotesData');
  if (quoteTicker && quotesDataEl) {
    try {
      const quotes = JSON.parse(quotesDataEl.textContent || '[]');
      if (quotes.length > 1) {
        let index = 0;
        setInterval(() => {
          index = (index + 1) % quotes.length;
          quoteTicker.style.opacity = '0';
          setTimeout(() => {
            quoteTicker.textContent = quotes[index].text;
            quoteTicker.style.opacity = '1';
          }, 280);
        }, 5000);
      }
    } catch {
      /* ignore invalid JSON */
    }
  }

  function initSignupModal() {
    const signupModal = document.getElementById('signupModal');
    if (!signupModal || document.body.dataset.signupModal !== '1') {
      return;
    }

    const SIGNUP_DISMISS_KEY = 'aurafit_signup_dismissed';

    function openSignupModal() {
      signupModal.classList.add('is-open');
      signupModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      const closeBtn = signupModal.querySelector('.signup-modal__close');
      if (closeBtn) closeBtn.focus();
    }

    function closeSignupModal(persistDismiss) {
      signupModal.classList.remove('is-open');
      signupModal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
      if (persistDismiss) {
        try {
          localStorage.setItem(SIGNUP_DISMISS_KEY, '1');
        } catch {
          /* private browsing */
        }
      }
    }

    let dismissed = false;
    try {
      dismissed = localStorage.getItem(SIGNUP_DISMISS_KEY) === '1';
    } catch {
      dismissed = false;
    }

    if (!dismissed) {
      window.setTimeout(openSignupModal, 1200);
    }

    signupModal.querySelectorAll('[data-signup-dismiss]').forEach((el) => {
      el.addEventListener('click', () => closeSignupModal(true));
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && signupModal.classList.contains('is-open')) {
        closeSignupModal(true);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSignupModal);
  } else {
    initSignupModal();
  }
})();
