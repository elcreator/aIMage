# Configuration

`config/aIMage.php`, overridable from `core/custom/config/cms/settings.php`. The values worth
knowing:

## See it in action

[![Pick a results folder](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/04-results-folder-picker.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/04-results-folder-picker.mp4)

| Key | Default | Meaning |
|---|---|---|
| `limits.slice_seconds` | `45` | How much of each worker minute a batch may own |
| `limits.parallelism` | `3` | Batches in flight at once, across all managers |
| `limits.max_images_per_job` | `200` | Hard ceiling, whatever the plan says |
| `limits.approval_threshold_eur` | `5.0` | Above this, a plan waits for a signature |
| `features.voice` | `false` | The microphone and read-aloud buttons. Off unless a site opts in |
| `files.output_folder` | `aimage` | Where results land, under `assets/images` (see [Where results are written](permissions.md#where-results-are-written)) |
| `files.allow_overwrite` | `false` | Off means results are written beside originals |

Secrets belong in the environment, never in this file.

**Voice is opt-in.** Dictation and reading answers back both send audio to the gateway and both
cost money per use, so neither is inherited by installing the package. `AIMAGE_VOICE=1` in the
environment turns them on, as does `features.voice` in the site's settings. Off, the buttons are
not rendered and `/voice/transcribe` and `/voice/speak` refuse — a flag that only hides a button
while its endpoint still answers is a decoration, not a switch.

## Privacy, retries and provenance

- **Nothing you send becomes public.** Edits, variations and upscales send the image itself;
  the gateway keeps it privately and deletes it after the run. Results come back as private,
  expiring links that the worker downloads immediately (`privacy.private`, on by default).
  Upscaling therefore works on localhost and behind HTTP auth too.
- **A step is never paid twice.** Each step's call carries its own `Idempotency-Key`, so a
  worker that dies mid-call and runs the step again gets the stored answer.
- **Every result says how it was made** - run id, vendor model, input hashes, options, C2PA -
  kept with the step (`result_json.provenance`).
- `defaults.upscale_model` (`AIMAGE_UPSCALE_MODEL`) picks the upscaler: `Qubico/image-toolkit`
  (x2/x4), `recraft-crisp-upscale` (fast, cheap) or `recraft-creative-upscale`.
