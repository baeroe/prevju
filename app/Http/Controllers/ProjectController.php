<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Site;
use App\Models\Visit;
use App\Support\VisitRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

/** The client's page for a project: all its sites, newest change first. */
class ProjectController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $project = Project::where('slug', $slug)->firstOrFail();

        if (! $project->isOpenFor($request)) {
            return response()->view('site-password', [
                'name' => $project->name,
                'action' => route('project.unlock', $project->slug),
                'intro' => __('client.intro_project'),
                'button' => __('client.open_project'),
            ], 401);
        }

        VisitRecorder::record($request, Visit::VIEW, project: $project);

        return Inertia::render('projects/public', [
            'project' => ['name' => $project->name],
            'sites' => $project->sites
                ->map(fn (Site $site) => [
                    ...$site->summary(),
                    // the card opens the view with the switcher; review_url (/view/…) would hide the other sites
                    'view_url' => url("/project/{$project->slug}/{$site->slug}"),
                    // the signed preview URL skips the site password: only for sites this viewer may open anyway
                    'preview_url' => $site->setRelation('project', $project)->isOpenFor($request) ? $site->previewUrl() : null,
                ])
                // a freshly created version without files would only link to a 404
                ->filter(fn (array $site) => $site['has_html'])
                ->values(),
        ]);
    }

    public function unlock(Request $request, string $slug)
    {
        $project = Project::where('slug', $slug)->firstOrFail();

        if (! Hash::check($request->input('password', ''), $project->password)) {
            VisitRecorder::record($request, Visit::UNLOCK_FAILED, project: $project);

            return back()->withErrors(['password' => __('password.wrong')]);
        }

        $request->session()->put("project.{$project->id}", true);
        VisitRecorder::record($request, Visit::UNLOCK, project: $project);

        // back to the page that asked for the password (the view, a subpage). Only the Referer: the session's last URL may be any asset
        return redirect()->away($this->withinApp($request->headers->get('referer'), $project->url()));
    }
}
