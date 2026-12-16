![GitHub release (latest by date)](https://img.shields.io/github/v/release/jkm96/expense-tracker?display_name=tag&color=blue)
![GitHub license](https://img.shields.io/github/license/jkm96/expense-tracker?color=green)

# Expense Tracker

## Project Overview
The **Expense Tracker** is a simple web application to track and categorize daily expenses. Users can manage their expenses with CRUD operations, view detailed analytics, and filter expenses by monthly and yearly summaries. The app provides a dynamic dashboard with charts for better visualization of spending habits.

## Tech Stack
- **Framework:** Laravel 13
- **Database:** MySQL
- **Frontend:** Blade templates, Livewire, Alpine.js

## Features

### User Authentication:
- Email registration and login
- Email verification for new users
- Session Management (New Feature!):
  - View and manage active login sessions. 
  - Ability to log out from other/specific devices.

### Expense Management:
- Create, read, update, and delete (CRUD) operations for expenses
- Grouping expenses by month, with search and category filters
- Export expenses to Excel

### Recurring Expenses:
- Daily (chosen weekdays), weekly (a chosen weekday) and monthly (a chosen day; the 29th to 31st run on the last day of shorter months) schedules
- Expenses are generated automatically by a scheduled command
- Stop/resume a recurring expense and see the expenses it generated
- Export recurring expenses to Excel

### Dashboard with Visual Insights:
- Expense tracking by category
- Dynamic charts: Pie, Bar, and Line
- Monthly and yearly summaries

### In-App Notifications:
- View in app notifications from various actions.
- Manage notifications - Mark one/all as read, delete one/all.
- Notifications are stored in the database and shown in the UI with an unread counter that refreshes every minute.

## Architecture

Business logic lives in services. Livewire components and controllers only validate input, call a service and render the result.

```
app/
├── Support/
│   ├── ServiceResponse.php      # the return type of every service method
│   └── BaseService.php          # success()/error()/execute() helpers
├── Services/                    # one folder per domain, each an interface + implementation
│   ├── Audit/  Auth/  Dashboard/  Expense/  Export/  Notifications/  Reminder/  Session/
├── Livewire/
│   ├── Concerns/HandlesServiceResponse.php   # toast(), toastResponse(), toastOnFailure()
│   ├── Auth/                                 # login, register, logout, forgot/reset password
│   └── Core/
│       ├── Expense/            # ExpenseList, ExpenseForm, ExpenseDetails, DeleteExpense, ExportExpenses
│       ├── RecurringExpense/   # RecurringExpenseList, RecurringExpenseForm, RecurringExpenseDetails,
│       │                       # ToggleRecurringExpense, DeleteRecurringExpense, ExportRecurringExpenses
│       ├── Settings/           # ActiveSessions, LogoutOtherDevices
│       └── AuditLogManager, DashboardManager, UserNotifications
└── Console/Commands/           # thin wrappers around RecurringExpenseService / ExpenseReminderService
```

### Services and `ServiceResponse`
Every service extends `App\Support\BaseService` and returns an `App\Support\ServiceResponse` (`success`, `message`, `data`, `errors`, `meta`). Services never throw to their callers: `execute()` logs unexpected exceptions and returns an error response. The `notFound()` handler turns a missing or not-owned record into a "not found" error.

```php
public function delete(int $userId, int $expenseId): ServiceResponse
{
    return $this->execute(function () use ($userId, $expenseId) {
        Expense::where('id', $expenseId)->where('user_id', $userId)->firstOrFail()->delete();
        return null;
    }, 'Unable to delete expense.', ['expense_id' => $expenseId],
       $this->notFound('Expense not found.'), 'Expense deleted successfully!');
}
```

Callers check the response:

```php
$result = $this->expenseService->delete(Auth::id(), $this->expenseId);
if ($this->toastResponse($result)) {          // toasts the success or error message
    $this->dispatch(AppEventListener::EXPENSE_DELETED);
}
```

Services are bound to their interfaces in `AppServiceProvider`. Components inject them in `boot()`:

```php
protected ExpenseServiceInterface $expenseService;

public function boot(ExpenseServiceInterface $expenseService): void
{
    $this->expenseService = $expenseService;
}
```

### Rules
- Livewire components never import `App\Models` or query the database. Services may return models in `data`, so Blade can keep using accessors and enums.
- Every service query is scoped to the user it acts for.
- Each Livewire component does one job. A list component and its modals are siblings on the page and talk through the events in `App\Utils\Constants\AppEventListener`. For example, the list dispatches `open-expense-form` and the form answers with `expense-saved`.

## Setup & Installation

### Prerequisites
Ensure you have the following installed:
- PHP (>=8.4)
- Composer
- MySQL
- Node.js 20.19+ (for frontend assets; the Docker image builds with 24)
- Laravel Livewire (For frontend components)
- Alpine Js

### Installation Steps

1. Clone the repository:

```bash
git clone <repository_url>
cd expense-tracker
```

2. Install dependencies:

```bash
composer install
npm install
```

3. Set up environment variables:

```bash
cp .env.example .env
php artisan key:generate
```

4. Configure database connection in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=expense_tracker
DB_USERNAME=root
DB_PASSWORD=your_password
```

5. Run database migrations:

```bash
php artisan migrate
```

6. Start the development servers:

```bash
php artisan serve
npm run dev
```

Access the app at: `http://localhost:8000`

## Testing

The tests use an in-memory sqlite database (see `phpunit.xml`), so they never touch your MySQL data:

```bash
php artisan test
```

This needs the `pdo_sqlite` PHP extension (`sudo apt install php8.4-sqlite3` on Debian/Ubuntu/Kali). Without it, run the tests in a container:

```bash
docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app php:8.4-cli php artisan test
```

- `tests/Unit`: `ServiceResponse`, `BaseService::execute()` and the schedule calculations in `ExpenseHelper`
- `tests/Feature/Services`: one test class per service (success, failure and ownership paths)
- `tests/Feature/Livewire`: the expense, recurring expense and settings components

## Deployment

The Docker image runs Apache as a non-root user on port 8080, with a read-only root filesystem. Only `storage` is writable.

```bash
docker build --pull -t your-registry/expense-tracker:<tag> .
cp docker-compose.example.yml docker-compose.yml   # then set the image
docker compose up -d
docker compose exec app php artisan migrate --force
```

- **Settings** come from the `.env` next to `docker-compose.yml`. The container user (uid 1000) must be able to read it. If uid 1000 owns the file, run `chmod 600 .env`.
- **Reverse proxy:** port 9030 is published on `127.0.0.1` only, so run the proxy on the same host and terminate TLS (and set HSTS) there. It must pass the original host and overwrite the forwarded headers. `X-Forwarded-Host` is ignored. For nginx:

  ```nginx
  location / {
      proxy_pass http://127.0.0.1:9030;
      proxy_set_header Host              $host;
      proxy_set_header X-Forwarded-For   $remote_addr;
      proxy_set_header X-Forwarded-Proto $scheme;
      proxy_set_header X-Forwarded-Port  $server_port;
  }
  ```

- **`TRUSTED_PROXIES`** is `*` in the compose file, which is safe only while the port is bound to loopback. If you publish it more widely, list the proxy's address instead.
- **Seeding** creates the admin account only when `SEED_ADMIN_PASSWORD` is set.
- **Security updates:** run `composer audit` and `npm audit`, and rebuild with `--pull` regularly to pick up base image fixes.

## Usage Instructions
1. Register a new account or log in.
2. Navigate to the expense page to manage expenses and use the dashboard page to view expense analytics.
3. Use the filters to switch between monthly and yearly views.

### Dashboard Filter Options:
- **Monthly View:** Select a month to view weekly expenses.
- **Yearly View:** Select a year for a comprehensive breakdown of monthly expenses.

## Contribution Guidelines
1. Fork the repository and create a feature branch.
2. Commit changes with clear and concise messages.
3. Submit a pull request for review.

## Troubleshooting
1. Ensure database credentials are correctly set in `.env`.
2. Clear cache if issues arise:

```bash
php artisan config:cache
php artisan cache:clear
```

3. Verify that required PHP extensions (e.g., mbstring, pdo) are enabled.

## Future Enhancements
- Expense categories customization
- Exporting expense reports as CSV and PDF (Excel export is available)

## Contact
For questions or support, open an issue in the repository or reach out via email **jkm96.dev@gmail.com**.



