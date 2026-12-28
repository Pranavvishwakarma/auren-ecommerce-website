/**
 * Lightweight scroll-reveal directive.
 *
 * Adds the `reveal` class immediately and applies `is-revealed` once the element
 * enters the viewport. Respects the user's reduced-motion preference by revealing
 * content instantly.
 */
export default {
    mounted(el, binding) {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (prefersReducedMotion) {
            el.classList.add('is-revealed');

            return;
        }

        el.classList.add('reveal');

        const delay = binding.value?.delay;

        if (delay) {
            el.style.transitionDelay = `${delay}ms`;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        el.classList.add('is-revealed');
                        observer.unobserve(el);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
        );

        observer.observe(el);
        el._revealObserver = observer;
    },

    unmounted(el) {
        el._revealObserver?.disconnect();
        delete el._revealObserver;
    },
};
