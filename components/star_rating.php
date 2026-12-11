<?php

function renderStarRating(float $rating = 0, bool $interactive = false): void
{
    $rating = round(max(0, min(5, $rating)) * 2) / 2;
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
                $fill = max(0, min(1, $rating - ($i - 1)));

                $fillClass = match (true) {
                    $fill >= 1 => 'fill-full',
                    $fill >= 0.5 => 'fill-half',
                    default => 'fill-empty'
                };
                ?>

                <span class="star <?= $fillClass ?>"
                      data-star="<?= $i ?>">

                    <span class="star-empty">☆</span>
                    <span class="star-filled">★</span>

                </span>

            <?php endfor; ?>

        </div>

    </div>

    <?php
}