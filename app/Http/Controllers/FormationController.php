<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormationRequest;
use App\Http\Requests\UpdateFormationRequest;
use App\Models\Formation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FormationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        abort_if(! request()->user()->can('formations.view'), 403);

        $formations = Formation::with(['category', 'creator:id,name,email'])
            ->withCount(['enrollments', 'progress as completed_count' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->paginate();

        return Inertia::render('formations/index', [
            'formations' => $formations,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFormationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        Formation::create($data);

        return redirect()->back();
    }

    /**
     * Display the specified resource.
     */
    public function show(Formation $formation): Response
    {
        abort_if(! request()->user()->can('view formations'), 403);

        return Inertia::render('formations/show', [
            'formation' => $formation->load('category', 'chapters'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Formation $formation)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFormationRequest $request, Formation $formation): RedirectResponse
    {
        $data = $request->validated();

        $formation->update($data);

        return redirect()->back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Formation $formation): RedirectResponse
    {
        abort_if(! request()->user()->can('delete formations'), 403);

        $formation->delete();

        return redirect()->back();
    }
}
