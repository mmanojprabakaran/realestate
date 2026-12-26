<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\SystemSetting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SettingsAndContentSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $defaults = [
            'site_name' => 'SANVEEN Real-Estate & Promoters',
            'site_tagline' => '15+ Years Experience in Real Estate — Buying, Selling, Lease & Rental of all kinds of Land & Buildings.',
            'company_description' => 'Led by K. Sivaprakash with 15+ years of trusted experience in Coimbatore real estate, SANVEEN Real-Estate & Promoters specializes in buying, selling, lease, and rental of all kinds of land, plots, houses, apartments, and commercial buildings. Low budget sites available near GKD School, Periyanaickenpalayam.',
            'company_mission' => 'To deliver transparent, verified, and affordable land and building deals with 15+ years of local expertise.',
            'company_vision' => 'To be Coimbatore\'s most trusted real estate promoter for families and investors.',
            'site_logo' => 'settings/sanveen-logo.jpg',
            'company_image' => 'settings/sanveen-logo.jpg',
            'hero_title' => '15+ Years of Trusted Land & Building Deals',
            'hero_subtitle' => 'Buying, selling, lease & rental — all kinds of land and buildings. Low budget sites available near GKD School, Periyanaickenpalayam, Coimbatore.',
            'contact_email' => 'Sivasanjeev1985@gmail.com',
            'contact_address' => 'K. Sivaprakash, S.No-83, Maruthinagar, Rakkipalayam Post, Thoppampatti Priviu, Coimbatore - 641031',
            'currency_symbol' => '₹',
            'business_timezone' => config('app.business_timezone'),
            'registration_otp_channel' => 'SMS',
            'property_auto_expiry_days' => 0,
            'duplicate_enquiry_days' => 30,
            'followup_day_reminder_time' => '08:00',
            'sms_enabled' => false,
            'firebase_enabled' => false,
        ];

        foreach ($defaults as $key => $value) {
            if (! SystemSetting::where('key', $key)->exists()) {
                $settings->set($key, $value);
            }
        }

        $pages = [
            'privacy-policy' => ['Privacy Policy', "<h4>Information we collect</h4><p>We collect the details you provide during registration (name, mobile number, email, city) and the property or enquiry information you submit.</p><h4>How we use it</h4><p>Your information is used to verify your account, process property listings and enquiries, and contact you about your requirements. Seller contact details and ownership documents are never displayed publicly and are accessible only to authorised staff.</p><h4>Data security</h4><p>Passwords and one-time passwords are stored only as secure hashes. Property documents are stored in private storage.</p><h4>Contact</h4><p>For privacy questions, contact us using the details on the Contact Us page.</p>"],
            'terms-and-conditions' => ['Terms and Conditions', "<h4>Accounts</h4><p>You must provide accurate information and keep your password confidential.</p><h4>Property listings</h4><p>Sellers confirm they own or are authorised to list the property. All listings are reviewed and may be approved, rejected or edited by our team before publication.</p><h4>Enquiries</h4><p>Enquiries are handled by our sales team. Seller contact details are not shared directly with buyers.</p><h4>Liability</h4><p>Buyers should independently verify title documents before any transaction.</p>"],
        ];
        foreach ($pages as $slug => [$title, $content]) {
            CmsPage::firstOrCreate(['slug' => $slug], ['title' => $title, 'content' => $content]);
        }

        if (Faq::count() === 0) {
            $faqs = [
                ['How do I list my property?', 'Register as a seller, verify your mobile number with OTP, then use "Add Property" in your dashboard. Your listing is reviewed by our team before it is published.', 'SELLER'],
                ['Why is my property not visible on the website?', 'Listings are published only after our team approves them. You can check the approval status and any remarks under "My Properties".', 'SELLER'],
                ['Is my phone number shown to buyers?', 'No. Seller contact details and documents are private. Our team coordinates every enquiry.', 'SELLER'],
                ['How do I enquire about a property?', 'Register or log in as a buyer and click "Enquire" on the property page. Our sales team will contact you.', 'BUYER'],
                ['Are the properties verified?', 'Every listing is reviewed for documents and approvals (DTCP/CMDA/RERA where applicable) before it is published.', 'ALL'],
            ];
            foreach ($faqs as $i => [$q, $a, $audience]) {
                Faq::create(['question' => $q, 'answer' => $a, 'audience' => $audience, 'sort_order' => $i]);
            }
        }
    }
}
