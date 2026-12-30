# Modules 2 & 3: Business Registration and Store Management

Follows the *POS SaaS Detailed Requirements* (sections 2 and 3) and the Dec 16 migrations.
All URLs start with `/api/v1`. Send `Accept: application/json`.

## Tables

| Table | Who made it | Notes |
|---|---|---|
| `business_owners` | filled in for this module | `created_by_root_id`, `contact_id` (unique), `business_name`, `status` (SG-2) |
| `stores` | filled in for this module | `owner_id`, `store_name`, `location_address`, `status` active / inactive (SG-2) |
| `owner_shareholders` | filled in for this module | `owner_id`, `shareholder_id`, `ownership_percentage` decimal(5,2), `ownership_start_at`, `ownership_status` |
| `business_registration_requests` | new (SG-1) | reference, business, applicant, shareholders + stores (JSON), status, reviewer, decision |
| `registration_documents` | new (SG-1) | uploaded files, kept in `storage/app/private` |
| `registration_request_logs` | new (SG-1) | decision history, never edited or deleted |

Models `ContactInfo`, `Shareholders`, `SuperAdmin`, `BusinessOwners` were empty. They now have
`$fillable`, relations, and (for the 3 account types) `Authenticatable` + `HasApiTokens`, so
Sanctum tokens work. The password column is `password_hash`, read through `getAuthPassword()`.

## Registration flow

```
POST ─► pending ─► approve ─► approved  (business_owners + contact + stores + shareholders created)
           │   └─► reject  ─► rejected  (reason required, history kept)
           │   └─► cancel  ─► cancelled (by the applicant)
           └─► request-information ─► additional_information_required ─► applicant uploads ─► pending
```

## Endpoints

**Applicant (public, 10 requests per minute).** Every call except POST needs `email` (query or body), which must match the request.

| Method | Path | Notes |
|---|---|---|
| POST | `/registration-requests` | returns `data.reference` |
| GET | `/registration-requests/{reference}?email=` | status + documents |
| POST | `/registration-requests/{reference}/documents` | multipart: `email`, `files[]` (PDF, JPG or PNG, 10 MB max) |
| POST | `/registration-requests/{reference}/cancel` | `{ "email" }` |

```json
{
  "business_name": "Sok Coffee",
  "applicant_name": "Sok Dara",
  "applicant_email": "dara@sokcoffee.test",
  "applicant_phone": "012 345 678",
  "stores": [{ "store_name": "Sok Coffee BKK1", "location_address": "Street 51" }],
  "shareholders": [
    { "full_name": "Sok Dara",   "email": "dara@sokcoffee.test",  "phone": "012 345 678", "ownership_percentage": 60 },
    { "full_name": "Chan Vanna", "email": "vanna@sokcoffee.test", "phone": "098 765 432", "ownership_percentage": 40 }
  ]
}
```
Rules: percentages add up to **100**. One open request per email. An email that already belongs to a business owner is refused.

**ROOT** (`auth:sanctum` + `account:root`)

| Method | Path | Body |
|---|---|---|
| GET | `/root/registration-requests?status=&per_page=` | oldest first, with `meta` |
| GET | `/root/registration-requests/{id}` | documents + history |
| GET | `/root/registration-requests/{id}/documents/{documentId}` | download |
| POST | `/root/registration-requests/{id}/request-information` | `{ "message" }` |
| POST | `/root/registration-requests/{id}/approve` | `{ "note" }` optional |
| POST | `/root/registration-requests/{id}/reject` | `{ "reason" }` required |

Approve runs in **one transaction**: owner `contact_infos` row, `business_owners` (with `created_by_root_id`),
stores from the form, a `shareholders` account and an `owner_shareholders` row per shareholder.
An existing contact or shareholder with the same email is reused. New accounts get a random
password: they set a real one with the reset-password flow (AUTH-03).

**OWNER** (`auth:sanctum` + `account:owner`). The business always comes from the token.

| Method | Path | Body |
|---|---|---|
| GET | `/business` | |
| PUT | `/business` | `business_name`, `full_name`, `phone_number`, `email` (unique) |
| GET | `/stores?status=` | |
| POST | `/stores` | `store_name`, `location_address` |
| GET | `/stores/{id}` | |
| PUT | `/stores/{id}` | `store_name`, `location_address` |
| POST | `/stores/{id}/deactivate` | |
| POST | `/stores/{id}/reactivate` | |

A store of another business gives **404**. A suspended or deactivated business gives **403**.

## Tests

`tests/Feature/BusinessRegistrationTest.php` and `tests/Feature/StoreManagementTest.php`:
```
php artisan test --filter="BusinessRegistrationTest|StoreManagementTest"
```

Result on Dec 22, 2026 (PHP 8.4.29, SQLite in memory):
- As the repo is now: **14 of 18 pass**. The 4 that fail all create a `super_admins` row and stop on bug 1 below (`no such table: main.contact_info`).
- On a copy with only bug 1 and bug 2 fixed: **18 of 18 pass**.

## Bugs in other migrations (for the DB teammate)

These files were **not changed**:

1. `..._create_super_admins_table.php` and `..._create_shareholders_table.php`:
   `constrained('contact_info', 'contact_id')` points to a table and column that do not exist.
   The table is `contact_infos` and its key is `id`. Fix: `->constrained('contact_infos')`.
   **Until this is fixed, approving a request fails**, because it creates shareholders with a contact.
2. `..._create_super_admins_table.php`: `constrained('platform_roles', 'platform_role_id')`.
   The key of `platform_roles` is `id`. Fix: `->constrained('platform_roles')`.
3. On MySQL, migrations 1 and 2 stop `php artisan migrate` with an error.

## Left for other modules

- Login, logout and set-password links: Authentication (section 1)
- Initial subscription on approval, store limit 409, suspend / reactivate business: Platform Administration (section 11)
- Manager access to `/stores`: Staff Management permissions (section 5)
