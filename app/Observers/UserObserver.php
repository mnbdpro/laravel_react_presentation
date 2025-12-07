<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        activity('users')
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties([
                'action' => 'user.created',
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ])
            ->log('user.created');
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        // Only log if there are actual changes
        if ($user->wasChanged()) {
            $changes = $user->getChanges();

            // Don't log password changes for security
            unset($changes['password']);
            unset($changes['updated_at']);

            if (! empty($changes)) {
                activity('users')
                    ->performedOn($user)
                    ->causedBy(Auth::id() ?: $user->id)
                    ->withProperties([
                        'action' => 'user.updated',
                        'changes' => $changes,
                        'old_values' => $user->getOriginal(),
                        'ip_address' => Request::ip(),
                        'user_agent' => Request::userAgent(),
                    ])
                    ->log('user.updated');
            }
        }
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        // For deletion, log without causer since the user might be deleted
        // Use null as causer to avoid issues with non-existent users
        activity('users')
            ->performedOn($user)
            ->withProperties([
                'action' => 'user.deleted',
                'user_id' => $user->id, // Store the ID separately since the model might be gone
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ])
            ->log('user.deleted');
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        activity('users')
            ->performedOn($user)
            ->causedBy(Auth::id() ?: $user->id)
            ->withProperties([
                'action' => 'user.restored',
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ])
            ->log('user.restored');
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        activity('users')
            ->performedOn($user)
            ->causedBy(Auth::id() ?: $user->id)
            ->withProperties([
                'action' => 'user.force_deleted',
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ])
            ->log('user.force_deleted');
    }
}
