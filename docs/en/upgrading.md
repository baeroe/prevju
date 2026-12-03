# Upgrading

```bash
docker compose pull && docker compose up -d
```

The database migrates on start. Data in the volume stays. `docker compose restart` alone keeps the old image.

Pinned a version? Change the tag in `docker-compose.yml` first. All versions and their notes: [GitHub releases](https://github.com/baeroe/prevju/releases).

## Notes per version

### 0.7

- New: [the view around a draft](/en/projects#the-view-around-a-draft) at `/view/…` and `/project/…/…`, with a switcher to the other sites of the project, and [comments](/en/comments) on the whole draft or on a marked place.
- Cards on the client's project page now open the view. `/s/…` links stay the same.
- New MCP tools `list-comments` and `reply-comment`. Connected MCP clients see them after a reconnect.
- If you let clients comment, mention it in your privacy policy: name and text are stored (see [Privacy](/en/comments#privacy)).
- The database migrates on start, nothing else to do on upgrade.

### 0.6

- New: dark mode. prevju follows the light or dark mode of the device; in the admin you can fix it to light or dark (see [Setup](/en/setup#light-and-dark)). Drafts are never recoloured.
- Nothing to change on upgrade.

### 0.5

- New: [visits](/en/visits). Cards show when a site or project was last opened, the site and project pages list each visit with device and browser. Anonymous: no IP addresses, no cookies. Visits are kept for 90 days; change it with `VISITS_RETENTION_DAYS` (`0` turns counting off) and pass it on in `docker-compose.yml`. Mention it in your privacy policy.
- New: [REST API](/en/api) below `/api` for sites, projects, files and visits, with the same tokens as MCP. The admin page for tokens is now called **API & MCP**.
- New MCP tool `list-visits`. Connected MCP clients see it after a reconnect.
- Fix: sites without files can be deleted again.
- The database migrates on start, nothing else to do on upgrade.

### 0.4

- New: [projects](/en/projects). One client link and one password for several sites, newest first. The database migrates on start, nothing to change on upgrade. Connected MCP clients see the new tools after a reconnect.
- Password pages now allow 10 attempts per minute and IP.
- The admin has separate **Projects** and **Sites** pages and opens on Projects. Sites are moved into projects by dragging or with the project label on each card.
- The admin is in English and German, English by default. Admin URLs now start with the language (`/en/sites`); old bookmarks like `/sites` redirect. Client links don't change. See [Setup](/en/setup#language).
- MCP error messages are now in English.
- The docs moved under `/en/` and `/de/`, old links redirect.

### 0.3.2

- `get-compatibility` now returns the same page as [What works](/en/what-works) on prevju.dev, so agents and the docs always agree. Nothing to change on upgrade.

### 0.3.1

- New MCP tool `get-compatibility`: agents check a draft against [What works](/en/what-works) before uploading. Connected MCP clients see it after a reconnect. Nothing to change on upgrade.

### 0.3

- MCP server and a new **MCP** page in the admin for tokens. Nothing to change on upgrade.

### 0.2.1

- Fixes assets loading as `http://` behind a reverse proxy.

### 0.2

- New admin UI. The admin moved from `/admin` to the root URL, old bookmarks to `/admin` stop working.
- The default host port in the example compose file is now `7738`. Existing setups keep their port.
