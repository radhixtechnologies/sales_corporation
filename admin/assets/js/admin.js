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
          if (editor.sourceElement.form !== form) continue;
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

  const fields = document.querySelectorAll('textarea.ckeditor');
  if (!fields.length) return;

  function showError(field) {
    const notice = document.createElement('p');
    notice.className = 'text-danger small';
    notice.textContent = 'The formatting toolbar could not load. Reload the page or edit the HTML below.';
    field.before(notice);
  }

  const script = document.createElement('script');
  script.src = document.querySelector('script[data-editor-src]').dataset.editorSrc;
  script.onerror = () => fields.forEach(showError);
  script.onload = () => {
    window.__ckEditors = [];
    fields.forEach(async field => {
      try {
        const editor = await ClassicEditor.create(field, {
          toolbar: {
            items: ['heading', 'bold', 'italic', 'link', 'bulletedList', 'numberedList',
                    'blockQuote', 'insertTable', 'uploadImage', 'undo', 'redo'],
            shouldNotGroupWhenFull: true
          },
          extraPlugins: [function imageUploadAdapter(instance) {
            instance.plugins.get('FileRepository').createUploadAdapter = loader => {
              const controller = new AbortController();
              return {
                abort: () => controller.abort(),
                async upload() {
                  const data = new FormData();
                  data.append('upload', await loader.file);
                  data.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
                  const response = await fetch(field.dataset.uploadUrl || 'ckeditor-upload.php', {
                    method: 'POST', body: data, signal: controller.signal
                  });
                  const result = await response.json();
                  if (!response.ok || !result.url) throw result.error?.message || 'Upload failed';
                  return { default: result.url };
                }
              };
            };
          }]
        });
        window.__ckEditors.push(editor);
      } catch (error) {
        console.error(error);
        showError(field);
      }
    });
  };
  document.head.appendChild(script);
});
