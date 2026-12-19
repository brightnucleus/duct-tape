# Working across Bright Nucleus repositories

Read [STATUS.md](STATUS.md) first when resuming work. Check the relevant
[decisions](docs/decisions.md), issue and parent epic. Inspect Git status
in Duct Tape and each affected sibling checkout before relying on the
checkpoint. Each repository has its own working tree.

Keep the handoff current when work advances, a decision changes or work
pauses with a blocker.

- **H1** Update the date, active item, affected branches and revisions,
  local changes, verification results, blockers and next action in
  `STATUS.md`. Distinguish local work, pushed commits and published releases.
- **H2** Record lasting decisions and their rationale in `docs/decisions.md`.
  Keep package support, upstream dispositions and release proposals in their
  existing [catalogs](catalog/). Link to detailed evidence instead of
  copying entire reports.
- **H3** Reconcile the Duct Tape issue, epic and the [roadmap's resume note](https://github.com/brightnucleus/duct-tape/issues/1)
  with verified progress. Update the existing note in place. Keep upstream
  actions and release publication separate from progress tracking.
