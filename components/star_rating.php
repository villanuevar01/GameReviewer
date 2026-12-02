<?php

function renderStarRating(float $rating = 0, bool $interactive = false): void
{
    $rating = max(0, min(5, $rating));
    $formattedRating = (string)$rating;
    ?>

    <div class="star-rating <?= $interactive ? 'interactive' : 'readonly' ?>"
         data-rating="<?= $formattedRating ?>">

        <?php if ($interactive): ?>

            <input type="hidden"
                   name="rating"
                   value="<?= $formattedRating ?>">

        <?php endif; ?>

        <div class="stars">

            <?php for ($i = 1; $i <= 5; $i++): ?>

                <?php
                $fill = max(0, min(1, $rating - ($i - 1))) * 100;
                ?>

                <span class="star"
                      data-star="<?= $i ?>"
                      style="--fill: <?= $fill ?>%">

                    <span class="star-empty">☆</span>
                    <span class="star-filled">★</span>

                </span>

            <?php endfor; ?>

        </div>

        <span class="rating-value">
            <?= $formattedRating ?>/5
        </span>

    </div>

    <?php
}