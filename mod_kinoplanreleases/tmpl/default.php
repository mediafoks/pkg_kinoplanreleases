<?php

defined('_JEXEC') or die;

?>

<div class="container py-4">
    <div class="row">
        <?php foreach ($list as $movie) : ?>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
                <div
                    class="card h-100 shadow-sm border-0"
                    itemscope
                    itemtype="https://schema.org/Event">
                    <img
                        src="<?= htmlspecialchars($movie['poster']) ?>"
                        class="card-img-top"
                        alt="<?= htmlspecialchars($movie['title']) ?>"
                        loading="lazy"
                        style="
                            aspect-ratio:2/3;
                            object-fit:cover;
                        ">
                    <div class="card-body d-flex flex-column">
                        <h5
                            class="card-title"
                            itemprop="name">
                            <?= htmlspecialchars($movie['title']) ?>
                        </h5>
                        <div class="mb-2 text-muted">
                            <dl>
                                <dt>Возрастные ограничения</dt>
                                <dd><?= htmlspecialchars($movie['age']) ?></dd>
                                <dt>Премьера</dt>
                                <dd><?= htmlspecialchars((string) $movie['release_date']) ?></dd>
                                <?php if ($movie['length'] && $movie['length'] != 0): ?>
                                    <dt>Длина</dt>
                                    <dd><?= $movie['length'] . 'мин'; ?></dd>
                                <?php endif; ?>
                                <?php if ($params->get('show_genres') && !empty($movie['genres'])): ?>
                                    <dt>Жанр</dt>
                                    <dd><?= htmlspecialchars((string) $movie['genres']) ?></dd>
                                <?php endif; ?>
                                <?php if (!empty($movie['rating'])): ?>
                                    <dt>Рейтинг</dt>
                                    <dd><?= htmlspecialchars((string) $movie['rating']) ?></dd>
                                <?php endif; ?>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>