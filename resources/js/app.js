window.kfToggleTheme = function (event) {
    const root = document.documentElement;
    const isCurrentlyDark = root.classList.contains('dark');
    const nextDark = !isCurrentlyDark;
    const transitionClass = nextDark ? 'kf-theme-to-dark' : 'kf-theme-to-light';

    const applyTheme = () => {
        root.classList.toggle('dark', nextDark);
        localStorage.setItem('kostflow-theme', nextDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('kostflow-theme-changed', {
            detail: { isDark: nextDark },
        }));
    };

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!document.startViewTransition || prefersReducedMotion) {
        applyTheme();
        return nextDark;
    }

    let x = window.innerWidth / 2;
    let y = 32;

    if (event) {
        if (typeof event.clientX === 'number' && typeof event.clientY === 'number' && (event.clientX !== 0 || event.clientY !== 0)) {
            x = event.clientX;
            y = event.clientY;
        } else if (event.currentTarget && typeof event.currentTarget.getBoundingClientRect === 'function') {
            const rect = event.currentTarget.getBoundingClientRect();
            x = rect.left + rect.width / 2;
            y = rect.top + rect.height / 2;
        }
    }

    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y)
    );

    root.classList.remove('kf-theme-to-dark', 'kf-theme-to-light');
    root.classList.add('kf-theme-animating', transitionClass);

    const transition = document.startViewTransition(() => {
        applyTheme();
        void root.offsetHeight;
    });

    transition.ready
        .then(() => {
            const keyframes = nextDark
                ? [`circle(0px at ${x}px ${y}px)`, `circle(${endRadius}px at ${x}px ${y}px)`]
                : [`circle(${endRadius}px at ${x}px ${y}px)`, `circle(0px at ${x}px ${y}px)`];

            root.animate(
                { clipPath: keyframes },
                {
                    duration: 520,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                    fill: 'forwards',
                    pseudoElement: nextDark
                        ? '::view-transition-new(root)'
                        : '::view-transition-old(root)',
                }
            );
        })
        .catch(() => {});

    transition.finished.finally(() => {
        root.classList.remove('kf-theme-animating', 'kf-theme-to-dark', 'kf-theme-to-light');
    });

    return nextDark;
};
