import { router } from '@inertiajs/react';
import { Check, MapPin, RotateCcw, Trash2, X } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Tooltip } from '@/components/ui/tooltip';
import type { Anchor } from '@/lib/anchor';
import { deleteWithUndo, useIsHidden } from '@/lib/delete-with-undo';
import { dateTime, timeAgo } from '@/lib/format';
import { path, t } from '@/lib/i18n';
import { xsrfToken } from '@/lib/upload';
import { cn } from '@/lib/utils';
import type { Comment, CommentThread } from '@/types';

type Props = {
    comments: CommentThread[];
    /** logged-in admin: sees every thread, resolves and deletes */
    admin: boolean;
    /** clients may comment on this site; off hides their threads from them */
    enabled: boolean;
    url: string;
    onClose: () => void;
    /** stays mounted while closed, so a started text survives marking on a phone */
    hidden: boolean;
    /** the draft's current page, stored with a new comment; null on a foreign page */
    page: string | null;
    /** the place marked for the next comment */
    place: Anchor | null;
    onClearPlace: () => void;
    selected: number | null;
    /** threads whose place can't be found on the current page */
    missing: number[];
    /** open the thread's page in the draft and scroll to its place */
    onShow: (thread: CommentThread) => void;
};

const NAME_KEY = 'prevju.comment_name';

/** Comments next to the draft: open threads first, resolved ones folded away. Text is only ever rendered as React text. */
export function CommentPanel({ comments, admin, enabled, url, onClose, hidden, page, place, onClearPlace, selected, missing, onShow }: Props) {
    // the guest's name lives in this browser only, prevju keeps no account for it
    const [name, setName] = useState(() => localStorage.getItem(NAME_KEY) ?? '');
    const open = comments.filter((c) => !c.resolved_at);
    const resolved = comments.filter((c) => c.resolved_at);
    const send = async (body: string, parentId?: number) => {
        if (!admin) localStorage.setItem(NAME_KEY, name.trim());
        // page and place belong to the first comment only
        const where = parentId ? {} : { page, anchor: place };
        const failed = await post(url, { body, parent_id: parentId ?? null, author_name: admin ? null : name, ...where });
        if (!failed && !parentId) onClearPlace();
        return failed;
    };
    const ctx = { admin, enabled, send, nameMissing: !admin && !name.trim(), selected, missing, onShow };

    return (
        <aside
            hidden={hidden}
            aria-label={t('comments.title')}
            className="absolute inset-x-0 top-12 bottom-0 z-10 flex flex-col border-t bg-sheet sm:static sm:w-80 sm:shrink-0 sm:border-t-0 sm:border-l lg:w-96"
        >
            <div className="flex h-12 shrink-0 items-center justify-between border-b pr-1 pl-4">
                <h2 className="font-medium">{t('comments.title')}</h2>
                <Tooltip label={t('comments.close')}>
                    <Button variant="ghost" size="icon-sm" aria-label={t('comments.close')} onClick={onClose}>
                        <X />
                    </Button>
                </Tooltip>
            </div>

            <div className="grid min-h-0 flex-1 content-start gap-6 overflow-y-auto p-4">
                <div className="grid gap-2">
                    {!admin && (
                        <Input
                            aria-label={t('comments.your_name')}
                            placeholder={t('comments.your_name')}
                            value={name}
                            maxLength={80}
                            autoComplete="name"
                            onChange={(e) => setName(e.target.value)}
                        />
                    )}
                    {place && (
                        <p className="flex items-center gap-2 border px-2 py-1 text-sm">
                            <MapPin className="size-4 shrink-0 text-ink-muted" aria-hidden />
                            <span className="sr-only">{t('comments.marked_place')}</span>
                            <PlaceLabel anchor={place} />
                            <Tooltip label={t('comments.place_remove')}>
                                <Button variant="ghost" size="icon-sm" className="-my-1 -mr-2 ml-auto" aria-label={t('comments.place_remove')} onClick={onClearPlace}>
                                    <X />
                                </Button>
                            </Tooltip>
                        </p>
                    )}
                    <CommentForm ctx={ctx} placeholder={t('comments.new')} hint={admin ? t('comments.hint_internal') : t('comments.hint_guest')} />
                </div>

                {comments.length === 0 && <p className="text-sm text-ink-muted">{t('comments.empty')}</p>}
                {open.map((c) => (
                    <Thread key={c.id} thread={c} ctx={ctx} />
                ))}
                {resolved.length > 0 && (
                    <details className="grid gap-6">
                        <summary className="cursor-pointer text-sm text-ink-muted hover:text-ink">{t('comments.resolved_count', { count: resolved.length })}</summary>
                        <div className="mt-4 grid gap-6">
                            {resolved.map((c) => (
                                <Thread key={c.id} thread={c} ctx={ctx} />
                            ))}
                        </div>
                    </details>
                )}
            </div>
        </aside>
    );
}

type Ctx = {
    admin: boolean;
    enabled: boolean;
    nameMissing: boolean;
    send: (body: string, parentId?: number) => Promise<string | null>;
    selected: number | null;
    missing: number[];
    onShow: (thread: CommentThread) => void;
};

/** The element's text, or its tag when it has none (an image): foreign text, rendered as text only. */
function PlaceLabel({ anchor }: { anchor: Anchor }) {
    return anchor.text ? <span className="min-w-0 truncate">{anchor.text}</span> : <span className="min-w-0 truncate font-mono text-xs">{anchor.html}</span>;
}

function Thread({ thread, ctx }: { thread: CommentThread; ctx: Ctx }) {
    const article = useRef<HTMLElement>(null);
    const selected = ctx.selected === thread.id;
    // a click on a pin selects the thread; bring it into the panel's view
    useEffect(() => {
        if (selected) article.current?.scrollIntoView({ block: 'nearest' });
    }, [selected]);
    if (useIsHidden(`comment:${thread.id}`)) return null;
    const forClients = thread.author === 'guest';
    const resolved = !!thread.resolved_at;
    // what an admin writes here reaches the client exactly when the thread was started by one
    const visibility = forClients ? (ctx.enabled ? t('comments.for_clients') : t('comments.for_clients_hidden')) : t('comments.internal');

    return (
        <article
            ref={article}
            className={cn('-mx-4 grid gap-3 border-t px-4 pt-4', selected && 'bg-paper pb-4')}
            aria-label={`#${thread.id}`}
            aria-current={selected || undefined}
            // the mouse way; the place button below is the keyboard way
            onClick={(e) => (e.target as HTMLElement).closest('button, a, textarea, input, form') || ctx.onShow(thread)}
        >
            {ctx.admin && (
                <div className="flex items-center justify-between gap-2">
                    <p className="text-xs text-ink-muted">{visibility}</p>
                    <div className="-my-1 -mr-2 flex">
                        <Tooltip label={resolved ? t('comments.reopen') : t('comments.resolve')}>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label={resolved ? t('comments.reopen') : t('comments.resolve')}
                                onClick={() => router.patch(path(`/comments/${thread.id}`), { resolved: !resolved }, { preserveScroll: true, preserveState: true })}
                            >
                                {resolved ? <RotateCcw /> : <Check />}
                            </Button>
                        </Tooltip>
                        <DeleteButton comment={thread} />
                    </div>
                </div>
            )}
            <CommentBody comment={thread} />
            {thread.anchor && (
                <div className="grid gap-1">
                    <button
                        type="button"
                        className="flex min-w-0 cursor-pointer items-center gap-2 text-left text-sm text-ink-muted hover:text-ink"
                        aria-label={t('comments.show_place', { id: thread.id })}
                        onClick={() => ctx.onShow(thread)}
                    >
                        <MapPin className="size-4 shrink-0" aria-hidden />
                        <PlaceLabel anchor={thread.anchor} />
                    </button>
                    {ctx.missing.includes(thread.id) && <p className="text-xs text-ink-muted">{t('comments.place_missing')}</p>}
                </div>
            )}
            {thread.replies.length > 0 && (
                <ul className="grid gap-3 border-l pl-3">
                    {thread.replies.map((r) => (
                        <Reply key={r.id} reply={r} admin={ctx.admin} />
                    ))}
                </ul>
            )}
            <CommentForm
                ctx={ctx}
                parentId={thread.id}
                placeholder={t('comments.reply')}
                // only where the audience differs from the form on top
                hint={ctx.admin && forClients ? visibility : undefined}
            />
        </article>
    );
}

function Reply({ reply, admin }: { reply: Comment; admin: boolean }) {
    if (useIsHidden(`comment:${reply.id}`)) return null;

    return (
        <li className="grid gap-1">
            <CommentBody comment={reply} action={admin && <DeleteButton comment={reply} />} />
        </li>
    );
}

function CommentBody({ comment, action }: { comment: Comment; action?: ReactNode }) {
    return (
        <div className="grid gap-1">
            <p className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                <span className="font-mono text-xs text-ink-muted">#{comment.id}</span>
                {comment.author_name && <span className="min-w-0 truncate font-medium">{comment.author_name}</span>}
                {/* the role sits apart from the name, so nobody becomes "Team" by typing it as their name */}
                <span className="border px-1 text-xs text-ink-muted">{t(`comments.role_${comment.author}`)}</span>
                <time dateTime={comment.created_at} title={dateTime(comment.created_at)} className="text-xs text-ink-muted">
                    {timeAgo(comment.created_at)}
                </time>
                {action && <span className="-my-1 ml-auto">{action}</span>}
            </p>
            <p className="text-sm break-words whitespace-pre-wrap">{comment.body}</p>
        </div>
    );
}

function DeleteButton({ comment }: { comment: Comment }) {
    return (
        <Tooltip label={t('comments.delete')}>
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label={t('comments.delete_id', { id: comment.id })}
                className="text-ink-muted hover:text-danger"
                onClick={() => deleteWithUndo({ key: `comment:${comment.id}`, url: path(`/comments/${comment.id}`), message: t('comments.deleted', { id: comment.id }) })}
            >
                <Trash2 />
            </Button>
        </Tooltip>
    );
}

/** The text stays in the field until the server took it; a failure says what to do. */
function CommentForm({ ctx, parentId, placeholder, hint }: { ctx: Ctx; parentId?: number; placeholder: string; hint?: string }) {
    const [body, setBody] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [sending, setSending] = useState(false);
    const id = `comment-form-${parentId ?? 'new'}`;

    return (
        <form
            className="grid gap-2"
            onSubmit={async (e) => {
                e.preventDefault();
                if (ctx.nameMissing) return setError(t('comments.error_name'));
                setSending(true);
                const failed = await ctx.send(body, parentId);
                setSending(false);
                setError(failed);
                if (!failed) setBody('');
            }}
        >
            <textarea
                id={id}
                aria-label={placeholder}
                aria-describedby={hint || error ? `${id}-hint` : undefined}
                placeholder={placeholder}
                value={body}
                required
                maxLength={5000}
                rows={parentId ? 1 : 3}
                onChange={(e) => setBody(e.target.value)}
                className="w-full min-w-0 resize-y border border-hairline bg-sheet px-3 py-2 text-base text-ink placeholder:text-ink-muted hover:border-ink-muted focus-visible:border-ink focus-visible:outline-none md:text-sm"
            />
            <div className="flex items-start justify-between gap-3">
                <p id={`${id}-hint`} className={error ? 'text-sm text-danger' : 'text-xs text-ink-muted'} role={error ? 'alert' : undefined}>
                    {error ?? hint}
                </p>
                <Button type="submit" variant={parentId ? 'outline' : 'default'} size="sm" loading={sending}>
                    {parentId ? t('comments.send_reply') : t('comments.send')}
                </Button>
            </div>
        </form>
    );
}

/** fetch instead of an Inertia visit: errors come back here, so the text stays in the field. Returns the error to show, or null. */
async function post(url: string, data: Record<string, unknown>): Promise<string | null> {
    let res: Response;
    try {
        res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data),
        });
    } catch {
        return t('comments.error_network');
    }
    if (res.ok) {
        router.reload({ only: ['comments'] });
        return null;
    }
    if (res.status === 422) {
        const json = await res.json().catch(() => null);
        return (Object.values(json?.errors ?? {}) as string[][])[0]?.[0] ?? t('comments.error_network');
    }
    if (res.status === 419) return t('comments.error_expired');
    if (res.status === 429) return t('comments.error_throttled');
    if (res.status === 403 || res.status === 401) return t('comments.error_forbidden');
    return t('comments.error_network');
}
