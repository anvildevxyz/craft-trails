# Changelog

All notable changes to this project will be documented in this file.

## 2.0.0-beta.1 - 2026-12-16

The first release for Craft CMS 6. It requires Craft 6 and does not install on Craft 5: stay on 1.2.x for Craft 5. Craft 6 is itself in beta, so this release is a beta too. No schema change: existing audit logs, hashes and chains stay valid.

### Added
- Craft 6's content approval workflows are logged (workflow events).

### Changed
- Requires Craft CMS 6.0.0-beta.1 or later, `craftcms/yii2-adapter`, and PHP 8.5.
- Log queries for one element match both the Craft 5 and the Craft 6 name of a core element class (for example `craft\elements\Entry` and `CraftCms\Cms\Entry\Elements\Entry`). An element's timeline shows its full history after an upgrade.

### Fixed
- Saving an entry no longer also logs a deletion. Craft deletes a draft when it applies it, and Craft 6's editor makes a draft on every edit.
- The GDPR anonymization job removes personal data from the log metadata too.
- Login, logout and failed-login events, and the Booked and Commerce event bridges, are logged on Craft 6.
- The GraphQL schema builds on Craft 6.
- Console commands run on Craft 6, and `trails/retention/purge --force` works.
- MCP tools register and check permissions on Craft 6.
- Log screens no longer fail on Craft 6 when a log value is empty.
- RFC 3161 timestamp requests no longer fail now and then because of a nonce overflow.

## 1.2.1 - 2026-12-11

### Security
- The GraphQL queries `trailsLogs`, `trailsLog`, `trailsSummary` and `trailsIntegrity` did not check the “View audit logs via GraphQL” (`trails.logs:read`) schema scope. Every GraphQL schema could read the audit log, the public schema included. The audit log holds user names, IP addresses, locations, request URLs and old and new field values. A schema now gets these queries only when it has the scope, and each resolver checks the scope again. All versions up to 1.2.0 are affected ([#32](https://github.com/anvildevxyz/craft-trails/issues/32)). After the update, run `php craft invalidate-tags/graphql`, because Craft can still serve GraphQL results that it cached before the update.

## 1.2.0 - 2026-11-08

### Added
- The existing read-only MCP tools also register with Craft 5.12’s built-in server. stimmt/craft-mcp stays available for older Craft. Every tool still requires permission to view audit logs.

## 1.1.1 - 2026-08-07

### Fixed
- Monthly table rotation is now idempotent: a duplicate rotation in the same month (e.g. re-enqueued after a cache flush, or a retried queue job) skips gracefully instead of failing with `Table 'trails_logs_YYYY_MM' already exists`.
- The garbage-collection hook now checks the durable archive state before enqueueing a rotation job instead of relying solely on a flushable cache key.
- Archived log-month registry entries now record their `rowCount` and first/last chain positions on the normal rotation path; a migration backfills existing archives.

## 1.1.0 - 2026-06-24

### Added
- Read-only craft-mcp integration exposing the audit trail to AI assistants via 14 tools (log search/lookup/counts, activity & retention summaries, and integrity verification incl. HMAC, chain, Merkle, anchors, inclusion proofs, and signed compliance certificates). The dependency is soft (`class_exists`-guarded) — Trails runs unchanged when craft-mcp is absent.
- All tools are strictly read-only with PII redacted by default (actor email masked; IP/user-agent/metadata/raw before–after values withheld; session ids never exposed). List/verification calls clamp page and batch sizes.

## 1.0.0 - 2026-04-28

Initial public release.
