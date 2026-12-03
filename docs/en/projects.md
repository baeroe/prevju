# Projects

A project bundles several sites behind one link. Send your client the project link instead of a link per draft: they see all drafts of the project on one page, the most recently changed first. Handy when you iterate: v1, v2, … v10 stay side by side and the client can say "v3 was better".

## Create a project

The admin opens on **Projects**. Click **New project**, then create sites right inside it with **Add site** on the project page. **New site** on the Sites page also lets you pick a project. Each project's card cycles through the previews of its sites.

![The projects page in the prevju admin](/screenshots/en/projects.png)

## Move sites into a project

**Sites** lists every site, with your projects on the left. A site belongs to at most one project.

- **Drag** a site onto a project on the left. Drop it on **Without project** to take it out again.
- **Or click** the project label on a card (**+ Project** if it has none) and pick a project or **No project**. This works on phones and with the keyboard too.
- On a project's page, the **×** on a card takes the site out of the project.

Every move shows a message with **Undo**. Click a project on the left to see only its sites.

![The sites page: projects on the left, a project label on each card](/screenshots/en/sites.png)

![A project in the prevju admin: its link, the sites inside it, name and password](/screenshots/en/project.png)

## The client's page

![The client's project page: all drafts as cards, newest first](/screenshots/en/client.png)

The project link (`/project/<slug>`) shows a card with a live preview for each site, sorted by last change. A click opens the site in prevju's view. Sites without an HTML file (e.g. a new version before its upload) don't show up yet.

## The view around a draft

![A draft in prevju's view: a bar on top with the project, the switch to the other drafts, the link without frame and the language](/screenshots/en/review.png)

The view shows a draft full size with a slim bar on top. It has two addresses:

- **`/project/<project>/<site>`:** the site inside its project. The client page's cards lead here. The bar links back to the project page, and the site's name opens a menu with the other drafts of the project, newest first. The project's password applies first, then the site's own one.
- **`/view/<site>`:** one site on its own (`review_url` in the API and over MCP). Whoever has only this link doesn't see the other drafts. Logged in to the admin, you get the switch here too.

**Open without frame** opens the bare draft (`/s/<slug>/`) in a new tab, the links you sent so far keep working as before. Logged in, a button leads to the site in the admin; logged out, **Sign in** leads back into the view after logging in. On the admin page of a site, **Open view** opens its view.

After a password the client lands back where they were asked for it, in the view or on a subpage of the draft. After a new upload with `replace`, a normal reload of the view shows the new draft.

The project page and the password pages follow the light or dark mode of the client's device (your own choice from the admin applies in your browser, see [Setup](/en/setup#light-and-dark)). The drafts themselves stay exactly as uploaded.

## Passwords

![Password page of a project](/screenshots/en/password.png)

- **Project password:** one password opens the project page and every site in it, also sites that have their own password.
- **Site password:** still works. A site's own link keeps working, with or without a project.
- **Project without password:** anyone with the link sees the list. Sites with their own password show no preview there and still ask for their password.

Password pages allow 10 attempts per minute.

## Deleting

Deleting a project removes only the project and its link. Its sites stay and show up as standalone sites again.

## With an agent

Over [MCP](/en/mcp), agents use `create-project`, `list-projects` and `project_id` on `create-site` to put each version into the project.
