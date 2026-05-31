# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.1.0 - 2026-05-31

Initial development scaffold. No end-user functionality yet — the scanner, rule
engine, and admin UI are being built out against [SPEC.md](SPEC.md).

### Added
- Main plugin bootstrap (`content-cleanup-kit.php`) with header metadata, `CCK_*`
  constants, and a class autoloader mapping `CCK_*` / `CCK_Rules_*` to
  `includes/` and `includes/rules/`.
- GitHub-Releases auto-update pipeline per the workspace standard: vendored
  Plugin Update Checker (v5), `includes/updater.php`, `build.sh`, and the
  `release.yml` GitHub Actions workflow.
- Release metadata: `readme.txt`, `LICENSE` (GPLv2), and this changelog.
