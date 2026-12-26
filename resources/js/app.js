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

/* ===== Global Motion: Scroll Reveal, Depth Parallax & Progress Bar ===== */
(function () {
    let revealObserver = null;
    let mutationObserver = null;
    let motionBound = false;
    let rafId = null;

    const parallaxItems = new Map();

    function getReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function ensureProgressBar() {
        let bar = document.querySelector('.kf-scroll-progress');
        if (!bar && document.body) {
            bar = document.createElement('div');
            bar.className = 'kf-scroll-progress';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
        }
        return bar;
    }

    function assignStaggerDelays(el) {
        if (el.dataset.kfDelayApplied) return;
        const explicitDelay = el.getAttribute('data-kf-delay');
        if (explicitDelay !== null) {
            el.style.setProperty('--kf-delay', `${parseInt(explicitDelay, 10) || 0}ms`);
            el.dataset.kfDelayApplied = '1';
            return;
        }
        const parent = el.parentElement;
        if (!parent) return;
        const shouldStagger = parent.hasAttribute('data-kf-stagger') || el.hasAttribute('data-kf-stagger-item');
        if (!shouldStagger) return;
        const siblings = Array.from(parent.children).filter((child) => child.hasAttribute('data-kf-reveal'));
        const idx = siblings.indexOf(el);
        if (idx > 0) {
            el.style.setProperty('--kf-delay', `${Math.min(idx * 60, 420)}ms`);
        }
        el.dataset.kfDelayApplied = '1';
    }

    function observeRevealElements(root = document) {
        if (!root.querySelectorAll) return;
        const elements = root.querySelectorAll('[data-kf-reveal]');
        if (elements.length === 0) return;

        if (getReducedMotion() || !('IntersectionObserver' in window)) {
            elements.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        if (!revealObserver) {
            revealObserver = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        const target = entry.target;
                        assignStaggerDelays(target);
                        target.classList.add('is-visible');
                        revealObserver.unobserve(target);
                    });
                },
                {
                    threshold: 0.12,
                    rootMargin: '0px 0px -6% 0px',
                }
            );
        }

        elements.forEach((el) => {
            if (el.classList.contains('is-visible')) return;
            assignStaggerDelays(el);
            revealObserver.observe(el);
        });
    }

    function registerParallaxElements(root = document) {
        if (!root.querySelectorAll || getReducedMotion()) return;
        root.querySelectorAll('[data-kf-parallax]').forEach((el) => {
            if (parallaxItems.has(el)) return;
            const speed = parseFloat(el.getAttribute('data-kf-parallax') || '0');
            if (!Number.isFinite(speed) || speed === 0) return;
            const isHeroBg = el.tagName === 'IMG' || el.hasAttribute('data-kf-parallax-bg');
            el.classList.add('kf-parallax');
            parallaxItems.set(el, {
                speed,
                scale: isHeroBg ? 1.06 : 1,
                currentY: 0,
            });
        });
    }

    function updateProgressBar() {
        const bar = ensureProgressBar();
        if (!bar) return;
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const progress = maxScroll > 0 ? Math.min(1, Math.max(0, scrollTop / maxScroll)) : 0;
        bar.style.transform = `scaleX(${progress})`;
    }

    function tickParallax() {
        const scrollY = window.scrollY || document.documentElement.scrollTop || 0;
        let needsNextFrame = false;

        parallaxItems.forEach((state, el) => {
            if (!el.isConnected) {
                parallaxItems.delete(el);
                return;
            }
            const targetY = Math.max(-120, Math.min(160, scrollY * state.speed));
            const nextY = state.currentY + (targetY - state.currentY) * 0.14;

            if (Math.abs(targetY - nextY) > 0.15) {
                needsNextFrame = true;
            }

            state.currentY = Math.abs(targetY - nextY) <= 0.15 ? targetY : nextY;
            const scaleExpr = state.scale !== 1 ? ` scale(${state.scale})` : '';
            el.style.transform = `translate3d(0, ${state.currentY.toFixed(2)}px, 0)${scaleExpr}`;
        });

        updateProgressBar();

        if (needsNextFrame) {
            rafId = requestAnimationFrame(tickParallax);
        } else {
            rafId = null;
        }
    }

    function scheduleFrame() {
        if (rafId !== null || getReducedMotion()) return;
        rafId = requestAnimationFrame(tickParallax);
    }

    function initKfMotion() {
        if (getReducedMotion()) {
            document.querySelectorAll('[data-kf-reveal]').forEach((el) => el.classList.add('is-visible'));
            return;
        }

        ensureProgressBar();
        observeRevealElements(document);
        registerParallaxElements(document);
        scheduleFrame();

        if (!motionBound) {
            motionBound = true;
            window.addEventListener('scroll', scheduleFrame, { passive: true });
            window.addEventListener('resize', scheduleFrame, { passive: true });
        }

        if (!mutationObserver && document.body && 'MutationObserver' in window) {
            mutationObserver = new MutationObserver((mutations) => {
                for (const mutation of mutations) {
                    mutation.addedNodes.forEach((node) => {
                        if (node.nodeType !== 1) return;
                        if (node.hasAttribute && node.hasAttribute('data-kf-reveal')) {
                            assignStaggerDelays(node);
                            revealObserver?.observe(node);
                        }
                        if (node.querySelectorAll) {
                            observeRevealElements(node);
                            registerParallaxElements(node);
                        }
                    });
                }
            });
            mutationObserver.observe(document.body, { childList: true, subtree: true });
        }
    }

    window.initKfMotion = initKfMotion;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKfMotion, { once: true });
    } else {
        initKfMotion();
    }
})();
