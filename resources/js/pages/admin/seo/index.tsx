import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type SeoPage = {
    id: number;
    page_key: string;
    label: string;
    title: string | null;
    description: string | null;
    canonical_url: string | null;
    og_image: string | null;
    is_indexable: boolean;
};

function SeoPageEditor({ page }: { page: SeoPage }) {
    const form = useForm({
        title: page.title ?? '',
        description: page.description ?? '',
        canonical_url: page.canonical_url ?? '',
        og_image: page.og_image ?? '',
        is_indexable: page.is_indexable,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.put(`/admin/seo/${page.id}`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="rounded-2xl border border-[#3A091A]/10 bg-white p-6 shadow-sm">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="font-serif text-2xl">{page.label}</h2>
                    <p className="mt-1 text-xs uppercase tracking-widest text-[#A76D78]">{page.page_key}</p>
                </div>
                <label className="flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" checked={form.data.is_indexable} onChange={e => form.setData('is_indexable', e.target.checked)} className="rounded border-[#A76D78] text-[#3A091A] focus:ring-[#D4AF37]" />
                    Allow search indexing
                </label>
            </div>
            <div className="mt-5 grid gap-4">
                <label className="grid gap-1.5 text-sm font-medium">SEO title <span className="text-xs font-normal text-[#806D70]">Up to 70 characters · {form.data.title.length}/70</span>
                    <input value={form.data.title} maxLength={70} onChange={e => form.setData('title', e.target.value)} className="rounded-xl border border-[#3A091A]/15 bg-[#FAF6F0] px-3 py-2.5" />
                </label>
                <label className="grid gap-1.5 text-sm font-medium">Meta description <span className="text-xs font-normal text-[#806D70]">Up to 170 characters · {form.data.description.length}/170</span>
                    <textarea value={form.data.description} maxLength={170} rows={3} onChange={e => form.setData('description', e.target.value)} className="rounded-xl border border-[#3A091A]/15 bg-[#FAF6F0] px-3 py-2.5" />
                </label>
                <label className="grid gap-1.5 text-sm font-medium">Canonical URL <span className="text-xs font-normal text-[#806D70]">Leave blank to use the canonical site URL and page path.</span>
                    <input type="url" value={form.data.canonical_url} onChange={e => form.setData('canonical_url', e.target.value)} placeholder="https://apoint.co.ke/" className="rounded-xl border border-[#3A091A]/15 bg-[#FAF6F0] px-3 py-2.5" />
                </label>
                <label className="grid gap-1.5 text-sm font-medium">Social sharing image URL
                    <input type="url" value={form.data.og_image} onChange={e => form.setData('og_image', e.target.value)} placeholder="https://apoint.co.ke/images/social-card.jpg" className="rounded-xl border border-[#3A091A]/15 bg-[#FAF6F0] px-3 py-2.5" />
                </label>
            </div>
            {form.errors.title && <p className="mt-2 text-sm text-red-700">{form.errors.title}</p>}
            {form.errors.description && <p className="mt-2 text-sm text-red-700">{form.errors.description}</p>}
            {form.errors.canonical_url && <p className="mt-2 text-sm text-red-700">{form.errors.canonical_url}</p>}
            {form.errors.og_image && <p className="mt-2 text-sm text-red-700">{form.errors.og_image}</p>}
            <div className="mt-5 flex items-center justify-between gap-3">
                <p className="text-xs text-[#806D70]">{form.recentlySuccessful ? 'Saved successfully.' : 'Changes apply to the public page metadata.'}</p>
                <button disabled={form.processing} className="rounded-full bg-[#3A091A] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#4A1525] disabled:opacity-50">{form.processing ? 'Saving…' : 'Save SEO settings'}</button>
            </div>
        </form>
    );
}

export default function SeoManager({ pages }: { pages: SeoPage[] }) {
    return (
        <>
            <Head title="SEO manager · Admin" />
            <div className="min-h-screen bg-[#FAF6F0] text-[#3A091A]">
                <header className="border-b border-[#3A091A]/10 bg-white">
                    <div className="mx-auto flex max-w-5xl items-center justify-between px-5 py-5">
                        <a href="/admin" className="font-serif text-xl font-semibold">Apoint <span className="text-[#A76D78]">/ SEO manager</span></a>
                        <a href="/admin" className="text-sm font-semibold text-[#705B60] hover:text-[#3A091A]">← Admin dashboard</a>
                    </div>
                </header>
                <main className="mx-auto max-w-5xl px-5 py-9">
                    <p className="text-xs font-semibold tracking-[.2em] text-[#A76D78]">PUBLIC WEBSITE</p>
                    <h1 className="mt-2 font-serif text-4xl">Search appearance</h1>
                    <p className="mt-3 max-w-2xl text-sm leading-6 text-[#705B60]">Manage page titles, descriptions, canonical URLs, social preview images and search visibility. Private customer, payment and admin pages are never included here.</p>
                    <div className="mt-7 grid gap-5">{pages.map(page => <SeoPageEditor key={page.id} page={page} />)}</div>
                    <p className="mt-6 rounded-xl border border-[#D4AF37]/40 bg-white p-4 text-sm leading-6 text-[#705B60]">Dedicated pages now exist for active services. They are noindex by default: expand each page with verified, service-specific content and confirm actual capabilities before enabling indexing. Language-pair pages remain a later phase.</p>
                </main>
            </div>
        </>
    );
}
