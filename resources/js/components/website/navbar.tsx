import { useState } from 'react';
import { usePage } from '@inertiajs/react';

export default function Navbar() {
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const isHome = usePage().url.split('?')[0] === '/';
    const sectionHref = (section: string) => isHome ? `#${section}` : `/#${section}`;

    return (
        <header className="apoint-nav-glass sticky top-0 z-50 border-b border-[#3A091A]/10 bg-[#FAF6F0]/80 shadow-sm backdrop-blur-2xl">
            <nav className="mx-auto flex max-w-7xl items-center justify-between px-5 py-3.5 lg:px-8">
                <a href="/" className="group flex items-center gap-3" aria-label="Apoint Translations home">
                    <span className="grid size-11 place-items-center rounded-xl bg-[#3A091A] font-[var(--font-apoint-heading)] text-2xl text-[#E8B4B8] shadow-lg shadow-[#3A091A]/15 transition duration-300 group-hover:-rotate-6 group-hover:scale-105">A</span>
                    <span>
                        <span className="block text-xl leading-tight font-[var(--font-apoint-heading)] font-semibold text-[#3A091A]">Apoint</span>
                        <span className="block text-[9px] font-semibold tracking-[0.25em] text-[#4A1525]">TRANSLATIONS</span>
                    </span>
                </a>

                <div className="hidden items-center gap-8 md:flex">
                    {[
                        ['Services', 'services'],
                        ['Languages', 'languages'],
                        ['About', 'about'],
                        ['Contact', 'contact'],
                    ].map(([label, section]) => (
                        <a key={section} href={sectionHref(section)} className="apoint-nav-link text-sm font-medium text-[#4A1525] transition">
                            {label}
                        </a>
                    ))}
                    <a href="/quote-requests/create" className="apoint-button-primary rounded-full bg-[#3A091A] px-6 py-3 text-sm font-semibold text-white transition">
                        Get a Quote <span className="ml-2">→</span>
                    </a>
                </div>

                <button
                    type="button"
                    onClick={() => setIsMenuOpen(!isMenuOpen)}
                    aria-label={isMenuOpen ? 'Close navigation menu' : 'Open navigation menu'}
                    aria-expanded={isMenuOpen}
                    aria-controls="apoint-mobile-navigation"
                    className="rounded-xl border border-[#3A091A]/10 p-2.5 text-[#3A091A] transition hover:bg-[#E8B4B8]/25 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D4AF37] md:hidden"
                >
                    <span className="text-2xl leading-none" aria-hidden="true">{isMenuOpen ? '×' : '☰'}</span>
                </button>
            </nav>

            {isMenuOpen && (
                <div id="apoint-mobile-navigation" className="apoint-glass border-t border-[#3A091A]/10 px-6 py-5 md:hidden">
                    <div className="flex flex-col gap-1">
                        {[
                            ['Services', 'services'],
                            ['Languages', 'languages'],
                            ['About', 'about'],
                            ['Contact', 'contact'],
                        ].map(([label, section]) => (
                            <a key={section} href={sectionHref(section)} onClick={() => setIsMenuOpen(false)} className="rounded-xl px-3 py-3 text-sm font-medium text-[#4A1525] transition hover:bg-[#E8B4B8]/20">
                                {label}
                            </a>
                        ))}
                        <a href="/quote-requests/create" onClick={() => setIsMenuOpen(false)} className="mt-2 rounded-full bg-[#3A091A] px-6 py-3 text-center text-sm font-semibold text-white">
                            Get a Quote
                        </a>
                    </div>
                </div>
            )}
        </header>
    );
}
