<?php
require_once __DIR__ . '/../admin/includes/settings.php';
$help_settings = isset($conn) ? get_admin_settings($conn) : admin_settings_defaults();
$support_email = htmlspecialchars($help_settings['support_email'] ?? 'support@digishop.com');
$support_phone = htmlspecialchars($help_settings['support_phone'] ?? '+233 20 000 0000');
$support_phone_link = preg_replace('/[^0-9+]/', '', $help_settings['support_phone'] ?? '+233200000000');
?>
<style>
.help-fab{
  position:fixed;
  left:16px;
  bottom:18px;
  z-index:1600;
  width:48px;
  height:48px;
  border:none;
  border-radius:50%;
  background:linear-gradient(135deg,#0f172a 0%, #1e293b 100%);
  color:#fff;
  box-shadow:0 14px 28px rgba(15,23,42,.18);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:18px;
  cursor:pointer;
}
.help-panel{
  position:fixed;
  left:16px;
  bottom:76px;
  width:min(320px,calc(100vw - 24px));
  max-height:min(560px,calc(100vh - 112px));
  background:#fff;
  border:1px solid #e5e7eb;
  border-radius:18px;
  overflow:hidden;
  box-shadow:0 20px 42px rgba(15,23,42,.16);
  z-index:1600;
  display:none;
  flex-direction:column;
}
.help-panel.show{display:flex;}
.help-head{
  padding:13px 14px;
  background:linear-gradient(135deg,#0f172a 0%, #1f2937 100%);
  color:#fff;
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:10px;
}
.help-head h5{
  font-size:13px;
  font-weight:800;
  margin:0 0 4px;
}
.help-badge{
  display:inline-flex;
  align-items:center;
  gap:6px;
  margin-bottom:8px;
  padding:5px 9px;
  border-radius:999px;
  background:rgba(245,158,11,.14);
  color:#FDE68A;
  font-size:9px;
  font-weight:800;
  letter-spacing:.08em;
  text-transform:uppercase;
}
.help-head p{
  font-size:11px;
  color:rgba(255,255,255,.72);
  margin:0;
  line-height:1.45;
}
.help-close{
  width:28px;
  height:28px;
  border:none;
  border-radius:8px;
  background:rgba(255,255,255,.12);
  color:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  font-size:13px;
  flex-shrink:0;
}
.help-body{
  padding:11px;
  overflow:auto;
  display:flex;
  flex-direction:column;
  gap:10px;
}
.help-quick{
  display:flex;
  flex-wrap:wrap;
  gap:8px;
}
.help-chip{
  border:1px solid #e5e7eb;
  background:#f8fafc;
  color:#0f172a;
  border-radius:999px;
  padding:7px 10px;
  font-size:11px;
  font-weight:700;
  cursor:pointer;
}
.help-chat{
  display:flex;
  flex-direction:column;
  gap:10px;
}
.help-msg{
  max-width:88%;
  padding:9px 10px;
  border-radius:12px;
  font-size:11.5px;
  line-height:1.5;
}
.help-msg.bot{
  align-self:flex-start;
  background:#f8fafc;
  color:#0f172a;
  border:1px solid #e5e7eb;
}
.help-msg.bot strong{
  display:block;
  font-size:10px;
  color:#475569;
  margin-bottom:4px;
  text-transform:uppercase;
  letter-spacing:.06em;
}
.help-msg.user{
  align-self:flex-end;
  background:#0f172a;
  color:#fff;
}
.help-msg.typing{
  display:inline-flex;
  align-items:center;
  gap:6px;
}
.help-dots{
  display:inline-flex;
  gap:4px;
}
.help-dots span{
  width:6px;
  height:6px;
  border-radius:50%;
  background:#94a3b8;
  animation:helpPulse 1s infinite ease-in-out;
}
.help-dots span:nth-child(2){animation-delay:.15s;}
.help-dots span:nth-child(3){animation-delay:.3s;}
@keyframes helpPulse{
  0%,80%,100%{transform:scale(.75);opacity:.45;}
  40%{transform:scale(1);opacity:1;}
}
.help-services{
  display:grid;
  gap:8px;
}
.help-link{
  display:flex;
  align-items:center;
  gap:10px;
  padding:9px 10px;
  border-radius:12px;
  background:#fff;
  border:1px solid #e5e7eb;
  text-decoration:none;
  color:#0f172a;
  font-size:11.5px;
  font-weight:700;
}
.help-link small{
  display:block;
  font-size:10px;
  color:#6b7280;
  font-weight:600;
}
.help-form{
  display:flex;
  gap:8px;
  padding:10px 11px 11px;
  border-top:1px solid #e5e7eb;
  background:#fff;
}
.help-input{
  flex:1;
  border:1px solid #d1d5db;
  border-radius:10px;
  padding:9px 10px;
  font-size:11.5px;
  outline:none;
}
.help-send{
  border:none;
  border-radius:10px;
  width:38px;
  height:38px;
  background:#f59e0b;
  color:#111827;
  display:flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  font-size:14px;
}
@media(max-width:640px){
  .help-fab{left:12px;bottom:12px;width:44px;height:44px;}
  .help-panel{left:12px;bottom:64px;width:min(300px,calc(100vw - 24px));}
}
</style>

<button type="button" class="help-fab" id="help-fab" aria-label="Open help assistant">
  <i class="bi bi-chat-dots-fill"></i>
</button>

<div class="help-panel" id="help-panel" aria-hidden="true">
  <div class="help-head">
    <div>
      <div class="help-badge"><i class="bi bi-stars"></i> AI Assistant</div>
      <h5>Digi AI</h5>
      <p>Ask me anything about orders, payments, delivery, returns, products, or your account.</p>
    </div>
    <button type="button" class="help-close" id="help-close" aria-label="Close help">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <div class="help-body">
    <div class="help-quick">
      <button type="button" class="help-chip" data-help-question="How do I track my order?">Track order</button>
      <button type="button" class="help-chip" data-help-question="What payment methods do you accept?">Payments</button>
      <button type="button" class="help-chip" data-help-question="How do returns work?">Returns</button>
      <button type="button" class="help-chip" data-help-question="I need help with my account">Account help</button>
      <button type="button" class="help-chip" data-help-question="I want to talk to customer service">Talk to support</button>
    </div>

    <div class="help-chat" id="help-chat">
      <div class="help-msg bot"><strong>Digi AI</strong>Hi, I am your AI shopping assistant. I can guide you with orders, payments, delivery, products, returns, and account questions. If you need a person, I can send you to customer service too.</div>
    </div>

    <div class="help-services">
      <a href="support.php" class="help-link">
        <i class="bi bi-headset"></i>
        <span>Customer service page<small>Open the full support page</small></span>
      </a>
      <a href="tel:<?= htmlspecialchars($support_phone_link) ?>" class="help-link">
        <i class="bi bi-telephone-fill"></i>
        <span>Call support<small><?= $support_phone ?></small></span>
      </a>
      <a href="mailto:<?= $support_email ?>" class="help-link">
        <i class="bi bi-envelope-fill"></i>
        <span>Email support<small><?= $support_email ?></small></span>
      </a>
    </div>
  </div>

  <form class="help-form" id="help-form">
    <input type="text" class="help-input" id="help-input" placeholder="Ask something..." autocomplete="off">
    <button type="submit" class="help-send" aria-label="Send help message">
      <i class="bi bi-send-fill"></i>
    </button>
  </form>
</div>

<script>
(function () {
  var fab = document.getElementById('help-fab');
  var panel = document.getElementById('help-panel');
  var closeBtn = document.getElementById('help-close');
  var form = document.getElementById('help-form');
  var input = document.getElementById('help-input');
  var chat = document.getElementById('help-chat');

  if (!fab || !panel || !closeBtn || !form || !input || !chat) return;

  function togglePanel(show) {
    panel.classList.toggle('show', show);
    panel.setAttribute('aria-hidden', show ? 'false' : 'true');
    if (show) input.focus();
  }

  function addMessage(role, text) {
    var msg = document.createElement('div');
    msg.className = 'help-msg ' + role;
    if (role === 'bot') {
      msg.innerHTML = '<strong>Digi AI</strong>' + text.replace(/\n/g, '<br>');
    } else {
      msg.textContent = text;
    }
    chat.appendChild(msg);
    chat.scrollTop = chat.scrollHeight;
    return msg;
  }

  function showTyping() {
    var msg = document.createElement('div');
    msg.className = 'help-msg bot typing';
    msg.innerHTML = '<strong>Digi AI</strong><span>Thinking</span><span class="help-dots"><span></span><span></span><span></span></span>';
    chat.appendChild(msg);
    chat.scrollTop = chat.scrollHeight;
    return msg;
  }

  function getReply(message) {
    var text = message.toLowerCase();
    var path = (window.location.pathname || '').toLowerCase();

    if (text.includes('human') || text.includes('agent') || text.includes('customer service') || text.includes('support')) {
      return 'I can hand you over to customer service.\nUse the support page, call support, or send an email using the options below.';
    }
    if (text.includes('track') || text.includes('order')) {
      return 'You can track orders from the Orders page after signing in.\nIf an order looks delayed, missing, or incorrect, use customer service with your order number.';
    }
    if (text.includes('pay') || text.includes('payment') || text.includes('momo') || text.includes('card')) {
      return 'This store supports checkout payment options like Mobile Money and card where enabled.\nIf payment fails, the fastest next step is customer service so the team can verify the order and payment attempt.';
    }
    if (text.includes('return') || text.includes('refund')) {
      return 'Returns and refunds are handled through store support.\nInclude your order number, product name, and reason so the team can help you faster.';
    }
    if (text.includes('account') || text.includes('login') || text.includes('password')) {
      return 'If you are having account trouble, try signing in again first.\nIf that does not work, customer service can help with account recovery or access issues.';
    }
    if (text.includes('delivery') || text.includes('shipping')) {
      return 'Delivery timing depends on your order, stock status, and location.\nFor a specific delivery problem, contact customer service with your order reference.';
    }
    if (text.includes('product') || text.includes('item') || text.includes('buy')) {
      if (path.indexOf('product.php') !== -1) {
        return 'You are on a product page now, so you can review the product details and add it to cart from here.\nIf you are unsure about stock or delivery, customer service can confirm it for you.';
      }
      return 'You can browse products by category on the homepage and open any product card for more details.\nIf you need help choosing, ask me what kind of item you want.';
    }
    if (text.includes('hello') || text.includes('hi') || text.includes('hey')) {
      return 'Hello. I am Digi AI, here to help you shop faster.\nYou can ask me about orders, payments, delivery, returns, products, or account help.';
    }
    return 'I can help with orders, delivery, payments, returns, product questions, and account support.\nIf you want a real person, say "customer service" and I will point you there.';
  }

  fab.addEventListener('click', function () {
    togglePanel(!panel.classList.contains('show'));
  });

  closeBtn.addEventListener('click', function () {
    togglePanel(false);
  });

  document.addEventListener('click', function (event) {
    if (!panel.classList.contains('show')) return;
    if (panel.contains(event.target) || fab.contains(event.target)) return;
    togglePanel(false);
  });

  document.querySelectorAll('[data-help-question]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var question = chip.getAttribute('data-help-question') || '';
      addMessage('user', question);
      togglePanel(true);
      var typing = showTyping();
      setTimeout(function () {
        typing.remove();
        addMessage('bot', getReply(question));
      }, 500);
    });
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var message = input.value.trim();
    if (!message) return;
    addMessage('user', message);
    input.value = '';
    var typing = showTyping();
    setTimeout(function () {
      typing.remove();
      addMessage('bot', getReply(message));
    }, 550);
  });
})();
</script>
