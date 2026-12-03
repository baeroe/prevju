import { type Ref, useEffect, useImperativeHandle, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { type Anchor, describe, find, pageOf, target, urlOf } from '@/lib/anchor';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { CommentThread } from '@/types';

export type DraftFrameHandle = {
    /** open the thread's page in the frame and scroll to its element */
    show: (thread: CommentThread) => void;
};

type Props = {
    ref?: Ref<DraftFrameHandle>;
    src: string;
    title: string;
    /** the site's root, "https://…/s/<slug>/"; everything else in the frame is a foreign page */
    siteUrl: string;
    threads: CommentThread[];
    selected: number | null;
    marking: boolean;
    onMarked: (anchor: Anchor) => void;
    onStopMarking: () => void;
    onSelect: (id: number) => void;
    /** current page of the draft ("./…"), null on a foreign page, undefined while loading */
    onPage: (page: string | null | undefined) => void;
    /** threads of the current page whose element is gone or has no area */
    onMissing: (ids: number[]) => void;
};

const STOPPED = ['pointerdown', 'mousedown', 'pointerup', 'mouseup', 'click'] as const;

// no instanceof: the element belongs to the frame's window, not ours
const isElement = (node: EventTarget | null): node is Element => (node as Node | null)?.nodeType === Node.ELEMENT_NODE;

/**
 * The draft in an iframe (same origin, no sandbox) with prevju's layer on top: pins and the frame of the marking mode.
 * Nothing is written into the draft's document; the layer only reads positions.
 */
export function DraftFrame({ ref, src, title, siteUrl, threads, selected, marking, onMarked, onStopMarking, onSelect, onPage, onMissing }: Props) {
    const frame = useRef<HTMLIFrameElement>(null);
    const [page, setPage] = useState<string | null | undefined>(undefined);
    // bumped on every load: a new document needs the listeners again
    const [loads, setLoads] = useState(0);
    const pins = useRef(new Map<number, HTMLButtonElement>());
    const box = useRef<HTMLDivElement>(null);
    const hover = useRef<Element | null>(null);
    const scrollTo = useRef<number | null>(null);
    const callbacks = useRef({ onMarked, onStopMarking, onPage, onMissing });
    callbacks.current = { onMarked, onStopMarking, onPage, onMissing };

    const readPage = (): string | null | undefined => {
        try {
            const loc = frame.current?.contentWindow?.location;
            if (!loc || loc.href === 'about:blank') return undefined;
            return frame.current?.contentDocument ? pageOf(loc, siteUrl) : null;
        } catch {
            return null; // another origin: SecurityError
        }
    };

    // pushState and hash routes fire no load event
    useEffect(() => {
        const update = () => {
            const next = readPage();
            if (next !== undefined) setPage(next);
        };
        const timer = window.setInterval(update, 300);
        return () => window.clearInterval(timer);
    }, []);
    useEffect(() => callbacks.current.onPage(page), [page]);

    useImperativeHandle(ref, () => ({
        show(thread) {
            if (thread.anchor) scrollTo.current = thread.id;
            // a page sent by a guest may be "javascript:…" or "../../": only ever load what stays inside the draft
            const url = thread.page === null ? null : urlOf(thread.page, siteUrl);
            if (url && thread.page !== readPage() && frame.current) frame.current.src = url;
        },
    }));

    const back = () => {
        if (frame.current) frame.current.src = siteUrl;
    };

    // marking: capture every pointer step before the draft sees it; touchstart stays, so a phone still scrolls
    useEffect(() => {
        const win = frame.current?.contentWindow;
        const escape = (e: KeyboardEvent) => e.key === 'Escape' && callbacks.current.onStopMarking();
        if (!marking) return;
        window.addEventListener('keydown', escape);
        if (!win || readPage() === null) return () => window.removeEventListener('keydown', escape);

        let done: 'tap' | 'click' | null = null;
        const stop = (e: Event) => {
            e.preventDefault();
            e.stopImmediatePropagation();
            // a tap ends with pointerup (a swipe ends with pointercancel): don't wait for the click, a draft that cancels touchend never gets one
            const tap = e.type === 'pointerup' && (e as PointerEvent).pointerType === 'touch';
            if (!done && (tap || e.type === 'click') && isElement(e.target)) {
                done = tap ? 'tap' : 'click';
                callbacks.current.onMarked(describe(e.target, (e as MouseEvent).clientX, (e as MouseEvent).clientY, frame.current?.clientWidth ?? 0));
            }
        };
        const move = (e: PointerEvent) => {
            hover.current = isElement(e.target) ? target(e.target) : null;
        };
        STOPPED.forEach((type) => win.addEventListener(type, stop, true));
        win.addEventListener('pointermove', move, true);
        win.addEventListener('keydown', escape, true);
        return () => {
            window.removeEventListener('keydown', escape);
            STOPPED.forEach((type) => win.removeEventListener(type, stop, true));
            win.removeEventListener('pointermove', move, true);
            win.removeEventListener('keydown', escape, true);
            hover.current = null;
            // the click that follows a tap must not reach the draft either
            if (done === 'tap') {
                win.addEventListener('click', stop, true);
                window.setTimeout(() => win.removeEventListener('click', stop, true), 700);
            }
        };
        // loads: a new document after every navigation needs the listeners again
    }, [marking, loads, page]);

    // pins of open threads on this page, plus the selected one even when resolved
    const visible = page ? threads.filter((c) => c.anchor && c.page === page && (!c.resolved_at || c.id === selected)) : [];
    const key = visible.map((c) => c.id).join();

    // positions every frame while there is something to draw: covers scrolling, sticky, accordions and route changes
    useEffect(() => {
        if (!visible.length && !marking) return;
        const found = new Map<number, { el: Element | null; at: number }>();
        let missing = '';
        let raf = 0;
        const tick = () => {
            raf = requestAnimationFrame(tick);
            const doc = frame.current?.contentDocument;
            const gone: number[] = [];
            for (const c of visible) {
                const pin = pins.current.get(c.id);
                if (!pin || !c.anchor) continue;
                let hit = found.get(c.id);
                // search again only when the element left the document, or (not found yet) at most twice a second
                if (doc && (!hit || (hit.el ? !hit.el.isConnected || hit.el.ownerDocument !== doc : performance.now() - hit.at > 500))) {
                    hit = { el: find(doc, c.anchor), at: performance.now() };
                    found.set(c.id, hit);
                }
                const rect = hit?.el?.getBoundingClientRect();
                // checkVisibility: a closed <details> keeps its box in Chromium (content-visibility), yet shows nothing
                if (!rect || rect.width * rect.height === 0 || hit?.el?.checkVisibility?.() === false) {
                    pin.hidden = true;
                    gone.push(c.id);
                    continue;
                }
                if (scrollTo.current === c.id) {
                    scrollTo.current = null;
                    hit!.el!.scrollIntoView({ block: 'center' });
                }
                pin.hidden = false;
                pin.style.transform = `translate(${Math.round(rect.left + c.anchor.x * rect.width)}px, ${Math.round(rect.top + c.anchor.y * rect.height)}px)`;
            }
            if (gone.join() !== missing) {
                missing = gone.join();
                callbacks.current.onMissing(gone);
            }
            const el = hover.current?.isConnected ? hover.current : null;
            const r = el?.getBoundingClientRect();
            if (box.current) {
                box.current.hidden = !r;
                if (r) Object.assign(box.current.style, { transform: `translate(${r.left}px, ${r.top}px)`, width: `${r.width}px`, height: `${r.height}px` });
            }
        };
        tick();
        return () => {
            cancelAnimationFrame(raf);
            if (box.current) box.current.hidden = true;
            callbacks.current.onMissing([]);
        };
        // key stands for visible
    }, [key, page, marking, loads]);

    return (
        <div className="relative min-h-0 flex-1">
            <iframe
                ref={frame}
                src={src}
                title={title}
                onLoad={() => {
                    setPage(readPage());
                    setLoads((n) => n + 1);
                }}
                className="absolute inset-0 size-full border-0 bg-white"
                // the draft follows the device like when opened directly, not prevju's theme
                style={{ colorScheme: 'light dark' }}
            />
            <div className="pointer-events-none absolute inset-0 overflow-hidden">
                <div ref={box} hidden className="absolute top-0 left-0 border-2 border-signal" />
                {visible.map((c) => (
                    <button
                        key={c.id}
                        ref={(el) => {
                            if (el) pins.current.set(c.id, el);
                            else pins.current.delete(c.id);
                        }}
                        type="button"
                        hidden
                        aria-label={t('comments.pin', { id: c.id })}
                        aria-pressed={c.id === selected}
                        onClick={() => onSelect(c.id)}
                        className={cn(
                            'pointer-events-auto absolute top-0 left-0 h-6 min-w-6 -translate-y-full cursor-pointer border-2 border-paper px-1 font-mono text-xs',
                            c.id === selected ? 'bg-signal text-signal-ink' : 'bg-ink text-paper',
                        )}
                    >
                        {c.id}
                    </button>
                ))}
                {marking && page !== null && (
                    <p className="absolute inset-x-0 bottom-0 bg-ink px-4 py-2 text-center text-sm text-paper">{t('review.mark_hint')}</p>
                )}
                {page === null && (
                    <div className="pointer-events-auto absolute inset-x-0 top-0 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 border-b bg-sheet px-4 py-2 text-sm">
                        <span>{t('review.foreign')}</span>
                        <Button size="sm" variant="outline" onClick={back}>
                            {t('review.back_to_draft')}
                        </Button>
                    </div>
                )}
            </div>
        </div>
    );
}
