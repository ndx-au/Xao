---
title: PHC Preload & Worker Safety
slug: phc-worker-mode
---

## Stateless Execution Across Preloaded Generations

Under PHC's 1.0 `phc.toml` schema, `[code] preload = ["src/autoload.php"]` compiles autoloaders once per verified generation.

- Keep controllers and services stateless with zero mutable per-request static properties.
- Validate configurations before deployment with `phc check --config phc.toml`.
- Use `validation = "immutable"` for read-only production releases.
