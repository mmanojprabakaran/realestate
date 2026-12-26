# PropNest — Real Estate Property Listing, Management & CRM Platform

Centralized Laravel 11 + MySQL backend powering three connected applications:
1. **Public Website + Buyer & Seller Portals** (`backend/`, Blade + Bootstrap 5.3)
2. **Admin Web Application & CRM** (`backend/admin`, Blade + Bootstrap 5.3 + Chart.js + DataTables)
3. **Admin Mobile Application** (`mobile/`, React Native + Expo + TypeScript + FCM)

## 1. Backend & Web Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve --port=8010
```

- **Public Website**: `http://127.0.0.1:8010/`
- **Admin Web App**: `http://127.0.0.1:8010/admin/login`
- **Swagger / OpenAPI Docs**: `http://127.0.0.1:8010/api/docs`
- **Default Local Super Admin** (configured in `.env`): `admin@propnest.test` / `Admin@12345`

## 2. Scheduled Tasks & Queues (Production Cron)

Run every 5 minutes to publish scheduled properties and dispatch follow-up due/overdue alerts & manager escalations:

```cron
*/5 * * * * cd /path/to/realestate/backend && php artisan realestate:tick >> /dev/null 2>&1
```

## 3. Admin Mobile App (React Native + Expo)

Use **Node.js 20.20.0** (minimum **20.18.0**). Full new-laptop setup, SDK versions, and run steps: [`mobile/NEW_LAPTOP_SETUP.md`](mobile/NEW_LAPTOP_SETUP.md).

```bash
cd mobile
nvm use 20.20.0
npm install
npx expo start
```

Update `expo.extra.apiBaseUrl` in `mobile/app.json` to point to your backend's `/api/v1` URL. For Firebase Cloud Messaging, place `google-services.json` in `mobile/` and configure Firebase settings in **Admin → System Settings → Firebase Settings**.

## 4. Key Security & Business Rules Enforced
- Seller contact details and ownership documents are stored privately (`property_contacts` + non-public `local` disk) and are **never** exposed publicly.
- Seller submissions always start in `PENDING_APPROVAL` and are never auto-published.
- Only logged-in buyers can submit enquiries; buyers only see their enquiry status (never internal CRM remarks).
- CRM activities are append-only; rescheduling a follow-up preserves the previous record.
- Passwords and OTPs are stored strictly as secure hashes.
