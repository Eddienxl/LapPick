<?php

namespace App\Http\Controllers;

use App\Models\AhpRespondent;
use App\Models\Criterion;
use App\Models\DecisionHistory;
use App\Models\Laptop;
use App\Models\PresetProfile;
use App\Services\AhpService;
use App\Services\TopsisService;
use Database\Seeders\AhpRespondentSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpkController extends Controller
{
    public function __construct(
        private readonly AhpService $ahpService,
        private readonly TopsisService $topsisService,
    ) {}

    public function home(): View
    {
        $presets = PresetProfile::query()->orderBy('id')->get();
        $criteria = $this->getOrderedCriteria();
        $totalLaptops = Laptop::query()->count();
        $brandsCount = Laptop::query()->distinct('brand')->count('brand');
        $highRefreshCount = Laptop::query()->where('refresh_rate_hz', '>=', 120)->count();

        // Preset winners showcase in deterministic order: Student #1 (#326), Gamer/Creator #1 (#240), Creator RTX 3080 Ti (#155)
        $featuredOrder = [326, 240, 155];
        /** @var EloquentCollection<int, Laptop> $rawFeatured */
        $rawFeatured = Laptop::query()->whereIn('id', $featuredOrder)->get();
        $featuredLaptops = $rawFeatured
            ->sortBy(fn (Laptop $l) => array_search($l->id, $featuredOrder, true))
            ->values();

        return view('spk.home', compact(
            'presets',
            'criteria',
            'totalLaptops',
            'brandsCount',
            'highRefreshCount',
            'featuredLaptops'
        ));
    }

    public function catalog(Request $request): View
    {
        $query = Laptop::query();

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('cpu_name', 'like', "%{$q}%")
                    ->orWhere('gpu_name', 'like', "%{$q}%");
            });
        }

        if ($request->filled('brand')) {
            $query->where('brand', (string) $request->input('brand'));
        }

        if ($request->filled('type_name')) {
            $query->where('type_name', (string) $request->input('type_name'));
        }

        if ($request->filled('max_price_m')) {
            $maxIdr = (float) $request->input('max_price_m') * 1_000_000;
            if ($maxIdr > 0) {
                $query->where('price_idr', '<=', (int) round($maxIdr));
            }
        }

        if ($request->filled('min_ram')) {
            $query->where('ram_gb', '>=', (int) $request->input('min_ram'));
        }

        if ($request->filled('min_rr')) {
            $query->where('refresh_rate_hz', '>=', (int) $request->input('min_rr'));
        }

        if ($request->boolean('only_ssd')) {
            $query->where('has_ssd', true);
        }

        $sort = (string) $request->input('sort', 'id_asc');
        match ($sort) {
            'price_asc' => $query->orderBy('price_idr', 'asc')->orderBy('id', 'asc'),
            'price_desc' => $query->orderBy('price_idr', 'desc')->orderBy('id', 'asc'),
            'gpu_desc' => $query->orderBy('gpu_benchmark', 'desc')->orderBy('id', 'asc'),
            'cpu_asc' => $query->orderBy('cpu_ranking', 'asc')->orderBy('id', 'asc'),
            'rating_desc' => $query->orderBy('user_rating', 'desc')->orderBy('id', 'asc'),
            default => $query->orderBy('id', 'asc'),
        };

        $laptops = $query->paginate(18)->withQueryString();
        $brands = Laptop::query()->select('brand')->distinct()->orderBy('brand')->pluck('brand');
        $types = Laptop::query()->select('type_name')->distinct()->orderBy('type_name')->pluck('type_name');
        $compareIds = (array) $request->session()->get('compare_ids', [326, 240, 499]);

        return view('spk.catalog', compact('laptops', 'brands', 'types', 'compareIds'));
    }

    public function showLaptop(Request $request, Laptop $laptop): View
    {
        $criteria = $this->getOrderedCriteria();
        $compareIds = (array) $request->session()->get('compare_ids', [326, 240, 499]);

        $stats = [];
        foreach ($criteria as $c) {
            $col = $c->column_name;
            $min = (float) Laptop::query()->min($col);
            $max = (float) Laptop::query()->max($col);
            $val = (float) $laptop->{$col};
            if ($max == $min) {
                $pct = 100.0;
            } elseif ($c->type === 'benefit') {
                $pct = 100.0 * ($val - $min) / ($max - $min);
            } else {
                $pct = 100.0 * ($max - $val) / ($max - $min);
            }
            $stats[] = [
                'code' => $c->code,
                'name' => $c->localizedName(),
                'type' => $c->type,
                'unit' => $c->unit,
                'raw' => $val,
                'norm_pct' => round($pct, 1),
            ];
        }

        return view('spk.laptop_detail', compact('laptop', 'criteria', 'stats', 'compareIds'));
    }

    public function wizard(Request $request): View
    {
        /** @var EloquentCollection<string, PresetProfile> $presets */
        $presets = PresetProfile::query()->orderBy('id')->get()->keyBy('slug');
        $criteria = $this->getOrderedCriteria();
        $brands = Laptop::query()->select('brand')->distinct()->orderBy('brand')->pluck('brand');
        $types = Laptop::query()->select('type_name')->distinct()->orderBy('type_name')->pluck('type_name');

        $mode = (string) $request->input('mode', 'group_ahp');
        if (! in_array($mode, ['group_ahp', 'preset', 'saaty_scores', 'custom_matrix'], true)) {
            $mode = 'group_ahp';
        }
        $aggMethod = (string) $request->input('agg_method', 'aip');
        if (! in_array($aggMethod, ['aip', 'aij'], true)) {
            $aggMethod = 'aip';
        }

        $selectedSlug = (string) $request->input('preset_slug', 'student');
        if (! $presets->has($selectedSlug)) {
            $selectedSlug = 'student';
        }
        /** @var PresetProfile $activePreset */
        $activePreset = $presets->get($selectedSlug);

        $defaultSaatyScores = [
            'student' => [8, 5, 4, 4, 2, 6, 7, 4, 1],
            'gamer'   => [3, 6, 5, 7, 8, 2, 1, 4, 7],
            'creator' => [3, 7, 6, 8, 7, 4, 3, 5, 5],
            'office'  => [6, 5, 4, 6, 2, 8, 7, 6, 2],
        ];
        $saatyScores = (array) $request->input('saaty', $defaultSaatyScores[$selectedSlug] ?? [5, 5, 5, 5, 5, 5, 5, 5, 5]);

        /** @var EloquentCollection<int, AhpRespondent> $personaRespondents */
        $personaRespondents = AhpRespondent::query()
            ->where('persona_slug', $selectedSlug)
            ->orderBy('respondent_code')
            ->get();

        $respondentCounts = AhpRespondent::query()
            ->selectRaw('persona_slug, count(*) as cnt')
            ->groupBy('persona_slug')
            ->pluck('cnt', 'persona_slug')
            ->all();

        $ahpStage = $this->resolveAhpStage($request, $mode, $aggMethod, $activePreset, $saatyScores, $personaRespondents);
        $pairwiseMatrix = $ahpStage['pairwise_matrix'];
        $ahpResult = $ahpStage['ahp_result'];
        $groupAhp = $ahpStage['group_ahp'];
        $ahpSourceLabel = $ahpStage['source_label'];

        $forceInconsistent = $request->boolean('force_inconsistent');

        $maxBudgetM = (float) $request->input('max_budget_m', 60);
        $filterBrand = (string) $request->input('brand', '');
        $filterType = (string) $request->input('type_name', '');
        $minRam = (int) $request->input('min_ram', 4);
        $minRr = (int) $request->input('min_rr', 60);
        $onlySsd = $request->boolean('only_ssd');

        $candidates = $this->queryFilteredCandidates($maxBudgetM, $filterBrand, $filterType, $minRam, $minRr, $onlySsd);
        $topsisResult = null;
        $guardrailBlocked = false;
        $minCandidatesError = false;
        $radarData = [];

        if ($candidates->count() < 2) {
            $minCandidatesError = true;
        } elseif (! $ahpResult['is_consistent'] && ! $forceInconsistent) {
            $guardrailBlocked = true;
        } else {
            $topsisResult = $this->topsisService->rank($candidates, $ahpResult['weights'], $criteria);
            $radarData = $this->buildTop4RadarData($topsisResult['ranking'], $criteria);

            if ($request->isMethod('post') || $request->boolean('save_history')) {
                $this->recordDecisionHistory(
                    $mode === 'group_ahp' ? "group_ahp_{$aggMethod}" : $mode,
                    $selectedSlug,
                    $pairwiseMatrix,
                    $ahpResult,
                    $topsisResult,
                    [
                        'max_budget_m' => $maxBudgetM,
                        'brand' => $filterBrand,
                        'type_name' => $filterType,
                        'min_ram' => $minRam,
                        'min_rr' => $minRr,
                        'only_ssd' => $onlySsd,
                    ],
                    $candidates->count()
                );
            }
        }

        $compareIds = (array) $request->session()->get('compare_ids', [326, 240, 499]);

        return view('spk.wizard', compact(
            'presets',
            'criteria',
            'brands',
            'types',
            'mode',
            'aggMethod',
            'selectedSlug',
            'activePreset',
            'saatyScores',
            'pairwiseMatrix',
            'ahpResult',
            'groupAhp',
            'ahpSourceLabel',
            'personaRespondents',
            'respondentCounts',
            'forceInconsistent',
            'maxBudgetM',
            'filterBrand',
            'filterType',
            'minRam',
            'minRr',
            'onlySsd',
            'candidates',
            'topsisResult',
            'guardrailBlocked',
            'minCandidatesError',
            'radarData',
            'compareIds'
        ));
    }

    public function storeRespondent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'persona_slug' => ['required', 'in:student,gamer,creator,office'],
            'label_id' => ['required', 'string', 'max:140'],
            'context_id' => ['nullable', 'string', 'max:300'],
            'scores' => ['required', 'array', 'size:9'],
            'scores.*' => ['required', 'integer', 'min:1', 'max:9'],
        ]);

        $slug = (string) $validated['persona_slug'];
        $prefixMap = ['student' => 'STU', 'gamer' => 'GAM', 'creator' => 'CRE', 'office' => 'OFF'];
        $prefix = $prefixMap[$slug] ?? 'RSP';
        $nextNum = AhpRespondent::query()->where('persona_slug', $slug)->count() + 1;
        do {
            $code = sprintf('%s-%02d', $prefix, $nextNum);
            $nextNum++;
        } while (AhpRespondent::query()->where('respondent_code', $code)->exists());

        $scores = array_map('intval', array_values($validated['scores']));
        $matrix = $this->ahpService->buildSaatyMatrixFromScores($scores);
        $ahp = $this->ahpService->compute($matrix);

        AhpRespondent::query()->create([
            'persona_slug' => $slug,
            'respondent_code' => $code,
            'label_id' => trim((string) $validated['label_id']),
            'label_en' => trim((string) $validated['label_id']),
            'context_id' => trim((string) ($validated['context_id'] ?? '')),
            'saaty_scores' => $scores,
            'pairwise_matrix' => $matrix,
            'weights' => $ahp['weights'],
            'lambda_max' => $ahp['lambda_max'],
            'ci' => $ahp['ci'],
            'cr' => $ahp['cr'],
            'is_consistent' => $ahp['is_consistent'],
            'data_status' => 'user_input',
        ]);

        return redirect()
            ->route('wizard', ['mode' => 'group_ahp', 'preset_slug' => $slug, 'agg_method' => $request->input('agg_method', 'aip')])
            ->with('status', app()->getLocale() === 'id'
                ? "Responden {$code} berhasil ditambahkan (CR = " . number_format((float) $ahp['cr'], 4) . ').'
                : "Respondent {$code} added (CR = " . number_format((float) $ahp['cr'], 4) . ').');
    }

    public function destroyRespondent(Request $request, AhpRespondent $respondent): RedirectResponse
    {
        $slug = $respondent->persona_slug;
        $count = AhpRespondent::query()->where('persona_slug', $slug)->count();
        if ($count <= 1) {
            return redirect()
                ->route('wizard', ['mode' => 'group_ahp', 'preset_slug' => $slug])
                ->with('status', app()->getLocale() === 'id'
                    ? 'Minimal 1 responden harus tersisa pada setiap persona.'
                    : 'At least 1 respondent must remain per persona.');
        }

        $code = $respondent->respondent_code;
        $respondent->delete();

        return redirect()
            ->route('wizard', ['mode' => 'group_ahp', 'preset_slug' => $slug, 'agg_method' => $request->input('agg_method', 'aip')])
            ->with('status', app()->getLocale() === 'id'
                ? "Responden {$code} berhasil dihapus dan agregasi Group AHP diperbarui."
                : "Respondent {$code} removed and Group AHP aggregation updated.");
    }

    public function importRespondentsCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen((string) $file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('status', 'Gagal membaca file CSV.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);
            return back()->with('status', 'Header CSV tidak valid.');
        }
        $header = array_map(fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);

        if ($request->boolean('replace_existing')) {
            AhpRespondent::query()->delete();
        }

        $imported = 0;
        $validSlugs = ['student', 'gamer', 'creator', 'office'];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 12) {
                continue;
            }
            $assoc = [];
            foreach ($header as $idx => $col) {
                $assoc[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $slug = strtolower((string) ($assoc['persona_slug'] ?? ''));
            if (! in_array($slug, $validSlugs, true)) {
                continue;
            }

            $scores = [];
            $validScores = true;
            foreach (AhpService::CRITERIA_CODES as $cCode) {
                $val = (int) ($assoc[strtolower($cCode)] ?? 0);
                if ($val < 1 || $val > 9) {
                    $validScores = false;
                    break;
                }
                $scores[] = $val;
            }
            if (! $validScores) {
                continue;
            }

            $respCode = (string) ($assoc['respondent_id'] ?? '');
            if ($respCode === '') {
                $respCode = strtoupper(substr($slug, 0, 3)) . '-IMP-' . ($imported + 1);
            }

            $matrix = $this->ahpService->buildSaatyMatrixFromScores($scores);
            $ahp = $this->ahpService->compute($matrix);

            AhpRespondent::updateOrCreate(
                ['respondent_code' => $respCode],
                [
                    'persona_slug' => $slug,
                    'label_id' => (string) ($assoc['label_id'] ?: $respCode),
                    'label_en' => (string) ($assoc['label_id'] ?: $respCode),
                    'context_id' => (string) ($assoc['context_id'] ?? ''),
                    'saaty_scores' => $scores,
                    'pairwise_matrix' => $matrix,
                    'weights' => $ahp['weights'],
                    'lambda_max' => $ahp['lambda_max'],
                    'ci' => $ahp['ci'],
                    'cr' => $ahp['cr'],
                    'is_consistent' => $ahp['is_consistent'],
                    'data_status' => 'empirical_survey',
                ]
            );
            $imported++;
        }
        fclose($handle);

        return redirect()
            ->route('wizard', ['mode' => 'group_ahp', 'preset_slug' => $request->input('preset_slug', 'student')])
            ->with('status', app()->getLocale() === 'id'
                ? "Berhasil mengimpor {$imported} data responden CSV dan menghitung ulang agregasi Group AHP (AIP & AIJ)."
                : "Imported {$imported} CSV respondents and recalculated Group AHP (AIP & AIJ).");
    }

    public function resetRespondents(Request $request): RedirectResponse
    {
        AhpRespondent::query()->delete();
        (new AhpRespondentSeeder())->run();

        return redirect()
            ->route('wizard', ['mode' => 'group_ahp', 'preset_slug' => $request->input('preset_slug', 'student')])
            ->with('status', app()->getLocale() === 'id'
                ? 'Dataset responden dikembalikan ke 40 sampel prototipe (12 Mahasiswa, 10 Gamer, 9 Kreator, 9 Kantoran).'
                : 'Respondent dataset restored to 40 prototype samples (12 Student, 10 Gamer, 9 Creator, 9 Office).');
    }

    public function exportRespondentsCsv(Request $request): StreamedResponse
    {
        $slug = (string) $request->query('preset_slug', '');
        $query = AhpRespondent::query()->orderBy('persona_slug')->orderBy('respondent_code');
        if (in_array($slug, ['student', 'gamer', 'creator', 'office'], true)) {
            $query->where('persona_slug', $slug);
        }
        $rows = $query->get();
        $filename = 'lappick_group_ahp_respondents' . ($slug !== '' ? "_{$slug}" : '_all') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'persona_slug', 'respondent_id', 'label_id', 'context_id',
                'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C7', 'C8', 'C9',
                'w_C1', 'w_C2', 'w_C3', 'w_C4', 'w_C5', 'w_C6', 'w_C7', 'w_C8', 'w_C9',
                'cr', 'is_consistent', 'data_status',
            ]);
            foreach ($rows as $r) {
                $sc = $r->saaty_scores;
                $w = $r->weights;
                fputcsv($out, [
                    $r->persona_slug,
                    $r->respondent_code,
                    $r->label_id,
                    $r->context_id,
                    $sc[0] ?? 5, $sc[1] ?? 5, $sc[2] ?? 5, $sc[3] ?? 5, $sc[4] ?? 5,
                    $sc[5] ?? 5, $sc[6] ?? 5, $sc[7] ?? 5, $sc[8] ?? 5,
                    round((float) ($w['C1'] ?? 0), 6), round((float) ($w['C2'] ?? 0), 6), round((float) ($w['C3'] ?? 0), 6),
                    round((float) ($w['C4'] ?? 0), 6), round((float) ($w['C5'] ?? 0), 6), round((float) ($w['C6'] ?? 0), 6),
                    round((float) ($w['C7'] ?? 0), 6), round((float) ($w['C8'] ?? 0), 6), round((float) ($w['C9'] ?? 0), 6),
                    round((float) $r->cr, 6),
                    $r->is_consistent ? 'true' : 'false',
                    $r->data_status,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function compare(Request $request): View
    {
        if ($request->filled('ids')) {
            $rawIds = explode(',', (string) $request->query('ids'));
            $ids = \array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds)))), 0, 4);
            $request->session()->put('compare_ids', $ids);
        } else {
            $ids = (array) $request->session()->get('compare_ids', [326, 240, 499]);
        }

        /** @var EloquentCollection<int, Laptop> $rawCompared */
        $rawCompared = Laptop::query()->whereIn('id', $ids)->get();
        $laptops = $rawCompared->sortBy(fn (Laptop $l) => array_search($l->id, $ids, true))->values();
        $criteria = $this->getOrderedCriteria();
        $allLaptopsList = Laptop::query()->select('id', 'brand', 'name', 'price_idr')->orderBy('brand')->orderBy('price_idr')->get();

        $winners = [];
        if ($laptops->count() >= 2) {
            foreach ($criteria as $c) {
                $col = $c->column_name;
                $vals = $laptops->pluck($col)->map(fn ($v) => (float) $v)->all();
                $winners[$c->code] = $c->type === 'benefit' ? max($vals) : min($vals);
            }
        }

        return view('spk.compare', compact('laptops', 'criteria', 'winners', 'ids', 'allLaptopsList'));
    }

    public function toggleCompare(Request $request): RedirectResponse
    {
        $id = (int) $request->input('laptop_id');
        $ids = (array) $request->session()->get('compare_ids', [326, 240, 499]);

        if (\in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
        } else {
            if (\count($ids) >= 4) {
                array_shift($ids);
            }
            $ids[] = $id;
        }

        $request->session()->put('compare_ids', $ids);

        return back()->with('status', 'Daftar perbandingan diperbarui (' . \count($ids) . ' laptop).');
    }

    public function history(): View
    {
        if (DecisionHistory::query()->count() === 0) {
            $student = PresetProfile::query()->where('slug', 'student')->first();
            if ($student instanceof PresetProfile) {
                /** @var EloquentCollection<int, Laptop> $cands */
                $cands = Laptop::query()->orderBy('id')->get();
                $res = $this->topsisService->rank($cands, $student->weights);
                $top10 = \array_slice($res['ranking'], 0, 10);
                DecisionHistory::query()->create([
                    'user_id' => Auth::id(),
                    'profile_slug' => 'student',
                    'mode' => 'preset',
                    'pairwise_matrix' => $student->pairwise_matrix,
                    'weights' => $student->weights,
                    'lambda_max' => $student->lambda_max,
                    'ci' => $student->ci,
                    'cr' => $student->cr,
                    'is_consistent' => true,
                    'filters' => ['max_budget_m' => 60, 'brand' => '', 'type_name' => ''],
                    'top_results' => $top10,
                    'total_candidates' => $cands->count(),
                ]);
            }
        }

        $histories = DecisionHistory::with('user')->latest()->paginate(10);
        $criteria = $this->getOrderedCriteria();

        return view('spk.history', compact('histories', 'criteria'));
    }

    public function exportHistoryCsv(DecisionHistory $history): StreamedResponse
    {
        $filename = "lappick_decision_{$history->id}_{$history->profile_slug}.csv";

        return response()->streamDownload(function () use ($history) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, [
                'Rank', 'ID', 'Brand', 'Laptop Name', 'Category',
                'Price (IDR)', 'RAM (GB)', 'Effective Storage (GB)',
                'CPU Ranking', 'GPU Benchmark', 'Battery (h)',
                'Weight (kg)', 'User Rating', 'Refresh Rate (Hz)',
                'D+', 'D-', 'TOPSIS Score (Ci)', 'Match (%)',
            ]);
            foreach ($history->top_results as $r) {
                fputcsv($out, [
                    $r['rank'] ?? '',
                    $r['id'] ?? '',
                    $r['brand'] ?? '',
                    $r['name'] ?? '',
                    $r['type_name'] ?? '',
                    $r['price_idr'] ?? '',
                    $r['ram_gb'] ?? '',
                    $r['storage_effective_gb'] ?? '',
                    $r['cpu_ranking'] ?? '',
                    $r['gpu_benchmark'] ?? '',
                    $r['battery_hours'] ?? '',
                    $r['weight_kg'] ?? '',
                    $r['user_rating'] ?? '',
                    $r['refresh_rate_hz'] ?? '',
                    $r['d_plus'] ?? '',
                    $r['d_minus'] ?? '',
                    $r['topsis_score'] ?? '',
                    $r['match_pct'] ?? '',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Retrieve the 9 decision criteria ordered by canonical sort_order.
     *
     * @return EloquentCollection<int, Criterion>
     */
    private function getOrderedCriteria(): EloquentCollection
    {
        /** @var EloquentCollection<int, Criterion> $criteria */
        $criteria = Criterion::query()->orderBy('sort_order')->get();

        return $criteria;
    }

    /**
     * Resolve Stage 1 AHP weights, CR metrics, and Group AHP aggregation (AIP / AIJ).
     *
     * @param  array<int|string, mixed>  $saatyScores
     * @param  EloquentCollection<int, AhpRespondent>  $personaRespondents
     * @return array<string, mixed>
     */
    private function resolveAhpStage(
        Request $request,
        string $mode,
        string $aggMethod,
        PresetProfile $activePreset,
        array $saatyScores,
        EloquentCollection $personaRespondents,
    ): array {
        if ($mode === 'group_ahp' && $personaRespondents->count() > 0) {
            $matrices = [];
            foreach ($personaRespondents as $resp) {
                $matrices[] = $resp->pairwise_matrix;
            }
            $groupAhp = $this->ahpService->aggregateGroup($matrices);
            $aijRes = $groupAhp['aij']['ahp_result'];
            $k = (int) $groupAhp['used_respondents'];
            $pName = $activePreset->localizedName();

            if ($aggMethod === 'aij') {
                $ahpResult = $aijRes;
                $sourceLabel = app()->getLocale() === 'id'
                    ? "Group AHP — AIJ Geometric Mean ({$k} Responden {$pName}, CR Grup = " . number_format((float) $aijRes['cr'], 4) . ')'
                    : "Group AHP — AIJ Geometric Mean ({$k} {$pName} Respondents, Group CR = " . number_format((float) $aijRes['cr'], 4) . ')';
            } else {
                $ahpResult = [
                    'n' => $groupAhp['n'],
                    'weights_vec' => $groupAhp['aip']['weights_vec'],
                    'weights' => $groupAhp['aip']['weights'],
                    'col_sums' => $aijRes['col_sums'],
                    'normalized_matrix' => $aijRes['normalized_matrix'],
                    'Aw' => $aijRes['Aw'],
                    'lambda_vec' => $aijRes['lambda_vec'],
                    'lambda_max' => $aijRes['lambda_max'],
                    'ci' => $aijRes['ci'],
                    'ri' => $aijRes['ri'],
                    'cr' => $groupAhp['aip']['mean_individual_cr'],
                    'is_consistent' => $groupAhp['aip']['is_consistent'],
                    'inconsistent_pairs' => $aijRes['inconsistent_pairs'],
                ];
                $sourceLabel = app()->getLocale() === 'id'
                    ? "Group AHP — AIP Prioritas Individu ({$k} Responden {$pName}, Mean CR = " . number_format((float) $groupAhp['aip']['mean_individual_cr'], 4) . ')'
                    : "Group AHP — AIP Individual Priorities ({$k} {$pName} Respondents, Mean CR = " . number_format((float) $groupAhp['aip']['mean_individual_cr'], 4) . ')';
            }

            return [
                'pairwise_matrix' => $groupAhp['aij']['pairwise_matrix'],
                'ahp_result' => $ahpResult,
                'group_ahp' => $groupAhp,
                'source_label' => $sourceLabel,
            ];
        }

        $pairwiseMatrix = $this->resolvePairwiseMatrix($request, $mode, $activePreset, $saatyScores);
        $ahpResult = $this->ahpService->compute($pairwiseMatrix);
        $pName = $activePreset->localizedName();
        $sourceLabel = match ($mode) {
            'saaty_scores' => app()->getLocale() === 'id'
                ? 'AHP Kustom — Skala Kepentingan Saaty (1–9)'
                : 'Custom AHP — Saaty Importance Scale (1–9)',
            'custom_matrix' => app()->getLocale() === 'id'
                ? 'AHP Kustom — Matriks Perbandingan Berpasangan 9×9'
                : 'Custom AHP — 9×9 Pairwise Comparison Matrix',
            default => app()->getLocale() === 'id'
                ? "AHP Preset Tunggal ({$pName}, CR = " . number_format((float) $ahpResult['cr'], 4) . ')'
                : "Single AHP Preset ({$pName}, CR = " . number_format((float) $ahpResult['cr'], 4) . ')',
        };

        return [
            'pairwise_matrix' => $pairwiseMatrix,
            'ahp_result' => $ahpResult,
            'group_ahp' => null,
            'source_label' => $sourceLabel,
        ];
    }

    /**
     * Resolve the 9x9 pairwise matrix for preset, saaty_scores, or custom_matrix mode.
     *
     * @param  array<int|string, mixed>  $saatyScores
     * @return array<int, array<int, float>>
     */
    private function resolvePairwiseMatrix(Request $request, string $mode, PresetProfile $activePreset, array $saatyScores): array
    {
        if ($mode === 'saaty_scores') {
            $scoresVec = [];
            for ($i = 0; $i < 9; $i++) {
                $scoresVec[$i] = (float) ($saatyScores[$i] ?? 5);
            }

            return $this->ahpService->buildSaatyMatrixFromScores($scoresVec);
        }

        $rawMat = $request->input('matrix');
        if ($mode === 'custom_matrix' && \is_array($rawMat)) {
            $pairwiseMatrix = [];
            for ($i = 0; $i < 9; $i++) {
                $pairwiseMatrix[$i] = [];
                for ($j = 0; $j < 9; $j++) {
                    if ($i === $j) {
                        $pairwiseMatrix[$i][$j] = 1.0;
                    } elseif ($i < $j) {
                        $pairwiseMatrix[$i][$j] = max(0.111111, min(9.0, (float) ($rawMat[$i][$j] ?? 1.0)));
                    } else {
                        $upper = max(0.111111, min(9.0, (float) ($rawMat[$j][$i] ?? 1.0)));
                        $pairwiseMatrix[$i][$j] = 1.0 / $upper;
                    }
                }
            }

            return $pairwiseMatrix;
        }

        return $activePreset->pairwise_matrix;
    }

    /**
     * Apply Pre-TOPSIS hard filters to query qualifying Laptop alternatives.
     *
     * @return EloquentCollection<int, Laptop>
     */
    private function queryFilteredCandidates(
        float $maxBudgetM,
        string $filterBrand,
        string $filterType,
        int $minRam,
        int $minRr,
        bool $onlySsd,
    ): EloquentCollection {
        $candQuery = Laptop::query()->where('price_idr', '<=', (int) round($maxBudgetM * 1_000_000));
        if ($filterBrand !== '') {
            $candQuery->where('brand', $filterBrand);
        }
        if ($filterType !== '') {
            $candQuery->where('type_name', $filterType);
        }
        if ($minRam > 4) {
            $candQuery->where('ram_gb', '>=', $minRam);
        }
        if ($minRr > 60) {
            $candQuery->where('refresh_rate_hz', '>=', $minRr);
        }
        if ($onlySsd) {
            $candQuery->where('has_ssd', true);
        }

        /** @var EloquentCollection<int, Laptop> $candidates */
        $candidates = $candQuery->orderBy('id')->get();

        return $candidates;
    }

    /**
     * Build 0-100 normalized radar dataset for the Top-4 ranked laptops.
     *
     * @param  array<int, array<string, mixed>>  $ranking
     * @param  EloquentCollection<int, Criterion>  $criteria
     * @return array<int, array<string, mixed>>
     */
    private function buildTop4RadarData(array $ranking, EloquentCollection $criteria): array
    {
        $top4 = \array_slice($ranking, 0, 4);
        $colBounds = [];
        foreach ($criteria as $c) {
            $col = $c->column_name;
            $colBounds[$col] = [
                'min' => (float) Laptop::query()->min($col),
                'max' => (float) Laptop::query()->max($col),
                'type' => $c->type,
            ];
        }

        $radarData = [];
        foreach ($top4 as $row) {
            $normVals = [];
            foreach ($criteria as $c) {
                $col = $c->column_name;
                $b = $colBounds[$col];
                $v = (float) $row[$col];
                if ($b['max'] == $b['min']) {
                    $normVals[] = 100.0;
                } elseif ($b['type'] === 'benefit') {
                    $normVals[] = round(100.0 * ($v - $b['min']) / ($b['max'] - $b['min']), 1);
                } else {
                    $normVals[] = round(100.0 * ($b['max'] - $v) / ($b['max'] - $b['min']), 1);
                }
            }
            $radarData[] = [
                'label' => "#{$row['rank']} {$row['brand']} (ID {$row['id']})",
                'data' => $normVals,
            ];
        }

        return $radarData;
    }

    /**
     * Persist a DecisionHistory audit log entry with Top-10 TOPSIS results.
     *
     * @param  array<int, array<int, float>>  $pairwiseMatrix
     * @param  array<string, mixed>  $ahpResult
     * @param  array<string, mixed>  $topsisResult
     * @param  array<string, mixed>  $filters
     */
    private function recordDecisionHistory(
        string $mode,
        string $selectedSlug,
        array $pairwiseMatrix,
        array $ahpResult,
        array $topsisResult,
        array $filters,
        int $totalCandidates,
    ): void {
        $top10Clean = array_map(fn (array $r) => [
            'rank' => $r['rank'],
            'id' => $r['id'],
            'brand' => $r['brand'],
            'name' => $r['name'],
            'type_name' => $r['type_name'],
            'price_idr' => $r['price_idr'],
            'ram_gb' => $r['ram_gb'],
            'storage_effective_gb' => $r['storage_effective_gb'],
            'cpu_ranking' => $r['cpu_ranking'],
            'gpu_benchmark' => $r['gpu_benchmark'],
            'battery_hours' => $r['battery_hours'],
            'weight_kg' => $r['weight_kg'],
            'user_rating' => $r['user_rating'],
            'refresh_rate_hz' => $r['refresh_rate_hz'],
            'd_plus' => round($r['d_plus'], 6),
            'd_minus' => round($r['d_minus'], 6),
            'topsis_score' => round($r['topsis_score'], 6),
            'match_pct' => $r['match_pct'],
        ], \array_slice($topsisResult['ranking'], 0, 10));

        DecisionHistory::query()->create([
            'user_id' => Auth::id(),
            'profile_slug' => ($mode === 'preset' || str_starts_with($mode, 'group_ahp')) ? $selectedSlug : 'custom',
            'mode' => $mode,
            'pairwise_matrix' => $pairwiseMatrix,
            'weights' => $ahpResult['weights'],
            'lambda_max' => $ahpResult['lambda_max'],
            'ci' => $ahpResult['ci'],
            'cr' => $ahpResult['cr'],
            'is_consistent' => $ahpResult['is_consistent'],
            'filters' => $filters,
            'top_results' => $top10Clean,
            'total_candidates' => $totalCandidates,
        ]);
    }
}
