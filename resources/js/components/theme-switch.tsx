import { usePage } from '@inertiajs/react';
import { Check, Monitor, Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip } from '@/components/ui/tooltip';
import { t } from '@/lib/i18n';

const MODES = [
    ['system', Monitor],
    ['light', Sun],
    ['dark', Moon],
] as const;

/** System/light/dark. Plain links to /theme/…: the server sets a cookie and renders data-theme, so the full reload doesn't flash. */
export function ThemeSwitch({ className }: { className?: string }) {
    const current = usePage<{ theme?: string }>().props.theme ?? 'system';
    const Icon = (MODES.find(([mode]) => mode === current) ?? MODES[0])[1];

    return (
        <DropdownMenu>
            <Tooltip label={t('theme.label')}>
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon" className={className} aria-label={`${t('theme.label')}: ${t(`theme.${current}`)}`}>
                        <Icon />
                    </Button>
                </DropdownMenuTrigger>
            </Tooltip>
            <DropdownMenuContent align="end" className="min-w-36">
                {MODES.map(([mode, ModeIcon]) => (
                    <DropdownMenuItem key={mode} asChild>
                        <a href={`/theme/${mode}`} aria-current={mode === current ? 'true' : undefined}>
                            <span className="flex items-center gap-2">
                                <ModeIcon className="size-4" aria-hidden />
                                {t(`theme.${mode}`)}
                            </span>
                            {mode === current && <Check className="size-4" aria-hidden />}
                        </a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
