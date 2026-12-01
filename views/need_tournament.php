<section class="card empty">
    <?php if (is_role('admin')): ?>
        <h2>Aún no hay torneos</h2>
        <p>Crea el primero. La plataforma admite varios campeonatos al mismo tiempo.</p>
        <a class="btn btn-primary" href="<?= e(url('/torneos/nuevo')) ?>">Crear torneo</a>
    <?php elseif (is_role('dirigente')): ?>
        <h2>Todavía no tienes equipo</h2>
        <p>El administrador debe crear tu usuario, asignarte un equipo y entregarte la clave.</p>
    <?php else: ?>
        <h2>Todavía no hay un torneo activo</h2>
        <p>Cuando el administrador cree el campeonato, aquí aparecerán tus módulos.</p>
    <?php endif; ?>
</section>
