<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBaseContent;
use App\Models\Position;
use App\Support\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KnowledgeBaseController extends Controller
{
    private const CATEGORY_LABELS = [
        'job_description'     => 'Job Description',
        'competency'          => 'Kompetensi',
        'requirement'         => 'Persyaratan',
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
            'position_id' => ['required', 'string', 'exists:positions,id'],
            'category'    => ['required', 'in:job_description,competency,requirement,evaluation_criteria'],
            'title'       => ['required', 'string', 'max:255'],
            'content'     => ['required', 'string'],
        ]);

        $kb    = KnowledgeBaseContent::firstOrNew([
            'position_id' => $validated['position_id'],
            'category'    => $validated['category'],
        ]);
        $isNew = ! $kb->exists;

        if ($isNew) {
            $kb->id = Str::uuid()->toString();
        }

        $kb->title       = $validated['title'];
        $kb->content     = $validated['content'];
        $kb->sync_status = 'pending';
        $kb->save();

        // TODO: Trigger Django API to sync this content to Qdrant.
        // After save, POST to /api/kb/sync/{id} → Django embeds → Qdrant upsert,
        // then update sync_status to 'processing' and later 'indexed' or 'failed'.

        $positionName = Position::find($validated['position_id'])?->name ?? $validated['position_id'];
        $categoryLabel = self::CATEGORY_LABELS[$validated['category']] ?? $validated['category'];
        $logAction = $isNew ? 'create' : 'update';
        $logDesc = ($isNew ? 'Menambah' : 'Mengubah') . " knowledge base: {$categoryLabel} — {$positionName}";
        LogsActivity::record('knowledge_base', $logAction, $logDesc, 'KnowledgeBaseContent', $kb->id);

        $action = $isNew ? 'ditambahkan' : 'diperbarui';

        return redirect()->route('page.knowledge-base')
            ->with('success', "Konten berhasil {$action}. Menunggu sinkronisasi ke Qdrant.");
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
            'status'      => self::STATUS_LABELS[$kb->sync_status] ?? $kb->sync_status,
            'variant'     => self::STATUS_VARIANTS[$kb->sync_status] ?? 'neutral',
            'chunks'      => $kb->chunk_count ?? 0,
        ];
    }
}
