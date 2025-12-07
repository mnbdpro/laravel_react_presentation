<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Formation;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
    ) {}

    /**
     * Display documents for a formation
     */
    public function index(Formation $formation)
    {
        Gate::authorize('view', $formation);

        $documents = $formation->documents()
            ->with('uploader')
            ->ordered()
            ->get()
            ->map(function ($document) {
                return [
                    'id' => $document->id,
                    'title' => $document->title,
                    'description' => $document->description,
                    'file_type' => $document->file_type,
                    'file_size_formatted' => $document->formatted_file_size,
                    'uploaded_at' => $document->uploaded_at,
                    'uploader' => $document->uploader->name,
                    'url' => $this->documentService->getSignedUrl($document),
                ];
            });

        return Inertia::render('formations/documents', [
            'formation' => $formation,
            'documents' => $documents,
        ]);
    }

    /**
     * Store a new document
     */
    public function store(Request $request, Formation $formation): JsonResponse
    {
        Gate::authorize('update', $formation);

        $request->validate([
            'file' => 'required|file|max:102400', // 100MB max
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'chapter_id' => 'nullable|exists:chapters,id',
        ]);

        try {
            $document = $this->documentService->uploadDocument(
                $request->file('file'),
                $formation->id,
                $request->user()?->id ?? 0,
                $request->chapter_id,
                [
                    'title' => $request->title,
                    'description' => $request->description,
                    'order' => $request->order ?? 0,
                ]
            );

            return response()->json([
                'success' => true,
                'document' => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'file_type' => $document->file_type,
                    'file_size_formatted' => $document->formatted_file_size,
                    'url' => $this->documentService->getSignedUrl($document),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Download document
     */
    public function download(Document $document)
    {
        Gate::authorize('view', $document->formation);

        // Track document download
        $this->documentService->trackDocumentView($document, auth()->id() ?? 0);

        // Redirect to signed URL
        return redirect($this->documentService->getSignedUrl($document));
    }

    /**
     * Track document view
     */
    public function trackView(Request $request, Document $document): JsonResponse
    {
        Gate::authorize('view', $document->formation);

        $this->documentService->trackDocumentView($document, auth()->id() ?? 0);

        return response()->json(['success' => true]);
    }

    /**
     * Track video activity
     */
    public function trackVideo(Request $request, Document $document): JsonResponse
    {
        Gate::authorize('view', $document->formation);

        $request->validate([
            'action' => 'required|in:play,pause,complete',
            'position' => 'nullable|numeric|min:0',
            'duration' => 'nullable|numeric|min:0',
        ]);

        $this->documentService->trackVideoActivity(
            $document,
            auth()->id() ?? 0,
            $request->action,
            [
                'position' => $request->position,
                'duration' => $request->duration,
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Delete document
     */
    public function destroy(Document $document): JsonResponse
    {
        Gate::authorize('update', $document->formation);

        try {
            $this->documentService->deleteDocument($document);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
