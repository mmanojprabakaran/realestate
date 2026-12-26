<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    /** event => [title, body, placeholders] — used for IN_APP and PUSH channels. */
    public const TEMPLATES = [
        'seller.registered' => ['Welcome, {name}!', 'Your seller account is ready. You can now add your properties.', 'name'],
        'seller.property_submitted' => ['Property submitted', 'Your property {property_code} has been submitted for approval.', 'property_code,title'],
        'seller.property_approved' => ['Property approved', 'Your property {property_code} has been approved.', 'property_code,title'],
        'seller.property_rejected' => ['Property rejected', 'Your property {property_code} was rejected: {reason}', 'property_code,title,reason'],
        'seller.changes_requested' => ['Changes requested', 'Please update your property {property_code}: {reason}', 'property_code,title,reason'],
        'seller.property_published' => ['Property published', 'Your property {property_code} is now live on the website.', 'property_code,title'],
        'buyer.registered' => ['Welcome, {name}!', 'Your buyer account is ready. Start exploring verified properties.', 'name'],
        'buyer.enquiry_submitted' => ['Enquiry received', 'Your enquiry {enquiry_number} has been received. Our team will contact you shortly.', 'enquiry_number,property_code'],
        'buyer.enquiry_status' => ['Enquiry update', 'Your enquiry {enquiry_number} status is now {status}.', 'enquiry_number,status'],
        'admin.new_seller' => ['New seller registered', '{name} has registered as a seller.', 'name'],
        'admin.new_buyer' => ['New buyer registered', '{name} has registered as a buyer.', 'name'],
        'admin.new_property' => ['New property submission', '{property_code} – {title} is awaiting approval.', 'property_code,title'],
        'admin.new_enquiry' => ['New enquiry', '{enquiry_number} from {buyer_name} for {property_code}.', 'enquiry_number,buyer_name,property_code'],
        'admin.enquiry_closed' => ['Enquiry {outcome}', '{enquiry_number} was marked {outcome} by {closed_by}.', 'enquiry_number,outcome,closed_by'],
        'employee.enquiry_assigned' => ['Enquiry assigned', '{enquiry_number} ({buyer_name}) has been assigned to you.', 'enquiry_number,buyer_name'],
        'employee.followup_created' => ['New follow-up', 'Follow-up for {enquiry_number} on {scheduled_at}.', 'enquiry_number,scheduled_at'],
        'employee.followup_due_today' => ['Follow-ups today', 'You have {count} follow-up(s) scheduled today.', 'count'],
        'employee.followup_reminder' => ['Follow-up due now', 'Follow-up for {enquiry_number} ({buyer_name}) is due at {time}.', 'enquiry_number,buyer_name,time'],
        'employee.followup_overdue' => ['Follow-up overdue', 'Follow-up for {enquiry_number} scheduled {scheduled_at} is overdue.', 'enquiry_number,scheduled_at'],
        'manager.followup_overdue' => ['Team follow-up overdue', '{employee}\'s follow-up for {enquiry_number} is overdue.', 'employee,enquiry_number'],
        'employee.site_visit_scheduled' => ['Site visit scheduled', 'Site visit {visit_code} for {property_code} on {scheduled_at}.', 'visit_code,property_code,scheduled_at'],
        'employee.site_visit_rescheduled' => ['Site visit rescheduled', 'Site visit {visit_code} moved to {scheduled_at}.', 'visit_code,scheduled_at'],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $event => [$title, $body, $placeholders]) {
            foreach (['IN_APP', 'PUSH'] as $channel) {
                NotificationTemplate::firstOrCreate(['event' => $event, 'channel' => $channel], [
                    'title' => $title, 'body' => $body, 'placeholders' => $placeholders,
                ]);
            }
        }
    }
}
