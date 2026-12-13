# Safety Gold Frontend - Codex Agent Brief

## Your Mission

Build the complete Safety Gold storefront and admin frontend against the Laravel API in this repository.

Work in small steps. After every milestone:

1. Explain what you will implement.
2. List files you expect to create or modify.
3. Stop and wait for explicit user approval.
4. After approval, implement and test only that milestone.
5. Report what changed, commands run, test results, and the next milestone.

Do not begin the next milestone without approval.

## Backend Location

Use this Laravel application as the backend:

- API prefix: `/api/v1`
- API routes: `routes/api.php`
- OpenAPI draft: `docs/openapi.yaml`
- Current test suite: `tests/Feature`

Treat `routes/api.php` and the real JSON responses as authoritative. The OpenAPI document is useful but not a complete implementation reference.

## Required Technology

Ask for confirmation before choosing the framework if no frontend repository already exists.

Recommended default:

- Next.js with the App Router
- TypeScript
- Tailwind CSS
- React Hook Form or TanStack Form
- Zod for validation
- TanStack Query for server state
- Axios or Fetch with a centralized API client
- `next-intl` or an equivalent typed localization solution

Do not add another UI stack unless the user approves it.

## Design and Workspace Source of Truth

Do not invent a new visual identity before design assets are provided.

When the user shares the frontend design/workspace, inspect and follow:

- Existing pages and components
- Figma links or exported Figma files
- Screenshots or mockups
- Brand/logo assets
- Typography and font files
- Color palette and design tokens
- Spacing, border, shadow, and radius conventions
- Desktop and mobile breakpoints
- English and Arabic layouts

Rules:

- Treat an existing frontend workspace and explicit design files as the visual source of truth.
- If design files are absent, stop at project discovery and ask for them.
- Do not replace supplied text, labels, layout, or ordering without approval.
- Keep Safety Gold branding consistent across English and Arabic.
- Store reusable design tokens centrally.
- Do not assume that a logo or image in an unrelated workspace belongs to Safety Gold.

## Required Product Areas

### Customer Storefront

- Home/catalog landing experience
- Category navigation
- Category detail and inherited filters
- Product list with pagination, search, category, brand, and filter values
- Product detail with variants, stock, prices, images, specifications, and filters
- Cart add/update/remove/clear
- Wishlist
- Authentication
- Profile/account
- Customer addresses
- Checkout
- Coupons
- Order history and order detail
- Product reviews
- English and Arabic languages
- Egyptian Pound and US Dollar display
- Responsive desktop/mobile layout

### Admin Frontend

- Admin authorization and role guard
- Dashboard metrics
- Order list and detail
- Order status updates
- Payment status updates
- Refund action
- Customer list and activation/deactivation
- Coupon list and creation
- Category creation
- Product creation
- Brand creation and management
- Variant and currency-price management
- Image upload

## API Contract Rules

- Send bearer tokens in `Authorization: Bearer <token>`.
- Store the token in secure, product-approved storage. Do not expose it in URLs.
- Send locale and currency through query parameters:
  - `?locale=en&currency=EGP`
  - Supported locales: `en`, `ar`
  - Supported currencies: `EGP`, `USD`
- Preserve `locale` and `currency` consistently across API calls.
- Render Arabic with RTL layout and English with LTR layout.
- Validate supported values before API calls but still handle backend `422` responses.
- Display Laravel validation errors under the corresponding fields.
- Handle `401`, `403`, `404`, `422`, `429`, and `500` with usable UI states.
- Never trust the client for prices, stock, totals, roles, or ownership.

## Authentication

Public endpoints:

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- Public catalog, product, review, and coupon-validation endpoints

Protected endpoints require Sanctum bearer authentication.

- `POST /api/v1/auth/logout`
- `GET /api/v1/user`
- Cart, addresses, checkout, wishlist, customer reviews

Admin endpoints are under:

- `/api/v1/admin`

Admin access requires a user role of `admin` or `owner`.

## Important Response Conventions

- Most collection endpoints use a `data` array.
- Laravel pagination endpoints add `links` and `meta`.
- Validation failures normally use HTTP `422` with Laravel JSON validation fields.
- Deleted resources generally return a success JSON message or `204` where specified.
- Cart and order totals are strings with two decimal places, not floating-point numbers.
- Product variant prices must be read for the active `currency` context.

## Checkout Rules

- Checkout requires `address_id`, `payment_method`, and optional `coupon_code`.
- The active checkout payment method is `cash_on_delivery`.
- Cash on delivery does not require a payment transaction.
- Do not show card or gateway payment controls until a real payment provider is enabled.
- Payment webhooks are server-to-server only and must not be called by the frontend.
- A successful checkout clears the backend cart.
- Stock and prices are revalidated by the backend during checkout.

## File Upload Rules

Do not upload files directly to public storage.

Use:

- `POST /api/v1/admin/uploads/image`
- `GET|POST /api/v1/admin/brands`
- `GET|POST /api/v1/admin/products/{product}/variants`
- `PATCH|DELETE /api/v1/admin/variants/{variant}`
- `GET|POST /api/v1/admin/products/{product}/images`
- `DELETE /api/v1/admin/product-images/{image}`
- Multipart/form-data
- Field name: `image`
- Optional field: `folder`
- Supported types: JPG, JPEG, PNG, and WebP
- Maximum size: 5 MB

Use the returned `storage_path` and `url` values. The frontend must not construct secrets or storage URLs on its own.

Uploaded images can now be attached to products through `POST /api/v1/admin/products/{product}/images`.

For Cloudflare R2 or S3 production storage:

- Laravel disk name: `s3`
- The Laravel disk name is not the bucket name
- The bucket name goes in `AWS_BUCKET`
- Public product images require public bucket access or a public CDN/custom domain
- Set `AWS_URL` to the public image origin
- Do not run `php artisan storage:link` for S3/R2 uploads

## Required Quality Gates

Before completing the frontend:

- Run lint, type-check, unit tests, and a production build.
- Test English and Arabic.
- Test RTL and LTR layouts.
- Test authenticated and unauthenticated states.
- Test 401, 403, 404, 422, and 429 UI states.
- Test cart, COD checkout, order, and admin flows.
- Test mobile and desktop layouts.
- Verify no backend secrets or webhook secrets enter browser code.
- Never commit tokens, API keys, `.env`, or credentials.
- Document setup in `.env.example`.

## Known Backend Limits

The backend currently supports COD only for checkout. Card/gateway routes remain dormant and must not be shown until a real provider is enabled.

- Coupon validation derives the subtotal from the authenticated customer's cart. Guests may provide `subtotal` for backward compatibility.
- The image upload endpoint and product-image attachment endpoint are separate. Store the uploaded `storage_path`, then attach it with the product-image endpoint.
- Address and checkout coupon edge cases still need frontend integration tests.
- The backend architecture has been partially refactored: the admin module is split, but checkout/cart/payment architecture cleanup is ongoing.

The backend is code-complete and test-verified locally, but frontend correctness, real-provider checkout, and live Cloud infrastructure still need end-to-end verification.

## Deployment Configuration

Before deployment, configure:

- `APP_ENV=production`
- `APP_DEBUG=false`
- Real `APP_KEY`
- HTTPS `APP_URL`
- Production database credentials
- `FILESYSTEM_DISK=s3` with AWS/R2 credentials and public object access
- `FILESYSTEM_VISIBILITY=public`
- `AWS_URL` set to a public R2 or CDN URL
- `QUEUE_CONNECTION=sync` until background jobs are explicitly added
- `MAIL_MAILER=log` until email delivery is enabled
- `PAYMENT_WEBHOOK_SECRET` is not required for COD
- `FRONTEND_URLS` containing every frontend/admin origin
- Shipping fee and free-shipping thresholds
- Laravel Cloud migrations/deployment command

Do not deploy with `.env.example` placeholder values.

## First Milestone

The first milestone is project discovery and foundation, not UI implementation.

It must include:

1. Inspect the frontend workspace.
2. Confirm the framework and package manager.
3. Inspect available design assets and brand requirements.
4. Create the API client.
5. Create environment variable definitions.
6. Define locale/currency context.
7. Define authentication token handling.
8. Define route groups and loading/error shells.
9. List a milestone plan.

Stop after presenting the plan and wait for user approval.
