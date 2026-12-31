import { Head, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { BriefcaseBusiness, Plus, Pencil } from 'lucide-react';

type Service = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    details: string | null;
    highlights: string[] | null;
    is_active: boolean;
    sort_order: number;
};

type Props = { services: Service[]; flash?: { success?: string } };

const blank = {
    name: '',
    slug: '',
    description: '',
    details: '',
    highlights: '',
    is_active: true,
    sort_order: '0',
};

export default function ServicesAdmin({ services }: Props) {
    const [editing, setEditing] = useState<Service | null>(null);
    const [open, setOpen] = useState(false);
    const form = useForm(blank);
    const { flash } = usePage<Props>().props;

    function start(service?: Service) {
        setEditing(service ?? null);
        form.setData(service ? {
            name: service.name,
            slug: service.slug,
            description: service.description ?? '',
            details: service.details ?? '',
            highlights: (service.highlights ?? []).join('\n'),
            is_active: service.is_active,
            sort_order: String(service.sort_order),
        } : blank);
        form.clearErrors();
        setOpen(true);
    }

    function close() {
        setOpen(false);
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: close };
        if (editing) {
            form.put('/admin/services/' + editing.id, options);
        } else {
            form.post('/admin/services', options);
        }
    }

    return (
        <>
            <Head title="Services · Apoint Admin" />
            <main className="min-h-screen bg-[#FAF6F0] px-5 py-9 text-[#3A091A]">
                <div className="mx-auto max-w-6xl">
                    <a href="/admin" className="text-sm font-semibold text-[#705B60]">← Admin dashboard</a>
                    <div className="mt-5 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p className="text-xs font-semibold tracking-[.22em] text-[#A76D78]">CATALOGUE</p>
                            <h1 className="mt-2 font-serif text-4xl">Services</h1>
                            <p className="mt-2 text-sm text-[#705B60]">Manage services, their public detail-page copy and pricing visibility.</p>
                        </div>
                        <button type="button" onClick={() => start()} className="inline-flex items-center gap-2 rounded-full bg-[#3A091A] px-5 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#4A1525]">
                            <Plus className="size-4" /> Add service
                        </button>
                    </div>

                    {flash?.success && <p role="status" className="mt-5 rounded-xl bg-white p-3 text-sm">{flash.success}</p>}

                    {open && (
                        <form onSubmit={submit} className="apoint-glass mt-6 rounded-3xl p-6 shadow-xl shadow-[#3A091A]/5 md:p-8">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="text-xs font-semibold tracking-[.2em] text-[#A76D78]">PUBLIC CONTENT EDITOR</p>
                                    <h2 className="mt-2 font-serif text-2xl">{editing ? 'Edit service' : 'New service'}</h2>
                                </div>
                                <button type="button" onClick={close} className="rounded-full border border-[#3A091A]/15 px-4 py-2 text-sm">Close</button>
                            </div>

                            <div className="mt-6 grid gap-4 sm:grid-cols-2">
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Service name
                                    <input required value={form.data.name} onChange={event => form.setData('name', event.target.value)} className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3" />
                                    {form.errors.name && <small className="text-red-700">{form.errors.name}</small>}
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    URL slug
                                    <input required value={form.data.slug} onChange={event => form.setData('slug', event.target.value)} placeholder="document-translation" className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3" />
                                    {form.errors.slug && <small className="text-red-700">{form.errors.slug}</small>}
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium sm:col-span-2">
                                    Short description
                                    <textarea rows={2} value={form.data.description} onChange={event => form.setData('description', event.target.value)} className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3" />
                                    {form.errors.description && <small className="text-red-700">{form.errors.description}</small>}
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium sm:col-span-2">
                                    Detailed service page content
                                    <span className="text-xs font-normal text-[#806D70]">Write distinct paragraphs. Leave a blank line between paragraphs.</span>
                                    <textarea rows={8} maxLength={12000} value={form.data.details} onChange={event => form.setData('details', event.target.value)} placeholder="Explain the service, common use cases, what customers should prepare and any important scope limits." className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3 leading-7" />
                                    {form.errors.details && <small className="text-red-700">{form.errors.details}</small>}
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium sm:col-span-2">
                                    Service highlights
                                    <span className="text-xs font-normal text-[#806D70]">One short point per line. These appear as highlight cards on the public page.</span>
                                    <textarea rows={5} maxLength={3000} value={form.data.highlights} onChange={event => form.setData('highlights', event.target.value)} placeholder={'Document types and use cases\nLanguage and formatting requirements\nInformation to include in a quote request'} className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3" />
                                    {form.errors.highlights && <small className="text-red-700">{form.errors.highlights}</small>}
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Display order
                                    <input type="number" min="0" value={form.data.sort_order} onChange={event => form.setData('sort_order', event.target.value)} className="rounded-xl border border-[#3A091A]/15 bg-white/80 p-3" />
                                    {form.errors.sort_order && <small className="text-red-700">{form.errors.sort_order}</small>}
                                </label>
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" checked={form.data.is_active} onChange={event => form.setData('is_active', event.target.checked)} />
                                    Available to customers
                                </label>
                            </div>

                            <div className="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#3A091A]/10 pt-5">
                                <p className="text-xs text-[#806D70]">Service content and SEO metadata are managed separately.</p>
                                <button disabled={form.processing} className="rounded-full bg-[#3A091A] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#4A1525] disabled:cursor-not-allowed disabled:opacity-50">
                                    {form.processing ? 'Saving service…' : 'Save service'}
                                </button>
                            </div>
                        </form>
                    )}

                    <div className="mt-6 overflow-hidden rounded-2xl border border-[#3A091A]/10 bg-white shadow-sm">
                        {services.map(service => (
                            <div key={service.id} className="flex flex-wrap items-center justify-between gap-4 border-b border-[#3A091A]/5 px-5 py-4 last:border-0">
                                <div className="flex items-center gap-3">
                                    <span className="grid size-10 place-items-center rounded-xl bg-[#F4C2C2]/35"><BriefcaseBusiness className="size-5 text-[#A76D78]" /></span>
                                    <div>
                                        <p className="font-semibold">{service.name}</p>
                                        <p className="mt-0.5 text-xs text-[#806D70]">{service.slug} · Order {service.sort_order}</p>
                                        {service.description && <p className="mt-1 max-w-2xl text-xs text-[#806D70]">{service.description}</p>}
                                        <p className="mt-1 text-xs text-[#A76D78]">
                                            {service.details ? 'Detail page content added' : 'Detail page content needed'} · {service.highlights?.length ?? 0} highlights
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className={service.is_active ? 'rounded-full bg-emerald-50 px-3 py-1 text-xs text-emerald-800' : 'rounded-full bg-amber-50 px-3 py-1 text-xs text-amber-800'}>
                                        {service.is_active ? 'Active' : 'Hidden'}
                                    </span>
                                    <button type="button" onClick={() => start(service)} className="inline-flex items-center gap-1 rounded-full border border-[#3A091A]/10 px-3 py-2 text-xs transition hover:bg-[#FAF6F0]">
                                        <Pencil className="size-3" /> Edit
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </main>
        </>
    );
}
