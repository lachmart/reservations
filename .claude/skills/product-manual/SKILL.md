---
name: product-manual
description: Create a simple Czech PDF guide for beginners for any rental product (speakers, mixers, microphones, amplifiers, lights, fog machines, video, computers, power distro, sets) and attach it to the product page on marakarental.cz. Use when the user asks for a "návod", "PDF návod pro laiky", setup instructions, a channel list or a cheat sheet for a product.
---

# Product manual (návod pro laiky)

Output: a 1–3 page A4 PDF in Czech for a renter who has never used the device,
attached to the product so the product page shows "Návod k obsluze" with a download.

Files:
- `docs/navody/_sablona.html` – template with all building blocks (read its header comment)
- `docs/navody/navod.css` – shared style; change it only for all guides at once
- `docs/navody/<slug>.html` – one source per guide (lighting examples: `cameo-thunderwash-600-rgbw.html`, `varytec-led-studio-150.html`)
- `scripts/build-manuals.sh [filter]` – HTML → `resources/manuals/navod-<slug>.pdf` + PNG previews in `.build/manual-previews/`
- MCP tool `attach-product-manual` (admin server) – attaches a bundled PDF (`bundled_file`) or a PDF URL to a product

## 1. Identify the exact product
- Find it in the catalog: `list-products` (admin-prod MCP) with a search term. Note id, exact name, slug.
- **Confirm the device type before writing.** Names mislead: "Varytec Theatre Spot 650/1000 Fresnel" is a
  halogen lamp with no DMX; the user meant the LED one ("LED Studio 150"). If the product can't do what the
  user asks for (e.g. no DMX, no dimmer), say so and ask which product they mean.
- If the user says their unit differs from the manual (e.g. "ours has no fan"), believe them and leave that feature out.

## 2. Get the manufacturer's manual – never guess
- Search for the official PDF: `"<brand> <model> manual pdf"`. Good sources: `images.thomann.de/pics/atg/atgdata/document/manual/…_en_online.pdf`
  (Thomann house brands: Varytec, Stairville, the t.bone, the t.mix, Millenium…), `adamhall.s3.amazonaws.com/media/MARKEN/<BRAND>/<item>/…Users_Manual….pdf`
  (Cameo, LD Systems, Palmer), and the maker's own support/download page (Behringer, Yamaha, Shure, Sennheiser, Allen & Heath, RCF, JBL…).
  Prefer the newest English manual; check the model number and revision match the product.
- Download into the scratchpad and read with `pdftotext -layout` (tables such as DMX charts are usually at the end).
- Take from it: connectors, controls (exact labels), display texts, menu paths, the settings the renter needs,
  tables (DMX, frequencies, presets), troubleshooting, safety notes. Anything you add yourself (e.g. colour mix recipes) must say it is approximate ("orientační").

## 3. Write the guide (copy `_sablona.html`)
Ask yourself what a renter does with the device at an event, in order, and cover only that. A guide is not a
translated manual: skip firmware updates, factory service, rarely used menus.

Generic skeleton (the template follows it):
1. **Co je v balení a zapojení** – what comes with it, connectors (table), what plugs where, power-on order.
2. **Základní použití** – the one thing most renters want, step by step (rename the heading to the task,
   e.g. "Samostatné světlo – bez pultu", "Zapnutí a první zvuk", "Spárování mikrofonu").
3. **Nastavení / další možnosti** – the next most common tasks.
4. **Tabulka / přehled** – reference data when the device has it (DMX channels, frequency groups, presets, inputs).
5. **Když něco nejde** – symptom → cause → fix table (the template has it). Very useful for laymen.
6. Safety box + footer (source manual and its version, phone, e-mail).

What usually matters per category (catalog sections in brackets):
- **Active speakers / subwoofers** (Reproboxy aktivní, Subwoofery): power-on order (mixer first, speakers last;
  off in reverse), input choice (line vs mic, XLR/jack), volume/gain knob, EQ/preset switch, linking a second
  speaker (LINK/THRU out), sub crossover/high-pass, placement on a stand (max. weight of the stand), feedback.
- **Passive speakers + amplifiers** (Reproboxy pasivní, Zesilovače): speakon cabling amp → speaker, stereo/bridge
  mode, impedance (how many boxes per channel), gain start low, limiter/clip LEDs, cooling.
- **Mixers** (Mixpulty): input → gain → fader path; setting gain (talk, CLIP LED), phantom power (+48 V only for
  condenser mics, switch before plugging), main out to speakers, monitor/aux sends, EQ basics, USB playback/recording,
  effects. A front-panel overview with numbered callouts works well; for digital mixers the app/Wi-Fi connection
  and a scene reset.
- **Microphones** (Mikrofony): wired = cable, on/off switch, distance from mouth, phantom for condensers;
  wireless = batteries, receiver on, frequency/channel sync (SYNC/SCAN), mute, gain on receiver, using several sets
  (each on its own channel), range and line of sight.
- **DI boxes**: what plugs in/out, PAD and GROUND LIFT switches, when to use.
- **Lights** (Světla a reflektory): see the two lighting guides – standalone use without a console ("Samostatné
  světlo – bez pultu", incl. colour changes/programs), Master/Slave, DMX address + mode (address n = 1 + (n−1) ×
  channels), recommended mode, full DMX channel tables. Warn about external dimmers for LED fixtures.
- **Fog/haze machines** (Výrobníky mlhy): fluid type and filling, warm-up time, remote/timer, DMX if any, smoke
  detectors at the venue, never point at people's faces, fluid level never empty.
- **Light controllers** (Ovládání světel): patching fixtures to addresses, faders/scenes, saving a scene, blackout.
- **Video / computers**: input selection, cables (HDMI length), resolution, laptop display mirroring, sound path.
- **Distro / power**: total load (W/A) per circuit and per cable, 230 V vs 400 V (CEE), RCD test button, what not to chain.
- **Sets** (Sety): a setup guide for the whole set – what each piece is, a wiring diagram (boxes and arrows in HTML/SVG),
  the order of connecting and switching on, then link to the per-product guides for details.

Language rules (the user corrected these):
- Plain Czech for laymen, short sentences, imperative ("Stiskněte", "Nastavte", "Zapojte").
- Use only real Czech words or the established English term: no invented translations like "oslepovač"
  (write "blinder"); call things what they are (a light is "světlo", not "rampa").
- Keep the device's own labels as printed on it (`MODE`, `GAIN`, `PHANTOM`), explain them in Czech.
- Explain jargon once in brackets the first time (gain = vstupní citlivost).
- Never state a feature the device may not have; when the user says their unit differs, follow them.
- Warnings ("Pozor" box): only real risks of that device (hot nozzle, stand load, safety cable, strobe, circuit load,
  rain outdoors; for speakers "Velká hlasitost poškozuje sluch" is wanted). No generic or absurd warnings ("nepolévejte", "nápoje držte stranou", "malé díly – děti"). Mixers and microphones usually need no warning box at all.
- Write natural Czech: full sentences in the second person ("Zapněte…", "Podržení 2 s = …"), no telegraphic infinitives
  ("Ubrat!", "podržet = vypnout"), no slang ("v boxech rána" → "v reproboxech se ozve rána"). Re-read the whole text before building.

## 4. Build and check
```bash
scripts/build-manuals.sh <slug>
```
- Look at every preview PNG in `.build/manual-previews/` (Read tool). Target 1–3 pages, no page with only a footer or
  a lone heading. Fixes: `<section class="flow pagebreak">` before long reference tables, move the safety box/footer
  into an empty column, rebalance blocks between the two columns, compact the tables (see `section.flow` rules in `navod.css`).
- Send the PDF to the user (SendUserFile, display render) and wait for their corrections before attaching it.

## 5. Publish
1. Commit `docs/navody/<slug>.html` and `resources/manuals/navod-<slug>.pdf`.
2. Deploy (`./deploy-ftp.sh`, run in background) – only after the user OKs deploying. The bundled PDF must be on the server first.
3. Attach: `attach-product-manual` with `product_id` and `bundled_file: "navod-<slug>.pdf"` (replaces the old manual by default).
   Extra manuals on the same product (e.g. the manufacturer's original): bundle the PDF in `resources/manuals/`, then attach with
   `replace: false`, a `title` (e.g. "Originální návod výrobce (anglicky)") and its own `file_name`, so each downloads under its own name.
   If the tool is missing from the session's MCP list (stale list), call the endpoint directly:
   ```bash
   curl -s https://www.marakarental.cz/mcp/admin -H "Authorization: Bearer $MCP_TOKEN_PROD" \
     -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
     -d '{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"attach-product-manual","arguments":{"product_id":ID,"bundled_file":"navod-SLUG.pdf"}}}'
   ```
4. Verify: product page contains "Návod k obsluze" and the PDF URL returns 200 `application/pdf`.

Updating an existing guide = edit HTML → build → commit → deploy → attach again.
