# SolarManage — Laravel 12 / PHP / MySQL

SolarManage is a Laravel 12 web application for managing solar customer inquiries, preliminary assessments, quotations, installation Job Orders, inventory and maintenance.

## Included modules
- Authentication: registration, login, logout, password reset routes/views
- Dashboard with customer, quotation, job and inventory summaries
- Customer registration, editing, searching and status tracking
- Solar assessment with bill-status selection, optional private bill upload, existing/planned appliance list, and transparent preliminary sizing/cost estimates
- Quotations and approval/decline workflow
- Job Orders generated only after quotation approval
- 13-step project workflow, including material reservation checks
- Inventory item management and low-stock indicators
- Maintenance service records after client turnover

## Requirements
- PHP 8.2+
- Composer
- MySQL / MariaDB (XAMPP is suitable)
- Node.js/npm (only needed if rebuilding Vite assets)

## Setup (Windows / VS Code)
1. Extract the ZIP.
2. Open the `solar-manage` folder in VS Code (the folder that contains `artisan`, `composer.json`, `app`, `routes`, and `resources`).
3. If the `.env` file does not exist, copy `.env.example` and rename the copy to `.env`. Do not overwrite an existing `.env` without backing it up.
4. In phpMyAdmin, create a database named `solar_manage`.
5. Update the `.env` values:
   ```env
   APP_NAME=SolarManage
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=solar_manage
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```
   For XAMPP's default MySQL setup, `DB_USERNAME=root` and an empty `DB_PASSWORD` are common defaults. Use the credentials configured on your computer.
6. Run:
   ```bash
   php artisan key:generate
   php artisan optimize:clear
   php artisan migrate --seed
   ```
7. Start the app:
   ```bash
   php artisan serve
   ```
8. Open `http://127.0.0.1:8000/register`, create your first account, then log in at `/login`.

## If dependencies are not present
Run `composer install`. If you need to rebuild front-end assets, run `npm install` and `npm run build`. The ZIP includes the current compiled Vite assets.

## Important workflow
- Register a staff account before using the protected dashboard.
- A customer inquiry is not an installation job.
- Save an assessment, create a quotation, then approve the quotation.
- The system creates a Job Order only after approval.
- The Job Order begins at `Permits and Requirements`; the earlier assessment, site inspection, system design, quotation and client approval steps are recorded as pre-job stages.
- During `Material Preparation`, reserve required inventory. The system blocks progress to scheduling/installation if stock has not been reserved.
- The sample reservation calculation uses 550W panels and 5kW inverter units. Adjust material requirements to match the actual company's products and engineering standards.

## AI / engineering limitation
The current assessment service is a transparent calculation estimator, not a live generative-AI integration and not an OCR bill reader. It estimates daily usage from the monthly bill/provider rate and appliance entries. Its solar-yield, system-loss, savings and price assumptions are illustrative and must be validated by qualified solar personnel. Do not present estimates as final electrical engineering designs or guaranteed savings.

For a real AI/OCR integration, connect a backend service through Laravel, keep API credentials in `.env`, parse bill data with an OCR/document service, and validate the extracted values before calculation.
