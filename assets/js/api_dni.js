/* =====================  NUEVO: INTEGRACIÓN CON LA API DE DNI (lado del navegador)  =====================
 * Qué hace: cuando el usuario termina de escribir un DNI de 8 dígitos, pide los datos a NUESTRO servidor
 * (ajax/consulta_dni.php), que a su vez consulta la API externa de RENIEC. Así el token nunca se expone aquí.
 * Dónde funciona: en cualquier formulario que tenga los campos name="dni", name="nombre" y name="apellido"
 * (Docentes, Alumnos y Matrículas), sin modificar esas vistas.
 * ================================================================================================== */
(function () {
  // Raíz del sistema, calculada a partir de la ruta de este mismo script (funciona en cualquier carpeta de XAMPP)
  var base = document.currentScript.src.replace(/\/assets\/js\/.*$/, '');

  document.querySelectorAll('input[name="dni"]').forEach(function (dni) {
    var form = dni.closest('form'); if (!form) return;
    var nom = form.querySelector('[name="nombre"]'), ape = form.querySelector('[name="apellido"]');
    if (!nom || !ape) return;                          // el formulario no tiene nombre/apellido: no hacer nada

    dni.addEventListener('input', function () {
      if (!/^\d{8}$/.test(dni.value)) return;          // solo consultar con 8 dígitos exactos
      if (nom.value || ape.value) return;              // no pisar datos que ya están escritos

      // PETICIÓN A LA API (a través de nuestro servidor)
      fetch(base + '/ajax/consulta_dni.php?dni=' + dni.value)
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (d && !d.error) { nom.value = d.nombre; ape.value = d.apellido; }   // RESPUESTA: llenar los campos
        })
        .catch(function () {});                        // si falla la API, el usuario escribe a mano
    });
  });
})();
