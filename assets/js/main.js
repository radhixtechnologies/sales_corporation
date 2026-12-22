document.addEventListener('DOMContentLoaded', () => {
  // Mobile: toggle top-level dropdown menus on tap; Desktop: hover opens menu & click navigates directly
  document.querySelectorAll('.site-navbar .nav-item.dropdown > a.dropdown-toggle').forEach((link) => {
    link.addEventListener('click', (e) => {
      if (window.innerWidth < 992) {
        const menu = link.nextElementSibling;
        if (menu && menu.classList.contains('dropdown-menu')) {
          e.preventDefault();
          menu.classList.toggle('show');
        }
      }
    });
  });

  // Mobile multi-level submenu toggle
  document.querySelectorAll('.dropdown-submenu > a').forEach((link) => {
    link.addEventListener('click', (e) => {
      if (window.innerWidth < 992) {
        const parent = link.parentElement;
        const subMenu = parent.querySelector(':scope > .dropdown-menu');
        if (subMenu) {
          e.preventDefault();
          e.stopPropagation();
          parent.classList.toggle('open');
        }
      }
    });
  });

  // Photo Gallery Lightbox
  const lightboxModalEl = document.getElementById('galleryLightboxModal');
  if (lightboxModalEl) {
    const lbImg = document.getElementById('lightboxImage');
    const lbCaption = document.getElementById('lightboxCaption');
    const lbModal = new bootstrap.Modal(lightboxModalEl);
    document.querySelectorAll('[data-lightbox-src]').forEach((el) => {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        lbImg.src = el.dataset.lightboxSrc;
        lbImg.alt = el.dataset.lightboxAlt || el.dataset.lightboxTitle || 'Gallery Image';
        lbCaption.textContent = el.dataset.lightboxTitle || '';
        lbModal.show();
      });
    });
  }

  // Admin-controlled Popup (show once per session)
  const promoModalEl = document.getElementById('promoPopupModal');
  if (promoModalEl) {
    const popupId = promoModalEl.dataset.popupId || 'active';
    const sessionKey = 'ht_popup_seen_' + popupId;
    if (!sessionStorage.getItem(sessionKey)) {
      setTimeout(() => {
        const promoModal = new bootstrap.Modal(promoModalEl);
        promoModal.show();
        sessionStorage.setItem(sessionKey, '1');
      }, 900);
    }
  }

  // Pre-fill product name when clicking "Enquire Now" on a product page
  document.querySelectorAll('[data-quote-product]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const prodName = btn.dataset.quoteProduct || '';
      const prodId = btn.dataset.quoteProductId || '';
      const prodInput = document.getElementById('quoteProductName');
      const prodIdInput = document.getElementById('quoteProductId');
      const sourceInput = document.getElementById('quoteSource');
      const reqInput = document.getElementById('quoteRequirement');
      if (prodInput) prodInput.value = prodName;
      if (prodIdInput) prodIdInput.value = prodId;
      if (sourceInput) sourceInput.value = prodName ? 'product_enquiry' : 'quote_popup';
      if (reqInput && prodName && !reqInput.value) {
        reqInput.value = 'Please share technical details and pricing for ' + prodName + '.';
      }
    });
  });

  // AJAX submission for Get Quote modal form
  const quoteForm = document.getElementById('getQuoteForm');
  if (quoteForm) {
    quoteForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('quoteFormAlert');
      const submitBtn = quoteForm.querySelector('button[type="submit"]');
      submitBtn.disabled = true;
      alertBox.className = 'd-none';

      try {
        const resp = await fetch(quoteForm.action, {
          method: 'POST',
          body: new FormData(quoteForm),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();
        alertBox.className = 'alert ' + (data.success ? 'alert-success' : 'alert-danger');
        alertBox.textContent = data.message || 'Done.';
        if (data.success) {
          quoteForm.reset();
        }
      } catch (err) {
        alertBox.className = 'alert alert-danger';
        alertBox.textContent = 'Network error. Please try again.';
      } finally {
        submitBtn.disabled = false;
      }
    });
  }
});
