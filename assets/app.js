/* AK Computers - one small JavaScript file for the whole site. */
(function () {
  'use strict';

  var cfg = window.AK || {};
  var csrf = cfg.csrf || '';
  var loggedIn = cfg.loggedIn === true || cfg.loggedIn === 1 || cfg.loggedIn === '1';
  var base = 'index.php';

  function $(id) { return document.getElementById(id); }
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch];
    });
  }
  function money(value) {
    return '₹' + Number(value || 0).toLocaleString('en-IN', {
      minimumFractionDigits: 2, maximumFractionDigits: 2
    });
  }
  function url(page, params) {
    var p = { p: page };
    Object.keys(params || {}).forEach(function (k) { p[k] = params[k]; });
    return base + '?' + new URLSearchParams(p).toString();
  }

  /* ---------- Small shared UI ---------- */
  var toggle = $('navToggle');
  var nav = $('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', nav.classList.contains('open') ? 'true' : 'false');
    });
  }

  window.showToast = function (message, type) {
    var box = $('toastBox');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toastBox';
      box.className = 'toast-box';
      document.body.appendChild(box);
    }
    var t = type || 'success';
    var icons = { success: '\u2713', error: '!', warn: '\u26A0', info: 'i' };
    var el = document.createElement('div');
    el.className = 'toast toast-' + t;
    el.setAttribute('role', t === 'error' ? 'alert' : 'status');

    var icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.textContent = icons[t] || icons.success;

    var body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;

    var close = document.createElement('button');
    close.className = 'toast-close';
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '&times;';

    el.appendChild(icon);
    el.appendChild(body);
    el.appendChild(close);
    box.appendChild(el);

    requestAnimationFrame(function () { el.classList.add('show'); });
    var timer = setTimeout(dismiss, 4500);
    function dismiss() {
      clearTimeout(timer);
      el.classList.remove('show');
      el.classList.add('hide');
      setTimeout(function () { el.remove(); }, 260);
    }
    close.addEventListener('click', dismiss);
  };

  document.querySelectorAll('.flash').forEach(function (el) {
    var close = document.createElement('button');
    close.className = 'flash-close';
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '&times;';
    el.appendChild(close);
    var timer = setTimeout(dismiss, 6000);
    function dismiss() {
      clearTimeout(timer);
      el.classList.add('hide');
      setTimeout(function () { el.remove(); }, 260);
    }
    close.addEventListener('click', dismiss);
  });

  function openModal(opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      var overlay = document.createElement('div');
      overlay.className = 'modal-overlay';
      var type = opts.type || 'info';
      var icons = { danger: '\u2715', warn: '!', info: 'i', success: '\u2713' };
      var inputId = 'modalInput' + Date.now();
      overlay.innerHTML =
        '<div class="modal" role="dialog" aria-modal="true" aria-label="Dialog">' +
          '<div class="modal-head">' +
            '<div class="modal-icon ' + type + '">' + (icons[type] || 'i') + '</div>' +
            '<div><h3 class="modal-title"></h3><p class="modal-message"></p></div>' +
          '</div>' +
          (opts.prompt ? '<div class="modal-body"><input class="modal-input" id="' + inputId + '" type="text"></div>' : '') +
          '<div class="modal-actions">' +
            '<button type="button" class="btn btn-ghost modal-cancel"></button>' +
            '<button type="button" class="btn modal-ok"></button>' +
          '</div>' +
        '</div>';
      overlay.querySelector('.modal-title').textContent = opts.title || 'Confirm';
      overlay.querySelector('.modal-message').textContent = opts.message || '';
      var cancelBtn = overlay.querySelector('.modal-cancel');
      var okBtn = overlay.querySelector('.modal-ok');
      cancelBtn.textContent = opts.cancelText || 'Cancel';
      okBtn.textContent = opts.confirmText || 'OK';
      if (type === 'danger') okBtn.className = 'btn btn-danger modal-ok';
      var input = opts.prompt ? overlay.querySelector('.modal-input') : null;
      if (input) {
        input.value = opts.defaultValue || '';
        input.placeholder = opts.placeholder || '';
      }

      function close(val) {
        overlay.classList.remove('show');
        setTimeout(function () { overlay.remove(); }, 200);
        document.removeEventListener('keydown', onKey);
        resolve(val);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(opts.prompt ? null : false); }
        if (e.key === 'Enter' && opts.prompt && e.target === input) { e.preventDefault(); close(input.value); }
      }
      cancelBtn.addEventListener('click', function () { close(opts.prompt ? null : false); });
      okBtn.addEventListener('click', function () { close(opts.prompt ? input.value : true); });
      overlay.addEventListener('click', function (e) { if (e.target === overlay) close(opts.prompt ? null : false); });
      document.addEventListener('keydown', onKey);
      document.body.appendChild(overlay);
      requestAnimationFrame(function () {
        overlay.classList.add('show');
        (input || okBtn).focus();
        if (input) input.select();
      });
    });
  }
  window.uiConfirm = function (message, opts) {
    opts = opts || {};
    return openModal({
      type: opts.type || 'warn',
      title: opts.title || 'Please confirm',
      message: message,
      confirmText: opts.confirmText || 'Confirm',
      cancelText: opts.cancelText || 'Cancel'
    });
  };
  window.uiPrompt = function (message, opts) {
    opts = opts || {};
    return openModal({
      type: opts.type || 'info',
      title: opts.title || 'Input required',
      message: message,
      prompt: true,
      defaultValue: opts.defaultValue || '',
      placeholder: opts.placeholder || '',
      confirmText: opts.confirmText || 'Save',
      cancelText: opts.cancelText || 'Cancel'
    });
  };

  document.querySelectorAll('[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
      event.preventDefault();
      var msg = form.dataset.confirm || 'Are you sure?';
      var isDanger = /delete|remove|cancel/i.test(msg);
      window.uiConfirm(msg, {
        type: isDanger ? 'danger' : 'warn',
        title: isDanger ? 'Confirm action' : 'Please confirm',
        confirmText: isDanger ? 'Yes, continue' : 'Confirm'
      }).then(function (ok) {
        if (ok) { form.dataset.confirmed = '1'; form.submit(); }
      });
    });
  });

  /* Admin component form: show only the fields used by the chosen category. */
  var categorySelect = $('categorySelect');
  if (categorySelect) {
    var fields = {
      cpu: ['socket', 'tdp'],
      motherboard: ['socket', 'ram_type', 'form_factor'],
      ram: ['ram_type'],
      gpu: ['tdp', 'gpu_length_mm'],
      storage: ['storage_interface'],
      psu: ['wattage'],
      case: ['form_factor', 'gpu_length_mm', 'cooler_height_mm'],
      cooler: ['socket', 'cooler_height_mm', 'tdp']
    };
    function revealFields() {
      var show = fields[categorySelect.value] || [];
      document.querySelectorAll('.spec-field').forEach(function (wrap) {
        wrap.style.display = show.indexOf(wrap.dataset.spec) !== -1 ? '' : 'none';
      });
    }
    categorySelect.addEventListener('change', revealFields);
    revealFields();
  }

  /* ---------- JSON helper ---------- */
  function post(action, payload) {
    var body = Object.assign({}, payload || {}, { csrf_token: csrf });
    return fetch(base + '?ajax=' + encodeURIComponent(action), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(body)
    }).then(function (res) { return res.json(); });
  }
  function getParts(params) {
    params.ajax = 'parts';
    return fetch(base + '?' + new URLSearchParams(params).toString())
      .then(function (res) { return res.json(); });
  }
  function needLogin(hint) {
    if (loggedIn) return false;
    window.showToast('Please log in' + (hint ? ' to ' + hint : '') + '.', 'error');
    setTimeout(function () {
      location.href = url('login', { redirect: location.search.replace(/^\?/, '') });
    }, 900);
    return true;
  }

  /* ---------- PC Builder ---------- */
  var dataEl = $('builderData');
  if (!dataEl) return;

  var STORAGE_KEY = 'ak_pc_builder_v1';
  var editableQty = ['ram', 'storage'];
  var categories = JSON.parse(dataEl.dataset.categories || '[]');
  var build = {};
  try { build = JSON.parse(dataEl.dataset.build || '{}'); } catch (e) { build = {}; }
  if (!Object.keys(build).length) {
    try { build = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '{}'); } catch (e) { build = {}; }
  }
  var loadedBuildId = parseInt(dataEl.dataset.buildId || '0', 10);
  var activeCategory = categories.length ? categories[0].slug : '';
  var lastParts = [];
  var lastCheck = null;

  var stepList = $('stepList');
  var partsArea = $('partsArea');
  var searchBox = $('partSearch');
  var brandBox = $('brandFilter');
  var sortBox = $('sortFilter');
  var stepTitle = $('stepTitle');
  var stepHint = $('stepHint');
  var qtyPicker = $('qtyPicker');
  var stepQty = $('stepQty');
  var qtyLabel = $('qtyLabel');
  var qtyHint = $('qtyHint');
  var pendingQty = {};

  function defaultQty(slug) { return slug === 'ram' ? 2 : 1; }
  function chosenQty(slug) {
    if (build[slug] && build[slug].qty) return parseInt(build[slug].qty, 10) || 1;
    return parseInt(pendingQty[slug], 10) || defaultQty(slug);
  }
  function updateQtyHint() {
    if (!qtyHint || !stepQty) return;
    if (activeCategory === 'ram') {
      qtyHint.textContent = parseInt(stepQty.value, 10) < 2
        ? 'One stick works, but 2 sticks are recommended for dual channel.'
        : '2 sticks are recommended for dual channel.';
    } else {
      qtyHint.textContent = 'Choose how many drives to add.';
    }
  }
  function syncQtyPicker() {
    if (!qtyPicker || !stepQty) return;
    var editable = editableQty.indexOf(activeCategory) !== -1;
    qtyPicker.hidden = !editable;
    if (!editable) return;
    qtyLabel.textContent = activeCategory === 'ram' ? 'RAM sticks' : 'Quantity';
    stepQty.value = String(chosenQty(activeCategory));
    updateQtyHint();
  }

  function saveState() {
    try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(build)); } catch (e) {}
  }

  function renderSteps() {
    if (!stepList) return;
    stepList.innerHTML = categories.map(function (cat) {
      var chosen = !!build[cat.slug];
      var cls = 'step-btn' + (cat.slug === activeCategory ? ' active' : '') + (chosen ? ' done' : '');
      return '<button type="button" class="' + cls + '" data-slug="' + esc(cat.slug) + '">' +
               '<span>' + esc(cat.name) + '<br><small class="muted">' + (chosen ? 'Selected' : 'Not selected') + '</small></span>' +
               '<span class="step-dot"></span>' +
             '</button>';
    }).join('');
    stepList.querySelectorAll('.step-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeCategory = btn.dataset.slug;
        renderSteps();
        prepareCategory();
      });
    });
  }

  function fillBrands(parts) {
    var brands = [];
    parts.forEach(function (p) { if (p.brand && brands.indexOf(p.brand) === -1) brands.push(p.brand); });
    brands.sort();
    var current = brandBox.value;
    brandBox.innerHTML = '<option value="">All brands</option>' + brands.map(function (b) {
      return '<option value="' + esc(b) + '">' + esc(b) + '</option>';
    }).join('');
    brandBox.value = brands.indexOf(current) !== -1 ? current : '';
  }

  function prepareCategory() {
    if (!stepTitle) return;
    var cat = categories.find(function (c) { return c.slug === activeCategory; });
    stepTitle.textContent = cat ? 'Choose ' + cat.name : 'Choose a part';
    stepHint.textContent = cat ? 'Step ' + cat.build_order + ' of ' + categories.length : '';
    syncQtyPicker();
    partsArea.innerHTML = '<div class="spinner">Loading parts...</div>';
    getParts({ category: activeCategory, build: JSON.stringify(build), qty: chosenQty(activeCategory) })
      .then(function (data) { fillBrands(data.parts || []); return loadParts(); })
      .catch(function () { partsArea.innerHTML = '<div class="alert alert-error">Could not load parts.</div>'; });
  }

  function loadParts() {
    partsArea.innerHTML = '<div class="spinner">Loading parts...</div>';
    return getParts({
      category: activeCategory,
      build: JSON.stringify(build),
      qty: chosenQty(activeCategory),
      search: searchBox.value.trim(),
      brand: brandBox.value,
      sort: sortBox.value
    }).then(function (data) {
      lastParts = data.parts || [];
      renderParts(lastParts);
    }).catch(function () {
      partsArea.innerHTML = '<div class="alert alert-error">Could not load parts.</div>';
    });
  }

  function renderParts(parts) {
    if (!parts.length) {
      partsArea.innerHTML = '<div class="alert alert-info">No parts found. Try another search or brand.</div>';
      return;
    }
    partsArea.innerHTML = parts.map(function (p) {
      var selected = !!p.selected;
      var qty = chosenQty(activeCategory);
      var qtyHtml = '';
      if (selected && editableQty.indexOf(activeCategory) !== -1) {
        qtyHtml = '<label class="small qty-control">Qty ' +
          '<select class="qty-select" data-id="' + p.id + '">' +
          [1, 2, 3, 4].map(function (n) {
            return '<option value="' + n + '"' + (n === parseInt(qty, 10) ? ' selected' : '') + '>' + n + '</option>';
          }).join('') + '</select></label>';
      }
      var stockClass = p.stock <= 0 ? 'badge-out' : (p.stock < 5 ? 'badge-low' : 'badge-ok');
      var stockText = p.stock <= 0 ? 'Out of stock' : (p.stock < 5 ? 'Low stock (' + p.stock + ')' : 'In stock');
      var blocked = !p.compatible && !selected;
      return '<div class="card part-option' + (blocked ? ' disabled' : '') + '">' +
               '<img src="' + esc(p.image) + '" alt="">' +
               '<div class="part-name">' + esc(p.name) + '</div>' +
               '<div class="small"><span class="badge ' + stockClass + '">' + stockText + '</span> ' +
                 (p.brand ? '<span class="muted">' + esc(p.brand) + '</span>' : '') + '</div>' +
               '<div class="price">' + esc(money(p.price)) + '</div>' +
               '<div class="small muted">' + (p.specs || []).map(esc).join(' · ') + '</div>' +
               '<div class="reason">' + (p.reason ? esc(p.reason) : '') + '</div>' +
               '<div class="row">' + qtyHtml +
                 '<button type="button" class="btn btn-sm choose-btn" data-id="' + p.id + '"' + (blocked ? ' disabled' : '') + '>' +
                   (selected ? 'Selected' : 'Choose') + '</button>' +
                 (selected ? '<button type="button" class="btn btn-sm btn-ghost remove-btn" data-id="' + p.id + '">Remove</button>' : '') +
               '</div>' +
             '</div>';
    }).join('');

    partsArea.querySelectorAll('.choose-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = parseInt(btn.dataset.id, 10);
        if (!lastParts.find(function (p) { return p.id === id; })) return;
        var qty = chosenQty(activeCategory);
        build[activeCategory] = { id: id, qty: qty };
        pendingQty[activeCategory] = qty;
        saveState();
        renderSteps();
        loadParts();
        refreshSummary();
      });
    });
    partsArea.querySelectorAll('.remove-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        delete build[activeCategory];
        saveState();
        renderSteps();
        loadParts();
        refreshSummary();
      });
    });
    partsArea.querySelectorAll('.qty-select').forEach(function (sel) {
      sel.addEventListener('change', function () {
        if (build[activeCategory]) {
          var qty = parseInt(sel.value, 10) || 1;
          build[activeCategory].qty = qty;
          pendingQty[activeCategory] = qty;
          syncQtyPicker();
          saveState();
          refreshSummary();
          loadParts();
        }
      });
    });
  }

  function refreshSummary() {
    return post('check', { build: build }).then(function (res) {
      if (!res.ok) return;
      lastCheck = res;
      var count = Object.keys(res.items || {}).length;
      $('stepCount').textContent = count + '/' + categories.length;
      $('progressBar').style.width = Math.round(count / categories.length * 100) + '%';
      $('summaryList').innerHTML = categories.map(function (cat) {
        var item = res.items[cat.slug];
        var text = item ? money(Number(item.component.price) * item.qty) + ' ×' + item.qty : '—';
        return '<li><span>' + esc(cat.name) + '</span><span>' + esc(text) + '</span></li>';
      }).join('');
      $('summaryTotal').textContent = money(res.total);
      $('powerInfo').textContent = res.wattage
        ? 'Estimated power: ' + res.wattage + ' W · Recommended PSU: ' + res.recommended_psu + ' W'
        : 'Select a CPU or GPU to estimate power.';
      var buyBtn = $('buyBuild');
      if (buyBtn) buyBtn.hidden = count !== categories.length || count === 0;
      var html = '';
      if ((res.errors || []).length) {
        html += '<div class="alert alert-error"><strong>Problems:</strong><br>' +
          res.errors.map(function (m) { return '• ' + esc(m); }).join('<br>') + '</div>';
      }
      if ((res.warnings || []).length) {
        html += '<div class="alert alert-warn"><strong>Notes:</strong><br>' +
          res.warnings.map(function (m) { return '• ' + esc(m); }).join('<br>') + '</div>';
      }
      $('buildMessages').innerHTML = html;
    }).catch(function () {
      $('buildMessages').innerHTML = '<div class="alert alert-error">Could not check this build.</div>';
    });
  }

  function saveRequest(name, silent) {
    return post('save', { name: name, build: build, build_id: loadedBuildId }).then(function (res) {
      if (!res.ok) {
        window.showToast(res.error || 'Could not save build.', 'error');
        return null;
      }
      loadedBuildId = res.build_id;
      dataEl.dataset.buildId = String(loadedBuildId);
      dataEl.dataset.buildName = name;
      if (!silent) window.showToast(res.message || 'Build saved.');
      return res;
    }).catch(function () {
      window.showToast('Could not reach the server.', 'error');
      return null;
    });
  }

  $('saveBuild').addEventListener('click', function () {
    if (needLogin('save a build')) return;
    window.uiPrompt('Enter a name for this build so you can find it later.', {
      title: 'Save build',
      defaultValue: dataEl.dataset.buildName || 'My Custom Build',
      placeholder: 'Build name',
      confirmText: 'Save build'
    }).then(function (name) {
      if (name && name.trim()) saveRequest(name.trim(), false);
    });
  });
  $('addBuildCart').addEventListener('click', function () {
    if (needLogin('add a build to the cart')) return;
    post('cart', { action: 'add_build', build_id: 0, build: build, name: 'My Custom Build' })
      .then(function (res) {
        window.showToast(res.ok ? res.message : (res.error || 'Could not add to cart.'), res.ok ? 'success' : 'error');
      });
  });
  var buyBuildBtn = $('buyBuild');
  if (buyBuildBtn) buyBuildBtn.addEventListener('click', function () {
    if (needLogin('buy this build')) return;
    buyBuildBtn.disabled = true;
    post('cart', { action: 'add_build', build_id: 0, build: build, name: 'My Custom Build' })
      .then(function (res) {
        if (res.ok) {
          window.location = base + '?p=checkout';
          return;
        }
        window.showToast(res.error || 'Could not add to cart.', 'error');
        buyBuildBtn.disabled = false;
      })
      .catch(function () {
        window.showToast('Could not reach the server.', 'error');
        buyBuildBtn.disabled = false;
      });
  });
  $('printQuotation').addEventListener('click', function () {
    if (needLogin('print a quotation')) return;
    saveRequest(dataEl.dataset.buildName || 'My Custom Build', true).then(function (res) {
      if (res) window.open(base + '?p=quote&build_id=' + res.build_id, '_blank');
    });
  });
  $('shareBuild').addEventListener('click', function () {
    if (needLogin('share a build')) return;
    saveRequest(dataEl.dataset.buildName || 'My Custom Build', true).then(function (res) {
      if (!res) return;
      var link = location.origin + location.pathname + base.replace('index.php', '') +
        '?p=shared&token=' + encodeURIComponent(res.share_token);
      if (navigator.clipboard) {
        navigator.clipboard.writeText(link).then(function () { window.showToast('Share link copied.'); });
      } else {
        window.uiPrompt('Copy this share link:', {
          title: 'Share build',
          defaultValue: link,
          confirmText: 'Done',
          cancelText: 'Close'
        });
      }
    });
  });
  $('clearBuild').addEventListener('click', function () {
    window.uiConfirm('Remove all parts from this build? This cannot be undone.', {
      type: 'danger',
      title: 'Clear build',
      confirmText: 'Clear build'
    }).then(function (ok) {
      if (!ok) return;
      build = {};
      pendingQty = {};
      loadedBuildId = 0;
      dataEl.dataset.buildId = '0';
      saveState();
      renderSteps();
      prepareCategory();
      refreshSummary();
    });
  });

  [searchBox, brandBox, sortBox].forEach(function (el) {
    el.addEventListener('input', loadParts);
    el.addEventListener('change', loadParts);
  });

  if (stepQty) {
    stepQty.addEventListener('change', function () {
      var qty = parseInt(stepQty.value, 10) || 1;
      pendingQty[activeCategory] = qty;
      if (build[activeCategory]) {
        build[activeCategory].qty = qty;
        saveState();
        refreshSummary();
      }
      updateQtyHint();
      loadParts();
    });
  }

  renderSteps();
  prepareCategory();
  refreshSummary();
})();
