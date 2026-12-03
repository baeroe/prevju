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

For a client comment prevju stores the name the client typed, the text and the time. No IP address, no email address, no cookie beyond the session the view needs anyway. Comments are deleted with the comment or with the site.

Unlike [visits](/en/visits), comments carry a name. If you let clients comment, mention it in your privacy policy (e.g. "comments on preview links with the name you enter, deleted with the preview").

## Over API and MCP

Sites carry `comments_enabled`, and in the admin and API also `open_comment_count` (open first comments). Switch it with `PATCH /api/sites/{id}` or the MCP tools `create-site` and `update-site`. With `comments_enabled`, agents give you `review_url` for the client, otherwise `url`. See [REST API](/en/api) and [MCP](/en/mcp).
