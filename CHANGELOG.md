# Changelog

All notable changes to **Xao** are documented in this file.

## [1.0.0-beta.1] — Unreleased (Beta Candidate)

First PHC-native PHP 8 beta release of **Xao** (XML Application Objects), replacing the legacy PHP 4 `domxml` / Sablotron / PEAR `DB` codebase with a zero-dependency PHP 8 framework built for the Rust-based [PHC](https://github.com/ndx-au/PHC) runtime (`xsl3` + `markdown-xml` default build, PHC 1.0 `phc.toml` schema).

### Added

- **Core XML Application Objects (`P00`–`P01`):**
  - Strict PHP 8 `Xao\XaoRoot`, `Xao\DomDoc`, `Xao\DomFactory`, `Xao\DbToXml` (`PDO` / `PDOStatement` / iterables), and structured `Xao\Exceptions\*` hierarchy.
  - Zero-dependency PSR-4 autoloader (`src/autoload.php`) compatible with PHC `[code] preload`.
  - Namespace-aware DOM and XPath 3.1 helpers (`ndAppendToNodeNS()`, `ndAppendToRootNS()`, `arrGetElementsByTagNameNS()`, `ndImportNode()`, `toCanonicalXml()`, `xpath()`, `arrGetByXpath()`, `evaluateXpath()`).
- **Pluggable XSLT 3.0 Transformation (`P02`, `P05`):**
  - `Xao\Xslt\XsltDriverInterface` and `Xao\Xslt\Transformer::createDefault()` with stylesheet-root `realpath()` containment.
  - `Xao\Xslt\PhcNativeXsltDriver` (default when `extension_loaded('xsl')` is true): in-process pure-Rust XSLT 3.0 (`xee-xslt`/`xot`) with relative `<xsl:include>` support, zero external sidecar, and `allow_network = false`.
  - `Xao\Xslt\SaxonHttpDriver` (distributed/HTTP sidecar in `tools/xslt-sidecar/`) and `Xao\Xslt\ClientSideXslDriver` fallback.
- **CommonMark XML 1.0 Markdown Aggregation (`P06`):**
  - `Xao\MarkdownToXml` wrapping PHC's default-on `phc_markdown_to_xml()` and `phc_markdown_to_dom()` (`comrak`) with safe defaults (`unsafe_html = false`, `gfm = true`), option validation (`gfm`, `sourcepos`, `unsafe_html`, `front_matter_delimiter`), and traversal/`realpath()` containment.
  - `DomDoc::ndConsumeMarkdown()` and `DomDoc::ndConsumeMarkdownFile()` preserving `xmlns="http://commonmark.org/xml/1.0"`.
  - Reusable XSLT 3.0 CommonMark stylesheet (`stylesheets/commonmark.xsl`) and SQLite + Markdown conglomeration in the built-in reference app (`/catalog/{slug}` and `/catalog/{slug}.xml`).
- **Content Callbacks & Release-Scoped Page Cache:**
  - Document-local Content Callbacks on `DomDoc`: `onElement()`, `onXPath()`, and `processContentCallbacks()`.
  - `Xao\Cache\PageCache` (`forApp()`, `remember()`, `get()`, `getEntry()`, `put()`, `ttlSeconds()`) with release-scoped cache keys and remaining-TTL metadata.
- **Reference App, Testing & CI (`P03`–`P04`, PHC 1.0 Migration):**
  - Stateless, worker-safe `Xao\AppDoc` and `Xao\App\ReferenceApp` (SQLite catalog + Markdown articles + sessions + CSRF + gated debug mode).
  - PHC 1.0 `phc.toml` configuration (`[http]`, `[runtime]`, `[code] preload`, `[sandbox]`, `[php.ini]`), `scripts/test.sh` (15 PHC vs PHP 8.4 parity tests), `scripts/smoke-serve.sh` (`checked` + `immutable` preload live HTTP checks), and GitHub Actions CI.

### Removed

- Legacy PHP 4 `classes/` implementation, `docs/tutorials/`, static 2003 phpDocumentor HTML, and obsolete 2003 root `index.html` / `index.css` (living documentation now resides in [xao-example-apps/XaoDocs](https://github.com/ndx-au/xao-example-apps/tree/main/XaoDocs)).
