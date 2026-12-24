---
name: fb-event-post
description: Use when event photos or videos should go on the MARAKA Rental Facebook page, or a post there needs changing - "přidej fotky z akce na FB", "příspěvek z koncertu", "dej to se zpětným datem", "naplánuj příspěvek", "uprav text na Facebooku", PF or another announcement for the page.
---

# Event posts on the MARAKA Rental Facebook page

Page: https://www.facebook.com/marakarental. Work in Claude in Chrome (the owner's signed-in Chrome).
Order: collect material → draft → **owner approves** → publish → set date → verify → clean up.

## 1. Collect material

- Sources: files the owner names, the Messenger group with Radim (opens only under the personal profile
  Martin Lach), Google Photos. How to pull the shared album: memory note `photos-no-blur`.
- Chats may contain passwords. Never use, copy or repeat them; tell the owner to change them.
- Choose 3–5 photos per event: stage and lights, the desk from behind, the crowd from behind.
  Prefer shots without recognisable faces (a performer on stage is fine). No blurring.
  Zoom in before choosing. Pizza boxes, mess and screens with private data count against a shot.
- Use only our own photos. Someone else's (festival, venue, band) need their consent.
- Find the event's real date, official name and line-up (photo metadata, reservations, the event's page).
  If something can't be verified, ask; don't guess names.
- Ask how the event went if the chat hints at trouble. An event that went badly gets no post.

Prepare files in the scratchpad: JPG with the long side about 2000 px, at most **10 MB per upload call**.
Video: 10–20 s, H.264. Example for one clip:

```bash
ffmpeg -ss 8 -t 15 -i in.mp4 -vf "scale=1080:1920:force_original_aspect_ratio=increase,crop=1080:1920,fps=30,format=yuv420p" \
  -c:v libx264 -b:v 3700k -maxrate 5000k -bufsize 7000k -c:a aac -b:a 160k -movflags +faststart out.mp4
```

## 2. Draft the text

A post is 2–4 short lines of plain text:

1. What and where: event, artist, place.
2. What we did there (zvuk, světla), one concrete detail.
3. Thanks to the band, organiser or audience.

Example (approved and live):

> Vánoční koncert Kateřiny Kapkové v olomouckém Divadle na cucky.
> Její první sólový koncert a nám bylo ctí postarat se o zvuk a světla.
> Děkujeme za krásný večer!

- Plain letters and punctuation only: **no emoji**, no hashtags. End a line with a full stop where an emoji might go.
- Humour only in the owner's own words. If they ask for a joke, offer two or three versions and let them pick.
- Natural Czech: "reproduktory", never "bedny" or "topy". No clichés. No "třeba" in lists of artists.
- When several events share a post, say that it is only a selection.
- Read it as an outsider: could anyone take it as a dig (attendance, money, the organiser)? Rewrite or drop it.
- Tag only the pages the owner approved for this post. Everyone else stays plain text.

## 3. Get approval

Show the owner, per post: photos, exact text, date, tags, publish now or schedule. Ask one question and wait for
a clear yes. Any later text change by you needs a new yes; publish the approved wording exactly.

## 4. Publish

Load the Chrome tools in one ToolSearch call: browser_batch, computer, navigate, find, file_upload,
tabs_context_mcp, tabs_close_mcp. Coordinates and refs change, so take them from a fresh screenshot or `find`.

1. Switch profile: account picture top right → **MARAKA Rental**.
2. Open the page, scroll to "Co se vám honí hlavou?", `find` the **file-input** belonging to "Timeline … Fotka/video"
   (not the cover photo one, not the comment ones). Don't click the button: it opens a native dialog.
3. `file_upload` to that ref. The composer `/post/create` opens. More files: file-input next to "Přidat další".
4. Heading "Vytvořit reel" means a lone video. Add a photo and it becomes a normal post ("Vytvořit příspěvek").
   Whether a Reel's date can be changed was never tested.
5. Click the text field, type the text, check the "Náhled" on the right.
   - Tag: type `@` + the page's **username** from its URL (`@groundsoundolomouc`), since the display name finds
     the wrong pages. Wait 5 s, compare logo and follower count, click the suggestion, then type the rest.
     If the mention breaks, clear the whole text and start again.
6. **Zveřejnit**. The popup "Mluvte s lidmi napřímo" → **Teď ne**. This click is what publishes: leaving the
   page while the popup is open loses the post.
7. Wait until the composer closes (video can take 30 s and more). "Příspěvek se zpracovává" is normal.
   Before any second attempt reload the page and make sure the post isn't there already.

**Schedule instead:** **Naplánovat** in the composer → pick the day in the calendar → type the time and click it in
the list → Hotovo → the blue button now says "Naplánovat příspěvek" → Teď ne. Check it in Plánovač.

## 5. Backdate

Publish first, then on the post: "…" → **Upravit datum** → click the date → **pick the day in the calendar**
(typing the date doesn't register) → check the field → Hotovo. Use the day of the event; for a longer series its
last day.

## 6. Edit an existing post

Published: "…" → **Upravit příspěvek**. Scheduled: Panel pro tvůrce → Knihovna obsahu → **Naplánované** → open the
post → "…" → Upravit příspěvek → close the preview dialog, the editor is under it.

- No tag in the text: Cmd+A, Backspace, type the new text.
- With a tag: place the cursor and change only the part you need, otherwise the tag is lost.
- Check the preview, then Uložit. Date and photos stay.

## 7. Verify and clean up

- Reload the page: each post is there once, with the right text, date, photos and tags.
- Switch back to the profile Martin Lach, close the tabs you opened.
- Report a table: date, post, content. List the files you left in ~/Downloads; don't delete them unasked.

## Common mistakes

| Mistake | Instead |
|---|---|
| Emoji "because it's Facebook" | Plain text |
| Own joke added to the text | Offer versions first |
| Tagging everyone mentioned | Only approved pages |
| Leaving the page right after Zveřejnit | Teď ne, then wait for the composer to close |
| Publishing again because the post isn't visible | Reload and look first |
