<?php

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use App\Exceptions\BusinessException;
use App\Models\MasterOption;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class PropertyService
{
    /** Editing any of these fields on a published property requires admin re-approval. */
    private const CRITICAL_FIELDS = [
        'title', 'category_id', 'type_id', 'listing_type', 'land_area', 'land_area_unit',
        'expected_price', 'price_type', 'monthly_rent', 'dtcp_approval', 'cmda_approval', 'rera_approval', 'survey_number',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {
    }

    /** Create a property as DRAFT or submit directly to PENDING_APPROVAL. */
    public function create(User $actor, array $data, bool $submit = false): Property
    {
        $sellerId = $actor->isStaff() && ! empty($data['seller_id']) ? (int) $data['seller_id'] : $actor->id;

        $property = DB::transaction(function () use ($actor, $sellerId, $data, $submit) {
            $attrs = $this->extractPropertyAttributes($data);
            $attrs['seller_id'] = $sellerId;
            $attrs['slug'] = $this->uniqueSlug($data['title']);
            $attrs['status'] = $submit ? PropertyStatus::PENDING_APPROVAL : PropertyStatus::DRAFT;
            $attrs['publication_status'] = PublicationStatus::UNPUBLISHED;
            $attrs['availability_status'] = $data['availability_status'] ?? AvailabilityStatus::AVAILABLE->value;
            $attrs['submitted_at'] = $submit ? now() : null;
            $attrs['created_by'] = $actor->id;
            $attrs['updated_by'] = $actor->id;

            $property = Property::create($attrs);
            $property->update(['property_code' => $this->generateCode($property->id)]);

            $this->syncRelated($property, $data);
            $this->recordStatus($property, 'status', null, $property->status->value, $submit ? 'Submitted for approval' : 'Saved as draft', $actor->id);

            return $property;
        });

        $this->audit->log('property.created', $property, "Property {$property->property_code} created ({$property->status->value})");

        if ($submit) {
            $this->notifySubmission($property);
        }

        return $property->fresh(['location', 'contact', 'amenities', 'images', 'documents']);
    }

    public function update(Property $property, User $actor, array $data, bool $submit = false): Property
    {
        if (! $actor->isStaff() && ! $property->status->isSellerEditable()) {
            throw new BusinessException('This property cannot be edited in its current status.', 403);
        }

        $wasPublished = $property->isPubliclyVisible();
        $reapprovalNeeded = false;

        DB::transaction(function () use ($property, $actor, $data, $submit, $wasPublished, &$reapprovalNeeded) {
            $attrs = $this->extractPropertyAttributes($data);
            $attrs['updated_by'] = $actor->id;

            if (! $actor->isStaff() && $wasPublished) {
                foreach (self::CRITICAL_FIELDS as $field) {
                    if (array_key_exists($field, $attrs) && (string) $property->getRawOriginal($field) !== (string) $attrs[$field]) {
                        $reapprovalNeeded = true;
                        break;
                    }
                }
            }

            $oldStatus = $property->status->value;
            if ($submit || $reapprovalNeeded) {
                $attrs['status'] = PropertyStatus::PENDING_APPROVAL;
                $attrs['publication_status'] = PublicationStatus::UNPUBLISHED;
                $attrs['submitted_at'] = now();
                $attrs['rejection_reason'] = null;
                $attrs['change_request_notes'] = null;
            }

            $property->update($attrs);
            $this->syncRelated($property, $data);

            if ($oldStatus !== $property->status->value) {
                $this->recordStatus($property, 'status', $oldStatus, $property->status->value, $reapprovalNeeded ? 'Critical edit requires re-approval' : 'Resubmitted for approval', $actor->id);
            }
        });

        $this->audit->log('property.updated', $property, "Property {$property->property_code} updated");

        if ($submit || $reapprovalNeeded) {
            $this->notifySubmission($property);
        }

        return $property->fresh(['location', 'contact', 'amenities', 'images', 'documents']);
    }

    /** Admin approval workflow action. */
    public function applyAdminAction(Property $property, User $admin, string $action, ?string $remarks = null, ?string $publishAt = null): Property
    {
        $prevStatus = $property->status->value;
        $prevPub = $property->publication_status->value;

        DB::transaction(function () use ($property, $admin, $action, $remarks, $publishAt, $prevStatus, $prevPub) {
            $updates = ['updated_by' => $admin->id];
            if ($remarks !== null) {
                $updates['admin_remarks'] = $remarks;
            }

            match ($action) {
                'APPROVE' => $updates += [
                    'status' => PropertyStatus::APPROVED, 'approved_by' => $admin->id, 'approved_at' => now(),
                    'rejection_reason' => null, 'change_request_notes' => null,
                ],
                'APPROVE_PUBLISH' => $updates += [
                    'status' => PropertyStatus::APPROVED, 'publication_status' => PublicationStatus::PUBLISHED,
                    'approved_by' => $admin->id, 'approved_at' => now(), 'published_at' => now(), 'publish_at' => null,
                    'rejection_reason' => null, 'change_request_notes' => null,
                ],
                'APPROVE_SCHEDULE' => $updates += [
                    'status' => PropertyStatus::APPROVED, 'publication_status' => PublicationStatus::SCHEDULED,
                    'approved_by' => $admin->id, 'approved_at' => now(), 'publish_at' => to_utc($publishAt) ?? now()->addHour(),
                    'rejection_reason' => null, 'change_request_notes' => null,
                ],
                'PUBLISH' => $updates += ['publication_status' => PublicationStatus::PUBLISHED, 'published_at' => now()],
                'UNPUBLISH' => $updates += ['publication_status' => PublicationStatus::UNPUBLISHED],
                'REJECT' => $updates += [
                    'status' => PropertyStatus::REJECTED, 'publication_status' => PublicationStatus::UNPUBLISHED,
                    'rejection_reason' => $remarks ?: 'Rejected by administrator.',
                ],
                'REQUEST_CHANGES' => $updates += [
                    'status' => PropertyStatus::CHANGES_REQUESTED, 'publication_status' => PublicationStatus::UNPUBLISHED,
                    'change_request_notes' => $remarks ?: 'Please update the property details.',
                ],
                'SUSPEND' => $updates += ['status' => PropertyStatus::SUSPENDED, 'publication_status' => PublicationStatus::UNPUBLISHED],
                'ARCHIVE' => $updates += ['status' => PropertyStatus::ARCHIVED, 'publication_status' => PublicationStatus::UNPUBLISHED],
                'MARK_SOLD' => $updates += ['availability_status' => AvailabilityStatus::SOLD, 'publication_status' => PublicationStatus::UNPUBLISHED],
                'MARK_RENTED' => $updates += ['availability_status' => AvailabilityStatus::RENTED, 'publication_status' => PublicationStatus::UNPUBLISHED],
                'MARK_UNAVAILABLE' => $updates += ['availability_status' => AvailabilityStatus::UNAVAILABLE, 'publication_status' => PublicationStatus::UNPUBLISHED],
                default => throw new BusinessException("Unsupported action: {$action}", 422),
            };

            $property->update($updates);

            $property->approvals()->create([
                'action' => $action,
                'remarks' => $remarks,
                'previous_status' => $prevStatus,
                'new_status' => $property->status->value,
                'previous_publication_status' => $prevPub,
                'new_publication_status' => $property->publication_status->value,
                'acted_by' => $admin->id,
                'ip_address' => Request::ip(),
            ]);

            if ($prevStatus !== $property->status->value) {
                $this->recordStatus($property, 'status', $prevStatus, $property->status->value, $remarks, $admin->id);
            }
            if ($prevPub !== $property->publication_status->value) {
                $this->recordStatus($property, 'publication_status', $prevPub, $property->publication_status->value, $remarks, $admin->id);
            }
        });

        $this->audit->log("property.{$action}", $property, "Property {$property->property_code}: {$action}");
        $this->notifySellerOfAction($property, $action, $remarks);

        return $property->fresh();
    }

    public function storeImage(Property $property, UploadedFile $file, string $kind, User $actor, ?string $section = null): PropertyImage
    {
        if ($kind === 'MAIN') {
            $property->images()->where('kind', 'MAIN')->update(['kind' => 'GALLERY']);
        }
        $path = $file->store("properties/{$property->id}/images", 'public');

        return $property->images()->create([
            'kind' => $kind,
            'section' => $kind === 'MAIN' ? null : ($section ?: 'OTHER'),
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_kb' => (int) ceil($file->getSize() / 1024),
            'sort_order' => $property->images()->count(),
            'uploaded_by' => $actor->id,
        ]);
    }

    /** Private documents are stored on the non-public "local" disk. */
    public function storeDocument(Property $property, UploadedFile $file, string $docType, User $actor): PropertyDocument
    {
        $path = $file->store("private/properties/{$property->id}/documents", 'local');

        return $property->documents()->create([
            'document_type' => $docType,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_kb' => (int) ceil($file->getSize() / 1024),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $actor->id,
        ]);
    }

    private function extractPropertyAttributes(array $data): array
    {
        $fillable = [
            'category_id', 'type_id', 'title', 'listing_type', 'ownership_type', 'description', 'availability_status',
            'land_area', 'land_area_unit', 'plot_length', 'plot_width', 'facing', 'road_width', 'road_width_unit',
            'road_type', 'is_corner_plot', 'dtcp_approval', 'cmda_approval', 'rera_approval', 'rera_number',
            'patta_available', 'survey_number', 'subdivision_number', 'boundary_details',
            'water_available', 'electricity_available', 'drainage_available',
            'built_up_area', 'built_up_area_unit', 'carpet_area', 'total_floors', 'bedrooms', 'bathrooms',
            'balconies', 'parking', 'furnishing_status', 'property_age', 'construction_status', 'has_lift',
            'expected_price', 'price_type', 'is_negotiable', 'monthly_rent', 'advance_amount',
            'maintenance_charges', 'brokerage', 'other_charges', 'price_description', 'is_featured',
        ];
        $attrs = Arr::only($data, $fillable);

        if (! empty($attrs['land_area']) && ! empty($attrs['land_area_unit'])) {
            $factor = MasterOption::factorFor('area_unit', $attrs['land_area_unit']) ?? 1.0;
            $attrs['land_area_sqft'] = round((float) $attrs['land_area'] * $factor, 3);
        }

        return $attrs;
    }

    private function syncRelated(Property $property, array $data): void
    {
        $locFields = ['country_id', 'state_id', 'district_id', 'city_id', 'locality_id', 'city_name', 'locality_name', 'street_address', 'landmark', 'pincode', 'latitude', 'longitude', 'map_link'];
        $locData = Arr::only($data, $locFields);
        if ($locData !== []) {
            $property->location()->updateOrCreate([], $locData);
        }

        $contactFields = ['contact_person', 'relationship', 'contact_mobile', 'alternate_mobile', 'contact_email', 'preferred_contact_time'];
        $contactData = Arr::only($data, $contactFields);
        if (! empty($contactData['contact_person']) && ! empty($contactData['contact_mobile'])) {
            $contactData['relationship'] ??= 'OWNER';
            if (! empty($data['authorization_confirmed'])) {
                $contactData['authorization_confirmed_at'] = now();
            }
            $property->contact()->updateOrCreate([], $contactData);
        }

        if (array_key_exists('amenities', $data)) {
            $property->amenities()->sync($data['amenities'] ?? []);
        }
    }

    private function recordStatus(Property $property, string $field, ?string $from, string $to, ?string $remarks, ?int $userId): void
    {
        $property->statusHistory()->create([
            'field' => $field, 'from_value' => $from, 'to_value' => $to, 'remarks' => $remarks, 'changed_by' => $userId,
        ]);
    }

    private function notifySubmission(Property $property): void
    {
        $vals = ['property_code' => $property->property_code, 'title' => $property->title];
        $this->notifications->notifyStaffWithPermission('properties.approve', 'admin.new_property', $vals, 'property', $property->id,
            'New property submission', "{$property->property_code} – {$property->title} is awaiting approval.");
        if ($property->seller) {
            $this->notifications->notify($property->seller, 'seller.property_submitted', $vals, 'property', $property->id,
                'Property submitted', "Your property {$property->property_code} has been submitted for approval.");
        }
    }

    private function notifySellerOfAction(Property $property, string $action, ?string $remarks): void
    {
        if (! $property->seller) {
            return;
        }
        $vals = ['property_code' => $property->property_code, 'title' => $property->title, 'reason' => $remarks ?: ''];
        $event = match ($action) {
            'APPROVE', 'APPROVE_SCHEDULE' => 'seller.property_approved',
            'APPROVE_PUBLISH', 'PUBLISH' => 'seller.property_published',
            'REJECT' => 'seller.property_rejected',
            'REQUEST_CHANGES' => 'seller.changes_requested',
            default => null,
        };
        if ($event) {
            $this->notifications->notify($property->seller, $event, $vals, 'property', $property->id);
        }
    }

    private function generateCode(int $id): string
    {
        return config('realestate.codes.property_prefix', 'RE-').(1000 + $id);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'property';
        $slug = $base;
        $i = 2;
        while (Property::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
