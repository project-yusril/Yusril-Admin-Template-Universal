<?php

namespace App\Http\Controllers;

use App\Modules\Dashboards\CustomDashboard;
use App\Modules\Dashboards\CustomLayoutStore;
use App\Modules\Dashboards\DashboardPreferences;
use App\Modules\Dashboards\TemplateRegistry;
use App\Modules\Demo\AcademicPreview;
use App\Modules\Demo\DashboardPreview;
use App\Modules\Demo\DeepLearningPreview;
use App\Modules\Demo\RagSourceSearch;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class DashboardTemplateController extends Controller
{
    public function __construct(private TemplateRegistry $registry, private DashboardPreferences $preferences) {}

    public function overview(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $default = $this->preferences->defaultFor($user);
        $available = $this->registry->available($user);

        if ($available->has($default)) {
            return to_route('dashboards.show', ['slug' => $default]);
        }

        if ($default === 'gallery' && $available->isNotEmpty()) {
            return to_route('dashboard.templates.index');
        }

        return view('admin.overview');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $available = $this->registry->available($user);
        $filters = $this->filters($request->query());
        $favorites = DB::table('user_favorites')->where('user_id', $user->id)
            ->whereIn('resource_key', $available->keys())->pluck('resource_key')->all();

        $matches = $available->filter(function (array $template) use ($filters, $favorites): bool {
            return (! $filters['favorites'] || in_array($template['slug'], $favorites, true))
                && ($filters['q'] === '' || Str::contains(implode(' ', [$template['name'], $template['description'], ...$template['tags']]), $filters['q'], ignoreCase: true));
        });
        $categories = collect(config('dashboards.categories'))->map(fn (string $label, string $slug) => [
            'label' => __($label),
            'count' => $matches->where('category', $slug)->count(),
        ])->filter(fn (array $category, string $slug) => $available->contains('category', $slug))->all();

        $templates = $matches->when($filters['category'], fn ($items, $category) => $items->where('category', $category));
        $templates = match ($filters['sort']) {
            'name-asc' => $templates->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'name-desc' => $templates->sortByDesc('name', SORT_NATURAL | SORT_FLAG_CASE),
            default => $templates,
        };

        $implicitSelection = $filters['selected'] === null && $filters['category'] === null
            && $filters['q'] === '' && ! $filters['favorites'] && $templates->has('rag-llm');
        $selected = $templates->get($implicitSelection ? 'rag-llm' : $filters['selected']);
        if (! $selected && $filters['selected'] !== null) {
            $filters['selected'] = 'none';
        }

        $defaultDashboard = $available->get($this->preferences->defaultFor($user));
        $confirm = $selected !== null && ! $implicitSelection && $request->boolean('confirm');
        $allPages = $selected !== null && $request->boolean('pages');
        $templates = $templates->values();

        return view('admin.templates', compact('templates', 'categories', 'selected', 'favorites', 'filters', 'defaultDashboard', 'confirm', 'allPages', 'implicitSelection'));
    }

    public function favorite(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->registry->available($user)->has($slug), 404);
        $request->validate(['favorite' => ['required', 'boolean']]);

        if ($request->boolean('favorite')) {
            DB::table('user_favorites')->insertOrIgnore(['user_id' => $user->id, 'resource_key' => $slug]);
        } else {
            DB::table('user_favorites')->where('user_id', $user->id)->where('resource_key', $slug)->delete();
        }

        return to_route('dashboard.templates.index', $this->filters($request->query()))
            ->with('status', __('Favorites updated.'));
    }

    public function apply(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->registry->available($user)->has($slug), 404);
        $validated = $request->validate(['expected_default' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9-]+\z/']]);

        $review = [...$this->filters($request->query()), 'selected' => $slug, 'confirm' => 1];

        try {
            $applied = $this->preferences->apply($user, $slug, $validated['expected_default']);
        } catch (QueryException $exception) {
            report($exception);

            return to_route('dashboard.templates.index', $review)
                ->with('error', __('Your start page could not be saved. Review your current choice and try again.'));
        }

        if (! $applied) {
            return to_route('dashboard.templates.index', $review)
                ->with('error', __('Your start page changed in another tab. Review it again before applying.'));
        }

        return to_route('dashboards.show', ['slug' => $slug])->with('status', __('Your start page is ready.'));
    }

    public function show(Request $request, string $slug): View
    {
        $user = $request->user();
        $template = $this->registry->available($user)->get($slug);
        abort_unless($template, 404);

        $context = $this->previewContext($request);
        $backUrl = route('dashboard.templates.index', $context['return'] ?? $this->filters([]));
        $preview = $request->boolean('preview');
        $documentFilters = $ragParams = $ragSearch = [];
        try {
            if ($slug === 'rag-llm') {
                $ragParams = Validator::make($request->query(), $this->ragRules())->validate();
                $documentFilters = array_intersect_key($ragParams, array_flip(['document_q', 'document_status']));
                $query = trim($ragParams['source_q'] ?? '');
                $topK = (int) ($ragParams['top_k'] ?? 3);
                $ragSearch = ['query' => $query, 'topK' => $topK, 'results' => RagSourceSearch::search($user->id, $query, $topK)];
            }
            $data = match ($slug) {
                'deep-learning' => DeepLearningPreview::data($request->query()),
                'academic' => AcademicPreview::data($request->query()),
                'custom' => CustomDashboard::data($user),
                default => DashboardPreview::forSlug($slug, $user->id, $documentFilters),
            };
        } catch (ValidationException $exception) {
            $query = ['slug' => $slug, ...$context];
            $errorKeys = array_keys($exception->errors());
            if ($slug === 'rag-llm') {
                $query += Validator::make($request->query(), array_diff_key($this->ragRules(), $exception->errors()))->validated();
            }
            if ($slug === 'academic') {
                foreach (['semester', 'program'] as $key) {
                    $value = $request->query($key);
                    if (is_string($value) && ! array_key_exists($key, $exception->errors())) {
                        $query[$key] = $value;
                    }
                }
            }
            $target = match ($slug) {
                'rag-llm' => array_intersect(['source_q', 'top_k'], $errorKeys) ? '#source-search' : '#documents',
                'academic' => array_intersect(['semester', 'program'], $errorKeys) ? '#schedule' : '#schedule-check',
                default => '#runs',
            };
            throw $exception->redirectTo(route('dashboards.show', $query).$target);
        }

        return view('admin.dashboard-preview', compact('template', 'data', 'preview', 'backUrl', 'context', 'documentFilters', 'ragParams', 'ragSearch'));
    }

    public function ragSource(Request $request, string $document, string $version, string $ordinal): Response
    {
        $user = $request->user();
        abort_unless($this->registry->available($user)->has('rag-llm'), 404);
        $documentId = filter_var($document, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($documentId !== false && (int) $version <= 2147483647 && (int) $ordinal <= 2147483647, 404);

        $source = RagSourceSearch::source($user->id, $documentId, (int) $version, (int) $ordinal);
        abort_if($source === null, 404);

        $rules = $this->ragRules();
        $validator = Validator::make($request->query(), $rules);
        $validator->passes();
        $params = array_intersect_key($request->query(), array_diff_key($rules, $validator->errors()->toArray()));
        $backUrl = route('dashboards.show', ['slug' => 'rag-llm', ...$this->previewContext($request), ...$params]);

        return response()->view('admin.rag-source', compact('source', 'backUrl'), 200, ['Referrer-Policy' => 'no-referrer']);
    }

    public function saveCustomLayout(Request $request): JsonResponse|RedirectResponse|Response
    {
        $user = $request->user();
        $template = $this->registry->available($user)->get('custom');
        abort_unless($template, 404);
        $source = $request->input('return');
        $filters = $this->filters(is_array($source) ? $source : []);
        $context = is_array($source) && $source ? ['return' => $filters] : [];
        $destination = route('dashboards.show', ['slug' => 'custom', ...$context]);
        $data = CustomDashboard::data($user);

        try {
            $input = $request->validate([
                'expected_revision' => ['required', 'integer', 'min:0', 'max:'.(PHP_INT_MAX - 1)],
                'action' => ['required', 'string', Rule::in(['save', 'import', 'reset'])],
                'layout' => ['required_unless:action,reset', 'nullable', 'string', 'max:'.CustomDashboard::MAX_JSON],
                'confirm_reset' => ['accepted_if:action,reset'],
            ]);
            $layout = $input['action'] === 'reset'
                ? CustomDashboard::defaults($data['catalog'])
                : CustomDashboard::decode($input['layout']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $raw = $request->input('layout');
            $old = $request->input('action') === 'import' && is_string($raw) && strlen($raw) <= CustomDashboard::MAX_JSON
                ? ['action' => 'import', 'layout' => $raw] : [];

            return redirect($destination)->withErrors($exception->errors())->withInput($old);
        }

        foreach ($layout['widgets'] as $widget) {
            abort_unless(isset($data['catalog'][$widget['type']]), 403);
        }

        $saved = CustomLayoutStore::write($user->id, (int) $input['expected_revision'], $layout);
        if ($saved === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your layout changed in another tab.')], 409);
            }

            $data = CustomDashboard::data($user);
            $data['conflict'] = true;
            $data['submittedLayout'] = $input['action'] === 'reset' ? null : $layout;
            if ($input['action'] === 'reset' && ! empty($input['layout'])) {
                try {
                    $data['submittedLayout'] = CustomDashboard::decode($input['layout']);
                } catch (ValidationException) {
                    // An invalid draft is not needed to reset the saved layout.
                }
            }
            if ($data['submittedLayout'] !== null) {
                $data['submittedLayout']['widgets'] = array_values(array_filter(
                    $data['submittedLayout']['widgets'], fn (array $widget) => isset($data['catalog'][$widget['type']]),
                ));
            }
            $preview = false;
            $backUrl = route('dashboard.templates.index', $filters);

            return response()->view('admin.dashboard-preview', compact('template', 'data', 'preview', 'backUrl', 'context'), 409);
        }

        if ($request->expectsJson()) {
            return response()->json($saved);
        }

        return redirect($destination)->with('status', __('Layout saved.'))->with('custom_layout_saved', $saved['revision']);
    }

    private function previewContext(Request $request): array
    {
        $source = $request->query('return', []);

        return array_filter([
            'preview' => $request->boolean('preview') ? 1 : null,
            'return' => is_array($source) && $source ? $this->filters($source) : null,
        ]);
    }

    private function ragRules(): array
    {
        return [
            'document_q' => ['nullable', 'string', 'max:100', 'regex:/\A[^\x00]*\z/u'],
            'document_status' => ['nullable', 'string', Rule::in(DashboardPreview::DOCUMENT_STATUSES)],
            'source_q' => ['nullable', 'string', 'max:160', 'regex:/\A[^\x00]*\z/u'],
            'top_k' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    private function filters(array $query): array
    {
        $category = $query['category'] ?? null;
        $sort = $query['sort'] ?? null;
        $selected = $query['selected'] ?? null;

        return [
            'q' => is_string($query['q'] ?? null) ? Str::substr(trim($query['q']), 0, 100) : '',
            'category' => is_string($category) && array_key_exists($category, config('dashboards.categories')) ? $category : null,
            'sort' => in_array($sort, ['featured', 'name-asc', 'name-desc'], true) ? $sort : 'featured',
            'view' => ($query['view'] ?? null) === 'list' ? 'list' : 'grid',
            'favorites' => in_array($query['favorites'] ?? null, ['1', 1, true], true),
            'selected' => is_string($selected) && preg_match('/\A[a-z0-9-]{1,64}\z/', $selected) ? $selected : null,
        ];
    }
}
