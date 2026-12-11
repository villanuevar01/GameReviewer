document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.star-rating.interactive').forEach(widget => {

        const stars = widget.querySelectorAll('.star');
        const container = widget.querySelector('.stars');
        const input = widget.querySelector('input[name="rating"]');

        let selectedRating = Number(input.value) || 0;

        function updateStars(rating) {

            stars.forEach((star, index) => {

                const fill = Math.max(
                    0,
                    Math.min(1, rating - index)
                );

                star.classList.remove(
                    'fill-empty',
                    'fill-half',
                    'fill-full'
                );

                if (fill >= 1) {
                    star.classList.add('fill-full');
                } else if (fill >= 0.5) {
                    star.classList.add('fill-half');
                } else {
                    star.classList.add('fill-empty');
                }

            });
        }

        function getRating(event, star, index) {

            const rect = star.getBoundingClientRect();
            const position = event.clientX - rect.left;

            return index + (position < rect.width / 2 ? 0.5 : 1);
        }

        stars.forEach((star, index) => {

            star.addEventListener('mousemove', event => {
                updateStars(getRating(event, star, index));
            });

            star.addEventListener('click', event => {

                selectedRating = getRating(event, star, index);

                input.value = selectedRating;

                updateStars(selectedRating);

            });

        });

        container.addEventListener('mouseleave', () => {
            updateStars(selectedRating);
        });

        updateStars(selectedRating);

    });

});