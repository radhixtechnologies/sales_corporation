document.addEventListener('DOMContentLoaded', () => {
  // Desktop & Mobile sidebar toggle (with saved desktop state)
  const sidebar = document.getElementById('adminSidebar');
  const toggleBtn = document.getElementById('sidebarToggle');
  if (window.innerWidth >= 992 && localStorage.getItem('admin_sidebar_collapsed') === '1') {
    document.body.classList.add('sidebar-collapsed');
  }
  if (sidebar && toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth < 992) {
        sidebar.classList.toggle('show');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('admin_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
      }
    });
  }

  // Auto-generate slug from name/title if slug field is empty or untouched
  const slugSource = document.querySelector('[data-slug-source]');
  const slugTarget = document.querySelector('[data-slug-target]');
  if (slugSource && slugTarget) {
    let manualEdit = slugTarget.value.trim().length > 0;
    slugTarget.addEventListener('input', () => {
      manualEdit = slugTarget.value.trim().length > 0;
    });
    slugSource.addEventListener('input', () => {
      if (!manualEdit) {
        slugTarget.value = slugSource.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '');
      }
    });
  }

  // Mandatory alt text check when uploading an image in admin forms
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      // Check CKEditor instances for images missing alt text
      if (window.__ckEditors && window.__ckEditors.length > 0) {
        for (const editor of window.__ckEditors) {
          const data = editor.getData();
          const tmp = document.createElement('div');
          tmp.innerHTML = data;
          const imgs = tmp.querySelectorAll('img');
          for (const img of imgs) {
            if (!img.getAttribute('alt') || img.getAttribute('alt').trim() === '') {
              e.preventDefault();
              alert('Every image inside CKEditor content must have Alt Text before saving. Please click the image and set its Alternative Text.');
              return;
            }
          }
        }
      }
    });
  });

  // Initialize CKEditor 5 on all .ckeditor fields
  if (document.querySelector('textarea.ckeditor')) {
    const script = document.createElement('script');
    script.src = 'https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js';
    script.onload = initializeEditors;
    document.head.appendChild(script);
  }

  function initializeEditors() {
    window.__ckEditors = [];
    document.querySelectorAll('textarea.ckeditor').forEach((textarea) => {
      const uploadUrl = textarea.dataset.uploadUrl || 'ckeditor-upload.php';
      ClassicEditor.create(textarea, {
        simpleUpload: {
          uploadUrl: uploadUrl,
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
          }
        }
      })
      .then((editor) => {
        window.__ckEditors.push(editor);
      })
      .catch((err) => console.error('CKEditor init error:', err));
    });
  }
});
