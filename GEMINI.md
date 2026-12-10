# Gemini CLI planning and review

Use Gemini CLI for planning before substantive implementation and for review before handoff. Run it from the repository root.

## Project guidance

- Read `README.md`, `CONTRIBUTING.md`, and the relevant architecture or feature documentation before making changes.
- This repository is a PyroCMS / Streams Platform application using Laravel 13 and Passport. The local compatibility package is in `packages/streams-platform`.
- Preserve unrelated changes and existing behavior. Keep changes within the requested scope.
- Do not modify generated files unless the task requires it. Preserve Composer scripts, including `scripts/patch_anomaly_dispatch.php`, when installing or updating dependencies.
- For frontend theme work, inspect `addons/shared/threetwentynine/foundation-theme` and its tests. The theme does not require an npm build.
- Treat Gemini output as advice. Check plans and findings against the repository before acting.

## Planning

Before substantive implementation, ask Gemini for a plan:

```sh
gemini --approval-mode=plan --prompt 'Plan this task: <task>. Read the project guidance and relevant code. Return affected files, implementation steps, risks, and focused validation. Do not implement changes.'
```

Replace `<task>` with the actual requirements and constraints. Give Gemini the nearest reference files and expected behavior. Check the plan against the code before implementation and resolve material gaps. Do not launch another Gemini process from inside a Gemini session; within Gemini, use `/plan <task>` instead.

## Review

After implementation and focused validation, ask Gemini to review the changes:

```sh
gemini --approval-mode=plan --prompt 'Review the current changes. Read git status --short and git diff, and inspect relevant untracked files and surrounding code. Report actionable bugs, regressions, authentication or access-control issues, and missing tests. Include severity, file, line, and reasoning. Do not edit files. State explicitly if there are no findings.'
```

For committed changes, give Gemini the exact base and head revisions. Check each finding against the code, fix confirmed problems within scope, and repeat focused validation and review after material fixes. Report unresolved findings and validation limits at handoff.

## Validation

- Run the focused tests relevant to the change. The repository's PHPUnit suites include `Compatibility` and `Frontend`; see `phpunit.xml` and `README.md` for current commands.
- For dependency changes, preserve the lockfile and Composer lifecycle scripts, and check the local `packages/streams-platform` path repository.
- For authentication changes, inspect the Passport configuration, API routes, and user model as well as relevant tests.
- Do not claim a validation step succeeded unless it completed successfully. If a tool or test cannot run, report the exact blocker and what remains unverified.
