# Handoff

[Deutsch](HANDOFF.de.md)

Start from the local `suite` branch in the 4images workspace. Read [project rules](../AGENTS.md), [baseline provenance](UPSTREAM-BASELINE.md), [feature inventory](INVENTORY.md), [architecture](ARCHITECTURE.md) and [status](PROJECT-STATUS.md). The origin and upstream remotes already exist with disabled push URLs.

Run `php dev/patch.php` to check the known file states and `docker compose ps` to check the local runtime. The generated tree and test data are under the ignored `.local/` and the Compose database volume. Keep the synthetic DB when running ordinary code checks. For a fresh install test use an independently prepared, empty 4cms fixture. Do not reuse the original installer on an existing schema or another project. The upstream ZIP is the source of the original file versions, and `dev/baseline.json` pins its digest. `.local/evidence/` holds local test records and browser captures.

Expand the known-source compatibility checks into functional tests for media and PHP diagnostics, including CAPTCHA and uploads. The headless GD tests for synthetic files already cover GIF, JPEG and PNG. Add a verified `utf8mb4` schema path and a full data restore test before upgrading an existing schema. Keep subsequent patches source-bound, model file and database recovery separately, and record compatibility by runtime and by exercised flow. Use browser and accessibility skills when creating the Tabler and Flowbite interfaces. Release and repository changes require the owner and rights holder decisions described in the architecture.
