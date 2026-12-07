/* Sistema de Matrícula · lógica de cliente (menú, matrículas AJAX, pagos, panel) */
(() => {
  const $ = (s) => document.querySelector(s);

  // ---------- Comunes ----------
  const sidebar = $('#sidebar');
  $('#btnMenu')?.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', (e) => {
    if (sidebar?.classList.contains('open') && !sidebar.contains(e.target) && !e.target.closest('#btnMenu')) sidebar.classList.remove('open');
  });
  // Confirmación para formularios con data-confirm (eliminar / anular)
  document.querySelectorAll('form[data-confirm]').forEach((f) =>
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); })
  );
  document.querySelectorAll('.auto-submit').forEach((s) => s.addEventListener('change', () => s.form.submit()));
  setTimeout(() => document.querySelectorAll('.alert-ok').forEach((a) => (a.style.display = 'none')), 8000);

  // ---------- Búsqueda por DNI en tabla (Matrículas y Pagos) ----------
  const buscar = $('#buscar'), tabla = $('#tabla');
  if (buscar && tabla) {
    const filas = [...tabla.querySelectorAll('tbody tr[data-dni]')];
    const vacio = $('#sinResultados'), cont = $('#contador'), totalEl = $('#totalVisible');
    const pdf = $('#btnPdf'), xls = $('#btnExcel');
    const basePdf = pdf?.getAttribute('href'), baseXls = xls?.getAttribute('href');
    const fmt = (n) => 'S/ ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const filtrar = () => {
      buscar.value = buscar.value.replace(/\D/g, '');
      const q = buscar.value; let n = 0, suma = 0;
      filas.forEach((f) => {
        const ok = f.dataset.dni.startsWith(q);
        f.hidden = !ok;
        if (ok) { n++; suma += Number(f.dataset.monto || 0); }
      });
      vacio.hidden = n > 0; cont.textContent = n;
      if (totalEl) totalEl.textContent = fmt(suma);
      const suf = q ? `&dni=${q}` : '';
      if (pdf) pdf.href = basePdf + suf;
      if (xls) xls.href = baseXls + suf;
    };
    buscar.addEventListener('input', filtrar);
    $('#verTodos')?.addEventListener('click', () => { buscar.value = ''; filtrar(); buscar.focus(); });
    filtrar();
  }

  // ---------- Pagos: filtro del selector de estudiantes ----------
  const filtroEst = $('#filtroEst'), estSel = $('#estSelect');
  if (filtroEst && estSel) {
    const todas = [...estSel.options].map((o) => ({ v: o.value, t: o.textContent, s: o.selected }));
    filtroEst.addEventListener('input', () => {
      const q = filtroEst.value.trim().toLowerCase();
      const actual = estSel.value;
      estSel.innerHTML = '';
      todas.filter((o) => o.v === '' || o.t.toLowerCase().includes(q)).forEach((o) => {
        const op = new Option(o.t, o.v); op.selected = o.v === actual; estSel.add(op);
      });
      if (q && estSel.options.length === 2) estSel.selectedIndex = 1; // un único resultado: se selecciona solo
    });
  }

  // ---------- Alumnos: búsqueda en vivo por DNI o nombre ----------
  const buscarAl = $('#buscarAlumno');
  if (buscarAl) {
    const filasAl = [...document.querySelectorAll('#tablaAlumnos tbody tr[data-buscar]')];
    const vacioAl = $('#sinAlumnos');
    buscarAl.addEventListener('input', () => {
      const q = buscarAl.value.trim().toLowerCase(); let n = 0;
      filasAl.forEach((f) => { const ok = f.dataset.buscar.includes(q); f.hidden = !ok; if (ok) n++; });
      vacioAl.hidden = n > 0;
    });
  }

  // ---------- Matrículas: formulario con cursos dinámicos y edición ----------
  const form = $('#formMatricula');
  if (!form) return;
  const carrera = $('#carrera'), semestre = $('#semestre');
  const box = $('#cursos'), todos = $('#todos'), totalEl = $('#totalCreditos');
  const dni = $('#dni'), hint = $('#dniHint');
  let cursos = [], presel = [];

  const checks = () => [...box.querySelectorAll('input[type=checkbox]')];

  function actualizarTotal() {
    const marcados = checks().filter((c) => c.checked);
    totalEl.textContent = marcados.reduce((s, c) => s + Number(c.dataset.cr), 0);
    todos.checked = cursos.length > 0 && marcados.length === cursos.length;
  }

  function pintar() {
    box.innerHTML = '';
    if (!cursos.length) {
      box.innerHTML = '<p class="hint">No hay cursos registrados para esta combinación.</p>';
      todos.disabled = true;
    } else {
      todos.disabled = false;
      cursos.forEach((c) => {
        const l = document.createElement('label');
        l.className = 'check curso';
        const i = document.createElement('input');
        i.type = 'checkbox'; i.name = 'cursos[]'; i.value = c.id; i.dataset.cr = c.creditos;
        i.checked = presel.some((p) => (p.id && Number(p.id) === Number(c.id)) || (!p.id && p.nombre === c.nombre));
        i.addEventListener('change', actualizarTotal);
        const n = document.createElement('span'); n.textContent = c.nombre;
        const b = document.createElement('em'); b.textContent = c.creditos + ' cr.';
        l.append(i, n, b);
        box.append(l);
      });
    }
    actualizarTotal();
  }

  async function cargarCursos(conservar = false) {
    if (!conservar) presel = [];
    todos.checked = false;
    if (!carrera.value || !semestre.value) {
      cursos = [];
      box.innerHTML = '<p class="hint">Seleccione carrera y semestre para ver los cursos.</p>';
      todos.disabled = true; actualizarTotal(); return;
    }
    box.innerHTML = '<p class="hint">Cargando cursos…</p>';
    try {
      const url = `${form.dataset.url}?carrera=${encodeURIComponent(carrera.value)}&semestre=${encodeURIComponent(semestre.value)}`;
      const r = await fetch(url, { credentials: 'same-origin' });
      if (!r.ok) throw new Error(r.status);
      cursos = await r.json();
      pintar();
    } catch (e) {
      box.innerHTML = '<p class="hint err">No se pudieron cargar los cursos. Intente de nuevo.</p>';
    }
  }

  carrera.addEventListener('change', () => cargarCursos());
  semestre.addEventListener('change', () => cargarCursos());
  todos.addEventListener('change', () => { checks().forEach((c) => (c.checked = todos.checked)); actualizarTotal(); });
  window.addEventListener('pageshow', () => { if (carrera.value && semestre.value && !checks().length) cargarCursos(); });

  // DNI: solo dígitos, máximo 8
  async function buscarAlumno() {
    try {
      const r = await fetch(`${form.dataset.alumno}?dni=${dni.value}`, { credentials: 'same-origin' });
      const a = await r.json();
      const n = $('#nombre'), ap = $('#apellido');
      if (a.existe) {
        n.value = a.nombre; ap.value = a.apellido; n.readOnly = ap.readOnly = true;
        hint.textContent = 'Alumno registrado: se usan los datos de su ficha.';
      } else {
        n.readOnly = ap.readOnly = false;
        hint.textContent = 'DNI nuevo: se creará la ficha del alumno.';
      }
    } catch (_) { /* sin conexión: se valida en el servidor */ }
  }
  dni.addEventListener('input', () => {
    dni.value = dni.value.replace(/\D/g, '').slice(0, 8);
    if ($('#editId').value) return;
    if (dni.value.length === 8) { buscarAlumno(); return; }
    $('#nombre').readOnly = $('#apellido').readOnly = false;
    hint.textContent = dni.value ? `Faltan ${8 - dni.value.length} dígito(s)` : '';
  });

  form.addEventListener('submit', (e) => {
    if (form.dataset.bloqueo && !$('#editId').value) { e.preventDefault(); alert(form.dataset.bloqueo); return; }
    if (dni.value.length !== 8) { e.preventDefault(); hint.textContent = 'El DNI debe tener 8 dígitos'; dni.focus(); return; }
    if (!checks().some((c) => c.checked)) { e.preventDefault(); alert('Seleccione al menos una unidad didáctica.'); }
  });

  // Modo edición: carga los datos de la fila en el formulario
  document.querySelectorAll('.btn-edit').forEach((b) =>
    b.addEventListener('click', () => {
      const d = b.dataset;
      form.action = form.dataset.editar;
      $('#editId').value = d.id;
      $('#nombre').value = d.nombre; $('#apellido').value = d.apellido; dni.value = d.dni;
      semestre.value = d.semestre; carrera.value = d.carrera;
      try { presel = JSON.parse(d.cursos || '[]'); } catch (_) { presel = []; }
      $('#nombre').readOnly = $('#apellido').readOnly = dni.readOnly = true;
      hint.textContent = 'Datos personales: se editan en el módulo Alumnos.';
      $('#formTitulo').textContent = 'Editar Matrícula';
      $('#btnGuardar').textContent = 'Guardar cambios';
      $('#btnCancelar').hidden = false;
      cargarCursos(true);
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    })
  );

  // Cambio de estado de la matrícula
  const panelEstado = $('#panelEstado');
  document.querySelectorAll('.btn-estado').forEach((b) =>
    b.addEventListener('click', () => {
      $('#estadoId').value = b.dataset.id;
      $('#estadoNombre').textContent = b.dataset.nombre;
      $('#estadoSel').value = b.dataset.estado;
      $('#estadoMotivo').value = b.dataset.motivo || '';
      panelEstado.hidden = false;
      panelEstado.scrollIntoView({ behavior: 'smooth', block: 'start' });
    })
  );
  $('#estadoCancelar')?.addEventListener('click', () => (panelEstado.hidden = true));

  if (carrera.value && semestre.value) cargarCursos();
})();
