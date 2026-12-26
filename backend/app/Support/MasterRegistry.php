<?php

namespace App\Support;

use App\Models\CmsPage;
use App\Models\EnquirySource;
use App\Models\EnquiryStatusMaster;
use App\Models\Faq;
use App\Models\FollowupType;
use App\Models\Location;
use App\Models\LostReason;
use App\Models\MasterOption;
use App\Models\NotificationTemplate;
use App\Models\PropertyAmenity;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\SocialMediaLink;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Declarative definitions for every master screen, consumed by Admin\MasterController and the
 * generic admin/masters view. Field types: text, textarea, html, number, select, bool, color.
 */
class MasterRegistry
{
    private const COLORS = ['primary' => 'Blue', 'secondary' => 'Grey', 'success' => 'Green', 'danger' => 'Red', 'warning' => 'Amber', 'info' => 'Cyan', 'dark' => 'Dark'];

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $masters = [
            'property-categories' => [
                'title' => 'Property Categories', 'section' => 'Property', 'model' => PropertyCategory::class,
                'slug_from' => 'name',
                'fields' => [
                    self::text('name', 'Name', true, 100, unique: 'property_categories'),
                    self::text('icon', 'Icon (Bootstrap Icon class)', false, 60),
                    self::text('description', 'Description', false, 255, list: false),
                    ...self::common(),
                ],
            ],
            'property-types' => [
                'title' => 'Property Types', 'section' => 'Property', 'model' => PropertyType::class,
                'slug_from' => 'name', 'with' => ['category'],
                'fields' => [
                    self::text('name', 'Name', true, 100),
                    ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'required' => true,
                        'options' => fn () => PropertyCategory::ordered()->pluck('name', 'id')->all(),
                        'rules' => ['required', 'exists:property_categories,id'], 'display' => fn ($m) => $m->category?->name],
                    self::bool('has_land_details', 'Show Land/Plot Section'),
                    self::bool('has_building_details', 'Show Building Section'),
                    ...self::common(),
                ],
            ],
            'amenities' => [
                'title' => 'Amenities', 'section' => 'Property', 'model' => PropertyAmenity::class,
                'fields' => [self::text('name', 'Name', true, 100, unique: 'property_amenities'), self::text('icon', 'Icon', false, 60), ...self::common()],
            ],
            'locations' => [
                'title' => 'Locations', 'section' => 'Location', 'model' => Location::class, 'with' => ['parent'],
                'filters' => ['type' => [Location::STATE => 'States', Location::DISTRICT => 'Districts', Location::CITY => 'Cities', Location::LOCALITY => 'Localities']],
                'fields' => [
                    ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'required' => true,
                        'options' => fn () => [Location::STATE => 'State', Location::DISTRICT => 'District', Location::CITY => 'City', Location::LOCALITY => 'Locality'],
                        'rules' => ['required', Rule::in([Location::STATE, Location::DISTRICT, Location::CITY, Location::LOCALITY])]],
                    ['name' => 'parent_id', 'label' => 'Parent', 'type' => 'select', 'required' => true, 'grouped_by_type' => true,
                        'options' => fn () => Location::whereIn('type', [Location::COUNTRY, Location::STATE, Location::DISTRICT, Location::CITY])
                            ->orderBy('name')->get(['id', 'name', 'type'])->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'type' => $l->type])->all(),
                        'rules' => ['required', 'exists:locations,id'], 'display' => fn ($m) => $m->parent?->name],
                    self::text('name', 'Name', true, 150),
                    self::text('pincode', 'Pincode', false, 10),
                    self::bool('is_popular', 'Popular Location'),
                    ...self::common(),
                ],
            ],
            'enquiry-sources' => [
                'title' => 'Enquiry Sources', 'section' => 'CRM', 'model' => EnquirySource::class,
                'fields' => [self::text('name', 'Name', true, 100), self::code('enquiry_sources'), ...self::common()],
            ],
            'enquiry-statuses' => [
                'title' => 'Enquiry Statuses', 'section' => 'CRM', 'model' => EnquiryStatusMaster::class,
                'no_create' => true, 'no_delete' => true,
                'help' => 'Status codes drive the CRM workflow and cannot be added or removed. Labels, colours and order are configurable.',
                'fields' => [
                    self::text('code', 'Code', true, 40, readonlyOnEdit: true),
                    self::text('label', 'Label', true, 100),
                    self::color(),
                    ['name' => 'is_terminal', 'label' => 'Terminal', 'type' => 'bool', 'readonly_on_edit' => true, 'rules' => []],
                    self::number('sort_order', 'Sort Order'),
                    self::bool('is_active', 'Active', true),
                ],
            ],
            'followup-types' => [
                'title' => 'Follow-up Types', 'section' => 'CRM', 'model' => FollowupType::class,
                'fields' => [self::text('name', 'Name', true, 100), self::code('followup_types'), self::text('icon', 'Icon', false, 60), ...self::common()],
            ],
            'lost-reasons' => [
                'title' => 'Lost Reasons', 'section' => 'CRM', 'model' => LostReason::class,
                'fields' => [self::text('name', 'Name', true, 150), self::code('lost_reasons'), self::bool('requires_details', 'Requires Details'), ...self::common()],
            ],
            'social-media' => [
                'title' => 'Social Media Links', 'section' => 'Website', 'model' => SocialMediaLink::class,
                'fields' => [
                    self::text('platform', 'Platform', true, 50, unique: 'social_media_links'),
                    ['name' => 'url', 'label' => 'URL', 'type' => 'text', 'required' => true, 'rules' => ['required', 'url:http,https', 'max:500']],
                    self::text('icon', 'Icon', false, 60),
                    ...self::common(),
                ],
            ],
            'faqs' => [
                'title' => 'FAQs', 'section' => 'Website', 'model' => Faq::class, 'permission' => 'content.manage',
                'fields' => [
                    self::text('question', 'Question', true, 300),
                    ['name' => 'answer', 'label' => 'Answer', 'type' => 'textarea', 'required' => true, 'list' => false, 'rules' => ['required', 'string', 'max:5000']],
                    ['name' => 'audience', 'label' => 'Audience', 'type' => 'select', 'required' => true,
                        'options' => fn () => ['ALL' => 'Everyone', 'BUYER' => 'Buyers', 'SELLER' => 'Sellers'], 'rules' => ['required', Rule::in(['ALL', 'BUYER', 'SELLER'])]],
                    ...self::common(),
                ],
            ],
            'testimonials' => [
                'title' => 'Testimonials', 'section' => 'Website', 'model' => Testimonial::class, 'permission' => 'content.manage',
                'fields' => [
                    self::text('customer_name', 'Customer Name', true, 150),
                    self::text('designation', 'Designation', false, 150),
                    self::text('location', 'Location', false, 150),
                    ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true, 'list' => false, 'rules' => ['required', 'string', 'max:2000']],
                    ['name' => 'rating', 'label' => 'Rating', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,5'], 'required' => true],
                    ...self::common(),
                ],
            ],
            'pages' => [
                'title' => 'Website Pages', 'section' => 'Website', 'model' => CmsPage::class, 'permission' => 'content.manage',
                'no_create' => true, 'no_delete' => true,
                'fields' => [
                    self::text('slug', 'Slug', true, 120, readonlyOnEdit: true),
                    self::text('title', 'Title', true, 191),
                    ['name' => 'content', 'label' => 'Content (HTML)', 'type' => 'html', 'list' => false, 'rules' => ['nullable', 'string', 'max:100000']],
                    self::text('meta_title', 'Meta Title', false, 191, list: false),
                    self::text('meta_description', 'Meta Description', false, 300, list: false),
                    self::bool('is_active', 'Active', true),
                ],
            ],
            'notification-templates' => [
                'title' => 'Notification Templates', 'section' => 'System', 'model' => NotificationTemplate::class,
                'no_create' => true, 'no_delete' => true,
                'help' => 'Use {placeholders} listed for each event. Events are triggered by the system and cannot be added here.',
                'fields' => [
                    self::text('event', 'Event', true, 80, readonlyOnEdit: true),
                    self::text('channel', 'Channel', true, 20, readonlyOnEdit: true),
                    self::text('title', 'Title', true, 191),
                    ['name' => 'body', 'label' => 'Body', 'type' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:2000']],
                    ['name' => 'placeholders', 'label' => 'Placeholders', 'type' => 'text', 'readonly_on_edit' => true, 'list' => false, 'rules' => []],
                    self::bool('is_active', 'Active', true),
                ],
            ],
        ];

        foreach (MasterOption::GROUPS as $group => $title) {
            $fields = [
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => true, 'readonly_on_edit' => true,
                    'rules' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_]+$/'], 'unique_scope' => ['group' => $group]],
                self::text('label', 'Label', true, 120),
            ];
            if ($group === 'area_unit') {
                $fields[] = ['name' => 'factor', 'label' => 'Sq.ft per unit', 'type' => 'number', 'required' => true, 'rules' => ['required', 'numeric', 'gt:0']];
            }
            if (in_array($group, ['priority', 'payment_status'], true)) {
                $fields[] = self::color();
            }

            $masters['option-'.Str::slug($group)] = [
                'title' => $title, 'section' => 'Options', 'model' => MasterOption::class,
                'scope' => ['group' => $group],
                'help' => 'Codes are stored on records; change the label rather than the code once in use.',
                'fields' => [...$fields, ...self::common()],
            ];
        }

        return $masters;
    }

    /** @return array<string, mixed>|null */
    public static function get(string $key): ?array
    {
        $master = self::all()[$key] ?? null;
        if ($master) {
            $master['key'] = $key;
            $master['permission'] ??= 'masters.manage';
        }

        return $master;
    }

    public static function query(array $master): Builder
    {
        /** @var Model $model */
        $model = new $master['model']();
        $query = $model->newQuery()->with($master['with'] ?? []);
        foreach ($master['scope'] ?? [] as $column => $value) {
            $query->where($column, $value);
        }

        return $query;
    }

    /** @return array<string, list<mixed>> */
    public static function rules(array $master, ?Model $record = null): array
    {
        $rules = [];
        foreach ($master['fields'] as $field) {
            if ($record && ($field['readonly_on_edit'] ?? false)) {
                continue;
            }
            $fieldRules = $field['rules'] ?? [];
            if ($table = $field['unique'] ?? null) {
                $fieldRules[] = Rule::unique($table, $field['name'])->ignore($record?->getKey());
            }
            if ($scope = $field['unique_scope'] ?? null) {
                $unique = Rule::unique((new $master['model']())->getTable(), $field['name'])->ignore($record?->getKey());
                foreach ($scope as $column => $value) {
                    $unique->where($column, $value);
                }
                $fieldRules[] = $unique;
            }
            $rules[$field['name']] = $fieldRules;
        }

        return $rules;
    }

    /** Fields shown as table columns. */
    public static function listFields(array $master): array
    {
        return array_values(array_filter($master['fields'], fn ($f) => ($f['list'] ?? true) && $f['type'] !== 'html'));
    }

    private static function text(string $name, string $label, bool $required, int $max, ?string $unique = null, bool $list = true, bool $readonlyOnEdit = false): array
    {
        return [
            'name' => $name, 'label' => $label, 'type' => 'text', 'required' => $required, 'list' => $list,
            'readonly_on_edit' => $readonlyOnEdit, 'unique' => $unique,
            'rules' => [$required ? 'required' : 'nullable', 'string', "max:{$max}"],
        ];
    }

    private static function code(string $table): array
    {
        return ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => true, 'readonly_on_edit' => true, 'unique' => $table,
            'rules' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_]+$/']];
    }

    private static function number(string $name, string $label): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:65535']];
    }

    private static function bool(string $name, string $label, bool $default = false): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'bool', 'default' => $default, 'rules' => ['boolean']];
    }

    private static function color(): array
    {
        return ['name' => 'color', 'label' => 'Badge Colour', 'type' => 'select', 'options' => fn () => self::COLORS,
            'rules' => ['nullable', Rule::in(array_keys(self::COLORS))], 'badge' => true];
    }

    private static function common(): array
    {
        return [self::number('sort_order', 'Sort Order'), self::bool('is_active', 'Active', true)];
    }
}
