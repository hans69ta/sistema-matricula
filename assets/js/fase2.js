/* Fase 2: comportamientos de notas, asistencia, docentes, trámites y anulaciones con motivo */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);

  // Anulaciones con motivo obligatorio (pagos y documentos)
  document.querySelectorAll('form[data-motivo]').forEach((f) =>
    f.addEventListener('submit', (e) => {
      const m = prompt(f.dataset.motivo);
      if (m === null) { e.preventDefault(); return; }
      if (m.trim().length < 3) { e.preventDefault(); alert('Indique un motivo de al menos 3 caracteres.'); return; }
      f.querySelector('[name=motivo]').value = m.trim();
    })
  );

  // Asistencia: marcar a todos con un mismo estado
  document.querySelectorAll('[data-marcar]').forEach((b) =>
    b.addEventListener('click', () => {
      document.querySelectorAll(`input[type=radio][value="${b.dataset.marcar}"]`).forEach((r) => (r.checked = true));
    })
  );

  // Trámites: el módulo/carrera solo aplica al certificado modular
  const tipo = $('#tipoTramite'), modular = $('#camposModular');
  if (tipo && modular) {
    const f = () => (modular.hidden = tipo.value !== 'CERTIFICADO_MODULAR');
    tipo.addEventListener('change', f); f();
  }

  // Notas: resalta en rojo las notas desaprobatorias mientras se escribe
  document.querySelectorAll('input.nota').forEach((i) => {
    const pintar = () => i.classList.toggle('bad-txt', i.value !== '' && Number(i.value) < 13);
    i.addEventListener('input', pintar); pintar();
  });

  // Docentes: carrera + semestre -> unidades didácticas
  const form = $('#formAsignar');
  if (form) {
    const car = $('#asigCarrera'), sem = $('#asigSemestre'), cur = $('#asigCurso');
    const cargar = async () => {
      cur.innerHTML = '<option value="">Elija carrera y semestre</option>';
      if (!car.value || !sem.value) return;
      try {
        const r = await fetch(`${form.dataset.url}?carrera=${encodeURIComponent(car.value)}&semestre=${encodeURIComponent(sem.value)}`, { credentials: 'same-origin' });
        const lista = await r.json();
        cur.innerHTML = '<option value="">Seleccione…</option>';
        lista.forEach((c) => { const o = document.createElement('option'); o.value = c.id; o.textContent = `${c.nombre} (${c.creditos} cr.)`; cur.append(o); });
        if (!lista.length) cur.innerHTML = '<option value="">Sin unidades registradas</option>';
      } catch (_) { cur.innerHTML = '<option value="">No se pudo cargar</option>'; }
    };
    car.addEventListener('change', cargar); sem.addEventListener('change', cargar);
  }
})();
