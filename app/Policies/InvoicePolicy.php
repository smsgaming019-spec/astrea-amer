<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\ChecksTenant;

class InvoicePolicy
{
    use ChecksTenant;

    public function viewAny(User $user): bool
    {
        return $user->hasBusinessPermission('billing.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->sameBusiness($user, $invoice) && $user->hasBusinessPermission('billing.view');
    }

    /** Only Super Admin creates invoices or confirms payment. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function confirmPayment(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
