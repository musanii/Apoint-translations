import { useEffect, useState } from 'react';
import { ArrowUp } from 'lucide-react';

export default function ScrollToTop() {
    const [isVisible, setIsVisible] = useState(false);

    useEffect(() => {
        const updateVisibility = () => setIsVisible(window.scrollY > 480);
        updateVisibility();
        window.addEventListener('scroll', updateVisibility, { passive: true });

        document.documentElement.classList.add('motion-ready');
        const targets = document.querySelectorAll<HTMLElement>('[data-reveal]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            targets.forEach((target) => target.classList.add('is-visible'));
        } else {
            const observer = new IntersectionObserver((entries, currentObserver) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        currentObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

            targets.forEach((target) => observer.observe(target));
            return () => {
                window.removeEventListener('scroll', updateVisibility);
                observer.disconnect();
            };
        }

        return () => window.removeEventListener('scroll', updateVisibility);
    }, []);

    if (!isVisible) return null;

    return (
        <button
            type="button"
            aria-label="Back to top"
            title="Back to top"
            onClick={() => {
                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
            }}
            className="apoint-back-to-top fixed right-5 bottom-5 z-50 inline-flex h-12 w-12 items-center justify-center rounded-full border border-white/50 bg-[#3A091A] text-white transition hover:-translate-y-1 hover:bg-[#4A1525] focus-visible:ring-2 focus-visible:ring-[#D4AF37] focus-visible:ring-offset-2 sm:right-8 sm:bottom-8"
        >
            <ArrowUp size={20} aria-hidden="true" />
        </button>
    );
}
