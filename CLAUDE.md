# Project Rules for Claude Code – HTML/CSS/JS → Laravel + Vue Migration

## Goal
Migrate the existing static site (HTML/CSS/JS) into a Laravel backend with Vue 3 frontend.
Preserve all existing URLs, content, and user-facing behavior unless explicitly instructed otherwise.

## Forbidden directories – DO NOT MODIFY
- `/database/migrations/` – production schema, manually reviewed only
- `/app/Webhooks/` – payment or third-party integrations
- `.env` – secrets
- `composer.lock`, `package-lock.json` – only update via package manager commands

## Workflow rules
- ALWAYS read and map dependencies before editing. Never modify a file until you have listed every import, export, and cross-file reference that touches it.
- Use plan mode for all exploration and planning. Do not enter implementation mode until a written plan has been approved.
- Commit after every successful step. Run tests/linters after each commit.
- If a task touches more than 5 files, stop and produce a written plan first.

## Stack
- Backend: Laravel 11+ (PHP 8.2+)
- Frontend: Vue 3 with `<script setup>` and TypeScript where possible
- Bundler: Vite
- Styling: Preserve existing CSS; use scoped styles or Tailwind only if explicitly requested
EOF