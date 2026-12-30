# AI agents (MCP)

With [evolution-cms/emcp](https://github.com/evolution-cms/evo-mcp) installed, the workbench is
offered to agents such as Claude Code or Codex as `aimage.*` tools on eMCP's `content` server —
no extra setup. The agent acts as the manager whose eMCP token it holds: same `aimage` permission,
same key, same file scope, same job ownership; every tool is a proxy to the page's own endpoints.
A manager without that permission does not see the tools.

| Tool | What it does |
|---|---|
| `aimage.models`, `aimage.estimate` | catalogue with prices; cost before queuing |
| `aimage.files`, `aimage.file_info` | what the manager may see |
| `aimage.job.create` | a batch from a plain-language instruction — the planner (any text model) enhances prompts, asks back, estimates; the worker generates / edits / varies / upscales |
| `aimage.job.show`, `aimage.jobs` | poll progress, read questions and results (paths + URLs) |
| `aimage.job.reply`, `aimage.job.approve` | answer a planner question or approve the plan |
| `aimage.job.models` | switch models for future work on an existing job |
| `aimage.job.cancel` | stop remaining work on a job and keep saved images |

**Spending.** `aimage.job.create`, `.reply`, `.approve` and `.models` can start or change paid work. With an eMCP that has `SpendsMoney`, such a call also needs `security.enable_spend_tools` (**Allow tools that spend money**, off by default) and the `mcp:spend` scope, which no older token has: turn it on and issue a new token. An older eMCP asks for the other scopes only.

To change models, select IDs from the text or image group in `aimage.models`.
Send only the field or fields you want to change. A running job can switch
models for future work. The image model must support all queued image actions.

Use `aimage.job.cancel` when the user asks to stop the job. A worker stops when
it next checks for cancellation, so provider work already submitted may still
finish and incur charges. Use `aimage.job.show` to check progress or retrieve saved
results, including images from a cancelled job.

Jobs need the scheduler running, exactly as on the page. Disable with `AIMAGE_MCP=false`; move to
another eMCP server handle with `AIMAGE_MCP_SERVER`.

Agents learn the job loop (estimate, create, poll, reply, approve) from the `aimage` skill in
`skills/aimage/`, installable as a Claude Code plugin from the eMCP marketplace:

```bash
claude plugin marketplace add evolution-cms/evo-mcp
claude plugin install aimage@evolution-cms
```

## Your own computer (with aMount)

With aMount installed, a job can also send its results to any aMount mount - a cloud drive, or
one of the person's own computers through ai.artur.work: `deliver_to` (a mount name or uuid, or
a computer's name such as `mypc`) and `deliver_folder` on `aimage.job.create`. Each image is its
own delivery; an existing file there is kept, and every refusal is listed per file in the job
(`deliveries`). Images *on* a computer are fetched into the site first with `amount.fetch`. The
same aIMage key serves aMount's computer mounts - allow "Shared folders on your computers" for it
on the ai.artur.work profile.
