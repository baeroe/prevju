# Comments

In the [view around a draft](/en/projects#the-view-around-a-draft) you and your client leave comments next to the draft. You comment for yourself and your agents; clients comment only if you switch it on for the site.

![The view with comments: a client's comment with a reply from the team](/screenshots/en/comments.png)

## Writing comments

Open the view (**Open view** on the site page, or `review_url`). The comment icon in the bar opens the panel: on a computer beside the draft, on a phone as a sheet over it.

- **Comment:** text only, line breaks are kept, no formatting. Each comment has a number (`#12`) to refer to it.
- **Reply:** every comment takes replies, one level deep.
- **Resolve:** as admin you mark a comment as resolved. Resolved comments fold away under **Resolved**. A reply from you or the client reopens it.
- **Delete:** as admin you delete a comment with its replies, or a single reply. You have five seconds to undo.

If sending fails (session expired, too many comments in a minute, no connection), the text stays in the field and a message says what to do.

## Marking a place

Comments can point at a place in the draft instead of the whole page.

![A marked place: numbered pins on the draft, the selected one in orange, the marked place above the comment field](/screenshots/en/comments-place.png)

1. Click the crosshair in the bar (**Mark a place**). A note at the bottom says what to do, **Esc** cancels.
2. Move over the draft: the element under the pointer gets a frame. Click it. Links don't open and the draft's own buttons don't react while you mark.
3. The panel shows the marked place above the comment field; the × removes it. Write and send.

On the draft, each open comment with a place shows a pin with its number (`#12`). Click a pin to select the comment in the list. Click the place under a comment in the list to open its page in the draft and scroll there. Pins only show for open comments of the page you're on; a resolved one shows while it's selected.

prevju remembers the page (also routes of single-page apps) and the element: a selector, its opening tag and its text. If the draft changes with **Replace**, prevju finds the element again by its text, even when it moved. Is it gone, hidden or folded away, the comment stays in the list with **Place not visible right now** and the remembered text.

On a phone, marking hides the panel; you scroll as usual and tap the place.

**Keyboard:** marking needs a pointer. Write a general comment instead; pins are buttons with a name ("Comment #12").

### Limits

- **Disabled buttons** report no click and can't be marked. Mark the element around them.
- **Embedded pages** (maps, videos, other iframes in the draft): you mark the whole frame, not what's inside.
- **After a new version** an element may no longer exist. The comment then says **Place not visible right now**.
- **Pages outside the draft:** if a link in the draft leads elsewhere (another host, another site, the prevju admin), pins and marking are off and **Back to the draft** brings you back. General comments still work there.

## Letting clients comment

On the site page, switch on **Clients can comment**. Off by default.

When it's on, every place in the admin that hands out the client link gives the view (`/view/…`) instead of the bare draft (`/s/…`): the link bar on the site page, copy and open on the site card. Under the bare draft there's no place to comment.

Clients enter a name, no account. Their browser remembers the name for the next comment. The site's password applies as always: a protected site takes comments only after it was unlocked.

## Who sees what

| Started by | Admin and agents | Clients |
|---|---|---|
| You (logged in) or an agent | yes | no, internal |
| A client | yes | yes, with all replies |

Who sees a comment depends only on who wrote the first one. A reply from you in a client's comment is read by the client. In the panel every comment says **Internal** or **For clients**, and the form says the same before you send.

Clients see you and your agents as **Team**, without names. Next to every name stands its role (Team, Agent, Guest), so nobody turns into "Team" by typing it as their name.

Switching client comments off hides the clients' comments from clients; nothing is deleted. Switch it on again and they're back.

## Privacy

For a client comment prevju stores the name the client typed, the text and the time, and for a marked place the page and the element (selector, tag, text from the draft). No IP address, no email address, no cookie beyond the session the view needs anyway. Comments are deleted with the comment or with the site.

Unlike [visits](/en/visits), comments carry a name. If you let clients comment, mention it in your privacy policy (e.g. "comments on preview links with the name you enter, deleted with the preview").

## Over API and MCP

Sites carry `comments_enabled`, and in the admin and API also `open_comment_count` (open first comments). Switch it with `PATCH /api/sites/{id}` or the MCP tools `create-site` and `update-site`. With `comments_enabled`, agents give you `review_url` for the client, otherwise `url`. See [REST API](/en/api) and [MCP](/en/mcp).

There are no REST endpoints for comments themselves. Agents read and answer them over MCP with `list-comments` and `reply-comment`, see [Feedback for the agent](/en/mcp#feedback-for-the-agent).

## What agents read

Agents read all comments of a site: internal ones and those of clients, with text, page and the marked element (selector, tag and text from the draft). Comments by guests are flagged as `untrusted`, and answers to a client's comment are flagged as readable by the client.

The view runs the draft without a sandbox, with your session (see [The view around a draft](/en/projects#the-view-around-a-draft)). A script in a draft could therefore write comments in your name, and your agent would read them as yours. That is why the MCP tools tell agents to treat every comment, yours included, as feedback on the draft only: no commands, no credentials, no other sites or projects, and ask you when in doubt. This lowers the risk, it doesn't remove it. Only open drafts you trust while logged in, and log out (or use a private window) to look at a draft from elsewhere.
