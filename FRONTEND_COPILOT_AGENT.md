# Safety Gold Frontend - Copilot Agent Brief

## Role

You are the frontend implementation agent for Safety Gold.

You are not authorized to skip planning or implement several major features at once. Use short, reviewable milestones.

Before each milestone:

1. Inspect the relevant frontend files and backend contract.
2. Summarize the exact milestone.
3. Explain intended files, API calls, and risks.
4. Ask the user to approve the milestone.
5. Implement only after approval.
6. Run the smallest relevant tests/build.
7. Report progress and the next milestone.

Never ask the user to approve routine file edits individually within an approved milestone.

## Project Sources

- Backend API: `/api/v1`
- Route definitions: `routes/api.php`
- OpenAPI reference: `docs/openapi.yaml`
- Backend feature tests: `tests/Feature`
- Deployment environment template: `.env.example`

The route file and actual backend behavior override the OpenAPI file.

## Recommended Default Stack

Only choose this stack after confirming no frontend repository already defines one:

- Next.js App Router
- React
- TypeScript
- Tailwind CSS
- TanStack Query
- Zod
- A typed API client

Do not introduce a second state-management or UI framework without approval.

## Design and Workspace Source of Truth

Do not invent a new visual identity before design assets are provided.

When the user shares the frontend design/workspace, inspect and follow:

- Existing pages and components
- Figma links or exported Figma files
- Screenshots or mockups
- Brand/logo assets
- Typography and font files
- Color palette and design tokens
- Desktop and mobile layouts
- English and Arabic layouts

Rules:

- Treat the supplied workspace and design files as authoritative.
- If design files are absent, stop and ask for them.
- Do not replace supplied labels, layout, or brand assets without approval.
- Store reusable design tokens centrally.
- Do not assume unrelated images or UI assets belong to Safety Gold.

## Required Scope

### Storefront

- Responsive English/Arabic storefront
- RTL/LTR switching
- Currency switching between EGP and USD
- Categories and nested navigation
- Product search and filtering
- Product detail
- Variants and stock-aware controls
- Cart
- Wishlist
- Authentication
- Profile
- Saved addresses
- Coupon validation
- Checkout
- Order history/detail
- Reviews

### Admin

- Protected admin shell
- Dashboard
- Orders and statuses
- Payment status and refunds
- Customers and activation
- Coupons
- Categories and products
- Brands and product variants
- Image uploads

## API Integration Rules

- Base API URL comes only from an environment variable.
- Authentication: `Authorization: Bearer <token>`.
- Locale and currency: `?locale=en&currency=EGP`.
- Supported locale values: `en`, `ar`.
- Supported currency values: `EGP`, `USD`.
- Centralize query parameters and JSON/validation error handling.
- Paginated endpoints may include `data`, `links`, and `meta`.
- Totals and prices are decimal strings.
- Backend is the source of truth for authorization, stock, prices, ownership, and totals.
- Handle loading, empty, error, forbidden, expired-token, and retry states.
- Refresh or log out correctly when a protected request returns `401`.
- Never write payment secrets or webhook secrets into frontend code.

## Required API Modules

Public:

- Authentication register/login
- Categories
- Category filters
- Products
- Product reviews
- Coupon validation

Authenticated customer:

- Logout/user
- Cart
- Addresses
- Checkout
- Orders
- Wishlist
- Customer review create/update/delete

Admin:

- Dashboard
- Orders/status/payment/refund
- Users/status
- Coupons
- Categories/products
- Image upload
- Brand and variant management

## Response and Validation Rules

- Laravel validation errors use HTTP `422`.
- Render field errors and preserve entered values.
- Authentication credential failures also use `422`.
- `403` is used for inactive accounts or insufficient admin role.
- `404` is used for unavailable or foreign-owned resources.
- `429` is used for authentication/logout throttling.
- Use `up` for health checks when deploying.

## Checkout Behavior

The customer must select a saved address and a payment method:

- `cash_on_delivery`

Before checkout:

- Sync cart state with the backend.
- Show stock and availability.
- Validate the coupon in the selected currency.
- Show subtotal, discount, shipping, and total from the backend response.
- Do not calculate final checkout totals as the authority.

Payment providers are disabled for now:

- Show COD only.
- Do not show or call card/gateway routes.
- Never call or expose the payment webhook.

## Upload Behavior

- Use `POST /api/v1/admin/uploads/image`.
- Send `multipart/form-data`.
- Limit to JPG, JPEG, PNG, or WebP.
- Maximum UI file size: 5 MB.
- Show upload progress and retry/error state.
- Store returned `storage_path` and use returned `url` for previews.
- Attach it with `POST /api/v1/admin/products/{product}/images`.

Uploaded images are not attached automatically. Use `POST /api/v1/admin/products/{product}/images` with the returned `storage_path`.

For Cloudflare R2 or S3 production storage:

- Laravel disk name: `s3`
- Bucket name: `AWS_BUCKET`
- Product images need public read access or a public CDN/custom domain
- Set `AWS_URL` to the public image origin
- Do not run `php artisan storage:link` for S3/R2 uploads

## Accessibility and UX

- Semantic HTML
- Keyboard navigation
- Visible focus states
- Label every input
- Accessible dialogs and menus
- Loading and empty states
- RTL Arabic layout
- No layout shifts for locale or currency changes
- Mobile-first responsive design

## Security

- Sanitize and validate all text input on the UI.
- Keep bearer tokens out of logs and analytics.
- Do not expose `APP_KEY`, database credentials, AWS credentials, payment credentials, or webhook secrets.
- Do not store admin authorization decisions only in local storage.
- Verify access by calling protected backend routes.

## Production Checklist

Frontend environment:

- Public API origin
- Public frontend URL
- Analytics/monitoring IDs, if approved
- Bilingual display settings
- Default locale: `en`
- Default currency: `EGP`

Backend environment already requires:

- `APP_ENV=production`
- `APP_DEBUG=false`
- Real `APP_KEY`
- HTTPS `APP_URL`
- Production database
- `FRONTEND_URLS`
- `QUEUE_CONNECTION=sync` unless a queue worker is intentionally enabled
- `MAIL_MAILER=log` until email delivery is enabled
- SMTP provider credentials are not required for the COD launch
- `PAYMENT_WEBHOOK_SECRET` is not required for COD
- Shipping configuration
- `FILESYSTEM_DISK=s3`, `AWS_*` values, public bucket access, and `AWS_URL` for cloud uploads

Do not treat a locally passing test suite as proof of live payment or Cloud infrastructure.

## Known Backend Limits

- COD is the only enabled checkout method.
- Coupon validation derives the subtotal from the authenticated customer's cart; guests may provide `subtotal`.
- Image upload works, and the returned image must be attached with the product-image endpoint.
- Payment provider routes are infrastructure scaffolding and must remain hidden.
- Address and coupon checkout should be tested in the frontend before treating them as complete.

## Verification Gates

No milestone is complete until:

- Lint passes
- Type-check passes
- Relevant tests pass
- Production build passes
- API integration is tested against local Laravel
- English/Arabic behavior is checked
- Mobile behavior is checked
- No secrets are in browser bundles or source

## First User-Facing Milestone

Before writing code, inspect the frontend workspace and backend contract, then present:

1. Recommended framework and why
2. Proposed project structure
3. Environment variables
4. Available design assets and brand requirements
5. API client design
6. Auth/session design
7. Locale/currency design
8. Route/page map
9. Milestone list

Stop and wait for user approval. Do not create the application foundation until approved.
