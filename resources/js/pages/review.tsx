import { Head } from '@inertiajs/react';
import { ArrowLeft, Check, ChevronsUpDown, Crosshair, ExternalLink, FileCode2, MessageSquare, Settings } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { CommentPanel } from '@/components/comment-panel';
import { DraftFrame, type DraftFrameHandle } from '@/components/draft-frame';
import { LocaleSwitch } from '@/components/locale-switch';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip } from '@/components/ui/tooltip';
import type { Anchor } from '@/lib/anchor';
import { t } from '@/lib/i18n';
import type { CommentThread } from '@/types';

type Props = {
    site: { name: string; url: string; has_html: boolean; file_count: number };
    project: { name: string; url: string } | null;
    /** other drafts to switch to, newest first; null: this viewer has no project access */
    sites: { name: string; url: string; current: boolean }[] | null;
    admin_url: string | null;
    login_url: string | null;
    /** null: no panel (a guest on a site without client comments) */
    comments: CommentThread[] | null;
    comments_enabled: boolean;
    comment_url: string;
};

/** The view around a draft: a bar on top, the draft below in an iframe on the same origin, without sandbox. */
export default function Review({ site, project, sites, admin_url, login_url, comments, comments_enabled, comment_url }: Props) {
    // fixed on mount: an Inertia reload must not reload the draft
    const [src] = useState(site.url);
    // beside the draft from sm up; on a phone it would cover the draft, so it starts closed there
    const wide = () => window.matchMedia('(min-width: 40rem)').matches;
    const [panel, setPanel] = useState(wide);
    const openCount = comments?.filter((c) => !c.resolved_at).length ?? 0;
    const frame = useRef<DraftFrameHandle>(null);
    const [page, setPage] = useState<string | null | undefined>(undefined);
    const [marking, setMarking] = useState(false);
    const [place, setPlace] = useState<Anchor | null>(null);
    const [selected, setSelected] = useState<number | null>(null);
    const [missing, setMissing] = useState<number[]>([]);
    // a foreign page in the frame (another site, the admin, another host) can't be marked
    useEffect(() => {
        if (page === null) setMarking(false);
    }, [page]);

    const startMarking = () => {
        setMarking(!marking);
        // on a phone the panel covers the draft; it stays mounted, so a started text survives
        if (!marking && !wide()) setPanel(false);
    };
    const marked = (anchor: Anchor) => {
        setPlace(anchor);
        setMarking(false);
        setPanel(true);
        requestAnimationFrame(() => document.getElementById('comment-form-new')?.focus());
    };
    const show = (thread: CommentThread) => {
        setSelected(thread.id);
        frame.current?.show(thread);
        if (!wide()) setPanel(false);
    };

    return (
        <div className="flex h-dvh flex-col">
            <Head title={site.name}>
                <meta name="robots" content="noindex" />
            </Head>

            <header className="flex h-12 shrink-0 items-center gap-1 border-b px-2 sm:gap-2 sm:px-4">
                {project && (
                    <a href={project.url} className="flex shrink-0 items-center gap-1.5 px-1.5 py-1 text-sm text-ink-muted hover:text-ink" aria-label={project.name}>
                        <ArrowLeft className="size-4" aria-hidden />
                        <span className="max-w-40 truncate max-sm:hidden">{project.name}</span>
                    </a>
                )}
                <h1 className="min-w-0 flex-1 font-medium">
                    {sites && sites.length > 1 ? <Switcher name={site.name} sites={sites} /> : <span className="block truncate px-1.5">{site.name}</span>}
                </h1>

                <Tooltip label={t('review.open_plain')}>
                    <Button variant="ghost" size="icon" aria-label={t('review.open_plain')} asChild>
                        <a href={site.url} target="_blank" rel="noreferrer">
                            <ExternalLink />
                        </a>
                    </Button>
                </Tooltip>
                {comments && site.has_html && (
                    <Tooltip label={page === null ? t('review.mark_foreign') : t('review.mark')}>
                        {/* a span keeps the tooltip working while the button is disabled */}
                        <span>
                            <Button variant={marking ? 'default' : 'ghost'} size="icon" aria-label={t('review.mark')} aria-pressed={marking} disabled={page === null} onClick={startMarking}>
                                <Crosshair />
                            </Button>
                        </span>
                    </Tooltip>
                )}
                {comments && (
                    <Tooltip label={t('comments.title')}>
                        <Button variant="ghost" size={openCount ? 'sm' : 'icon'} className="h-10" aria-label={t('comments.title')} aria-expanded={panel} onClick={() => setPanel(!panel)}>
                            <MessageSquare />
                            {openCount > 0 && <span className="font-mono text-xs">{openCount}</span>}
                        </Button>
                    </Tooltip>
                )}
                <LocaleSwitch />
                {admin_url && (
                    <Tooltip label={t('review.manage')}>
                        <Button variant="ghost" size="icon" aria-label={t('review.manage')} asChild>
                            <a href={admin_url}>
                                <Settings />
                            </a>
                        </Button>
                    </Tooltip>
                )}
                {login_url && (
                    <a href={login_url} className="shrink-0 px-1.5 py-1 text-sm text-ink-muted hover:text-ink">
                        {t('review.sign_in')}
                    </a>
                )}
            </header>

            <div className="relative flex min-h-0 flex-1">
            {site.has_html ? (
                <DraftFrame
                    ref={frame}
                    src={src}
                    title={site.name}
                    siteUrl={site.url}
                    threads={comments ?? []}
                    selected={selected}
                    marking={marking}
                    onMarked={marked}
                    onStopMarking={() => setMarking(false)}
                    onSelect={(id) => {
                        setSelected(id);
                        setPanel(true);
                    }}
                    onPage={setPage}
                    onMissing={setMissing}
                />
            ) : (
                <div className="grid flex-1 place-items-center content-center gap-2 text-sm text-ink-muted">
                    <FileCode2 className="size-5" aria-hidden />
                    {site.file_count ? t('site.no_html') : t('site.no_files')}
                </div>
            )}
            {comments && (
                <CommentPanel
                    hidden={!panel}
                    comments={comments}
                    admin={!!admin_url}
                    enabled={comments_enabled}
                    url={comment_url}
                    onClose={() => setPanel(false)}
                    page={page ?? null}
                    place={place}
                    onClearPlace={() => setPlace(null)}
                    selected={selected}
                    missing={missing}
                    onShow={show}
                />
            )}
            </div>
        </div>
    );
}

/** Plain links, no Inertia: the target may be a password page rendered by Blade. */
function Switcher({ name, sites }: { name: string; sites: NonNullable<Props['sites']> }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button type="button" className="flex max-w-full cursor-pointer items-center gap-1.5 px-1.5 py-1 hover:bg-paper" aria-label={`${t('review.switch')}: ${name}`}>
                    <span className="truncate">{name}</span>
                    <ChevronsUpDown className="size-4 shrink-0 text-ink-muted" aria-hidden />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent className="max-w-[calc(100vw-1rem)]">
                <DropdownMenuLabel>{t('review.switch')}</DropdownMenuLabel>
                {sites.map((s) => (
                    <DropdownMenuItem key={s.url} asChild>
                        <a href={s.url} aria-current={s.current ? 'page' : undefined}>
                            <span className="truncate">{s.name}</span>
                            {s.current && <Check className="size-4 shrink-0" aria-hidden />}
                        </a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
