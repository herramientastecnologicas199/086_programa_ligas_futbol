<section class="card empty">
    <?php if (is_role('dirigente')): ?>
        <h2>No tienes un equipo activo en este torneo</h2>
        <p>Pídele al administrador que te asigne el equipo.</p>
    <?php else: ?>
        <h2>Primero crea los equipos</h2>
        <p>La nómina se carga dentro de un equipo del torneo.</p>
        <?php if (is_role('admin')): ?><a class="btn btn-primary" href="<?= e(url('/equipos/nuevo')) ?>">Crear equipo</a><?php endif; ?>
    <?php endif; ?>
</section>
