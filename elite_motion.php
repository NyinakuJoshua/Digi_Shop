<style>
html{scroll-behavior:smooth;}
body{
  position:relative;
  isolation:isolate;
}
body::before,
body::after{
  content:'';
  position:fixed;
  inset:auto;
  pointer-events:none;
  z-index:-1;
  filter:blur(70px);
  opacity:.55;
  transition:transform .8s ease, opacity .8s ease;
}
body::before{
  width:340px;
  height:340px;
  top:10%;
  right:-120px;
  background:radial-gradient(circle, rgba(245,158,11,.18) 0%, rgba(245,158,11,0) 72%);
}
body::after{
  width:300px;
  height:300px;
  bottom:4%;
  left:-110px;
  background:radial-gradient(circle, rgba(59,130,246,.12) 0%, rgba(59,130,246,0) 70%);
}
.elite-progress{
  position:fixed;
  top:0;
  left:0;
  width:100%;
  height:3px;
  z-index:25000;
  pointer-events:none;
}
.elite-progress-bar{
  width:0;
  height:100%;
  background:linear-gradient(90deg,#f59e0b 0%,#fbbf24 45%,#60a5fa 100%);
  box-shadow:0 0 18px rgba(245,158,11,.55);
  transform-origin:left center;
}
.navbar,
.topbar,
#sidebar,
.card,
.panel,
.data-table,
.summary-card,
.card-section,
.order-card,
.cart-items,
.product-card,
.rel-card,
.stat-card,
.chart-card,
.modal-box,
.filters-bar,
.table-wrap,
.hero,
.page-title,
.page-header,
.page-wrap > .empty,
.page-wrap > .cart-layout,
.page-wrap > .checkout-grid,
.page-wrap > .auth-card,
.page-wrap > .card,
.heading,
.social-stack,
.perks{
  transition:
    transform .38s cubic-bezier(.22,1,.36,1),
    box-shadow .38s cubic-bezier(.22,1,.36,1),
    border-color .28s ease,
    background-color .28s ease,
    opacity .28s ease;
  will-change:transform;
}
.navbar,
.topbar{
  backdrop-filter:blur(16px);
  box-shadow:0 12px 30px rgba(15,23,42,.08);
}
.hero,
.card,
.panel,
.data-table,
.summary-card,
.card-section,
.order-card,
.cart-items,
.product-card,
.rel-card,
.stat-card,
.chart-card,
.modal-box,
.filters-bar{
  box-shadow:
    0 1px 0 rgba(255,255,255,.72) inset,
    0 16px 40px rgba(15,23,42,.06);
}
.product-card:hover,
.rel-card:hover,
.order-card:hover,
.stat-card:hover,
.panel:hover,
.card:hover,
.summary-card:hover,
.card-section:hover,
.filters-bar:hover{
  transform:translateY(-5px);
  box-shadow:
    0 1px 0 rgba(255,255,255,.72) inset,
    0 20px 50px rgba(15,23,42,.11);
}
.cart-item:hover,
.data-table tbody tr:hover{
  transform:translateX(4px);
}
.nav-btn:hover,
.nav-search button:hover,
.btn-shop:hover,
.btn-view:hover,
.btn-submit:hover,
.btn-add-product:hover,
.btn-checkout:hover,
.btn-checkout-accent:hover,
.btn-add-cart:hover,
.btn-main:hover,
.btn-save:hover{
  transform:translateY(-2px);
  box-shadow:0 14px 26px rgba(15,23,42,.12);
}
.nav-logo-icon,
.logo-mark,
.slogo-icon,
.cart-count,
.admin-av{
  box-shadow:0 10px 24px rgba(245,158,11,.22);
}
.hero::after{
  content:'';
  position:absolute;
  inset:auto -10% -22% 20%;
  height:180px;
  background:radial-gradient(circle, rgba(255,255,255,.12) 0%, rgba(255,255,255,0) 72%);
  pointer-events:none;
}
.elite-reveal{
  opacity:0;
  transform:translateY(22px) scale(.985);
}
.elite-reveal.elite-visible{
  opacity:1;
  transform:translateY(0) scale(1);
}
body.elite-ui-ready .hero h1,
body.elite-ui-ready .heading h1,
body.elite-ui-ready .page-title{
  animation:eliteFloatIn .75s cubic-bezier(.22,1,.36,1) both;
}
body.elite-ui-ready .hero p,
body.elite-ui-ready .heading p{
  animation:eliteFloatIn .85s cubic-bezier(.22,1,.36,1) both;
}
@keyframes eliteFloatIn{
  from{opacity:0;transform:translateY(20px);}
  to{opacity:1;transform:translateY(0);}
}
@media (prefers-reduced-motion: reduce){
  html{scroll-behavior:auto;}
  body::before,
  body::after,
  .elite-progress-bar,
  .elite-reveal,
  .navbar,
  .topbar,
  #sidebar,
  .card,
  .panel,
  .data-table,
  .summary-card,
  .card-section,
  .order-card,
  .cart-items,
  .product-card,
  .rel-card,
  .stat-card,
  .chart-card,
  .modal-box,
  .filters-bar{
    animation:none !important;
    transition:none !important;
    transform:none !important;
  }
  .elite-reveal{opacity:1 !important;}
}
</style>

<div class="elite-progress" aria-hidden="true">
  <div class="elite-progress-bar" id="elite-progress-bar"></div>
</div>

<script>
(function () {
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var progressBar = document.getElementById('elite-progress-bar');

  function updateProgress() {
    if (!progressBar) return;
    var scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
    var scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
    var pct = scrollHeight > 0 ? Math.min(100, (scrollTop / scrollHeight) * 100) : 0;
    progressBar.style.width = pct + '%';
  }

  function markReady() {
    document.body.classList.add('elite-ui-ready');
    updateProgress();
  }

  function getRevealTargets() {
    var selectors = [
      '.hero',
      '.product-card',
      '.rel-card',
      '.summary-card',
      '.card-section',
      '.cart-item',
      '.order-card',
      '.data-table',
      '.stat-card',
      '.card',
      '.panel',
      '.chart-card',
      '.filters-bar',
      '.page-header',
      '.empty',
      '.social-stack',
      '.perks'
    ];
    return Array.from(document.querySelectorAll(selectors.join(',')));
  }

  document.addEventListener('DOMContentLoaded', function () {
    requestAnimationFrame(markReady);

    if (reduceMotion) return;

    var targets = getRevealTargets().filter(function (el) {
      return !el.closest('#page-loader-overlay');
    });

    if (!targets.length) return;

    targets.forEach(function (el, index) {
      el.classList.add('elite-reveal');
      el.style.transitionDelay = ((index % 6) * 70) + 'ms';
    });

    if (!('IntersectionObserver' in window)) {
      targets.forEach(function (el) { el.classList.add('elite-visible'); });
      return;
    }

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('elite-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

    targets.forEach(function (el) { observer.observe(el); });
  });

  window.addEventListener('scroll', updateProgress, { passive: true });
  window.addEventListener('resize', updateProgress);
  window.addEventListener('pageshow', updateProgress);
})();
</script>
