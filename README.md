# Balin · Hospital Information System

Balin is a Persian, right-to-left HIS for the Software Engineering Lab group project. It follows one patient record from reception to discharge, with separate workspaces for clinical staff, service departments, finance and administration.

[PRD PDF](output/pdf/HIS-PRD-fa.pdf) · [Prototype PDF](output/pdf/HIS-Prototype-fa.pdf) · [Interactive prototype](public/prototype/index.html) · [Architecture PDF](output/pdf/ARCHITECTURE-fa.pdf) · [Oral defense PDF](output/pdf/HIS-Defense-fa.pdf)

![Persian reception dashboard with sample admissions and bed occupancy](docs/preview-dashboard.png)

## Run the application

With Docker running and the Compose plugin installed, open a terminal in the extracted project directory and run the following command.

~~~sh
docker compose up
~~~

Open [http://localhost:8080](http://localhost:8080). The first start downloads the base images and locked Composer dependencies, builds the app, creates its database, and loads synthetic demo data. For background startup use `docker compose up -d --wait`. The SQLite database and application key live on the `his-data` named volume. `docker compose down` preserves that volume. [Docker volume documentation](https://docs.docker.com/engine/storage/volumes/)

[HTTPS on port 8443](https://localhost:8443) uses a generated, self-signed local certificate. Both ports are bound to loopback. Change the host ports through `HIS_HTTP_PORT` and `HIS_HTTPS_PORT` if needed. The accounts and fixtures are for a local classroom demonstration with synthetic data.

### Demo accounts

Use the password `his-demo-1405` for every demo account. The login page can fill in the selected role’s email.

| Account | Workspace |
|---|---|
| `reception@his.test` | Patient lookup and registration, visits and beds |
| `doctor@his.test` | Assigned chart, diagnosis, orders and discharge |
| `nurse@his.test` | General ward chart, vitals and nursing actions |
| `lab@his.test` | Lab queue, sample IDs, priority and draft results |
| `reviewer@his.test` | Lab queue with final publication permission |
| `imaging@his.test` | Imaging report queue |
| `pharmacy@his.test` | Prescription queue and dispensing |
| `finance@his.test` | Invoices, payments and printable statements |
| `manager@his.test` | Admission, discharge and occupancy reports with CSV |
| `admin@his.test` | Users, roles, catalog, beds and audit history |

`doctor-other@his.test` can demonstrate that assignment restricts chart access. `inactive@his.test` is disabled for the inactive-account check.

### Walk through the required stories

1. As Reception, search for `0000000105` or `HIS-000005`. Open the patient and start an inpatient visit in `داخلی` with Dr Sara Ahmadi and any free bed in that ward. Searching for `0000000101` finds an existing patient and lets you demonstrate the duplicate warning on the registration form.
2. As Doctor, open the assigned visit and place a lab order. The order number and status appear in the chart. The preloaded chart for `HIS-000001` also includes allergy information and prior history.
3. As Lab, open the order and save a draft with a new sample ID such as `DEMO-105`. As Reviewer, open the same order and publish the saved result. Return as Doctor to see the final text.
4. As Finance, open the visit’s invoice. The admission fee and the completed lab service appear as separate lines. Enter a full or partial payment.
5. As Doctor, enter a discharge summary and close the visit. The discharge document is printable. A new admission can use the released bed. As Admin, locate the corresponding entries in the activity history.

The preloaded visit for `HIS-000001` also has imaging, pharmacy and lab work in progress. Its Pharmacy queue includes a cancelled prescription under the cancelled filter.

## Deliverables and code map

- [PRD source](docs/PRD-fa.md) connects US-01 through US-03 and the broader requirements to acceptance criteria and classroom scope. The original course briefs are included alongside the source.
- [Offline prototype](public/prototype/index.html) opens directly in a browser. Start with Patient Search, then use the role links as the visit progresses. The same prototype is also served at [localhost:8080/prototype/index.html](http://localhost:8080/prototype/index.html).
- [Prototype document](output/pdf/HIS-Prototype-fa.pdf) follows a synthetic patient from reception to discharge, with clickable screen transitions and a checklist for US-01 through US-03. The [editable Word version](docs/HIS-Prototype-fa.docx) includes the same screens and acceptance criteria.
- [Architecture guide](output/pdf/ARCHITECTURE-fa.pdf) shows the request flow, data model, and implementation choices. Its [Markdown source](docs/ARCHITECTURE-fa.md) includes both Mermaid diagrams.
- [Team defense guide](output/pdf/HIS-Defense-fa.pdf) follows a lab order from the doctor's form to the invoice, links to the relevant code, and includes a six-minute demo and practice questions in Persian.
- `routes/web.php` maps each staff operation to a controller. `app/Policies` governs access to visits and order results. `app/Services` holds the rules shared by billing and order completion. Migrations define the SQLite schema, and Blade templates render the role workspaces.

## Test or edit locally

PHP 8.4 with PDO SQLite, Composer 2 and a terminal are sufficient for local development.

~~~sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --port=8080
~~~

Stop the Compose service first if it already occupies port 8080. Feature tests use a separate in-memory database.

~~~sh
composer test
~~~

## Backup, restore and reports

Run the backup command to create a consistent SQLite snapshot while the app runs.

~~~sh
docker compose exec -u www-data app php artisan his:backup
~~~

The command prints the snapshot path. Copy it out with `docker compose cp app:/var/lib/his/backups/<printed-name>.sqlite ./his-snapshot.sqlite`.

The following commands restore into a fresh Compose project and preserve your current demo volume.

~~~sh
docker compose -p his-restored build
docker compose -p his-restored run --rm --no-deps -T --entrypoint sh app \
  -c 'umask 077; test ! -e "$DB_DATABASE" && cat > "$DB_DATABASE"' < his-snapshot.sqlite
HIS_HTTP_PORT=8081 HIS_HTTPS_PORT=8444 docker compose -p his-restored up -d --wait
~~~

The restored app opens at [localhost:8081](http://localhost:8081). The operational health check is `/up`. For application and startup logs use `docker compose logs app`.

Report CSV rows use a stable schema version and ward code. Admission and discharge counts are filtered by the selected inclusive dates in Tehran time. Occupancy columns are a snapshot of current active beds at export time.
