<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnrollmentRequest;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        abort_if(! request()->user()->can('enrollments.view'), 403);

        $enrollments = Enrollment::where('user_id', request()->user()->id)
            ->with('formation.category')
            ->paginate();

        return Inertia::render('enrollments/index', [
            'enrollments' => $enrollments,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        Enrollment::create([
            'user_id' => $request->user()->id,
            'formation_id' => $request->formation_id,
            'status' => 'enrolled',
            'progress_percentage' => 0,
        ]);

        return redirect()->back();
    }

    /**
     * Display the specified resource.
     */
    public function show(Enrollment $enrollment): Response
    {
        abort_if(! request()->user()->can('enrollments.view'), 403);
        abort_if($enrollment->user_id !== request()->user()->id, 403);

        return Inertia::render('enrollments/show', [
            'enrollment' => $enrollment->load('user', 'formation.category'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        abort_if($enrollment->user_id !== request()->user()->id, 403);

        $enrollment->delete();

        return redirect()->back();
    }
}
