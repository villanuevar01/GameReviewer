document.addEventListener('DOMContentLoaded', () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const background = document.createElement('div');

    background.className = 'laser-background';
    background.setAttribute('aria-hidden', 'true');

    document.body.prepend(background);

    const random = (min, max) =>
        Math.random() * (max - min) + min;

    let horizontalCount = 0;
    let verticalCount = 0;

    function createLaser() {
        const laser = document.createElement('div');
        const tip = document.createElement('span');

        let horizontal;

        if (horizontalCount >= 4) {
            horizontal = false;
        } else if (verticalCount >= 4) {
            horizontal = true;
        } else {
            horizontal = Math.random() < 0.5;
        }

        if (horizontal) {
            horizontalCount++;
        } else {
            verticalCount++;
        }

        const reverse = Math.random() < 0.5;

        const length = horizontal
            ? window.innerWidth
            : window.innerHeight;

        const duration = random(3500, 8500);

        laser.className = horizontal
            ? 'laser laser-horizontal'
            : 'laser laser-vertical';

        if (reverse) {
            laser.classList.add('laser-reverse');
        }

        tip.className = 'laser-tip';
        laser.appendChild(tip);

        let start;
        let end;

        if (horizontal) {
            laser.style.width = `${length}px`;
            laser.style.top = `${random(0, 100)}vh`;
            laser.style.left = '0';

            start = `translateX(-${length}px)`;
            end = `translateX(${window.innerWidth}px)`;
        } else {
            laser.style.height = `${length}px`;
            laser.style.left = `${random(0, 100)}vw`;
            laser.style.top = '0';

            start = `translateY(-${length}px)`;
            end = `translateY(${window.innerHeight}px)`;
        }

        background.appendChild(laser);

        const animation = laser.animate(
            [
                { transform: reverse ? end : start },
                { transform: reverse ? start : end }
            ],
            {
                duration: duration * 2,
                easing: 'linear',
                fill: 'forwards'
            }
        );

        animation.onfinish = () => {
            laser.remove();

            if (horizontal) {
                horizontalCount--;
            } else {
                verticalCount--;
            }

            setTimeout(createLaser, random(500, 2000));
        };
    }

    for (let i = 0; i < 7; i++) {
        setTimeout(createLaser, random(0, 4000));
    }
});