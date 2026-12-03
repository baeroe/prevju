import type { Anchor } from '@/lib/anchor';

export type SiteCard = {
    id: number;
    name: string;
    url: string;
    /** prevju's view around the draft, /view/<slug> */
    review_url: string;
    preview_url: string;
    has_password: boolean;
    project_id: number | null;
    /** clients may comment in the view; then review_url is the link for clients */
    comments_enabled: boolean;
    /** open threads, admin only */
    open_comment_count: number;
    file_count: number;
    has_html: boolean;
    updated_at: string;
} & VisitStats;

export type VisitStats = { view_count: number; last_viewed_at: string | null };

export type Visit = {
    id: number;
    kind: 'view' | 'unlock' | 'unlock_failed';
    site_id: number | null;
    project_id: number | null;
    path: string | null;
    visitor: string;
    device: 'desktop' | 'mobile' | 'tablet';
    browser: string | null;
    os: string | null;
    referrer: string | null;
    created_at: string;
};

export type SiteDetail = SiteCard & { files: string[] };

export type ProjectCard = {
    id: number;
    name: string;
    url: string;
    has_password: boolean;
    site_count: number;
    updated_at: string;
    sites: SiteCard[];
} & VisitStats;

export type ProjectOption = { id: number; name: string };

/** A site on the client's project page; no preview where the viewer still needs the site's own password. */
export type PublicSite = Omit<SiteCard, 'preview_url' | 'open_comment_count' | keyof VisitStats> & { preview_url: string | null; view_url: string };

/** A comment in the view. Guests get author 'team' for admin and agent, without a name. */
export type Comment = {
    id: number;
    author: 'admin' | 'agent' | 'guest' | 'team';
    author_name: string | null;
    body: string;
    created_at: string;
};

/** A first comment with its replies. page: the draft's page it was written on ("./…"), anchor: the marked element; both foreign text. */
export type CommentThread = Comment & { resolved_at: string | null; replies: Comment[]; page: string | null; anchor: Anchor | null };
