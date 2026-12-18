<?php

namespace App\Http\Controllers;

use App\Modules\Dashboards\DashboardPreferences;
use App\Modules\Dashboards\TemplateRegistry;
use App\Modules\Demo\DashboardPreview;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $source = $request->query('return', []);
        $filters = $this->filters(is_array($source) ? $source : []);
        $backUrl = route('dashboard.templates.index', $filters);
        $preview = $request->boolean('preview');
        $data = DashboardPreview::forSlug($slug, $user->id);

        return view('admin.dashboard-preview', compact('template', 'data', 'preview', 'backUrl'));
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
