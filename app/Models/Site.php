<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class Site extends Model
{
    protected $fillable = ['name', 'slug', 'password', 'project_id', 'comments_enabled'];

    protected $casts = ['comments_enabled' => 'boolean'];

    protected $hidden = ['password'];

    /** Every write touches the site, the site touches its project: both sort by last change. */
    protected $touches = ['project'];

    protected static function booted(): void
    {
        static::creating(fn (Site $site) => $site->slug ??= Str::lower(Str::random(10)));
        // a block, not an arrow fn: deleteDirectory() returns false without a folder, and false cancels the delete
        static::deleting(function (Site $site) {
            File::deleteDirectory($site->dir());
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Loads view_count, last_viewed_at and open_comment_count in the list query instead of three queries per site. */
    public function scopeWithVisitStats(Builder $query): void
    {
        $query->withCount(['visits as view_count' => fn ($q) => $q->views()])
            ->withMax(['visits as last_viewed_at' => fn ($q) => $q->views()], 'created_at')
            ->withCount(['comments as open_comment_count' => fn ($q) => $q->threads()->whereNull('resolved_at')]);
    }

    /** Open threads (first comments, not resolved): admin and API only, like the visit stats. */
    public function openCommentCount(): int
    {
        return array_key_exists('open_comment_count', $this->attributes)
            ? (int) $this->attributes['open_comment_count']
            : $this->comments()->threads()->whereNull('resolved_at')->count();
    }

    /** How often clients opened the site and when last; admin and API only, never on client pages. */
    public function visitStats(): array
    {
        $loaded = array_key_exists('view_count', $this->attributes);
        $last = $loaded ? $this->attributes['last_viewed_at'] : $this->visits()->views()->max('created_at');

        return [
            'view_count' => $loaded ? (int) $this->attributes['view_count'] : $this->visits()->views()->count(),
            'last_viewed_at' => $last ? Carbon::parse($last)->toIso8601String() : null,
        ];
    }

    /** Validation for create (all required fields) and update (only what is sent), shared by admin and API. */
    public static function rules(bool $creating = false): array
    {
        return [
            'name' => ($creating ? 'required' : 'sometimes|required').'|string|max:255',
            'password' => 'nullable|string|max:255',
            'clear_password' => 'boolean',
            'project_id' => 'sometimes|nullable|integer|exists:projects,id',
            'comments_enabled' => 'sometimes|boolean',
        ];
    }

    /** Apply validated rules() data: an empty password keeps the old one, project_id null takes the site out of its project. */
    public function applySettings(array $data): static
    {
        if (isset($data['name'])) {
            $this->name = $data['name'];
        }
        if (filled($data['password'] ?? null)) {
            $this->password = Hash::make($data['password']);
        } elseif ($data['clear_password'] ?? false) {
            $this->password = null;
        }
        if (array_key_exists('project_id', $data)) {
            $this->project_id = $data['project_id'];
        }
        if (array_key_exists('comments_enabled', $data)) {
            $this->comments_enabled = $data['comments_enabled'];
        }

        return $this;
    }

    /** Open without password, for the logged-in admin, after unlocking the site, or after unlocking its protected project. */
    public function isOpenFor(Request $request): bool
    {
        return ! $this->password
            || $request->user()
            || $request->session()->get("site.{$this->id}")
            || ($this->project?->password && $request->session()->get("project.{$this->project_id}"));
    }

    public function dir(): string
    {
        return Storage::disk('sites')->path($this->slug);
    }

    public function url(): string
    {
        return url("/s/{$this->slug}").'/';
    }

    /** prevju's view around the draft. Never the project's view: that would hand out the whole project with one site. */
    public function reviewUrl(): string
    {
        return url("/view/{$this->slug}");
    }

    /**
     * Password-free URL for the admin's sandboxed preview iframes (those send no session cookie).
     * Relative asset paths inherit the prefix; the signature changes with the password.
     */
    public function previewUrl(): string
    {
        return url("/p/{$this->previewSignature()}/{$this->slug}").'/';
    }

    public function previewSignature(): string
    {
        return substr(hash_hmac('sha256', $this->slug.'|'.$this->password, config('app.key')), 0, 20);
    }

    /** What admin UI and MCP clients get to see: never the password hash. */
    public function summary(): array
    {
        $files = $this->fileList();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url(),
            'review_url' => $this->reviewUrl(),
            'has_password' => filled($this->password),
            'project_id' => $this->project_id,
            'comments_enabled' => (bool) $this->comments_enabled,
            'file_count' => $files->count(),
            'has_html' => $files->contains(fn ($f) => str_ends_with($f, '.html')),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    /** summary() plus visit stats, open comments and the signed preview URL: admin only, the URL skips the password. */
    public function adminCard(): array
    {
        return [...$this->summary(), ...$this->visitStats(), 'open_comment_count' => $this->openCommentCount(), 'preview_url' => $this->previewUrl()];
    }

    /** Relative paths of all files on disk, e.g. "css/style.css". */
    public function fileList(): Collection
    {
        $dir = $this->dir();

        return collect(is_dir($dir) ? File::allFiles($dir) : [])
            ->map(fn ($f) => str_replace(DIRECTORY_SEPARATOR, '/', $f->getRelativePathname()))
            ->sort()
            ->values();
    }

    /** Store an upload at a relative path; zips are unpacked in place of being stored. */
    public function addFile(UploadedFile $file, string $path, bool $replace = false): void
    {
        $path = self::validPath($path);
        $this->writeInto(fn (string $dir) => $this->store($dir, $file->getRealPath(), $path), $replace);
    }

    /** @param array<string, string> $files relative path => text content */
    public function writeFiles(array $files, bool $replace = false): void
    {
        $clean = [];
        foreach ($files as $path => $content) {
            $clean[self::validPath($path)] = $content;
        }

        $this->writeInto(function (string $dir) use ($clean) {
            foreach ($clean as $path => $content) {
                File::ensureDirectoryExists(dirname("{$dir}/{$path}"));
                File::put("{$dir}/{$path}", $content);
            }
        }, $replace);
    }

    public function deleteFile(string $path): void
    {
        $path = self::cleanPath($path) ?? abort(404);
        File::delete($this->dir().'/'.$path);
        $this->touch();
    }

    public function clearFiles(): void
    {
        File::deleteDirectory($this->dir());
        $this->touch();
    }

    /** Relative path or a validation error (shown in the admin and passed on to MCP clients). */
    public static function validPath(string $path): string
    {
        return self::cleanPath($path) ?? throw ValidationException::withMessages(['path' => __('files.invalid_path', ['path' => $path])]);
    }

    /**
     * Run $write against the site dir. With $replace it writes into a staging dir that is swapped in
     * afterwards, so the live site is never empty or half replaced, and a failed write changes nothing.
     */
    private function writeInto(callable $write, bool $replace): void
    {
        if (! $replace) {
            $write($this->dir());
            $this->touch();

            return;
        }

        $staging = $this->dir().'.new-'.Str::random(8);
        File::ensureDirectoryExists($staging);
        try {
            $write($staging);
        } catch (\Throwable $e) {
            File::deleteDirectory($staging);
            throw $e;
        }

        $old = $this->dir().'.old-'.Str::random(8);
        if (is_dir($this->dir())) {
            rename($this->dir(), $old);
        }
        rename($staging, $this->dir());
        File::deleteDirectory($old);
        $this->touch();
    }

    private function store(string $dir, string $source, string $path): void
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'zip') {
            $this->extractZip($source, dirname($path) === '.' ? $dir : "{$dir}/".dirname($path));

            return;
        }

        File::ensureDirectoryExists(dirname("{$dir}/{$path}"));
        File::copy($source, "{$dir}/{$path}");
    }

    /** Unpack a zip into $into, dropping a single wrapping folder if present. */
    private function extractZip(string $zipPath, string $into): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw ValidationException::withMessages(['file' => __('files.zip_unreadable')]);
        }

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, '__MACOSX') || str_ends_with($name, '/') || self::cleanPath($name) === null) {
                continue;
            }
            $names[] = $name;
        }

        $prefix = self::commonFolder($names);

        foreach ($names as $name) {
            $target = "{$into}/".substr($name, strlen($prefix));
            File::ensureDirectoryExists(dirname($target));
            copy("zip://{$zipPath}#{$name}", $target);
        }

        $zip->close();
    }

    /** Normalized relative path, or null if it could escape the site dir. */
    private static function cleanPath(string $path): ?string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        $parts = explode('/', $path);

        if ($path === '' || array_intersect($parts, ['', '.', '..'])) {
            return null;
        }

        return $path;
    }

    private static function commonFolder(array $names): string
    {
        $tops = collect($names)->map(fn ($n) => str_contains($n, '/') ? strtok($n, '/').'/' : '')->unique();

        return $tops->count() === 1 && $tops->first() !== '' ? $tops->first() : '';
    }
}
