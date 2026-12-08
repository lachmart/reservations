---
name: product-manual
description: Create a simple Czech PDF guide for beginners for a rental product (lights, mixers, speakers…) and attach it to the product page on marakarental.cz. Use when the user asks for a "návod", "PDF návod pro laiky", a DMX channel list or setup instructions for a product.
---

# Product manual (návod pro laiky)

Output: a 2–3 page A4 PDF in Czech for a renter who has never used the device,
attached to the product so the product page shows "Návod k obsluze" with a download.

Files:
- `docs/navody/_sablona.html` – template with all building blocks (read its header comment)
- `docs/navody/navod.css` – shared style; change it only for all guides at once
- `docs/navody/<slug>.html` – one source per guide (examples: `cameo-thunderwash-600-rgbw.html`, `varytec-led-studio-150.html`)
- `scripts/build-manuals.sh [filter]` – HTML → `resources/manuals/navod-<slug>.pdf` + PNG previews in `.build/manual-previews/`
- MCP tool `attach-product-manual` (admin server) – attaches a bundled PDF (`bundled_file`) or a PDF URL to a product

## 1. Identify the exact product
- Find it in the catalog: `list-products` (admin-prod MCP) with a search term. Note id, exact name, slug.
- **Confirm the device type before writing.** Names mislead: "Varytec Theatre Spot 650/1000 Fresnel" is a
  halogen lamp with no DMX; the user meant the LED one ("LED Studio 150"). If the product can't do what the
  user asks for (e.g. no DMX, no dimmer), say so and ask which product they mean.
- If the user says their unit differs from the manual (e.g. "ours has no fan"), believe them and leave that feature out.

## 2. Get the manufacturer's manual – never guess
- Search for the official PDF: `"<model> manual pdf DMX channels"`. Good sources: `images.thomann.de/pics/atg/atgdata/document/manual/…_en_online.pdf`
  (Varytec, Stairville, Thomann brands), `adamhall.s3.amazonaws.com/media/MARKEN/CAMEO/<item>/…Users_Manual….pdf` (Cameo, LD Systems).
- Download into the scratchpad and read with `pdftotext -layout` (DMX tables are usually at the end).
- Take from it: connectors, button names, display texts, menu paths, standalone modes, every DMX mode with
  channel/value/function, safety notes. Anything you add yourself (e.g. colour mix recipes) must say it is approximate ("orientační").

## 3. Write the guide (copy `_sablona.html`)
Standard sections:
1. **Zapojení a ovládání** – rear connectors + buttons tables; warnings (e.g. "Nezapojujte do externího stmívače").
2. **Samostatné světlo – bez pultu** – set colour/brightness (and colour changes / programs if the device has them)
   from the device menu, step by step; brightness value table (0/25/50/75/100 % → 000/064/128/191/255);
   Master/Slave for several units.
3. **Ovládání z DMX pultu: adresa a režim** – menu steps for mode and address, address table for several units
   (address n = 1 + (n−1) × channels), recommended mode with what to set on the console.
4. **Seznam DMX kanálů** – every mode; shared value ranges (colour macros, strobe effects) as one table referenced from the modes.
5. Safety box + footer (source manual and its version, phone, e-mail).

Language rules (the user corrected these):
- Plain Czech for laymen, short sentences, imperative ("Stiskněte", "Nastavte").
- Use only real Czech words: no "oslepovač" (write "blinder"), don't call a light a "rampa" (write "světlo").
- Keep the device's own button/display texts as on the device (`MODE`, `Stand Alone`), explain them in Czech.
- Section 2 heading is "Samostatné světlo – bez pultu", not "Jedna barva a jas".

## 4. Build and check
```bash
scripts/build-manuals.sh <slug>
```
- Look at every preview PNG in `.build/manual-previews/` (Read tool). Target 2–3 pages, no page with only a footer or
  a lone heading. Fixes: `<section class="flow pagebreak">` before the channel tables, move the safety box/footer
  into an empty column, rebalance the `.mode` blocks between the two columns.
- Send the PDF to the user (SendUserFile, display render) and wait for their corrections before attaching it.

## 5. Publish
1. Commit `docs/navody/<slug>.html` and `resources/manuals/navod-<slug>.pdf`.
2. Deploy (`./deploy-ftp.sh`, run in background) – only after the user OKs deploying. The bundled PDF must be on the server first.
3. Attach: `attach-product-manual` with `product_id` and `bundled_file: "navod-<slug>.pdf"` (replaces the old manual by default).
   If the tool is missing from the session's MCP list (stale list), call the endpoint directly:
   ```bash
   curl -s https://www.marakarental.cz/mcp/admin -H "Authorization: Bearer $MCP_TOKEN_PROD" \
     -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
     -d '{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"attach-product-manual","arguments":{"product_id":ID,"bundled_file":"navod-SLUG.pdf"}}}'
   ```
4. Verify: product page contains "Návod k obsluze" and the PDF URL returns 200 `application/pdf`.

Updating an existing guide = edit HTML → build → commit → deploy → attach again.
