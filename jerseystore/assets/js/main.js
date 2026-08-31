(function () {
  'use strict';

  const modal = document.getElementById('detailsModal');
  const modalImg = document.getElementById('modalImg');
  const modalTitle = document.getElementById('modalTitle');
  const modalDesc = document.getElementById('modalDesc');
  const modalPrev = document.getElementById('modalPrev');
  const modalNext = document.getElementById('modalNext');
  const modalGalleryCount = document.getElementById('modalGalleryCount');
  const closeBtn = modal ? modal.querySelector('.close-btn') : null;

  let modalGallery = [];
  let modalGalleryIndex = 0;

  function setModalGalleryImage() {
    if (!modalImg || modalGallery.length === 0) {
      return;
    }
    modalImg.src = modalGallery[modalGalleryIndex];
    const title = modalTitle ? modalTitle.textContent : '';
    modalImg.alt = title;

    const multi = modalGallery.length > 1;
    if (modalGalleryCount) {
      modalGalleryCount.hidden = !multi;
      modalGalleryCount.textContent = multi
        ? modalGalleryIndex + 1 + ' / ' + modalGallery.length
        : '';
    }
    if (modalPrev) {
      modalPrev.hidden = !multi;
    }
    if (modalNext) {
      modalNext.hidden = !multi;
    }
  }

  function shiftModalGallery(delta) {
    if (modalGallery.length < 2) {
      return;
    }
    modalGalleryIndex = (modalGalleryIndex + delta + modalGallery.length) % modalGallery.length;
    setModalGalleryImage();
  }

  function openModalFromButton(button) {
    if (!modal || !modalImg || !modalTitle || !modalDesc) {
      return;
    }
    const title = button.getAttribute('data-title') || '';
    const desc = button.getAttribute('data-desc') || '';
    const img = button.getAttribute('data-img') || '';
    const rawGallery = button.getAttribute('data-gallery');
    let urls = [];
    if (rawGallery) {
      try {
        const parsed = JSON.parse(rawGallery);
        if (Array.isArray(parsed) && parsed.length) {
          urls = parsed;
        }
      } catch (e) {
        urls = [];
      }
    }
    if (urls.length === 0 && img) {
      urls = [img];
    }
    modalGallery = urls;
    modalGalleryIndex = 0;
    setModalGalleryImage();
    modalTitle.textContent = title;
    modalDesc.textContent = desc;
    modal.classList.add('visible');
    modal.setAttribute('tabindex', '-1');
    modal.focus();
  }

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.view-details-button');
    if (!btn) {
      return;
    }
    e.preventDefault();
    openModalFromButton(btn);
  });

  if (modalPrev) {
    modalPrev.addEventListener('click', function (e) {
      e.stopPropagation();
      shiftModalGallery(-1);
    });
  }
  if (modalNext) {
    modalNext.addEventListener('click', function (e) {
      e.stopPropagation();
      shiftModalGallery(1);
    });
  }

  if (modal) {
    modal.addEventListener('keydown', function (e) {
      if (!modal.classList.contains('visible')) {
        return;
      }
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        shiftModalGallery(-1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        shiftModalGallery(1);
      } else if (e.key === 'Escape') {
        modal.classList.remove('visible');
      }
    });
  }

  if (closeBtn && modal) {
    closeBtn.addEventListener('click', function () {
      modal.classList.remove('visible');
    });
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        modal.classList.remove('visible');
      }
    });
  }

  const scrollTopBtn = document.getElementById('scrollTopBtn');
  if (scrollTopBtn) {
    window.addEventListener('scroll', function () {
      scrollTopBtn.style.display = window.pageYOffset > 300 ? 'flex' : 'none';
    });
    scrollTopBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  const sections = document.querySelectorAll('section');
  function checkSections() {
    const triggerBottom = window.innerHeight * 0.9;
    sections.forEach(function (section) {
      const sectionTop = section.getBoundingClientRect().top;
      if (sectionTop < triggerBottom) {
        section.classList.add('visible');
      }
    });
  }
  window.addEventListener('scroll', checkSections);
  window.addEventListener('load', checkSections);
})();
