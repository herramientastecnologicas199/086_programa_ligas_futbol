<article class="carnet<?= $player['status'] === 'verificado' ? '' : ' is-pending' ?>">
    <header>
        <strong><?= e(league_name()) ?></strong>
        <span><?= e($tournament['category'] ?: $tournament['season'] ?: 'Torneo') ?></span>
    </header>
    <div class="carnet-body">
        <?php if (!empty($player['photo_path'])): ?>
            <img class="photo" src="<?= e(url('/foto/' . (int) $player['id'])) ?>" alt="">
        <?php else: ?>
            <div class="avatar"><?= e(initials(player_full_name($player))) ?></div>
        <?php endif; ?>
        <div>
            <p class="num">#<?= $player['jersey_number'] === null ? '—' : (int) $player['jersey_number'] ?> · <?= e(position_label($player['position'])) ?></p>
            <h2><?= e(player_full_name($player)) ?></h2>
            <p><?= e($player['team_name']) ?></p>
            <p><?= e($player['doc_type'] . ' ' . $player['doc_number']) ?></p>
        </div>
    </div>
    <footer>
        <strong><?= $player['status'] === 'verificado' ? 'HABILITADO' : 'NO HABILITADO' ?></strong>
        <span><?= e($tournament['name']) ?></span>
    </footer>
</article>
