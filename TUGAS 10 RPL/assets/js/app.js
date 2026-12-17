/* Interaksi kecil: dialog (modal), kolom kata sandi, buka dialog otomatis. */
document.addEventListener('click', function (ev) {
  var opener = ev.target.closest('[data-open]');
  if (opener) {
    var dlg = document.getElementById(opener.dataset.open);
    if (!dlg) return;
    dlg.querySelectorAll('[data-fill]').forEach(function (el) { el.textContent = opener.dataset[el.dataset.fill] || ''; });
    dlg.querySelectorAll('[data-fill-value]').forEach(function (el) { el.value = opener.dataset[el.dataset.fillValue] || ''; });
    dlg.querySelectorAll('[data-when-key]').forEach(function (el) {
      el.classList.toggle('hide', (opener.dataset[el.dataset.whenKey] || '') !== el.dataset.whenVal);
    });
    dlg.showModal();
    return;
  }
  if (ev.target.closest('[data-close]')) {
    var d = ev.target.closest('dialog');
    if (d) d.close();
    return;
  }
  if (ev.target.tagName === 'DIALOG') { ev.target.close(); return; }
  var eye = ev.target.closest('[data-toggle-pass]');
  if (eye) {
    var input = document.getElementById(eye.dataset.togglePass);
    if (input) input.type = input.type === 'password' ? 'text' : 'password';
  }
});

document.addEventListener('DOMContentLoaded', function () {
  var auto = document.body.dataset.openDialog;
  if (auto) {
    var d = document.getElementById(auto);
    if (d && d.showModal) d.showModal();
  }
});
