<?php
/**
 * Lado izquierdo de las pantallas de acceso: marca, mensaje y horario semanal decorativo.
 * Lo usan login/index.php (personal) y portal/index.php (estudiantes).
 * @var array  $inst     Datos institucionales (nombre, logo)
 * @var string $arteH1   Titular (puede llevar <em>)
 * @var string $arteTxt  Texto de apoyo
 */
$logoArte = logo_url($inst);
// Clases decorativas: [día 0-5, hora de inicio (desde 07:00), duración en horas, color, nombre, aula]
$bloques = [
    [0, 0,   2,   't-teal',  'Programación Web', 'Lab. 2'],
    [0, 3,   2,   't-gold',  'Contabilidad I',   'Aula 5'],
    [0, 6,   1.5, 't-sand',  'Tutoría',          'Aula 1'],
    [1, 1,   2,   't-ink',   'Base de Datos',    'Lab. 1'],
    [1, 4,   2,   't-coral', 'Enfermería Básica', 'Taller'],
    [2, 0,   2,   't-coral', 'Anatomía',         'Aula 3'],
    [2, 3,   2.5, 't-teal',  'Gastronomía',      'Cocina'],
    [3, 2,   2,   't-gold',  'Administración',   'Aula 2'],
    [3, 5,   2,   't-ink',   'Redes',            'Lab. 3'],
    [4, 0,   1.5, 't-teal',  'Inglés',           'Aula 4'],
    [4, 3,   2,   't-sand',  'Asistencia Adm.',  'Aula 6'],
    [5, 1,   3,   't-gold',  'Taller práctico',  'Campus'],
];
$dias = ['LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB'];
?>
<section class="auth-art">
  <header class="art-top">
    <div class="art-brand">
      <span class="art-mark"><?php if ($logoArte): ?><img src="<?= e($logoArte) ?>" alt=""><?php else: ?><?= ico('birrete') ?><?php endif; ?></span>
      <b title="<?= e($inst['nombre']) ?>"><?= e($inst['nombre']) ?></b>
    </div>
    <span class="art-year">Año académico <?= date('Y') ?></span>
  </header>

  <div class="art-mid">
    <h1><?= $arteH1 /* texto fijo definido en el código, con <em> */ ?></h1>
    <p><?= e($arteTxt) ?></p>
  </div>

  <div class="week" id="week" aria-hidden="true">
    <div class="wk-head"><span></span>
      <?php foreach ($dias as $d): ?><div class="wk-day"><small><?= $d ?></small><b>·</b></div><?php endforeach; ?>
    </div>
    <div class="wk-body">
      <div class="wk-hours"><?php for ($h = 7; $h < 17; $h++): ?><span><?= sprintf('%02d:00', $h) ?></span><?php endfor; ?></div>
      <div class="wk-cols">
        <div class="wk-now"><span>00:00</span></div>
        <?php $i = 0; foreach ($dias as $di => $_): ?>
          <div class="wk-col">
            <?php foreach ($bloques as $b): if ($b[0] !== $di) continue; ?>
              <div class="ev <?= $b[3] ?>" style="--s:<?= $b[1] ?>;--l:<?= $b[2] ?>;--i:<?= $i++ ?>"><?= e($b[4]) ?><small><?= e($b[5]) ?></small></div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <footer class="art-foot"><span>Lunes a sábado · 07:00 – 17:00</span><span id="reloj"></span></footer>
</section>
