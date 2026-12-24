/*!
 * Cronyx extensions (MIT): starts the libraries loaded with
 * $this->Theme->load() from data attributes.
 *
 *   table[data-cronyx-table]          DataTables
 *   select[data-cronyx-select]        Tom Select
 *   input[data-cronyx-date]           Flatpickr ("datetime" adds the time)
 *   canvas[data-cronyx-chart]         Chart.js, config as JSON
 *   [data-confirm-message]            SweetAlert2 instead of confirm()
 *   [data-cronyx-upload]              Dropzone, data-url = upload URL
 *   textarea[data-cronyx-richtext]    Quill or TinyMCE
 *   pre > code                        highlight.js with copy button
 *
 * A non-empty attribute value is read as JSON options for the library.
 * Content added later: Cronyx.init(element).
 */
(() => {
  'use strict';

  const config = window.CronyxConfig || { lang: 'en', i18n: {}, richtext: { editor: 'quill', options: {} } };
  const t = config.i18n || {};
  const Cronyx = (window.Cronyx = window.Cronyx || {});

  if (window.Dropzone) {
    window.Dropzone.autoDiscover = false;
  }

  /** JSON options from an attribute; '', 'true' and invalid JSON give {}. */
  const options = (element, name) => {
    const value = element.getAttribute(name);
    if (!value || value === 'true') {
      return {};
    }
    try {
      return JSON.parse(value);
    } catch (error) {
      console.warn(`Cronyx: invalid JSON in ${name}`, element);
      return {};
    }
  };

  const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  const isDark = () => document.documentElement.getAttribute('data-bs-theme') === 'dark';
  const csrfToken = (element) => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const field = element && element.closest('form') && element.closest('form').querySelector('[name="_csrfToken"]');
    return (meta && meta.content) || (field && field.value) || '';
  };
  const once = (element, key) => {
    if (element.dataset[key]) {
      return false;
    }
    element.dataset[key] = '1';
    return true;
  };

  // Calls fn whenever the colour mode changes.
  const onModeChange = (fn) => {
    new MutationObserver(fn).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
  };

  /* ---------------------------------------------------------------- tables */
  const tables = (root) => {
    if (!window.DataTable) {
      return;
    }
    root.querySelectorAll('table[data-cronyx-table]').forEach((table) => {
      if (!once(table, 'cronyxReady')) {
        return;
      }
      new window.DataTable(table, Object.assign({ language: t.table || {}, pageLength: 25 }, options(table, 'data-cronyx-table')));
    });
  };

  /* --------------------------------------------------------------- selects */
  const selects = (root) => {
    if (!window.TomSelect) {
      return;
    }
    root.querySelectorAll('select[data-cronyx-select], input[data-cronyx-select]').forEach((select) => {
      if (select.tomselect) {
        return;
      }
      const escape = (text) => String(text).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
      new window.TomSelect(select, Object.assign({
        plugins: select.multiple ? ['remove_button'] : [],
        maxOptions: null,
        render: {
          no_results: () => `<div class="no-results">${escape(t.noResults || 'No results found')}</div>`,
          option_create: (data, esc) => `<div class="create">${escape(t.add || 'Add')} <strong>${esc(data.input)}</strong></div>`,
        },
      }, options(select, 'data-cronyx-select')));
    });
  };

  /* ------------------------------------------------------------ datepicker */
  const datepickers = (root) => {
    if (!window.flatpickr) {
      return;
    }
    const german = config.lang === 'de';
    root.querySelectorAll('input[data-cronyx-date]').forEach((input) => {
      if (input._flatpickr) {
        return;
      }
      const withTime = input.getAttribute('data-cronyx-date') === 'datetime' || input.type === 'datetime-local';
      // The submitted value stays in the format of the field type.
      let dateFormat = withTime ? 'Y-m-d H:i' : 'Y-m-d';
      if (input.type === 'datetime-local') {
        dateFormat = 'Y-m-d\\TH:i';
      }
      const own = input.getAttribute('data-cronyx-date');
      window.flatpickr(input, Object.assign({
        locale: german && window.flatpickr.l10ns.de ? 'de' : 'default',
        altInput: true,
        altFormat: (german ? 'd.m.Y' : 'Y-m-d') + (withTime ? ' H:i' : ''),
        dateFormat,
        enableTime: withTime,
        time_24hr: true,
        allowInput: true,
      }, own && own !== 'datetime' ? options(input, 'data-cronyx-date') : {}));
    });
  };

  /* ---------------------------------------------------------------- charts */
  const charts = [];
  const chartColors = ['--bs-primary', '--bs-success', '--bs-warning', '--bs-danger', '--bs-info', '--bs-secondary'];
  const chartDefaults = () => {
    const Chart = window.Chart;
    Chart.defaults.color = css('--bs-secondary-color');
    Chart.defaults.borderColor = css('--bs-border-color-translucent') || css('--bs-border-color');
    Chart.defaults.font.family = css('--bs-body-font-family') || Chart.defaults.font.family;
  };
  const initCharts = (root) => {
    if (!window.Chart) {
      return;
    }
    chartDefaults();
    root.querySelectorAll('canvas[data-cronyx-chart]').forEach((canvas) => {
      if (!once(canvas, 'cronyxReady')) {
        return;
      }
      const chart = options(canvas, 'data-cronyx-chart');
      const several = (chart.data && chart.data.datasets || []).length > 1;
      (chart.data && chart.data.datasets || []).forEach((dataset, index) => {
        // Theme colours where the dataset brings none.
        const pie = ['pie', 'doughnut', 'polarArea'].includes(dataset.type || chart.type);
        if (pie && !dataset.backgroundColor) {
          dataset.backgroundColor = (dataset.data || []).map((_, i) => css(chartColors[i % chartColors.length]));
          // Gaps between the segments in the colour of the card behind.
          dataset.borderColor = getComputedStyle(canvas.closest('.card') || document.body).backgroundColor;
        } else if (!dataset.backgroundColor && !dataset.borderColor) {
          const color = css(chartColors[(several ? index : 0) % chartColors.length]);
          dataset.borderColor = color;
          dataset.backgroundColor = (dataset.type || chart.type) === 'line' ? `${color}33` : color;
        }
      });
      chart.options = Object.assign({ responsive: true, maintainAspectRatio: false }, chart.options || {});
      charts.push(new window.Chart(canvas, chart));
    });
  };
  onModeChange(() => {
    if (window.Chart && charts.length) {
      chartDefaults();
      charts.forEach((chart) => chart.update());
    }
  });

  /* ------------------------------------------------------- dialogs (Swal) */
  const swalClasses = (danger) => ({
    popup: 'cronyx-swal',
    confirmButton: `btn ${danger ? 'btn-danger' : 'btn-primary'}`,
    cancelButton: 'btn btn-outline-secondary',
    actions: 'gap-2',
  });

  /** Promise<boolean>; SweetAlert2 when loaded, else the browser's confirm(). */
  Cronyx.confirm = (message, opts = {}) => {
    if (!window.Swal) {
      return Promise.resolve(window.confirm(message));
    }
    return window.Swal.fire(Object.assign({
      title: t.confirmTitle || 'Are you sure?',
      text: message,
      icon: opts.danger ? 'warning' : 'question',
      showCancelButton: true,
      confirmButtonText: t.ok || 'OK',
      cancelButtonText: t.cancel || 'Cancel',
      reverseButtons: true,
      focusCancel: !!opts.danger,
      buttonsStyling: false,
      customClass: swalClasses(opts.danger),
    }, opts.swal || {})).then((result) => result.isConfirmed);
  };

  /** Message box: Cronyx.alert('Saved', 'success'). */
  Cronyx.alert = (message, icon = 'info', opts = {}) => {
    if (!window.Swal) {
      window.alert(message);
      return Promise.resolve();
    }
    return window.Swal.fire(Object.assign({
      text: message, icon, buttonsStyling: false, confirmButtonText: t.ok || 'OK', customClass: swalClasses(false),
    }, opts));
  };

  // Cronyx.sweetalert.replaceAlert: window.alert() shows Cronyx.alert().
  // Does not wait like the browser's dialog; the original stays reachable as
  // Cronyx.nativeAlert(). confirm() cannot be replaced this way, it has to
  // answer at once: use data-cronyx-confirm (cronyx.js) or Cronyx.confirm().
  if (config.replaceAlert && window.Swal && !Cronyx.nativeAlert) {
    Cronyx.nativeAlert = window.alert.bind(window);
    window.alert = (message) => {
      Cronyx.alert(message === undefined || message === null ? '' : String(message));
    };
  }

  /** Small notice in the corner: Cronyx.toast('Saved', 'success'). */
  Cronyx.toast = (message, icon = 'success', opts = {}) => {
    if (!window.Swal) {
      return Promise.resolve();
    }
    return window.Swal.fire(Object.assign({
      toast: true, position: 'top-end', timer: 3000, timerProgressBar: true, showConfirmButton: false,
      text: message, icon, customClass: { popup: 'cronyx-swal' },
    }, opts));
  };

  // CakePHP's `confirm` option (links, postLinks, buttons) renders
  // data-confirm-message plus an onclick calling confirm(). Ask with
  // SweetAlert2 first, then let the original click run.
  document.addEventListener('click', (event) => {
    if (!window.Swal) {
      return;
    }
    const element = event.target.closest('[data-confirm-message]');
    // With data-cronyx-confirm as well, cronyx.js asks (once for both).
    if (!element || element.hasAttribute('data-cronyx-confirm')) {
      return;
    }
    // Its own marker: data-cronyx-confirmed belongs to cronyx.js.
    if (element.dataset.cronyxCakeConfirmed) {
      delete element.dataset.cronyxCakeConfirmed;
      return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    const danger = element.matches('.btn-danger, .text-danger, .btn-outline-danger, .dropdown-item-danger');
    Cronyx.confirm(element.dataset.confirmMessage, { danger }).then((confirmed) => {
      if (!confirmed) {
        return;
      }
      const original = window.confirm;
      window.confirm = () => true;
      element.dataset.cronyxCakeConfirmed = '1';
      try {
        element.click();
      } finally {
        window.confirm = original;
      }
    });
  }, true);

  /* --------------------------------------------------------------- uploads */
  const uploads = (root) => {
    if (!window.Dropzone) {
      return;
    }
    root.querySelectorAll('[data-cronyx-upload]').forEach((element) => {
      if (element.dropzone) {
        return;
      }
      element.classList.add('dropzone');
      const url = element.dataset.url || element.getAttribute('action');
      new window.Dropzone(element, Object.assign({
        url,
        headers: { 'X-CSRF-Token': csrfToken(element) },
        paramName: 'file',
        addRemoveLinks: false,
      }, t.upload || {}, options(element, 'data-cronyx-upload')));
    });
  };

  /* ------------------------------------------------------------- rich text */
  const quillToolbar = [
    [{ header: [2, 3, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    ['blockquote', 'code-block', 'link'],
    ['clean'],
  ];
  const richtext = (root) => {
    root.querySelectorAll('textarea[data-cronyx-richtext]').forEach((textarea) => {
      if (!once(textarea, 'cronyxReady')) {
        return;
      }
      const editor = textarea.getAttribute('data-cronyx-richtext');
      if (editor === 'tinymce' && window.tinymce) {
        window.tinymce.init(Object.assign({
          target: textarea,
          license_key: 'gpl',
          skin: isDark() ? 'oxide-dark' : 'oxide',
          content_css: isDark() ? 'dark' : 'default',
          menubar: false,
          promotion: false,
          branding: false,
          plugins: 'lists link code',
          toolbar: 'undo redo | blocks | bold italic | bullist numlist | link blockquote | code',
        }, config.richtext.options || {}));
        return;
      }
      if (!window.Quill) {
        return;
      }
      const box = document.createElement('div');
      box.className = 'cronyx-richtext';
      if (textarea.classList.contains('is-invalid')) {
        box.classList.add('is-invalid');
      }
      const area = document.createElement('div');
      box.appendChild(area);
      textarea.insertAdjacentElement('afterend', box);
      textarea.hidden = true;
      // A hidden required field would block the form without a message.
      if (textarea.required) {
        textarea.required = false;
        area.setAttribute('aria-required', 'true');
      }
      const quill = new window.Quill(area, Object.assign({
        theme: 'snow',
        modules: { toolbar: quillToolbar },
        placeholder: textarea.placeholder || '',
      }, editor === 'quill' ? config.richtext.options || {} : {}));
      if (textarea.value.trim() !== '') {
        quill.clipboard.dangerouslyPasteHTML(textarea.value);
      }
      const label = textarea.id && document.querySelector(`label[for="${textarea.id}"]`);
      if (label) {
        quill.root.setAttribute('aria-label', label.textContent.trim());
        label.addEventListener('click', () => quill.focus());
      }
      const sync = () => {
        textarea.value = quill.getLength() > 1 ? quill.getSemanticHTML() : '';
      };
      quill.on('text-change', sync);
      if (textarea.form) {
        textarea.form.addEventListener('submit', sync);
      }
    });
  };

  /* ------------------------------------------------------------------ code */
  const copyText = (text) => {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', '');
    helper.style.position = 'fixed';
    helper.style.opacity = '0';
    document.body.appendChild(helper);
    helper.select();
    document.execCommand('copy');
    helper.remove();
    return Promise.resolve();
  };
  const code = (root) => {
    if (!window.hljs) {
      return;
    }
    root.querySelectorAll('pre > code').forEach((element) => {
      const pre = element.parentElement;
      if (!once(pre, 'cronyxReady') || pre.closest('[data-cronyx-highlight="false"]')) {
        return;
      }
      if (!element.classList.contains('nohighlight')) {
        window.hljs.highlightElement(element);
      }
      const wrapper = document.createElement('div');
      wrapper.className = 'cronyx-code';
      pre.parentNode.insertBefore(wrapper, pre);
      wrapper.appendChild(pre);

      if (pre.hasAttribute('data-line-numbers')) {
        const lines = element.textContent.replace(/\n$/, '').split('\n').length;
        const gutter = document.createElement('span');
        gutter.className = 'cronyx-code-lines';
        gutter.setAttribute('aria-hidden', 'true');
        gutter.textContent = Array.from({ length: lines }, (_, i) => i + 1).join('\n');
        pre.classList.add('cronyx-code-numbered');
        pre.insertBefore(gutter, element);
      }

      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn btn-sm cronyx-code-copy';
      button.innerHTML = `<i class="bi bi-clipboard" aria-hidden="true"></i><span>${t.copy || 'Copy'}</span>`;
      button.addEventListener('click', () => {
        copyText(element.textContent).then(() => {
          button.querySelector('span').textContent = t.copied || 'Copied';
          button.querySelector('i').className = 'bi bi-check2';
          setTimeout(() => {
            button.querySelector('span').textContent = t.copy || 'Copy';
            button.querySelector('i').className = 'bi bi-clipboard';
          }, 2000);
        });
      });
      wrapper.appendChild(button);
    });
  };

  /** Starts all loaded extensions inside root (default: the document). */
  Cronyx.init = (root = document) => {
    tables(root);
    selects(root);
    datepickers(root);
    initCharts(root);
    uploads(root);
    richtext(root);
    code(root);
  };

  /**
   * Flash messages handed over by the ThemeHelper (Cronyx.sweetalert.flash).
   * SweetAlert2 shows one at a time: dialogs first, then the toasts.
   */
  const flash = async () => {
    const toastTypes = config.flashToast || [];
    const items = config.flash || [];
    const isToast = (item) => toastTypes.includes(item.type);
    const opts = (item) => (item.html ? { text: undefined, html: item.message } : {});
    for (const item of items.filter((i) => !isToast(i))) {
      await Cronyx.alert(item.message, item.type, opts(item));
    }
    for (const item of items.filter(isToast)) {
      await Cronyx.toast(item.message, item.type, opts(item));
    }
  };

  const start = () => {
    Cronyx.init();
    flash();
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
