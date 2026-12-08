<?php

namespace App\Utils\Constants;

class AppEventListener
{
    // Global
    public const NOTIFICATION_SENT = 'notification-sent';
    public const GLOBAL_TOAST = 'global-toast';

    // Browser-only: modal state persisted to localStorage so modals survive a reload
    public const EXPENSE_FORM = 'expense-form-updated';
    public const VIEW_EXPENSE_MODAL = 'expense-details-updated';
    public const RECURRING_FORM = 'recurring-form-updated';
    public const VIEW_RECURRING_MODAL = 'recurring-details-updated';

    // Expenses: component to component
    public const OPEN_EXPENSE_FORM = 'open-expense-form';
    public const SHOW_EXPENSE_DETAILS = 'show-expense-details';
    public const CONFIRM_DELETE_EXPENSE = 'confirm-delete-expense';
    public const OPEN_EXPENSE_EXPORT = 'open-expense-export';
    public const EXPENSE_SAVED = 'expense-saved';
    public const EXPENSE_DELETED = 'expense-deleted';

    // Recurring expenses: component to component
    public const OPEN_RECURRING_FORM = 'open-recurring-form';
    public const SHOW_RECURRING_DETAILS = 'show-recurring-details';
    public const CONFIRM_TOGGLE_RECURRING = 'confirm-toggle-recurring';
    public const CONFIRM_DELETE_RECURRING = 'confirm-delete-recurring';
    public const OPEN_RECURRING_EXPORT = 'open-recurring-export';
    public const RECURRING_SAVED = 'recurring-saved';

    // Settings
    public const SESSIONS_UPDATED = 'sessions-updated';
}
