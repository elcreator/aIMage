# Design notes

See [`AGENTS.md`](../AGENTS.md) for the full picture. The three things most likely to be
misunderstood:

1. **The dialect is chosen by model family, never by preference.** The gateway serves every
   model on both `/chat/completions` and `/messages`, but its translation drops tool calls in
   both directions. The planner is a tool-calling loop, so `claude-*` goes to `/messages` and
   everything else to `/chat/completions`.
2. **A model with `variants` must be priced per variant.** Quoting `price.amount` for
   `gpt-image-1` quotes the dearest tier — a 22.7× error against the cheapest.
3. **The model plans; the worker acts.** No tool the planner can call touches an image model.
   That is what makes a plan priceable before anything is spent, and what lets execution
   survive the conversation ending.
