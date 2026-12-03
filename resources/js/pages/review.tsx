import { Head } from '@inertiajs/react';
import { ArrowLeft, Check, ChevronsUpDown, ExternalLink, FileCode2, Settings } from 'lucide-react';
import { useState } from 'react';
import { LocaleSwitch } from '@/components/locale-switch';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip } from '@/components/ui/tooltip';
import { t } from '@/lib/i18n';

type Props = {
    site: { name: string; url: string; has_html: boolean; file_count: number };
    project: { name: string; url: string } | null;
    /** other drafts to switch to, newest first; null: this viewer has no project access */
    sites: { name: string; url: string; current: boolean }[] | null;
    admin_url: string | null;
    login_url: string | null;
};

/** The view around a draft: a bar on top, the draft below in an iframe on the same origin, without sandbox. */
export default function Review({ site, project, sites, admin_url, login_url }: Props) {
    // fixed on mount: an Inertia reload must not reload the draft
    const [src] = useState(site.url);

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

            {site.has_html ? (
                <iframe
                    src={src}
                    title={site.name}
                    className="min-h-0 w-full flex-1 border-0 bg-white"
                    // the draft follows the device like when opened directly, not prevju's theme
                    style={{ colorScheme: 'light dark' }}
                />
            ) : (
                <div className="grid flex-1 place-items-center content-center gap-2 text-sm text-ink-muted">
                    <FileCode2 className="size-5" aria-hidden />
                    {site.file_count ? t('site.no_html') : t('site.no_files')}
                </div>
            )}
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
