<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Site;
use App\Support\VisitRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * prevju's view around a draft: a bar on top, the draft in an iframe (same origin, no sandbox).
 * The view itself is no visit, the draft in the iframe is counted by SiteController.
 */
class ReviewController extends Controller
{
    /** /view/{slug}: one site. Only the logged-in admin can switch to the other sites of its project. */
    public function site(Request $request, string $slug)
    {
        $site = Site::where('slug', $slug)->firstOrFail();
        VisitRecorder::rememberReferrer($request);

        if (! $site->isOpenFor($request)) {
            return $this->sitePassword($site);
        }

        $others = $request->user() && $site->project
            ? $site->project->sites->map(fn (Site $other) => [$other, $other->reviewUrl()])
            : null;

        return $this->render($request, $site, $others, project: null, login: url("/view/{$site->slug}/login"));
    }

    /** /project/{slug}/{site}: a site in its project, with the switcher; the secret project slug is in the address. */
    public function project(Request $request, string $slug, string $siteSlug)
    {
        $project = Project::where('slug', $slug)->firstOrFail();
        $site = $project->sites()->where('slug', $siteSlug)->firstOrFail()->setRelation('project', $project);
        VisitRecorder::rememberReferrer($request);

        if (! $project->isOpenFor($request)) {
            return response()->view('site-password', [
                'name' => $project->name,
                'action' => route('project.unlock', $project->slug),
                'intro' => __('client.intro_project'),
                'button' => __('client.open_project'),
            ], 401);
        }
        if (! $site->isOpenFor($request)) {
            return $this->sitePassword($site);
        }

        $others = $project->sites->map(fn (Site $other) => [$other, url("/project/{$project->slug}/{$other->slug}")]);

        return $this->render($request, $site, $others, $project, login: url("/project/{$project->slug}/{$site->slug}/login"));
    }

    private function sitePassword(Site $site)
    {
        return response()->view('site-password', [
            'name' => $site->name,
            'action' => route('site.unlock', $site->slug),
            'intro' => __('client.intro_site'),
            'button' => __('client.open_site'),
        ], 401);
    }

    /** @param ?Collection<int, array{Site, string}> $others sites to switch to with their view URL; null: no switcher */
    private function render(Request $request, Site $site, $others, ?Project $project, string $login)
    {
        $summary = $site->summary();
        $admin = (bool) $request->user();

        return Inertia::render('review', [
            'site' => [
                'name' => $site->name,
                'url' => $summary['url'],
                'has_html' => $summary['has_html'],
                'file_count' => $summary['file_count'],
            ],
            'project' => $project ? ['name' => $project->name, 'url' => $project->url()] : null,
            // newest first like the project page; sites without HTML would only show an empty frame
            'sites' => $others
                ?->filter(fn (array $pair) => $pair[0]->id === $site->id || $pair[0]->summary()['has_html'])
                ->map(fn (array $pair) => ['name' => $pair[0]->name, 'url' => $pair[1], 'current' => $pair[0]->id === $site->id])
                ->values(),
            'admin_url' => $admin ? route('sites.show', $site) : null,
            'login_url' => $admin ? null : $login,
            'comments' => $this->comments($site, $admin),
            'comments_enabled' => $summary['comments_enabled'],
            'comment_url' => route('comments.store', $site->slug),
        ]);
    }

    /** Admins: every thread. Guests: only threads started by guests, and only while the site lets clients comment; else null, no panel. */
    private function comments(Site $site, bool $admin): ?array
    {
        if (! $admin && ! $site->comments_enabled) {
            return null;
        }

        return $site->comments()->when($admin, fn ($q) => $q->threads(), fn ($q) => $q->visibleToGuests())
            ->with('replies')->latest('id')->get()
            ->map->forView($admin)->all();
    }
}
