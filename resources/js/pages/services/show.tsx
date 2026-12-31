import { Head } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import Navbar from '@/components/website/navbar';
import Footer from '@/components/website/footer';
import ScrollToTop from '@/components/website/scroll-to-top';
import type { Service } from '@/types/service';

type SeoMetadata = {
    title: string | null;
    description: string | null;
    canonical_url: string | null;
    og_image: string | null;
    is_indexable: boolean;
} | null;

export default function ServiceShow({
    service,
    seo,
    canonicalUrl,
    siteUrl,
}: {
    service: Service;
    seo: SeoMetadata;
    canonicalUrl: string;
    siteUrl: string;
}) {
    const title = seo?.title || `${service.name} in Kenya | Apoint Translations`;
    const description = seo?.description || service.description || `Learn about ${service.name.toLowerCase()} from Apoint Translations. Share your requirements and request a tailored quotation.`;
    const paragraphs = (service.details || '')
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.trim())
        .filter(Boolean);
    const highlights = service.highlights ?? [];

    return (
        <>
            <Head title={title}>
                <meta head-key="description" name="description" content={description} />
                <meta head-key="og:title" property="og:title" content={title} />
                <meta head-key="og:description" property="og:description" content={description} />
                <meta head-key="og:type" property="og:type" content="website" />
                <meta head-key="og:site_name" property="og:site_name" content="Apoint Translations" />
                <meta head-key="og:url" property="og:url" content={seo?.canonical_url || canonicalUrl} />
                <meta head-key="twitter:card" name="twitter:card" content={seo?.og_image ? 'summary_large_image' : 'summary'} />
                <meta head-key="twitter:title" name="twitter:title" content={title} />
                <meta head-key="twitter:description" name="twitter:description" content={description} />
                {seo?.og_image && <meta head-key="og:image" property="og:image" content={seo.og_image} />}
                {seo?.og_image && <meta head-key="twitter:image" name="twitter:image" content={seo.og_image} />}
                <link head-key="canonical" rel="canonical" href={seo?.canonical_url || canonicalUrl} />
                {!seo?.is_indexable && <meta head-key="robots" name="robots" content="noindex, nofollow" />}
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify({
                            '@context': 'https://schema.org',
                            '@type': 'Service',
                            name: service.name,
                            description,
                            provider: {
                                '@type': 'Organization',
                                name: 'Apoint Translations',
                                url: siteUrl,
                            },
                            url: canonicalUrl,
                        }).replace(/</g, '\\u003c'),
                    }}
                />
            </Head>

            <div className="min-h-screen overflow-hidden bg-[#FAF6F0] text-[#3A091A]">
                <Navbar />
                <main>
                    <section className="apoint-service-hero relative isolate overflow-hidden px-6 py-20 md:py-28">
                        <div aria-hidden="true" className="pointer-events-none absolute -top-32 right-[8%] -z-10 size-[28rem] rounded-full bg-[#E8B4B8]/45 blur-3xl" />
                        <div aria-hidden="true" className="pointer-events-none absolute -bottom-40 left-[5%] -z-10 size-96 rounded-full bg-[#D4AF37]/15 blur-3xl" />
                        <div className="mx-auto max-w-7xl">
                            <a href="/#services" className="inline-flex items-center gap-2 text-sm font-semibold text-[#8B5260] transition hover:gap-3 hover:text-[#3A091A]">
                                <span aria-hidden="true">←</span> All services
                            </a>
                            <div className="mt-12 grid items-center gap-12 lg:grid-cols-[1.1fr_.9fr]">
                                <div data-reveal>
                                    <p className="inline-flex items-center gap-3 text-xs font-semibold tracking-[0.25em] text-[#A76D78] uppercase">
                                        <span className="h-px w-8 bg-[#D4AF37]" />
                                        Apoint Translations · Kenya
                                    </p>
                                    <h1 className="mt-5 max-w-4xl font-[var(--font-apoint-heading)] text-5xl leading-[1.08] font-medium md:text-6xl lg:text-7xl">
                                        {service.name}
                                    </h1>
                                    <p className="mt-7 max-w-2xl text-lg leading-8 text-[#705B60]">
                                        {service.description}
                                    </p>
                                    <div className="mt-9 flex flex-wrap gap-3">
                                        <a href="/quote-requests/create" className="apoint-button-primary inline-flex items-center rounded-full bg-[#3A091A] px-7 py-4 text-sm font-semibold text-white transition">
                                            Discuss your project <span className="ml-3">→</span>
                                        </a>
                                        <a href="#service-details" className="inline-flex items-center rounded-full border border-[#3A091A]/15 bg-white/65 px-7 py-4 text-sm font-semibold text-[#3A091A] transition hover:border-[#D4AF37] hover:bg-white">
                                            Explore the service
                                        </a>
                                    </div>
                                </div>
                                <div className="apoint-service-orbit relative mx-auto hidden aspect-square w-full max-w-[25rem] lg:block" data-reveal>
                                    <div className="absolute inset-5 rounded-full border border-[#D4AF37]/50" />
                                    <div className="absolute inset-12 rounded-full border border-[#A76D78]/25" />
                                    <div className="absolute inset-[4.5rem] rounded-full bg-gradient-to-br from-white/90 via-[#F4C2C2]/65 to-[#D4AF37]/20 shadow-[0_35px_90px_rgba(58,9,26,.12)] backdrop-blur-xl" />
                                    <div className="apoint-orbit-core absolute inset-0 grid place-items-center">
                                        <div className="apoint-glass apoint-depth-card grid size-36 place-items-center rounded-[2rem] text-5xl text-[#3A091A] shadow-2xl">
                                            ✧
                                        </div>
                                    </div>
                                    <span className="absolute top-9 left-1/2 size-3 -translate-x-1/2 rounded-full bg-[#D4AF37] shadow-[0_0_24px_rgba(212,175,55,.8)]" />
                                    <span className="absolute right-8 bottom-16 size-2.5 rounded-full bg-[#A76D78]" />
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="service-details" className="bg-white px-6 py-20 md:py-28">
                        <div className="mx-auto grid max-w-7xl gap-14 lg:grid-cols-[1.2fr_.8fr]">
                            <div data-reveal>
                                <p className="text-xs font-semibold tracking-[0.22em] text-[#A76D78] uppercase">Understanding the service</p>
                                <h2 className="mt-4 max-w-2xl font-[var(--font-apoint-heading)] text-4xl leading-tight font-medium md:text-5xl">
                                    A considered approach, shaped around your brief.
                                </h2>
                                <div className="mt-7 max-w-3xl space-y-5 text-base leading-8 text-[#705B60]">
                                    {paragraphs.length > 0 ? paragraphs.map((paragraph, index) => (
                                        <p key={index}>{paragraph}</p>
                                    )) : (
                                        <p>{service.description || 'Tell us what you need and we will review the scope with you.'}</p>
                                    )}
                                </div>
                            </div>

                            <aside className="apoint-glass h-fit rounded-[2rem] p-7 md:p-9" data-reveal>
                                <p className="text-xs font-semibold tracking-[0.2em] text-[#A76D78] uppercase">At a glance</p>
                                <h2 className="mt-3 font-[var(--font-apoint-heading)] text-2xl font-semibold">What to consider</h2>
                                <ul className="mt-6 space-y-4">
                                    {(highlights.length ? highlights : [
                                        'Describe the work and intended outcome.',
                                        'Share relevant source material and context.',
                                        'Tell us your preferred timeline and format.',
                                    ]).map((highlight, index) => (
                                        <li key={index} className="flex items-start gap-3 text-sm leading-6 text-[#705B60]">
                                            <span className="mt-1 grid size-5 shrink-0 place-items-center rounded-full bg-[#F4C2C2]/55 text-xs font-bold text-[#3A091A]">✓</span>
                                            <span>{highlight}</span>
                                        </li>
                                    ))}
                                </ul>
                            </aside>
                        </div>
                    </section>

                    <section className="px-6 py-20 md:py-28">
                        <div className="mx-auto max-w-7xl">
                            <div className="mx-auto max-w-2xl text-center" data-reveal>
                                <p className="text-xs font-semibold tracking-[0.22em] text-[#A76D78] uppercase">A clear process</p>
                                <h2 className="mt-4 font-[var(--font-apoint-heading)] text-4xl font-medium md:text-5xl">From first brief to next step.</h2>
                                <p className="mt-5 text-base leading-8 text-[#806D70]">Every project starts with understanding what you need and agreeing on the scope before work begins.</p>
                            </div>
                            <div className="mt-12 grid gap-5 md:grid-cols-3">
                                {[
                                    { number: '01', title: 'Tell us what you need', copy: 'Share the material, language or task, intended use, deadline and any recipient or format requirements.' },
                                    { number: '02', title: 'Review the scope', copy: 'We review the information provided and clarify any details needed to prepare a suitable quotation.' },
                                    { number: '03', title: 'Agree and proceed', copy: 'Once the scope, price and delivery expectations are confirmed, the project can move forward.' },
                                ].map((step, index) => (
                                    <article key={step.number} className="apoint-glass apoint-card-3d rounded-[1.75rem] p-7" data-reveal style={{ '--reveal-delay': `${index * 90}ms` } as CSSProperties}>
                                        <span className="font-[var(--font-apoint-heading)] text-4xl text-[#D4AF37]">{step.number}</span>
                                        <h3 className="mt-7 font-[var(--font-apoint-heading)] text-2xl font-semibold">{step.title}</h3>
                                        <p className="mt-3 text-sm leading-7 text-[#806D70]">{step.copy}</p>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="px-6 pb-20 md:pb-28">
                        <div className="apoint-glass mx-auto max-w-7xl overflow-hidden rounded-[2rem] p-8 text-center md:p-14" data-reveal>
                            <p className="text-xs font-semibold tracking-[0.22em] text-[#A76D78] uppercase">Start a conversation</p>
                            <h2 className="mx-auto mt-4 max-w-3xl font-[var(--font-apoint-heading)] text-4xl font-medium md:text-5xl">Let's make your next step clearer.</h2>
                            <p className="mx-auto mt-5 max-w-2xl text-sm leading-7 text-[#705B60]">Send us the details of your project. We will review your brief and clarify the next steps and quotation before work begins.</p>
                            <a href="/quote-requests/create" className="apoint-button-primary mt-8 inline-flex items-center rounded-full bg-[#3A091A] px-8 py-4 text-sm font-semibold text-white transition">
                                Request a quote <span className="ml-3">→</span>
                            </a>
                        </div>
                    </section>
                </main>
                <Footer />
                <ScrollToTop />
            </div>
        </>
    );
}
