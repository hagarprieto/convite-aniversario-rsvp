'use strict';

document.addEventListener('DOMContentLoaded', function () {

  /* ── Phone formatter ──────────────────────────────────────── */
  var phoneInput = document.getElementById('phone');
  if (phoneInput) {
    phoneInput.addEventListener('input', function () {
      var digits = this.value.replace(/\D/g, '').slice(0, 11);
      var fmt = digits;
      if (digits.length > 7) {
        fmt = digits.length === 11
          ? '(' + digits.slice(0,2) + ') ' + digits.slice(2,7) + '-' + digits.slice(7)
          : '(' + digits.slice(0,2) + ') ' + digits.slice(2,6) + '-' + digits.slice(6);
      } else if (digits.length > 2) {
        fmt = '(' + digits.slice(0,2) + ') ' + digits.slice(2);
      } else if (digits.length > 0) {
        fmt = '(' + digits;
      }
      this.value = fmt;
    });
  }

  /* ── RSVP option toggle ───────────────────────────────────── */
  var rsvpOptions  = document.querySelectorAll('.rsvp-option');
  var statusInput  = document.getElementById('status-input');
  var submitBtn    = document.getElementById('submit-btn');
  var companionSec = document.getElementById('companion-section');

  rsvpOptions.forEach(function (btn) {
    btn.addEventListener('click', function () {
      rsvpOptions.forEach(function (b) { b.classList.remove('active'); });
      this.classList.add('active');
      if (statusInput) statusInput.value = this.dataset.status;

      if (companionSec) {
        companionSec.style.display = (this.dataset.status === 'confirmed') ? 'block' : 'none';
      }
      if (submitBtn) submitBtn.disabled = false;
    });
  });

  /* ── Companion counter ────────────────────────────────────── */
  var decBtn      = document.getElementById('decrement');
  var incBtn      = document.getElementById('increment');
  var counterDisp = document.getElementById('counter-display');
  var compInput   = document.getElementById('companions');

  if (decBtn && incBtn && counterDisp && compInput) {
    var maxVal = parseInt(compInput.dataset.max || '0', 10);

    function updateCounter(v) {
      var nv = Math.max(0, Math.min(v, maxVal));
      counterDisp.textContent = nv;
      compInput.value         = nv;
      decBtn.disabled = (nv === 0);
      incBtn.disabled = (nv === maxVal);
    }

    decBtn.addEventListener('click', function () { updateCounter(parseInt(compInput.value, 10) - 1); });
    incBtn.addEventListener('click', function () { updateCounter(parseInt(compInput.value, 10) + 1); });
    updateCounter(parseInt(compInput.value, 10) || 0);
  }

  /* ── PIX QR Code modal ────────────────────────────────────── */
  var pixBtns    = document.querySelectorAll('.gift-pix-btn');
  var modal      = document.getElementById('qr-modal');
  var closeBtn   = document.getElementById('modal-close');
  var canvas     = document.getElementById('qrcode-canvas');
  var mTitle     = document.getElementById('modal-gift-name');
  var mSub       = document.getElementById('modal-gift-value');
  var guestIdEl  = document.getElementById('guest-id');
  var guestId    = guestIdEl ? parseInt(guestIdEl.value, 10) : null;

  function openModal(payload, name, value) {
    if (!modal) return;
    if (mTitle)  mTitle.textContent  = name;
    if (mSub)    mSub.textContent    = 'R$ ' + value;

    if (canvas && typeof QRCode !== 'undefined') {
      QRCode.toCanvas(canvas, payload, {
        width: 220, margin: 1,
        color: { dark: '#000000', light: '#ffffff' }
      }, function (err) { if (err) console.error('QRCode error:', err); });
    }
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }

  pixBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      // Silent logging of gift click
      if (guestId && this.dataset.giftId) {
        fetch('api/log-gift-click.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            gift_id: parseInt(this.dataset.giftId, 10),
            guest_id: guestId
          })
        }).catch(function (err) {
          // Silently ignore any errors
        });
      }
      // Open modal regardless of logging success/failure
      openModal(this.dataset.pix, this.dataset.name, this.dataset.value);
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  if (modal)    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
  });

});
