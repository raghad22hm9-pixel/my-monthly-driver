# My Monthly Driver | سائقي الشهري

[العربية](README-AR.md)

My Monthly Driver is a graduation project for monthly transportation services for female students at Najran University. Students search for a driver matching their district and study schedule, review an estimated subscription price, submit a request, and follow their subscription, payments and trip schedule. Drivers manage their vehicles, availability, subscribers and payment confirmations. Administrators review driver verification, subscriptions, emergency reports and service reports.

## Technology

- PHP 8.2 or later and Laravel 12.
- MySQL/MariaDB database.
- Blade templates, CSS and JavaScript, with frontend assets in `public/`.
- Arabic and English interfaces, including right-to-left Arabic layouts.
- Local price prediction using exported model coefficients in JSON and PHP inference.
- Database-backed sessions and cache, with `Asia/Riyadh` as the example application timezone.

## Service workflow

1. Specify the district, destination, service period, pickup method, weekdays and outbound/return times.
2. Search for drivers matching the requested service.
3. Review the driver's details, monthly estimate and total for the requested period.
4. Submit a subscription request and wait for the driver's decision.
5. After acceptance, submit a cash confirmation request or bank-transfer receipt for review.
6. Follow the subscription, schedule, payment balance, messages and notifications.

The application checks driver verification, availability, route, schedule and vehicle capacity. Availability records describe actual outbound and return times. Search supports one schedule for all selected days or different times per day. A user-supplied distance is checked against a local reference where available.

## Student features

- Registration, login and profile updates.
- Dashboard with subscription information, upcoming trip information and notifications.
- Driver search, result ordering, driver profiles and subscription requests.
- Subscription details, weekly schedule and subscription history.
- Cash confirmation requests and bank-transfer receipt uploads.
- Tracking of the amount due, confirmed payments and remaining balance, including partial payments.
- Conversations with drivers and in-app notifications with read status.
- A rating from 1 to 5 and an optional comment for an eligible completed subscription.
- Emergency information for the student's own subscriptions, including confirmed replacement arrangements and settlement status.

Before submitting a request, the student reviews the service and price. The server recalculates and validates the pricing information. Requests remain pending until the driver accepts or rejects them. Duplicate requests to the same driver are restricted when a pending, accepted or active subscription already exists. Seat availability is checked again on acceptance.

## Driver features

- Multi-step registration covering personal details, service district, vehicle and verification documents.
- Dashboard showing requests, subscribers, schedule and ratings.
- Profile, contact details, service district and photograph management.
- Vehicle category, engine, passenger seats, photograph and document management.
- Identity, driving-license and vehicle-registration document uploads.
- Weekly outbound/return times, either shared across days or specified separately.
- Subscription acceptance and rejection with confirmation dialogs.
- Active subscription overview, month selection, search and subscriber details.
- Payment review, receipt viewing, partial-payment recording and payment history.
- Messaging, notifications, ratings, subscription history and emergency coverage management.

The driver acknowledges the agreed price and service commitment when accepting a request. Schedule and vehicle changes are checked against existing subscriptions and coverage commitments. Seats represent passengers and exclude the driver. The return time must follow the outbound time.

Registration accepts a vehicle image up to 2 MB. Identity, license and vehicle-registration documents accept JPG, PNG or PDF up to 5 MB. Payment receipts accept supported image/PDF uploads up to 5 MB. Registration passwords require at least eight characters and confirmation.

## Payments

The supported methods are cash and bank transfer. Students submit a confirmation request after paying, and the driver verifies receipt before recording the received amount. Bank transfers are accompanied by an uploaded receipt.

The driver records the amount received in the current installment. It may cover part of the balance, and validation prevents it from exceeding the remaining amount. Rejection of a later confirmation preserves previously recorded payments. Pending requests, reviewed payments, totals and outstanding balances are displayed separately.

## Emergency coverage

A driver can report unavailability for one student or a compatible group of subscribers on a selected trip date before departure. The application checks subscription dates, operating days, route and schedule. Group coverage treats compatible students as one trip.

Eligible replacement drivers are checked for verification, active availability, district, destination, schedule and enough seats for the affected students alongside their existing commitments. Invitations remain actionable until the outbound departure time. The first valid acceptance confirms coverage and closes the other invitations, with schedule and capacity checked again during acceptance.

The driver's emergency page contains coverage requests, current reports and report history. The reporting driver can view affected students. Invited drivers see trip details and the student count; confirmed coverage enables the relevant communication. Students receive replacement confirmation after acceptance.

Before departure, the reporting driver can cancel when the applicable conditions are met and acknowledge responsibility for the trip. A confirmed replacement driver can withdraw before departure, which reopens the search. Related participants receive status notifications.

For an uncovered service day, the application calculates an estimated settlement for each subscription from its period amount divided by its service days, with a fallback to the stored monthly price for older records. After the trip date, administrators can record an agreed credit or an externally completed refund with its reference and acknowledgment. Refund eligibility includes full payment of the subscription. Each affected subscription has its own settlement record.

## Administrator features

- Dashboard and reports based on recorded subscription, payment, rating, emergency and pricing information.
- Searchable, filtered student, driver and subscription lists with pagination.
- Driver verification review with access to available identity, license and vehicle-registration documents.
- Approval subject to required documents, or rejection with a review note, followed by notification.
- Rating review and emergency report monitoring.
- Replacement-driver search and assignment invitations subject to service matching and driver acceptance.
- Per-subscription emergency settlement review and recording.

Standard administration lists use pages of 10 records. Emergency reports use pages of five logical reports; a grouped report appears as one report with an expandable list of affected students.

## Pricing model

The selected model is `log_linear_ridge_0.1`, version `ai5-vehicle-aware-v2-20261022`. PHP loads exported JSON coefficients and computes a monthly student-price estimate locally.

| File | Purpose |
| --- | --- |
| `ai/models/student_price_model.json` | Model coefficients, features and supported ranges. |
| `ai/php/predict.php` | Prediction and economic-policy calculations. |
| `ai/data/route_references.json` | Local route distances and reference metadata. |
| `ai/sources/vehicles.json` | Vehicle and engine profiles. |
| `ai/sources/policy.json` | Fuel, maintenance, labor, reserve, profit and pricing assumptions. |
| `ai/manifest.json` | Runtime file hashes and model version. |
| `app/Services/SubscriptionPricing.php` | Laravel pricing integration and validation. |

Supported profiles cover Hiace gasoline 3.5/diesel 2.8, Coaster gasoline 2.7/diesel 2.8 and Staria gasoline 3.5/diesel 2.2. The selected engine profile determines the relevant operating assumptions.

The model uses 13 features:

```text
log_outbound_km, log_drive_minutes, log_weekdays, peak_fraction,
home_pickup, latitude, longitude, building39, log_fuel_per_km,
log_required_per_seat, log_passenger_capacity, coaster, staria
```

Features are derived from the route, service schedule, pickup method, location, vehicle and operating policy. The application checks the estimate against economic rules and stores pricing information with the subscription. Equivalent service for the same driver uses a consistent pricing key. The economic passenger count is a feasibility estimate; accepting the service commits the driver to the agreed terms.

The monthly estimate and total subscription-period amount are separate values. The period amount reflects service days. Accepted contracts retain their stored pricing.

The model manifest identifies the pricing mode as `experimental_estimate` and sets `live_publishable=false`. Training prices are estimates generated from documented policy assumptions. Evaluation describes the model's fit to those prepared labels. Vehicle/fuel sources and dates represent the saved preparation snapshot.

Check runtime file integrity with:

```console
php artisan ai:check
```

## Dataset

`dataset/student_prices.csv` contains 24,948 pricing records. `dataset/splits/` contains training, calibration, validation and test CSV partitions. The route reference includes 95 reference points with district/destination identifiers, distances and source metadata, including the main campus and Building 39 references where available.

| Columns | Contents |
| --- | --- |
| `record_id`, `district_id`, `destination_id` | Record and route identifiers. |
| `district_ar`, `area_group` | District name and geographic group. |
| `split`, `vehicle_profile_id` | Dataset partition and vehicle/engine profile. |
| `request_json`, `fuel_policy_json` | Service details and fuel-policy assumptions. |
| `reference_outbound_km`, `reference_return_km` | Reference trip distances. |
| `estimated_operating_daily_km`, `required_monthly_sar` | Estimated operating distance and required monthly cost. |
| `monthly_price_sar`, `price_label_provenance` | Target price and label provenance. |
| Derived numeric columns | Distance, time, weekdays, pickup, location, fuel, capacity and vehicle features. |

Keep the provided partition and provenance information when analyzing the dataset. Application prediction reads runtime files in `ai/`. Application accounts, subscriptions and payments are stored separately in the relational database.

## Project structure

```text
ai/                   Runtime model, prediction code and reference/policy data
app/                  Controllers, models, middleware and application services
bootstrap/            Application bootstrap and runtime cache directory
config/               Laravel and application configuration
database/             Migrations, factories, seeders and local database snapshot
dataset/              Pricing dataset and partitions
public/               Web entry point, CSS, JavaScript, fonts and images
resources/            Blade views, CSS/JavaScript sources and archived interface files
routes/               Web and console routes
storage/              Uploads, sessions, compiled views and logs
artisan               Laravel command-line entry point
composer.json         PHP dependencies and Composer scripts
composer.lock         Locked dependency versions
.env.example          Example local configuration
```

Application services include `SubscriptionPricing`, `DriverSchedule`, `ActiveSubscriptionOverview`, `EmergencyReplacement`, `GroupEmergencyReports` and `EmergencyHeartbeat`. Web routes are defined in `routes/web.php`.

## Local installation

### Requirements

- PHP 8.2 or later, Composer and MySQL/MariaDB.
- PHP extensions including `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype` and `session`.
- A modern browser and write permission for `storage/` and `bootstrap/cache/`.

Run commands from the directory containing `artisan`. Ensure the runtime directories exist, including `storage/framework/cache/data`, `storage/framework/sessions`, `storage/framework/views` and `storage/logs`.

### Dependencies and configuration

```powershell
composer install
# For a new local installation, if .env does not already exist:
Copy-Item .env.example .env
```

Edit `.env` for your machine. for example use:

```dotenv
APP_NAME="My Monthly Driver"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Riyadh

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=my_monthly_driver_f
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
SESSION_COOKIE=my_monthly_driver_f_session
```

Set `DB_PORT` to the port on which your MySQL server actually listens, and enter its username/password. Use the same database name and server when creating/importing the database.

### Database and stored attachments

The local project copy contains `database/basic-data.sql`, a snapshot with table definitions and application records. When transferring this existing local demo, create an empty `my_monthly_driver_f` database with UTF-8 support and import that file using phpMyAdmin connected to the intended MySQL server. Importing the snapshot recreates tables, so use a new database or preserve an existing database backup first.

The current `.gitignore` excludes `*.sql`; obtain an authorized copy of the snapshot separately when using a GitHub clone. The repository also contains migrations and seeders. The steps here describe the existing snapshot-based setup. Uploaded files referenced by database records live in `storage/app`; transfer the authorized attachments separately when reproducing that local demo.

### Start the application

After configuring `.env` and importing the database:

```console
php artisan config:clear
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan ai:check
php artisan view:cache
php artisan serve --host=localhost --port=8000
```

Generate the application key for a new installation and preserve it for subsequent use. Migrations apply pending schema changes after import. The public storage link should point to this project's `storage/app/public`; if a link already exists, check its target before replacing it. Open `http://localhost:8000` and keep the server terminal open.

For later sessions, start MySQL and run the `serve` command. After editing `.env`, run `php artisan config:clear`. Existing imported demo accounts can be used locally; students and drivers can also register through the application. Use the actual dates, weekdays and times stored in subscriptions when reviewing trips.

## Language, access and sessions

Role middleware and server-side ownership checks control access to dashboards, requests, payments and documents. User names and district names follow their saved values when switching interface language. Dashboard navigation updates content in the background on supported pages. In-app activity requests update messages, notifications and emergency status during use.

Normal browser tabs share a login session. To use student and driver accounts simultaneously, use separate browsers or a private window. Session-change handling directs an old page to the current session before it submits actions.

## Troubleshooting and maintenance

| Symptom | Check |
| --- | --- |
| Database connection fails | MySQL service, host, port, database and credentials; then clear the configuration cache. |
| Missing table | Correct database import and pending migrations. |
| Site does not open | Running Laravel server and available application port. |
| Missing image/document | Referenced file in `storage/app`, file permissions and storage-link target. |
| Session expiration / 419 | Sign in again and refresh the form. |
| Empty driver results | District, destination, schedule, verification, availability, vehicle profile and seats. |
| Missing coverage invitation | Intended recipient, trip time, report status and existing acceptance. |
| Integrity check fails | Runtime AI files and their recorded hashes. |

Back up the database and stored attachments together when preserving an existing installation. Use a PHP-capable host with `public/` as its document root for deployment. Configure HTTPS, `APP_DEBUG=false`, protected environment/database files and appropriate document permissions. Keep local credentials and private uploads outside the source upload.
