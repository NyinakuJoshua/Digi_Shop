<style>
.page-loader-overlay{
  position:fixed;
  inset:0;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:24px;
  background:rgba(15,23,42,.22);
  backdrop-filter:blur(3px);
  opacity:0;
  visibility:hidden;
  transition:opacity .18s ease, visibility .18s ease;
  z-index:20000;
}
.page-loader-overlay.show{
  opacity:1;
  visibility:visible;
}
.page-loader-card{
  min-width:190px;
  max-width:220px;
  padding:20px 18px;
  border-radius:18px;
  background:#fff;
  box-shadow:0 24px 60px rgba(15,23,42,.16);
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:12px;
  text-align:center;
}
.page-loader-spinner{
  width:42px;
  height:42px;
  border:4px solid rgba(245,158,11,.2);
  border-top-color:#f59e0b;
  border-radius:50%;
  animation:pageLoaderSpin .75s linear infinite;
}
.page-loader-title{
  font-size:15px;
  font-weight:800;
  color:#111827;
  line-height:1.2;
}
.page-loader-sub{
  font-size:12px;
  color:#6b7280;
  line-height:1.45;
}
@keyframes pageLoaderSpin{
  to{transform:rotate(360deg);}
}
</style>

<div class="page-loader-overlay" id="page-loader-overlay" aria-hidden="true">
  <div class="page-loader-card" role="status" aria-live="polite">
    <div class="page-loader-spinner"></div>
    <div class="page-loader-title">Loading</div>
    <div class="page-loader-sub">Please wait a moment...</div>
  </div>
</div>

<script>
(function () {
  var overlay = document.getElementById('page-loader-overlay');
  if (!overlay) return;

  var pending = 0;
  var minVisibleUntil = 0;
  var hideTimer = null;

  function render(isVisible) {
    overlay.classList.toggle('show', isVisible);
    overlay.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
  }

  function clearHideTimer() {
    if (hideTimer) {
      clearTimeout(hideTimer);
      hideTimer = null;
    }
  }

  function show(minMs) {
    pending += 1;
    minVisibleUntil = Math.max(minVisibleUntil, Date.now() + (minMs || 450));
    clearHideTimer();
    render(true);
  }

  function hide() {
    pending = Math.max(0, pending - 1);
    if (pending > 0) return;

    var wait = Math.max(0, minVisibleUntil - Date.now());
    clearHideTimer();
    hideTimer = setTimeout(function () {
      if (pending === 0) render(false);
    }, wait);
  }

  function forceHide() {
    pending = 0;
    minVisibleUntil = 0;
    clearHideTimer();
    render(false);
  }

  function track(promise, minMs) {
    show(minMs);
    return Promise.resolve(promise).finally(hide);
  }

  function navigate(url, minMs) {
    show(minMs);
    window.location.href = url;
  }

  window.DigiLoader = {
    show: show,
    hide: hide,
    forceHide: forceHide,
    track: track,
    navigate: navigate
  };

  window.addEventListener('pageshow', forceHide);

  document.addEventListener('click', function (event) {
    var link = event.target.closest('a');
    if (!link) return;
    if (link.dataset.noLoader !== undefined) return;

    var href = link.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#') return;

    var normalizedHref = href.toLowerCase();
    if (normalizedHref.indexOf('javascript:') === 0) return;
    if (normalizedHref.indexOf('mailto:') === 0) return;
    if (normalizedHref.indexOf('tel:') === 0) return;
    if (link.target && link.target !== '_self') return;
    if (link.hasAttribute('download')) return;

    show(450);
  }, true);

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.noLoader !== undefined) return;
    if (form.target && form.target !== '_self') return;
    show(500);
  }, true);

  document.addEventListener('change', function (event) {
    var field = event.target;
    if (!(field instanceof HTMLSelectElement)) return;
    if (field.disabled) return;
    if (field.dataset.noLoader !== undefined) return;

    var inlineHandler = (field.getAttribute('onchange') || '').toLowerCase();
    if (field.dataset.showLoader !== undefined || inlineHandler.indexOf('submit') !== -1 || inlineHandler.indexOf('location') !== -1) {
      show(450);
    }
  }, true);

  if (window.fetch) {
    var nativeFetch = window.fetch.bind(window);
    window.fetch = function (resource, options) {
      var fetchOptions = options || {};
      var skipLoader = !!fetchOptions.__skipLoader;

      if (fetchOptions && Object.prototype.hasOwnProperty.call(fetchOptions, '__skipLoader')) {
        fetchOptions = Object.assign({}, fetchOptions);
        delete fetchOptions.__skipLoader;
      }

      if (skipLoader) {
        return nativeFetch.call(window, resource, fetchOptions);
      }

      show(450);
      return nativeFetch.call(window, resource, fetchOptions).finally(hide);
    };
  }
})();
</script>
