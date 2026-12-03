<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Writing from the view (admin or guest), resolving and deleting in the admin. */
class CommentController extends Controller
{
    /** POST /view/{slug}/comments. JSON 204, the view reloads its comments itself and keeps the text on errors. */
    public function store(Request $request, string $slug)
    {
        $site = Site::where('slug', $slug)->firstOrFail();
        $admin = (bool) $request->user();
        abort_unless($site->isOpenFor($request) && ($admin || $site->comments_enabled), 403);

        $data = $request->validate([
            'body' => 'required|string|max:5000',
            'author_name' => $admin ? 'nullable' : 'required|string|max:80',
            // only a thread of this site the writer can see; else guests could reply into internal threads by guessing ids
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where(function ($q) use ($site, $admin) {
                $q->where('site_id', $site->id)->whereNull('parent_id');
                if (! $admin) {
                    $q->where('author', Comment::GUEST);
                }
            })],
            // first comments only: the page that was open ("./" for the start page, never empty) and the marked element
            'page' => 'nullable|string|max:1024',
            'anchor' => 'nullable|array',
            'anchor.selector' => 'required_with:anchor|string|max:1000',
            'anchor.html' => 'required_with:anchor|string|max:300',
            'anchor.text' => 'nullable|string|max:120',
            'anchor.x' => 'required_with:anchor|numeric|between:0,1',
            'anchor.y' => 'required_with:anchor|numeric|between:0,1',
            'anchor.viewport' => 'required_with:anchor|integer|between:1,100000',
        ]);
        $thread = empty($data['parent_id']);
        // only the validated keys: whatever else the browser sends is dropped
        $anchor = $thread && ! empty($data['anchor']) ? [
            'selector' => $data['anchor']['selector'],
            'html' => $data['anchor']['html'],
            'text' => $data['anchor']['text'] ?? '',
            'x' => (float) $data['anchor']['x'],
            'y' => (float) $data['anchor']['y'],
            'viewport' => (int) $data['anchor']['viewport'],
        ] : null;

        $comment = $site->comments()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'author' => $admin ? Comment::ADMIN : Comment::GUEST,
            'author_name' => $admin ? null : $data['author_name'],
            'body' => $data['body'],
            'page' => $thread ? ($data['page'] ?? null) : null,
            'anchor' => $anchor,
        ]);
        // a reply from the browser reopens a resolved thread
        if ($comment->parent_id) {
            Comment::whereKey($comment->parent_id)->update(['resolved_at' => null]);
        }

        return response()->noContent();
    }

    /** PATCH /{locale}/comments/{comment}: resolve or reopen a thread. */
    public function update(Request $request, Comment $comment)
    {
        abort_if($comment->parent_id, 404);
        $comment->update(['resolved_at' => $request->validate(['resolved' => 'required|boolean'])['resolved'] ? now() : null]);

        return back();
    }

    /** DELETE /{locale}/comments/{comment}: a thread with its replies, or a single reply. */
    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back();
    }
}
