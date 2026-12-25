---
title: XSLT 3.0 Pipeline Guide
slug: xao-xslt3
---

## Pluggable Server-Side XSLT 3.0

`Xao\Xslt\Transformer::createDefault()` automatically selects `PhcNativeXsltDriver` when PHC's default-on `xsl3` (`xee-xslt` / `xot`) extension is loaded, requiring zero sidecar processes and `allow_network = false`.

- **Primary:** `PhcNativeXsltDriver` (in-process Rust XSLT 3.0).
- **Distributed:** `SaxonHttpDriver` over loopback or remote HTTP.
- **Fallback:** `ClientSideXslDriver` emitting `<?xml-stylesheet?>`.
