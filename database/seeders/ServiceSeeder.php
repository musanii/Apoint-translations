<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Document Translation',
                'description' => 'Professional translation of personal, academic and business documents.',
                'details' => "A document is often more than a page of text. It may support an application, explain an important decision or carry information that another person needs to understand clearly. Apoint Translations helps individuals and organisations communicate the meaning of their documents across languages.\n\nThe right approach depends on the document, its subject matter, the source and target languages, and the person or institution receiving it. Share the original file and explain how the translated document will be used so the scope can be reviewed before a quotation is prepared.\n\nFor documents with tables, stamps, signatures or specialist terminology, mention these requirements when you enquire. We can then discuss the expected format, any supporting material needed and a realistic delivery schedule.",
                'highlights' => [
                    'Personal, academic and business document requests',
                    'Source and target language requirements considered at quotation stage',
                    'Formatting and document context discussed before work begins',
                    'Recipient instructions and deadlines captured in the brief',
                ],
                'sort_order' => 1,
            ],
            [
                'name' => 'Certified Translation',
                'description' => 'Certified translations for official, legal and institutional purposes.',
                'details' => "When a translation is intended for an official submission, the receiving institution may have specific rules about certification, signatures, stamps, translator details or document presentation. Those rules can differ between organisations and jurisdictions, so it is important to confirm them before ordering.\n\nTell us which institution will receive the document, the country where it will be submitted and the type of document involved. Apoint Translations can review the information you provide and clarify the form of translation and supporting documentation that can be discussed for your request.\n\nPlease do not assume that one certification format is accepted everywhere. Where an authority requires a particular accreditation, sworn translator or legalisation process, confirm that requirement directly with the authority before proceeding.",
                'highlights' => [
                    'For document requests involving official or institutional submission',
                    'Recipient and jurisdiction requirements checked at enquiry stage',
                    'Certification format and supporting documents discussed before work begins',
                    'Clear distinction between translation services and external legalisation requirements',
                ],
                'sort_order' => 2,
            ],
            [
                'name' => 'Business & Legal Translation',
                'description' => 'Translation of contracts, agreements, reports and corporate documents.',
                'details' => "Business and legal documents rely on precise wording. A small change in terminology, dates, obligations or defined terms can affect how a document is understood by the people who use it. The translation brief should therefore include the document's purpose, intended readers and any specialist vocabulary that must remain consistent.\n\nApoint Translations handles enquiries for contracts, agreements, reports and corporate documents. Share editable source files where possible, identify the relevant subject area and tell us whether names, tables, numbering or defined terms must follow a particular format.\n\nTranslation is not a substitute for legal advice or review by a qualified lawyer. If a document will create legal obligations or be filed with an authority, arrange any required legal review and confirm the recipient's translation requirements separately.",
                'highlights' => [
                    'Contracts, agreements and corporate documents',
                    'Business reports and formal correspondence',
                    'Terminology, defined terms and document structure considered in the brief',
                    'Intended use and any required legal review clarified before delivery',
                ],
                'sort_order' => 3,
            ],
            [
                'name' => 'Website & Software Localization',
                'description' => 'Localization of websites, applications and digital products.',
                'details' => "Localization adapts digital content for the people who will use it. It considers more than the literal meaning of words: tone, terminology, interface space, date and number formats, cultural context and the expectations of the target audience can all influence the result.\n\nFor a useful quotation, share the source content or files, the target market and languages, the type of product and any terminology or style guidance already in use. Screenshots or context for short interface strings can help explain where and how the text appears.\n\nThe scope should make clear whether the request covers text translation only or also includes tasks such as implementation, linguistic testing or software changes. These are different activities and should be agreed explicitly rather than assumed.",
                'highlights' => [
                    'Website pages and digital product content',
                    'Application and interface text',
                    'Tone, terminology and audience context',
                    'Clear agreement on translation versus implementation or testing work',
                ],
                'sort_order' => 4,
            ],
            [
                'name' => 'Virtual Assistance',
                'description' => 'Help with administrative and customer service related tasks.',
                'details' => "Reliable administrative support starts with a clear understanding of the work to be handled. Apoint Translations accepts enquiries for virtual assistance involving administrative and customer-service-related tasks. The exact scope, communication channels and working arrangements should be agreed before support begins.\n\nWhen you enquire, describe the recurring tasks, the systems involved, the expected volume, preferred communication method and any time-zone or availability requirements. Please do not send passwords or confidential access credentials in an initial enquiry. Access arrangements should be handled through an appropriate secure process after the scope has been agreed.\n\nA written task list and clear escalation instructions help everyone understand priorities, responsibilities and what a completed task should look like.",
                'highlights' => [
                    'Administrative support enquiries',
                    'Customer-service-related task support',
                    'Task scope, channels and expected workload agreed in advance',
                    'Secure access and confidentiality expectations discussed before onboarding',
                ],
                'sort_order' => 5,
            ],
            [
                'name' => 'Report Writing',
                'description' => 'Support compiling quarterly and yearly reports.',
                'details' => "A useful report turns source information into a clear account that its intended readers can understand and act on. Apoint Translations accepts enquiries for support compiling quarterly and yearly reports. The best starting point is the material already available and a clear explanation of the report's audience and purpose.\n\nShare the reporting period, required structure, source documents or data, preferred format and submission deadline. If the organisation has an existing template, style guide or terminology list, include it in the brief. Identify any information that must be checked, approved or supplied by your team.\n\nThe quotation should distinguish compiling and writing support from independent auditing, verification of source data or specialist professional advice. Those responsibilities should remain with the relevant qualified people in your organisation.",
                'highlights' => [
                    'Quarterly and annual report compilation support',
                    'Existing templates, source documents and style guidance',
                    'Audience, reporting period and submission deadline clarified',
                    'Clear boundaries around source-data verification and specialist review',
                ],
                'sort_order' => 6,
            ],
        ];

        foreach ($services as $service) {
            $slug = Str::slug($service['name']);

            Service::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    ...$service,
                    'slug' => $slug,
                    'is_active' => true,
                ],
            );
        }
    }
}
