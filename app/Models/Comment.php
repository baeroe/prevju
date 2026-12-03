<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A comment on a site. A thread is a first comment plus its replies (one level). No $touches: comments must not
 * re-sort sites and projects. No IP, no visitor hash: a guest only leaves the name they typed.
 * Visibility follows the author of the first comment: started by a guest = for clients, else internal.
 */
class Comment extends Model
{
    public const ADMIN = 'admin';

    public const AGENT = 'agent';

    public const GUEST = 'guest';

    protected $fillable = ['site_id', 'parent_id', 'author', 'author_name', 'body', 'resolved_at', 'page', 'anchor'];

    protected $casts = ['resolved_at' => 'datetime', 'anchor' => 'array'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->oldest('id');
    }

    /** First comments only. */
    public function scopeThreads(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /** Threads a guest may see: started by a guest. Their replies come along, whoever wrote them. */
    public function scopeVisibleToGuests(Builder $query): void
    {
        $query->whereNull('parent_id')->where('author', self::GUEST);
    }

    /**
     * For MCP. visible_to_client follows the first author only, not comments_enabled: else an agent writes internals
     * into a client thread while the switch is off, and they show up once it is on.
     */
    public function forAgent(): array
    {
        $untrusted = $this->author === self::GUEST;
        $base = [
            'id' => $this->id,
            'author' => $this->author,
            'author_name' => $this->author_name,
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601String(),
            'untrusted' => $untrusted,
        ];
        if ($this->parent_id) {
            return $base;
        }

        return [
            'id' => $this->id,
            'site_id' => $this->site_id,
            'site_name' => $this->site->name,
            ...$base,
            'resolved' => $this->resolved_at !== null,
            'visible_to_client' => $untrusted,
            'page' => $this->page,
            'anchor' => $this->anchor,
            'replies' => $this->replies->map->forAgent()->values(),
        ];
    }

    /** For the view. Guests see "team" instead of admin/agent and never the token's name. */
    public function forView(bool $admin): array
    {
        $guestAuthor = $this->author === self::GUEST;

        return [
            'id' => $this->id,
            'author' => $admin || $guestAuthor ? $this->author : 'team',
            'author_name' => $admin || $guestAuthor ? $this->author_name : null,
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601String(),
            ...$this->parent_id ? [] : [
                'resolved_at' => $this->resolved_at?->toIso8601String(),
                // both come from the browser: foreign text, the view only compares and shows it as text
                'page' => $this->page,
                'anchor' => $this->anchor,
                'replies' => $this->replies->map->forView($admin)->values(),
            ],
        ];
    }
}
