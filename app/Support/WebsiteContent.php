<?php

namespace App\Support;

use App\Models\WebsiteSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The sections of the public marketing website: what each one holds, its default copy,
 * how the admin form validates it and how saved content is merged over the defaults.
 *
 * @phpstan-type Field array{type: 'text'|'textarea'|'email'|'url'|'image'|'lines'|'icon'|'plan', label: string, max?: int, required?: bool, hint?: string}
 * @phpstan-type Items array{label: string, max: int, fields: array<string, Field>}
 * @phpstan-type Section array{label: string, description: string, fixed?: bool, anchor?: string, fields: array<string, Field>, items?: Items, defaults: array<string, mixed>}
 */
class WebsiteContent
{
    /** Folder on the local disk for uploaded website images. */
    public const string IMAGE_FOLDER = 'website';

    /** @var list<string> Icons the admin can pick for feature cards (names from the admin icon set). */
    public const array ICONS = ['users', 'credit-card', 'chart', 'calendar', 'clock', 'chat', 'dumbbell', 'building', 'shield', 'phone', 'bell', 'document', 'heart', 'lock', 'settings', 'transfer', 'class', 'search'];

    /**
     * @return array<string, Section>
     */
    public static function sections(): array
    {
        return [
            'brand' => [
                'label' => 'Brand & Header',
                'description' => 'Name, logo and the buttons in the top bar.',
                'fixed' => true,
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Brand name', 'max' => 60, 'required' => true],
                    'tagline' => ['type' => 'text', 'label' => 'Tagline under the name', 'max' => 80],
                    'logo' => ['type' => 'image', 'label' => 'Logo', 'hint' => 'Square PNG or SVG-like image works best. Leave empty to show the initials.'],
                    'announcement' => ['type' => 'text', 'label' => 'Announcement bar', 'max' => 160, 'hint' => 'Shown above the header. Leave empty to hide it.'],
                    'login_label' => ['type' => 'text', 'label' => 'Login button text', 'max' => 30, 'required' => true],
                    'cta_label' => ['type' => 'text', 'label' => 'Header button text', 'max' => 30, 'required' => true],
                ],
                'defaults' => [
                    'name' => 'BrandClick Fitness',
                    'tagline' => 'Gym Management Software',
                    'logo' => null,
                    'announcement' => 'New: separate logins for every branch, QR check-in and WhatsApp reminders are now live.',
                    'login_label' => 'Login',
                    'cta_label' => 'Book a Free Demo',
                ],
            ],
            'hero' => [
                'label' => 'Hero',
                'description' => 'The first screen visitors see.',
                'anchor' => 'top',
                'fields' => [
                    'badge' => ['type' => 'text', 'label' => 'Small badge', 'max' => 80],
                    'title' => ['type' => 'text', 'label' => 'Headline', 'max' => 120, 'required' => true],
                    'highlight' => ['type' => 'text', 'label' => 'Highlighted words at the end of the headline', 'max' => 60],
                    'subtitle' => ['type' => 'textarea', 'label' => 'Sub-headline', 'max' => 400],
                    'primary_label' => ['type' => 'text', 'label' => 'Main button text', 'max' => 40, 'required' => true],
                    'secondary_label' => ['type' => 'text', 'label' => 'Second button text', 'max' => 40],
                    'points' => ['type' => 'lines', 'label' => 'Trust points (one per line)', 'max' => 80],
                    'image' => ['type' => 'image', 'label' => 'Screenshot or photo', 'hint' => 'Leave empty to show the built-in dashboard preview.'],
                ],
                'defaults' => [
                    'badge' => 'Made for Indian gyms, studios and fitness chains',
                    'title' => 'Run your entire gym from',
                    'highlight' => 'one simple dashboard',
                    'subtitle' => 'Enquiries, members, renewals, billing, attendance, trainers and WhatsApp reminders: everything your front desk does every day, in one place. Stop chasing registers and spreadsheets and start growing your gym.',
                    'primary_label' => 'Book a Free Demo',
                    'secondary_label' => 'See Features',
                    'points' => ['No setup fee', 'Free data import from your old software', 'Works on mobile, tablet and desktop'],
                    'image' => null,
                ],
            ],
            'stats' => [
                'label' => 'Numbers Strip',
                'description' => 'Short numbers that build trust.',
                'fields' => [],
                'items' => ['label' => 'Number', 'max' => 6, 'fields' => [
                    'value' => ['type' => 'text', 'label' => 'Number', 'max' => 20, 'required' => true],
                    'label' => ['type' => 'text', 'label' => 'Label', 'max' => 60, 'required' => true],
                ]],
                'defaults' => ['items' => [
                    ['value' => '30+', 'label' => 'Modules in one software'],
                    ['value' => '2 min', 'label' => 'To add a member and bill'],
                    ['value' => '24x7', 'label' => 'Cloud access from anywhere'],
                    ['value' => '100%', 'label' => 'Your data, exportable any time'],
                ]],
            ],
            'features' => [
                'label' => 'Features',
                'description' => 'Cards with the main things the software does.',
                'anchor' => 'features',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 40],
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                    'subheading' => ['type' => 'textarea', 'label' => 'Text under the heading', 'max' => 300],
                ],
                'items' => ['label' => 'Feature', 'max' => 18, 'fields' => [
                    'icon' => ['type' => 'icon', 'label' => 'Icon'],
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Description', 'max' => 300],
                ]],
                'defaults' => [
                    'eyebrow' => 'Features',
                    'heading' => 'Everything a modern gym needs',
                    'subheading' => 'Built with gym owners, managers and trainers, so every screen matches how your front desk actually works.',
                    'items' => [
                        ['icon' => 'search', 'title' => 'Enquiries & Follow-ups', 'text' => 'Capture walk-ins, calls and website leads, assign them to staff and never miss a follow-up with due and missed call lists.'],
                        ['icon' => 'users', 'title' => 'Member Management', 'text' => 'Complete member profiles with memberships, payments, attendance, measurements, documents, workouts and notes.'],
                        ['icon' => 'credit-card', 'title' => 'Billing & GST Invoices', 'text' => 'Create subscriptions, collect part payments, track balance due and share GST invoices and receipts on WhatsApp.'],
                        ['icon' => 'bell', 'title' => 'Renewal Reminders', 'text' => 'Automatic reminders before memberships expire, plus birthday and balance-due messages that bring members back.'],
                        ['icon' => 'clock', 'title' => 'Attendance & QR Check-in', 'text' => 'Members check in by scanning a QR code or through a biometric device. See who is inside and who has stopped coming.'],
                        ['icon' => 'dumbbell', 'title' => 'Trainers, Workouts & Diet', 'text' => 'Assign trainers and personal training, build weekly workout schedules and diet plans for each member.'],
                        ['icon' => 'chat', 'title' => 'WhatsApp & SMS', 'text' => 'Send bulk offers, reminders and greetings through WhatsApp and SMS, with templates and full message history.'],
                        ['icon' => 'chart', 'title' => 'Reports & Analysis', 'text' => 'Collections, renewals, conversions, expenses, profit and loss and staff performance: clear reports, ready when you are.'],
                        ['icon' => 'building', 'title' => 'Multi-Branch Control', 'text' => 'Manage every branch from one owner login, or give each branch its own login with its data kept separate.'],
                    ],
                ],
            ],
            'modules' => [
                'label' => 'Highlights',
                'description' => 'Bigger blocks that explain the most important workflows.',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 40],
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                ],
                'items' => ['label' => 'Highlight', 'max' => 6, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Description', 'max' => 400],
                    'points' => ['type' => 'lines', 'label' => 'Points (one per line)', 'max' => 100],
                ]],
                'defaults' => [
                    'eyebrow' => 'Why gyms switch',
                    'heading' => 'Less paperwork. More members.',
                    'items' => [
                        ['title' => 'From enquiry to member in minutes', 'text' => 'Every enquiry gets an owner and a next follow-up date. When the person joins, convert them to a member, pick a plan and bill in one flow.', 'points' => ['Lead sources and follow-up stages', 'Online enquiry form and Facebook lead ads', 'Staff-wise conversion reports']],
                        ['title' => 'Never lose a renewal again', 'text' => 'See memberships expiring this week, members with balance due and those who have not visited for days, then reach them with one click.', 'points' => ['Expiry and balance-due registers', 'Automatic WhatsApp reminders', 'Freeze, extend, upgrade and transfer memberships']],
                        ['title' => 'Your staff, your rules', 'text' => 'Create logins for managers, trainers and front desk staff and decide exactly what each person can see and change.', 'points' => ['Role-based permissions', 'Staff attendance, targets and payroll', 'Separate branch logins with private data']],
                    ],
                ],
            ],
            'steps' => [
                'label' => 'How It Works',
                'description' => 'The steps to get started.',
                'anchor' => 'how-it-works',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                    'subheading' => ['type' => 'textarea', 'label' => 'Text under the heading', 'max' => 300],
                ],
                'items' => ['label' => 'Step', 'max' => 6, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Description', 'max' => 300],
                ]],
                'defaults' => [
                    'heading' => 'Start in 3 easy steps',
                    'subheading' => 'Our team sets everything up with you, so you can go live the same week.',
                    'items' => [
                        ['title' => 'Book a free demo', 'text' => 'We show you the software on a call and understand how your gym works.'],
                        ['title' => 'We import your data', 'text' => 'Members, memberships, payments and plans are moved from your old software or Excel sheets.'],
                        ['title' => 'Go live with your team', 'text' => 'Your staff get their logins and a short training. We stay available whenever you need help.'],
                    ],
                ],
            ],
            'pricing' => [
                'label' => 'Pricing',
                'description' => 'Plans come from Software Plans. Only active plans are shown.',
                'anchor' => 'pricing',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                    'subheading' => ['type' => 'textarea', 'label' => 'Text under the heading', 'max' => 300],
                    'featured_plan' => ['type' => 'plan', 'label' => 'Highlight this plan'],
                    'included' => ['type' => 'lines', 'label' => 'Included in every plan (one per line)', 'max' => 80],
                    'button_label' => ['type' => 'text', 'label' => 'Plan button text', 'max' => 30, 'required' => true],
                    'note' => ['type' => 'text', 'label' => 'Note under the plans', 'max' => 200],
                    'empty_text' => ['type' => 'text', 'label' => 'Text when no plan is active', 'max' => 200],
                ],
                'defaults' => [
                    'heading' => 'Simple pricing that grows with your gym',
                    'subheading' => 'No hidden charges. Pick a plan for your size and upgrade whenever you add branches.',
                    'featured_plan' => null,
                    'included' => ['All modules included', 'Free data import', 'Staff logins and permissions', 'Training and support on WhatsApp'],
                    'button_label' => 'Get Started',
                    'note' => 'Prices are exclusive of GST. Custom plans are available for large chains.',
                    'empty_text' => 'Pricing depends on the number of branches and members. Book a demo and we will share the best plan for your gym.',
                ],
            ],
            'testimonials' => [
                'label' => 'Testimonials',
                'description' => 'What gym owners say.',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                ],
                'items' => ['label' => 'Testimonial', 'max' => 9, 'fields' => [
                    'quote' => ['type' => 'textarea', 'label' => 'Quote', 'max' => 500, 'required' => true],
                    'name' => ['type' => 'text', 'label' => 'Name', 'max' => 60, 'required' => true],
                    'role' => ['type' => 'text', 'label' => 'Gym / role', 'max' => 80],
                ]],
                'defaults' => [
                    'heading' => 'Loved by gym owners',
                    'items' => [
                        ['quote' => 'Renewal reminders alone paid for the software. Our front desk now knows exactly whom to call every morning.', 'name' => 'Gym Owner', 'role' => 'Single-branch gym'],
                        ['quote' => 'Both our branches have their own login now, and I can still see the complete picture from my owner account.', 'name' => 'Fitness Centre Owner', 'role' => 'Two branches'],
                        ['quote' => 'Moving from our old software was easy. All members and payments were imported and we went live in a few days.', 'name' => 'Gym Manager', 'role' => 'Fitness studio'],
                    ],
                ],
            ],
            'faq' => [
                'label' => 'FAQ',
                'description' => 'Common questions before buying.',
                'anchor' => 'faq',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                ],
                'items' => ['label' => 'Question', 'max' => 20, 'fields' => [
                    'question' => ['type' => 'text', 'label' => 'Question', 'max' => 200, 'required' => true],
                    'answer' => ['type' => 'textarea', 'label' => 'Answer', 'max' => 1000, 'required' => true],
                ]],
                'defaults' => [
                    'heading' => 'Frequently asked questions',
                    'items' => [
                        ['question' => 'Do I need to install anything?', 'answer' => 'No. The software runs in your browser on a computer, tablet or mobile. Just log in from anywhere.'],
                        ['question' => 'Can you move data from my current software?', 'answer' => 'Yes. We import your members, memberships, payments and plans from your old software or Excel sheets at no extra cost.'],
                        ['question' => 'Can I manage more than one branch?', 'answer' => 'Yes. Add as many branches as your plan allows. You can manage all of them from one login or create a separate login for each branch.'],
                        ['question' => 'Can my staff use it with limited access?', 'answer' => 'Yes. Create a login for every staff member and choose exactly which modules they can see and what they can change.'],
                        ['question' => 'Is my data safe?', 'answer' => 'Your data is stored on secure cloud servers with regular backups, and only the people you give a login can see it.'],
                        ['question' => 'Do you provide training and support?', 'answer' => 'Yes. We train your team when you go live and help you over phone and WhatsApp whenever you need it.'],
                    ],
                ],
            ],
            'demo' => [
                'label' => 'Demo Request Form',
                'description' => 'The form gyms fill in to book a demo. Requests appear under Website › Demo Requests.',
                'anchor' => 'demo',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 400],
                    'points' => ['type' => 'lines', 'label' => 'Points next to the form (one per line)', 'max' => 80],
                    'button_label' => ['type' => 'text', 'label' => 'Button text', 'max' => 30, 'required' => true],
                    'success' => ['type' => 'text', 'label' => 'Message after sending', 'max' => 200, 'required' => true],
                ],
                'defaults' => [
                    'heading' => 'See it working for your gym',
                    'text' => 'Share a few details and our team will call you to schedule a free, no-obligation demo.',
                    'points' => ['30-minute live walkthrough', 'Questions answered for your gym', 'Pricing for your number of branches'],
                    'button_label' => 'Request Free Demo',
                    'success' => 'Thank you! Our team will call you shortly to schedule your demo.',
                ],
            ],
            'contact' => [
                'label' => 'Contact Details',
                'description' => 'Shown in the demo section, the footer and the WhatsApp button.',
                'fixed' => true,
                'fields' => [
                    'phone' => ['type' => 'text', 'label' => 'Phone', 'max' => 20],
                    'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp number with country code', 'max' => 20, 'hint' => 'For example 919876543210. Shows a floating WhatsApp button.'],
                    'email' => ['type' => 'email', 'label' => 'Email', 'max' => 150],
                    'address' => ['type' => 'textarea', 'label' => 'Address', 'max' => 300],
                    'hours' => ['type' => 'text', 'label' => 'Support hours', 'max' => 100],
                ],
                'defaults' => [
                    'phone' => null,
                    'whatsapp' => null,
                    'email' => null,
                    'address' => null,
                    'hours' => 'Mon - Sat, 10:00 AM - 7:00 PM',
                ],
            ],
            'footer' => [
                'label' => 'Footer',
                'description' => 'About text and social links at the bottom of the page.',
                'fixed' => true,
                'fields' => [
                    'about' => ['type' => 'textarea', 'label' => 'About text', 'max' => 400],
                    'facebook' => ['type' => 'url', 'label' => 'Facebook link', 'max' => 255],
                    'instagram' => ['type' => 'url', 'label' => 'Instagram link', 'max' => 255],
                    'youtube' => ['type' => 'url', 'label' => 'YouTube link', 'max' => 255],
                    'linkedin' => ['type' => 'url', 'label' => 'LinkedIn link', 'max' => 255],
                    'copyright' => ['type' => 'text', 'label' => 'Copyright text', 'max' => 150],
                ],
                'defaults' => [
                    'about' => 'Cloud gym management software for gyms, fitness studios and chains: enquiries, members, billing, attendance, trainers and marketing in one place.',
                    'facebook' => null,
                    'instagram' => null,
                    'youtube' => null,
                    'linkedin' => null,
                    'copyright' => 'All rights reserved.',
                ],
            ],
            'seo' => [
                'label' => 'SEO',
                'description' => 'What Google and link previews show.',
                'fixed' => true,
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 70, 'required' => true],
                    'description' => ['type' => 'textarea', 'label' => 'Meta description', 'max' => 170],
                    'keywords' => ['type' => 'text', 'label' => 'Keywords (comma separated)', 'max' => 255],
                    'share_image' => ['type' => 'image', 'label' => 'Share image', 'hint' => 'Shown when the link is shared on WhatsApp or Facebook. 1200 x 630 works best.'],
                ],
                'defaults' => [
                    'title' => 'Gym Management Software | Members, Billing & Renewals',
                    'description' => 'All-in-one gym management software: enquiries, follow-ups, members, GST billing, renewals, QR attendance, trainers, WhatsApp reminders and reports.',
                    'keywords' => 'gym management software, gym software india, fitness center software, gym billing software, gym crm',
                    'share_image' => null,
                ],
            ],
        ];
    }

    /**
     * @return Section
     */
    public static function section(string $key): array
    {
        return self::sections()[$key] ?? abort(404);
    }

    /**
     * Every section with its saved content merged over the defaults, in page order.
     *
     * @return Collection<string, array{key: string, label: string, fixed: bool, visible: bool, sort_order: int, content: array<string, mixed>}>
     */
    public static function all(): Collection
    {
        $saved = WebsiteSection::query()->get()->keyBy('key');
        $position = 0;

        return collect(self::sections())
            ->map(function (array $section, string $key) use ($saved, &$position): array {
                $row = $saved->get($key);
                $position++;

                return [
                    'key' => $key,
                    'label' => $section['label'],
                    'fixed' => $section['fixed'] ?? false,
                    'visible' => ($section['fixed'] ?? false) || ($row?->is_visible ?? true),
                    'sort_order' => $row?->sort_order ?? $position * 10,
                    'content' => array_replace($section['defaults'], Arr::only($row?->content ?? [], array_keys($section['defaults']))),
                ];
            })
            ->sortBy('sort_order');
    }

    /**
     * Validation rules for one section's form.
     *
     * @return array<string, mixed>
     */
    public static function rules(string $key): array
    {
        $section = self::section($key);
        $rules = [];
        foreach ($section['fields'] as $name => $field) {
            $rules = [...$rules, ...self::fieldRules($name, $field)];
        }
        if (isset($section['items'])) {
            $rules['items'] = ['nullable', 'array', 'max:'.$section['items']['max']];
            foreach ($section['items']['fields'] as $name => $field) {
                $rules = [...$rules, ...self::fieldRules("items.*.{$name}", $field)];
            }
        }

        return $rules;
    }

    /**
     * Turn validated form input into the content saved for a section, storing new images
     * and removing replaced ones.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $current
     * @param  array<string, UploadedFile|null>  $uploads
     * @param  list<string>  $removeImages
     * @return array<string, mixed>
     */
    public static function fromInput(string $key, array $input, array $current, array $uploads = [], array $removeImages = []): array
    {
        $section = self::section($key);
        $content = [];
        foreach ($section['fields'] as $name => $field) {
            if ($field['type'] === 'image') {
                $content[$name] = $current[$name] ?? null;
                if (($uploads[$name] ?? null) instanceof UploadedFile || in_array($name, $removeImages, true)) {
                    self::deleteImage($content[$name]);
                    $content[$name] = ($uploads[$name] ?? null)?->store(self::IMAGE_FOLDER, 'local');
                }

                continue;
            }
            $content[$name] = self::cleanValue($field, $input[$name] ?? null);
        }
        if (isset($section['items'])) {
            $content['items'] = collect($input['items'] ?? [])
                ->map(fn (array $item): array => collect($section['items']['fields'])
                    ->map(fn (array $field, string $name): mixed => self::cleanValue($field, $item[$name] ?? null))
                    ->all())
                ->filter(fn (array $item): bool => collect($item)->filter(fn (mixed $value): bool => filled($value) && $value !== [])->isNotEmpty())
                ->values()
                ->all();
        }

        return $content;
    }

    /**
     * The public URL of an uploaded website image, or null.
     */
    public static function imageUrl(?string $path): ?string
    {
        return $path ? route('website.image', basename($path)) : null;
    }

    /**
     * Split a "lines" field from its textarea into a list.
     *
     * @param  array<string, mixed>  $field
     */
    private static function cleanValue(array $field, mixed $value): mixed
    {
        if ($field['type'] === 'lines') {
            return collect(is_array($value) ? $value : preg_split('/\r\n|\r|\n/', (string) $value))
                ->map(fn (mixed $line): string => trim((string) $line))
                ->filter()
                ->map(fn (string $line): string => Str::limit($line, $field['max'] ?? 100, ''))
                ->take(12)
                ->values()
                ->all();
        }
        if ($field['type'] === 'plan') {
            return filled($value) ? (int) $value : null;
        }

        return filled($value) ? trim((string) $value) : null;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function fieldRules(string $name, array $field): array
    {
        $presence = ($field['required'] ?? false) ? 'required' : 'nullable';

        return match ($field['type']) {
            'image' => [$name => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
            'email' => [$name => [$presence, 'email', 'max:'.($field['max'] ?? 150)]],
            'url' => [$name => [$presence, 'url:http,https', 'max:'.($field['max'] ?? 255)]],
            'icon' => [$name => ['nullable', 'in:'.implode(',', self::ICONS)]],
            'plan' => [$name => ['nullable', 'integer', 'exists:platform_plans,id']],
            'lines' => [$name => ['nullable', 'string', 'max:2000']],
            default => [$name => [$presence, 'string', 'max:'.($field['max'] ?? 255)]],
        };
    }

    private static function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
