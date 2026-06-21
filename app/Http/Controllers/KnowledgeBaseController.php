<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBaseContent;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KnowledgeBaseController extends Controller
{
    private const CATEGORY_LABELS = [
        'job_description'    => 'Job Description',
        'competency'         => 'Kompetensi',
        'requirement'        => 'Persyaratan',
        'evaluation_criteria' => 'Kriteria',
    ];

    private const STATUS_LABELS = [
        'pending'    => 'Menunggu',
        'processing' => 'Proses',
        'indexed'    => 'Terindeks',
        'failed'     => 'Gagal',
    ];

    private const STATUS_VARIANTS = [
        'pending'    => 'neutral',
        'processing' => 'info',
        'indexed'    => 'success',
        'failed'     => 'danger',
    ];

    public function index(Request $request)
    {
        $activeCategory = $request->get('category', 'all');
        $activePosition = $request->get('position', 'all');

        $query = KnowledgeBaseContent::with('position')->latest();
        if ($activeCategory !== 'all') {
            $query->where('category', $activeCategory);
        }
        if ($activePosition !== 'all') {
            $query->where('position_id', $activePosition);
        }

        $knowledgeBase = $query->get()->map(fn ($kb) => $this->mapKb($kb))->all();
        $positions = Position::where('is_active', true)->orderBy('name')->get();

        return view('pages.knowledge-base', compact('knowledgeBase', 'positions', 'activeCategory', 'activePosition'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'position_id' => ['required', 'string', 'exists:positions,id'],
            'category'    => ['required', 'in:job_description,competency,requirement,evaluation_criteria'],
            'title'       => ['required', 'string', 'max:255'],
            'content'     => ['required', 'string'],
        ]);

        KnowledgeBaseContent::create([
            'id'          => Str::uuid()->toString(),
            'position_id' => $validated['position_id'],
            'category'    => $validated['category'],
            'title'       => $validated['title'],
            'content'     => $validated['content'],
            'sync_status' => 'pending',
            // TODO: Trigger Django API to sync this content to Qdrant.
            // After save, POST to /api/kb/sync/{id} → Django embeds → Qdrant upsert,
            // then update sync_status to 'processing' and later 'indexed' or 'failed'.
        ]);

        return redirect()->route('page.knowledge-base')
            ->with('success', 'Konten berhasil ditambahkan. Menunggu sinkronisasi ke Qdrant.');
    }

    private function mapKb(KnowledgeBaseContent $kb): array
    {
        return [
            'id'       => $kb->id,
            'type'     => self::CATEGORY_LABELS[$kb->category] ?? $kb->category,
            'category' => $kb->category,
            'title'    => $kb->title,
            'position' => $kb->position?->name ?? '-',
            'updated'  => $kb->updated_at?->diffForHumans() ?? '-',
            'status'   => self::STATUS_LABELS[$kb->sync_status] ?? $kb->sync_status,
            'variant'  => self::STATUS_VARIANTS[$kb->sync_status] ?? 'neutral',
            'chunks'   => $kb->chunk_count ?? 0,
        ];
    }
}
