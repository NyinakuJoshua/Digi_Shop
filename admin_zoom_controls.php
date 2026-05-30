<style>
.admin-zoom-control{
  position:fixed;
  right:16px;
  bottom:16px;
  z-index:1200;
  display:flex;
  align-items:center;
  gap:8px;
  padding:10px 12px;
  border:1px solid rgba(17,24,39,.12);
  border-radius:999px;
  background:rgba(14,17,23,.92);
  color:#fff;
  box-shadow:0 18px 40px rgba(15,23,42,.18);
  backdrop-filter:blur(10px);
}
.admin-zoom-btn{
  width:34px;
  height:34px;
  border:none;
  border-radius:50%;
  background:#1f2937;
  color:#fff;
  font-size:18px;
  font-weight:700;
  line-height:1;
  display:flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  transition:background .15s ease, transform .15s ease;
}
.admin-zoom-btn:hover{
  background:#374151;
  transform:translateY(-1px);
}
.admin-zoom-readout{
  min-width:54px;
  text-align:center;
  font-size:12px;
  font-weight:700;
  letter-spacing:.04em;
}
.admin-zoom-reset{
  border:none;
  border-radius:999px;
  background:#f59e0b;
  color:#111827;
  padding:8px 12px;
  font-size:11px;
  font-weight:800;
  letter-spacing:.04em;
  cursor:pointer;
  transition:transform .15s ease, filter .15s ease;
}
.admin-zoom-reset:hover{
  filter:brightness(1.03);
  transform:translateY(-1px);
}
@media(max-width:720px){
  .admin-zoom-control{
    right:10px;
    bottom:10px;
    gap:6px;
    padding:8px 10px;
  }
  .admin-zoom-btn{
    width:30px;
    height:30px;
    font-size:16px;
  }
  .admin-zoom-readout{
    min-width:46px;
    font-size:11px;
  }
  .admin-zoom-reset{
    padding:7px 10px;
    font-size:10px;
  }
}
</style>

<div class="admin-zoom-control" id="adminZoomControl" aria-label="Admin zoom controls">
  <button type="button" class="admin-zoom-btn" data-zoom-action="out" aria-label="Zoom out">-</button>
  <div class="admin-zoom-readout" id="adminZoomReadout">100%</div>
  <button type="button" class="admin-zoom-btn" data-zoom-action="in" aria-label="Zoom in">+</button>
  <button type="button" class="admin-zoom-reset" data-zoom-action="reset">Reset</button>
</div>

<script>
(function () {
  var storageKey = 'digishop_admin_zoom';
  var defaultZoom = 1;
  var minZoom = 0.8;
  var maxZoom = 1.2;
  var step = 0.1;
  var root = document.documentElement;
  var readout = document.getElementById('adminZoomReadout');
  var control = document.getElementById('adminZoomControl');

  if (!root || !readout || !control) return;

  function clamp(value) {
    return Math.min(maxZoom, Math.max(minZoom, value));
  }

  function normalize(value) {
    return Math.round(clamp(value) * 100) / 100;
  }

  function applyZoom(value) {
    var zoom = normalize(value);
    root.style.zoom = zoom;
    readout.textContent = Math.round(zoom * 100) + '%';
    try {
      localStorage.setItem(storageKey, String(zoom));
    } catch (error) {}
  }

  function currentZoom() {
    var saved = defaultZoom;
    try {
      saved = parseFloat(localStorage.getItem(storageKey) || String(defaultZoom));
    } catch (error) {}
    return Number.isFinite(saved) ? normalize(saved) : defaultZoom;
  }

  applyZoom(currentZoom());

  control.addEventListener('click', function (event) {
    var button = event.target.closest('[data-zoom-action]');
    if (!button) return;

    var action = button.getAttribute('data-zoom-action');
    var nextZoom = currentZoom();

    if (action === 'in') nextZoom += step;
    if (action === 'out') nextZoom -= step;
    if (action === 'reset') nextZoom = defaultZoom;

    applyZoom(nextZoom);
  });
})();
</script>
