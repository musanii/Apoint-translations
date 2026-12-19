import { Head } from '@inertiajs/react';
import Navbar from '@/components/website/navbar';
import Footer from '@/components/website/footer';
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
    const title = seo?.title || `${service.name} | Apoint Translations`;
    const description = seo?.description || service.description;

    return (
        <>
            <Head title={title}>
                <meta head-key="description" name="description" content={description} />
                <meta head-key="og:title" property="og:title" content={title} />
                <meta head-key="og:description" property="og:description" content={description} />
                <meta head-key="og:type" property="og:type" content="website" />
                <meta head-key="og:site_name" property="og:site_name" content="Apoint Translations" />
                <link head-key="canonical" rel="canonical" href={seo?.canonical_url || canonicalUrl} />
                {!seo?.is_indexable && <meta head-key="robots" name="robots" content="noindex, nofollow" />}
                {seo?.og_image && <meta head-key="og:image" property="og:image" content={seo.og_image} />}
                <meta head-key="twitter:card" name="twitter:card" content={seo?.og_image ? 'summary_large_image' : 'summary'} />
                {seo?.og_image && <meta head-key="twitter:image" name="twitter:image" content={seo.og_image} />}
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify({
                            '@context': 'https://schema.org',
                            '@type': 'Service',
                            name: service.name,
                            description: service.description,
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

            <div className="min-h-screen bg-[#FAF6F0] text-[#3A091A]">
                <Navbar />
                <main>
                    <section className="relative isolate overflow-hidden px-6 py-20 md:py-28">
                        <div aria-hidden="true" className="pointer-events-none absolute -top-32 right-[10%] -z-10 h-96 w-96 rounded-full bg-[#E8B4B8]/35 blur-3xl" />
                        <div className="mx-auto max-w-5xl">
                            <a href="/#services" className="text-sm font-semibold text-[#8B5260] hover:text-[#3A091A]">← All services</a>
                            <p className="mt-10 text-xs font-semibold tracking-[0.25em] text-[#A76D78] uppercase">Apoint Translations · Our services</p>
                            <h1 className="mt-4 max-w-4xl font-[var(--font-apoint-heading)] text-5xl leading-tight font-medium md:text-6xl">{service.name}</h1>
                            <p className="mt-6 max-w-3xl text-lg leading-8 text-[#705B60]">{service.description}</p>
                            <a href="/quote-requests/create" className="mt-9 inline-flex items-center rounded-full bg-[#3A091A] px-8 py-4 text-sm font-semibold text-white transition hover:-translate-y-1 hover:bg-[#4A1525]">Request a quote <span className="ml-3">→</span></a>
                        </div>
                    </section>

                    <section className="bg-white px-6 py-16 md:py-20">
                        <div className="mx-auto grid max-w-5xl gap-12 md:grid-cols-2">
                            <div>
                                <p className="text-xs font-semibold tracking-[0.2em] text-[#A76D78] uppercase">Getting started</p>
                                <h2 className="mt-3 font-[var(--font-apoint-heading)] text-3xl font-medium">A clear brief makes a better start.</h2>
                                <p className="mt-5 text-sm leading-7 text-[#705B60]">Tell us what you need, the languages or subject matter involved, how the finished work will be used, and your preferred timeline. We will review the scope and confirm the next steps and quotation before work begins.</p>
                            </div>
                            <div className="rounded-2xl border border-[#3A091A]/10 bg-[#FAF6F0] p-7">
                                <h2 className="font-[var(--font-apoint-heading)] text-2xl font-semibold">What to include in your request</h2>
                                <ul className="mt-5 space-y-3 text-sm leading-6 text-[#705B60]">
                                    <li>• The document, content or project type.</li>
                                    <li>• Source and target languages, where relevant.</li>
                                    <li>• Intended use and any recipient requirements.</li>
                                    <li>• Your deadline and preferred delivery method.</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section className="px-6 py-16 md:py-20">
                        <div className="mx-auto max-w-5xl">
                            <p className="text-xs font-semibold tracking-[0.2em] text-[#A76D78] uppercase">Before you proceed</p>
                            <h2 className="mt-3 font-[var(--font-apoint-heading)] text-3xl font-medium">A few useful things to know.</h2>
                            <div className="mt-7 grid gap-5 md:grid-cols-2">
                                <article className="rounded-2xl border border-[#3A091A]/10 bg-white p-6">
                                    <h3 className="font-semibold">What affects the quotation?</h3>
                                    <p className="mt-2 text-sm leading-7 text-[#705B60]">The scope, length, language pair, complexity, formatting and requested turnaround can all affect the final price. Share the relevant details so the team can assess your request.</p>
                                </article>
                                <article className="rounded-2xl border border-[#3A091A]/10 bg-white p-6">
                                    <h3 className="font-semibold">What about official requirements?</h3>
                                    <p className="mt-2 text-sm leading-7 text-[#705B60]">Requirements differ between institutions and jurisdictions. If the work is for an official submission, confirm the recipient’s exact requirements before placing your order.</p>
                                </article>
                            </div>
                            <div className="mt-10 rounded-2xl bg-[#3A091A] p-8 text-center text-white md:p-12">
                                <h2 className="font-[var(--font-apoint-heading)] text-3xl font-medium">Let's discuss your project.</h2>
                                <p className="mx-auto mt-3 max-w-xl text-sm leading-7 text-white/75">Send us the details and we will help you understand the next step.</p>
                                <a href="/quote-requests/create" className="mt-7 inline-flex rounded-full bg-[#F4C2C2] px-7 py-3 text-sm font-semibold text-[#3A091A] hover:bg-white">Request a quote</a>
                            </div>
                        </div>
                    </section>
                </main>
                <Footer />
            </div>
        </>
    );
}
