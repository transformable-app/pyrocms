# Gemini CLI planning and review

Use Gemini CLI for planning before substantive implementation and for review before handoff. Run it from the repository root.

## Project guidance

- Read `README.md`, `CONTRIBUTING.md`, `docs/en/03.core-concepts/02.architecture.md`, and the relevant feature or addon documentation before making changes.
- This repository is a PyroCMS / Streams Platform application using Laravel 13 and Passport. The local compatibility package is in `packages/streams-platform`.
- Preserve unrelated changes and existing behavior. Keep changes within the requested scope.
- Do not modify generated files unless the task requires it. Preserve Composer scripts, including `scripts/patch_anomaly_dispatch.php`, when installing or updating dependencies.
- For frontend theme work, inspect `addons/shared/threetwentynine/foundation-theme` and its tests. The theme does not require an npm build.
- Treat Gemini output as advice. Check plans and findings against the repository before acting.

## Planning

Before substantive implementation, ask Gemini for a plan:

```sh
gemini --approval-mode=plan --prompt 'Plan this task: <task>. Start with these reference files: <paths>. Read the project guidance and only code directly relevant to this task. Return affected files, implementation steps, risks, and focused validation. Do not implement changes.'
```

Replace `<task>` with the actual requirements and constraints, and `<paths>` with the nearest reference files or a note that no existing reference applies. Check the plan against the code before implementation and resolve material gaps. Do not launch another Gemini process from inside a Gemini session; within Gemini, use `/plan <task>` instead.

## Review

After implementation and focused validation, ask Gemini to review the task's changed files:

```sh
gemini --approval-mode=plan --prompt 'Review this task: <task>. Review only these changed files: <paths>. Validation results: <validation>. Read the project guidance and supplied staged and unstaged diffs for those paths. Read listed untracked files directly. Inspect surrounding code or direct callers only to verify a concrete potential issue. Report actionable bugs, regressions, authentication or access-control issues, and missing tests caused by these changes. Include severity, file, line, and reasoning. Do not edit files. State explicitly if there are no findings, and list inspection limits.'
```

Include relevant tests and untracked files in `<paths>`, and completed checks and checks not run in `<validation>`. Supply sanitized diffs for the listed paths because plan mode can deny Git inspection. Exclude secrets and unrelated changes. For committed changes, give Gemini the exact base and head revisions and limit the diff to the listed paths. Check each finding against the code, fix confirmed problems within scope, and repeat focused validation and review after material fixes. Report unresolved findings and validation limits at handoff.

## Execution

- Use `--approval-mode=plan` for headless planning and review. Do not use `--yolo` or auto-edit mode.
- Start Gemini from the repository root so it can read this file and the requested project context. Run application commands from their prescribed application directories.
- Keep planning and review requests focused on the task. Combine related changes into one review request, and repeat a review only after material fixes, an incomplete review, or an explicit request.
- Keep credentials outside this repository. Do not include `.env` files, tokens, keys, raw auth settings, credential output, or raw database rows in supplied context.
- If Gemini cannot run or denies inspection, report the exact blocker and the omitted planning or review step. Do not broaden permissions to bypass plan-mode limits.
- Wait for process completion and a substantive response before reporting success. Treat Gemini output as advice, not proof that the code is correct.

## Validation

- Run the focused tests relevant to the change. The repository's PHPUnit suites include `Compatibility` and `Frontend`; see `phpunit.xml` and `README.md` for current commands.
- For dependency changes, preserve the lockfile and Composer lifecycle scripts, and check the local `packages/streams-platform` path repository.
- For authentication changes, inspect the Passport configuration, API routes, and user model as well as relevant tests.
- Do not claim a validation step succeeded unless it completed successfully. If a tool or test cannot run, report the exact blocker and what remains unverified.
