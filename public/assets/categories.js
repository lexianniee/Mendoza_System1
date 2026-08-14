/* ==========================================================================
 * CATEGORY DROPDOWN LOADER  (System 1 -> System 2 integration)
 *
 * Options are NEVER hardcoded. They are fetched at page load from the
 * Category Microservice running on port 81. The hostname is taken from the
 * current page, so the app also works when opened from another computer
 * (e.g. http://192.168.1.10 -> API at http://192.168.1.10:81).
 *
 * States handled: loading -> success | error(disable submit).
 * ========================================================================== */
(function () {
  'use strict';

  var select   = document.getElementById('category_id');
  if (!select) return;                       // page has no dropdown

  var form     = select.form;
  var statusEl = document.getElementById('category-status');
  var submitEl = form ? form.querySelector('button[type="submit"]') : null;
  // Pre-selected category for the Edit page (data-selected="3")
  var selected = select.getAttribute('data-selected') || '';

  var API_URL = 'http://' + window.location.hostname + ':81/api/categories.php';

  function setStatus(html, cls) {
    if (!statusEl) return;
    statusEl.className = 'alert alert-' + cls;
    statusEl.innerHTML = html;
    statusEl.style.display = 'block';
  }

  function fail(message) {
    select.innerHTML = '<option value="">Categories unavailable</option>';
    select.disabled  = true;
    if (submitEl) submitEl.disabled = true;
    setStatus(
      '<strong>Cannot reach the Category Microservice.</strong><br>' +
      message + '<br>Check that System 2 is running at <code>' + API_URL + '</code>, then ' +
      '<a href="">reload this page</a>. Saving is disabled until categories load.',
      'danger'
    );
  }

  // loading state
  select.disabled = true;
  select.innerHTML = '<option value="">Loading categories...</option>';
  if (submitEl) submitEl.disabled = true;
  setStatus('Loading categories from <code>' + API_URL + '</code> ...', 'info');

  fetch(API_URL, { headers: { Accept: 'application/json' } })
    .then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.json();
    })
    .then(function (json) {
      if (!json || json.success !== true || !Array.isArray(json.data)) {
        throw new Error(json && json.message ? json.message : 'Invalid API response.');
      }
      if (json.data.length === 0) {
        fail('The API responded but no active categories exist yet. Add one in System 2 first.');
        return;
      }

      select.innerHTML = '<option value="">-- Select a category --</option>';
      json.data.forEach(function (c) {
        var opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.category_name;
        // carry the name along so the server can snapshot it without a DB join
        opt.setAttribute('data-name', c.category_name);
        if (String(c.id) === String(selected)) opt.selected = true;   // Edit page
        select.appendChild(opt);
      });

      select.disabled = false;
      if (submitEl) submitEl.disabled = false;
      setStatus(json.data.length + ' categories loaded from System 2 API.', 'success');
      setTimeout(function () { if (statusEl) statusEl.style.display = 'none'; }, 2500);
    })
    .catch(function (err) { fail(String(err.message || err)); });
})();
