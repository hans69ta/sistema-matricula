/* auth.js · Pantallas de acceso: mostrar/ocultar contraseña y horario semanal en vivo */
(function () {
  // ---------- Mostrar / ocultar contraseña ----------
  document.querySelectorAll('.eye').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      var ver = input.type === 'password';
      input.type = ver ? 'text' : 'password';
      btn.setAttribute('aria-pressed', ver ? 'true' : 'false');
      btn.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
      input.focus();
    });
  });

  // ---------- Horario semanal: día actual y línea de la hora ----------
  var week = document.getElementById('week');
  if (!week) return;
  var DIAS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
  var MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
  var HORA_INI = 7, HORA_FIN = 17;
  var heads = week.querySelectorAll('.wk-day');
  var cols = week.querySelectorAll('.wk-col');
  var now = week.querySelector('.wk-now');
  var reloj = document.getElementById('reloj');

  function pintar() {
    var d = new Date();
    var hoy = (d.getDay() + 6) % 7;                 // 0 = lunes ... 6 = domingo
    var lunes = new Date(d.getFullYear(), d.getMonth(), d.getDate() - hoy);
    heads.forEach(function (h, i) {
      var f = new Date(lunes.getFullYear(), lunes.getMonth(), lunes.getDate() + i);
      h.querySelector('b').textContent = f.getDate();
      h.classList.toggle('today', i === hoy);
    });
    cols.forEach(function (c, i) { c.classList.toggle('today', i === hoy); });

    var h = d.getHours() + d.getMinutes() / 60;
    var dentro = hoy < 6 && h >= HORA_INI && h < HORA_FIN;
    now.style.display = dentro ? 'block' : 'none';
    if (dentro) {
      now.style.top = 'calc(var(--row) * ' + (h - HORA_INI).toFixed(3) + ')';
      now.querySelector('span').textContent = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    }
    if (reloj) reloj.textContent = DIAS[d.getDay()] + ' ' + d.getDate() + ' ' + MESES[d.getMonth()] + ' ' + d.getFullYear();
  }
  pintar();
  setInterval(pintar, 30000);
})();
