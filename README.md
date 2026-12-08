# AIMage

An AI image workbench for the **Evolution CMS 3.5+** manager.

Describe a batch of image work; it runs in the background. A text model asks about
anything genuinely ambiguous, plans the work, and a background worker carries it out against
the [ai.artur.work](https://ai.artur.work/profile) gateway, a slice at a time, for as long as it takes.

The result of a job is always **changed image files**. Text, voice and previews are
intermediate; a job that ends in a nice paragraph has failed at its purpose.

---

## See it in action

[![Approve, watch progress, open the results](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/14-ai-approve-progress-results.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/14-ai-approve-progress-results.mp4)

More: [all demo clips](docs/videos.md)

## What it does

- **"Upscale everything in `products/`"** — lists what you may actually see, queues one step
  per image, runs them.
- **"Generate 10 hero images of a mountain lake at dawn"** — queues the generation, writes the
  results into a folder you may write to.
- **"Make the backgrounds transparent"** — queues an edit per image; originals are never
  overwritten.
- Anything ambiguous enough to change the output — which files, what style, how many — gets a
  question instead of a guess.

Before you commit, the model picker shows **what it will cost and how long it will take**, with
the provenance of both: a fixed tariff reads differently from a median of past runs, and a
seeded latency prior is labelled an estimate rather than dressed up as a measurement.

## Image editor (no key needed)

The module opens on a choice: **AI workbench** or **Image editor**. The editor is
[Painterro](https://github.com/devforth/painterro) and needs no API key and spends nothing: crop,
rotate, resize, draw, shapes and arrows, text, blur/pixelate, fill, erase, undo/redo and zoom.
Details: [Image editor](docs/editor.md).

## Requirements

- Evolution CMS **3.5.2+** with the system task registry
  (`EvolutionCMS\Services\SystemTasks\SystemTaskRegistry`)
- PHP 8.3+
- A running scheduler — `php core/artisan schedule:work`, or cron calling `schedule:run` every
  minute. Without it batches queue and never start; the page says so rather than pretending.
- An ai.artur.work API key, per manager or site-wide

## Install

```bash
cd core
php artisan package:installrequire elcreator/aimage "*"
php artisan migrate
```

Then open **AIMage** in the manager's Modules menu.

## Quick start

1. Make sure the scheduler runs ([Requirements](#requirements)), then open **AIMage** in the Modules menu.
2. Pick **AI workbench** and press **Connect with ai.artur.work** on the key panel, or paste a key
   ([Keys](docs/keys.md)).
3. Describe the work and check the cost and time in the model picker. A plan above
   `limits.approval_threshold_eur` waits for your approval; open the results when the job is done.

## Documentation

- [Image editor](docs/editor.md) - the key-free Painterro editor and how it is vendored
- [Keys](docs/keys.md) - Connect with ai.artur.work, key tiers, encryption and the secret
- [Permissions and where results are written](docs/permissions.md) - file groups, confinement, the write root
- [Configuration](docs/configuration.md) - config keys, voice, privacy, retries and provenance
- [AI agents (MCP)](docs/mcp.md) - `aimage.*` tools on eMCP, the agent skill, delivery to aMount
- [Design notes](docs/architecture.md) - the three things most likely to be misunderstood
- [Videos](docs/videos.md) - every demo clip

## Known limits

- **Connect needs the site's own host.** The gateway only returns a key to the host in
  `site_url` (https, or http on localhost).
- **Translations are machine-produced.** Every language Evolution CMS core carries is
  present — but none has been reviewed by a native speaker.

## Licence

GPL-3.0-or-later.

`public/painterro/` is [Painterro](https://github.com/devforth/painterro): a dependency-free HTML5 canvas image editor -
crop, resize, rotate, draw, text, blur and fill - that embeds in a web page. MIT - see
`public/painterro/LICENSE` and the bundled third-party notices in
`public/painterro/painterro.min.js.LICENSE.txt`.
