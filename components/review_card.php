<?php

require_once __DIR__ . '/star_rating.php';

function renderReviewCard(
    array $review,
    ?int $userID,
    bool $showGame = true,
    string $source = 'reviews'
): void {
    $reviewID = (int)$review['ReviewID'];
    $authorID = (int)$review['UserID'];
    $gameID = (int)$review['GameID'];

    $username = htmlspecialchars(
        $review['Username'], ENT_QUOTES, 'UTF-8'
    );

    $isOwner = $userID !== null && $userID === $authorID;

    $source = in_array(
        $source,
        ['reviews', 'game_details', 'profile'],
        true
    ) ? $source : 'reviews';

    $date = date(
        'M j, Y',
        strtotime($review['ReviewDate'])
    );
    ?>

    <article class="review-card">

        <?php if ($showGame && isset($review['Title'])): ?>

            <h3 class="review-game-title">
                <a href="game_details.php?id=<?= $gameID ?>">
                    <?= htmlspecialchars($review['Title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </h3>

        <?php endif; ?>

        <div class="review-header">

            <div class="review-avatar" aria-hidden="true">

                <svg viewBox="0 0 24 24"
                     width="26"
                     height="26"
                     fill="currentColor">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 22v-3a8 8 0 0 1 16 0v3z"/>
                </svg>

            </div>

            <div class="review-author">

                <a class="review-username"
                   href="profile.php?id=<?= $authorID ?>">

                    @<?= $username ?>

                </a>

                <?php if ($isOwner): ?>

                    <span class="review-owner">
                        Your Review
                    </span>

                <?php endif; ?>

            </div>

            <time class="review-date"
                  datetime="<?= htmlspecialchars($review['ReviewDate'], ENT_QUOTES, 'UTF-8') ?>">

                <?= $date ?>

            </time>

        </div>

        <div class="review-rating">

            <?php renderStarRating((float)$review['Rating']); ?>

        </div>

        <p class="review-text">

            <?= nl2br(htmlspecialchars(
                $review['ReviewText'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            )) ?>

        </p>

        <?php if ($isOwner): ?>

            <div class="review-actions">

                <a class="btn review-edit-btn"
                   href="edit_review.php?id=<?= $reviewID ?>&amp;source=<?= $source ?>">

                    Edit Review

                </a>

                <button type="button"
                        class="delete-btn"
                        data-dialog-open="deleteReview-<?= $reviewID ?>">

                    Delete Review

                </button>

            </div>

            <dialog id="deleteReview-<?= $reviewID ?>"
                    aria-labelledby="deleteReviewTitle-<?= $reviewID ?>">

                <h3 id="deleteReviewTitle-<?= $reviewID ?>">
                    Delete Review?
                </h3>

                <p>Are you sure you want to delete this review?</p>

                <p>This action cannot be undone.</p>

                <form method="POST" action="delete_review.php">

                    <input type="hidden"
                           name="review_id"
                           value="<?= $reviewID ?>">

                    <input type="hidden"
                           name="source"
                           value="<?= $source ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="dialog-actions">

                        <button type="button"
                                class="cancel-btn"
                                data-dialog-close
                                autofocus>

                            Cancel

                        </button>

                        <button type="submit" class="delete-btn">

                            Delete Review

                        </button>

                    </div>

                </form>

            </dialog>

        <?php endif; ?>

    </article>

    <?php
}