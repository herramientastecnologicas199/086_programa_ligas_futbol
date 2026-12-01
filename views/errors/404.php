<section class="plain-card">
    <h1>No encontrado</h1>
    <p><?= e($message !== '' ? $message : 'Esa página no existe.') ?></p>
    <p><a class="btn btn-primary" href="<?= e(url(user() ? '/' : '/login')) ?>">Volver</a></p>
</section>
