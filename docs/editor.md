# Image editor (no key needed)

The module opens on a choice: **AI workbench** or **Image editor**. The editor is
[Painterro](https://github.com/devforth/painterro) and needs no API key and spends nothing: crop,
rotate, resize, draw, shapes and arrows, text, blur/pixelate, fill, erase, undo/redo and zoom.

## See it in action

[![Editor: crop, rotate, save a copy](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/05-editor-open-from-site-crop-rotate-save.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/05-editor-open-from-site-crop-rotate-save.mp4)

[![Editor: shapes, arrows, brush, text, undo](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/06-editor-draw-shapes-text-undo.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/06-editor-draw-shapes-text-undo.mp4)

[![Editor: pixelate, fill, resize](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/07-editor-blur-fill-resize.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/07-editor-blur-fill-resize.mp4)

- Open an image from the site (the same scoped browser as the workbench), a file from your
  computer, or a blank canvas. Every image in the file preview and every before/after image of a
  job also has an **Edit image** button.
- It opens **full screen**. The manager's frame does not allow fullscreen itself, so the module
  makes the frame it sits in fullscreen from the manager's document; the button in the top
  right corner toggles it, and Esc leaves it.
- Saving writes a copy next to the original (`photo-edited.jpg`, then `photo-edited-1.jpg`), in
  the original's format when a canvas can write it (PNG, JPEG, WebP) and as PNG otherwise. New
  and uploaded images go to the folder chosen on the editor tab. It is the same file boundary as
  AI results: you can only open what you may read and only write where you may write, and the
  bytes are checked to be an image the site accepts.
- **Save over the original** appears only where `files.allow_overwrite` is on, and only for the
  same format.

Painterro is vendored as a build in `public/painterro/` with its MIT licence and the tag and
commit it was built from (`VERSION`). Rebuild it with `ci/build-painterro.sh` (Docker, `node:16`
because Painterro's toolchain predates current Node; `PAINTERRO_REF=v1.2.93` for another tag).
The page loads it from the module's own route on first use - there is still no publish step.

Clips of the editor: [Videos](videos.md#image-editor).
