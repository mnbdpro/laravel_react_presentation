<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Document $document): bool
    {
        // Users can view documents from formations they have access to
        return $user->can('formations.view') &&
               ($document->formation->status === 'published' ||
                $user->hasRole(['Administrateur Pédagogique', 'Super Administrateur']) ||
                ($user->hasRole('Formateur') && $document->formation->instructor_id === $user->id));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Formateurs and admins can upload documents
        return $user->hasRole(['Formateur', 'Administrateur Pédagogique', 'Super Administrateur']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Document $document): bool
    {
        // Only admins and the instructor of the formation can update documents
        return $user->hasRole(['Administrateur Pédagogique', 'Super Administrateur']) ||
               ($user->hasRole('Formateur') && $document->formation->instructor_id === $user->id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Document $document): bool
    {
        // Only admins and the instructor of the formation can delete documents
        return $user->hasRole(['Administrateur Pédagogique', 'Super Administrateur']) ||
               ($user->hasRole('Formateur') && $document->formation->instructor_id === $user->id);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Document $document): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Document $document): bool
    {
        return false;
    }
}
