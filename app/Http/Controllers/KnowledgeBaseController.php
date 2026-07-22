<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBaseContent;
use App\Models\Position;
use App\Support\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class KnowledgeBaseController extends Controller
{
    private const CATEGORY_LABELS = [
        'job_description'     => 'Job Description',
        'competency'          => 'Kompetensi',
        'requirement'         => 'Persyaratan',
        'evaluation_criteria' => 'Kriteria',
    ];

    public function index(Request $request)
    {
        $activeCategory = $request->get('category', 'all');
        $activePosition = $request->get('position', 'all');

        $query = KnowledgeBaseContent::with('position')->withCount('chunks')->latest();
        if ($activeCategory !== 'all') {
            $query->where('category', $activeCategory);
        }
        if ($activePosition !== 'all') {
            $query->where('position_id', $activePosition);
        }

        $knowledgeBase = $query->get()->map(fn($kb) => $this->mapKb($kb))->all();
        $positions = Position::where('is_active', true)->orderBy('name')->get();

        return view('pages.knowledge-base', compact('knowledgeBase', 'positions', 'activeCategory', 'activePosition'));
    }

    public function check(Request $request)
    {
        $positionId = $request->get('position_id');
        $category   = $request->get('category');

        if (! $positionId || ! $category) {
            return response()->json(['exists' => false]);
        }

        $kb = KnowledgeBaseContent::where('position_id', $positionId)
            ->where('category', $category)
            ->first();

        if (! $kb) {
            return response()->json(['exists' => false]);
        }

        return response()->json([
            'exists'  => true,
            'id'      => $kb->id,
            'title'   => $kb->title,
            'content' => $kb->content,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'position_id'  => ['required', 'string', 'exists:positions,id'],
            'category'     => ['required', 'in:job_description,competency,requirement,evaluation_criteria'],
            'title'        => ['nullable', 'string', 'max:255'],
            'content_text' => ['required', 'string'],
        ]);

        $djangoUrl = rtrim(config('app.django_url', env('DJANGO_URL', 'http://localhost:8000')), '/');

        $response = Http::timeout(15)->post("{$djangoUrl}/api/knowledge-base/content", [
            'position_id'  => $validated['position_id'],
            'category'     => $validated['category'],
            'title'        => $validated['title'] ?? null,
            'content_text' => $validated['content_text'],
        ]);

        if ($response->failed()) {
            $errorMsg = $response->json('detail') ?? $response->json('message') ?? 'Django tidak merespons.';
            return back()->withInput()->with('error', "Gagal menyimpan konten: {$errorMsg}");
        }

        $positionName  = Position::find($validated['position_id'])?->name ?? $validated['position_id'];
        $categoryLabel = self::CATEGORY_LABELS[$validated['category']] ?? $validated['category'];
        $kbId          = $response->json('id');

        LogsActivity::record('knowledge_base', 'create', "Menambah knowledge base: {$categoryLabel} - {$positionName}", 'KnowledgeBaseContent', $kbId);

        return redirect()->route('page.knowledge-base')
            ->with('success', 'Konten berhasil disimpan dan sedang diproses oleh Django.');
    }

    private function mapKb(KnowledgeBaseContent $kb): array
    {
        return [
            'id'          => $kb->id,
            'position_id' => $kb->position_id,
            'type'        => self::CATEGORY_LABELS[$kb->category] ?? $kb->category,
            'category'    => $kb->category,
            'title'       => $kb->title,
            'content'     => $kb->content,
            'position'    => $kb->position?->name ?? '-',
            'updated'     => $kb->updated_at?->diffForHumans() ?? '-',
            'chunks'      => $kb->chunks_count ?? 0,
        ];
    }
}
