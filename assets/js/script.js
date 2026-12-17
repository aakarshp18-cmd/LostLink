/**
 * LostLink - Campus Lost & Found Portal Client-Side Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Navigation Toggle
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');

  if (navToggle && mainNav) {
    navToggle.addEventListener('click', () => {
      const isOpen = mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  // 2. Scroll-Spy & Smooth Section Navigation on Home (Home -> Browse Items -> Suggested Matches)
  const scrollSections = Array.from(document.querySelectorAll('[data-scroll-section]'));
  const navLinks = Array.from(document.querySelectorAll('#primaryNavLinks a[data-scroll-target]'));

  if (scrollSections.length > 0 && navLinks.length > 0) {
    const setActiveNav = (targetId) => {
      navLinks.forEach((link) => {
        if (link.getAttribute('data-scroll-target') === targetId) {
          link.classList.add('active');
        } else {
          link.classList.remove('active');
        }
      });
    };

    // Smooth scroll on click when already on index.php
    navLinks.forEach((link) => {
      link.addEventListener('click', (e) => {
        const targetId = link.getAttribute('data-scroll-target');
        const targetEl = document.getElementById(targetId);
        if (targetEl) {
          e.preventDefault();
          targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          history.replaceState(null, '', '#' + targetId);
          setActiveNav(targetId);
          if (mainNav && mainNav.classList.contains('open')) {
            mainNav.classList.remove('open');
            if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
          }
        }
      });
    });

    const updateActiveSectionFromScroll = () => {
      const offset = 150;
      const scrollY = window.scrollY + offset;
      let currentId = scrollSections[0].id;

      for (const sec of scrollSections) {
        if (sec.offsetTop <= scrollY) {
          currentId = sec.id;
        }
      }
      setActiveNav(currentId);
    };

    window.addEventListener('scroll', updateActiveSectionFromScroll, { passive: true });
    updateActiveSectionFromScroll();
  }

  // 3. Instant Browse Tab & Search Filtering on Unified Landing Page (#browse)
  const browseGrid = document.getElementById('homeBrowseGrid');
  const browseTabs = Array.from(document.querySelectorAll('[data-browse-tab]'));
  const browseSearch = document.getElementById('homeBrowseSearch');
  const browseCategory = document.getElementById('homeBrowseCategory');
  const browseCountEl = document.getElementById('homeBrowseCount');

  if (browseGrid) {
    let activeType = 'all';
    const cards = Array.from(browseGrid.querySelectorAll('.item-card'));

    const applyBrowseFilter = () => {
      const q = (browseSearch ? browseSearch.value : '').trim().toLowerCase();
      const cat = browseCategory ? browseCategory.value : '';
      let visible = 0;

      cards.forEach((card) => {
        const type = card.getAttribute('data-type') || '';
        const name = (card.getAttribute('data-name') || '').toLowerCase();
        const cardCat = card.getAttribute('data-category') || '';
        const loc = (card.getAttribute('data-location') || '').toLowerCase();

        const typeOk = activeType === 'all' || type === activeType;
        const catOk = cat === '' || cardCat === cat;
        const qOk = q === '' || name.includes(q) || loc.includes(q);

        if (typeOk && catOk && qOk) {
          card.style.display = '';
          visible++;
        } else {
          card.style.display = 'none';
        }
      });

      if (browseCountEl) {
        browseCountEl.textContent = `${visible} report${visible === 1 ? '' : 's'}`;
      }
    };

    browseTabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        activeType = btn.getAttribute('data-browse-tab') || 'all';
        browseTabs.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        applyBrowseFilter();
      });
    });

    if (browseSearch) browseSearch.addEventListener('input', applyBrowseFilter);
    if (browseCategory) browseCategory.addEventListener('change', applyBrowseFilter);
  }

  // 4. Dismissible Flash Alerts
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alertBox = btn.closest('.alert');
      if (alertBox) {
        alertBox.remove();
      }
    });
  });

  document.querySelectorAll('.flash-wrapper .alert-success, .flash-wrapper .alert-info').forEach((alertBox) => {
    setTimeout(() => {
      if (alertBox.parentNode) {
        alertBox.style.opacity = '0';
        alertBox.style.transition = 'opacity 0.3s ease';
        setTimeout(() => alertBox.remove(), 300);
      }
    }, 6000);
  });

  // 5. Image Upload Live Preview & Client Validation
  const imageInput = document.getElementById('item_image');
  const previewBox = document.getElementById('uploadPreview');
  const previewImg = document.getElementById('uploadPreviewImg');
  const previewName = document.getElementById('uploadPreviewName');

  if (imageInput && previewBox && previewImg) {
    imageInput.addEventListener('change', () => {
      const file = imageInput.files && imageInput.files[0];
      if (!file) {
        previewBox.classList.remove('visible');
        return;
      }

      const maxBytes = 5 * 1024 * 1024;
      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

      if (!allowedTypes.includes(file.type)) {
        alert('Please select a valid image file (JPG, PNG, WEBP, or GIF).');
        imageInput.value = '';
        previewBox.classList.remove('visible');
        return;
      }

      if (file.size > maxBytes) {
        alert('Image file is too large. Maximum allowed size is 5 MB.');
        imageInput.value = '';
        previewBox.classList.remove('visible');
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        previewImg.src = e.target.result;
        if (previewName) {
          previewName.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        }
        previewBox.classList.add('visible');
      };
      reader.readAsDataURL(file);
    });
  }

  // 6. Registration Password Match Validation
  const regForm = document.getElementById('registerForm');
  if (regForm) {
    regForm.addEventListener('submit', (e) => {
      const pass = document.getElementById('password');
      const confirm = document.getElementById('confirm_password');
      if (pass && confirm && pass.value !== confirm.value) {
        e.preventDefault();
        alert('Passwords do not match. Please check and try again.');
        confirm.focus();
      }
    });
  }

  // 7. Confirmation Prompts for Delete / Status Actions
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
});
