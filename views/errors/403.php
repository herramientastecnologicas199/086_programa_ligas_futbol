<section class="plain-card">
    <h1>Sin permiso</h1>
    <p><?= e($message !== '' ? $message : 'Tu rol no incluye este módulo.') ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">Volver al inicio</a></p>
</section>
