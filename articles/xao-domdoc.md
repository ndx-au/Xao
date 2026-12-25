---
title: Xao DomDoc Core Guide
slug: xao-domdoc
---

## XML Conglomeration with DomDoc

`Xao\DomDoc` wraps PHP 8 `DOMDocument` and `DOMXPath` to assemble heterogeneous content into one deterministic UTF-8 XML document.

- **XML fragments:** Import sibling documents via `ndConsumeDoc()`, `ndConsumeXml()`, or `ndConsumeFile()`.
- **Markdown aggregation:** Graft CommonMark XML 1.0 trees directly with `ndConsumeMarkdown()` and `ndConsumeMarkdownFile()`, preserving `xmlns="http://commonmark.org/xml/1.0"`.
- **Content callbacks:** Register `onElement()` or `onXPath()` rules and invoke `processContentCallbacks()` before XSLT rendering.

| Capability | Method | Safety Guard |
|---|---|---|
| XML string consumption | `ndConsumeXml()` | `LIBXML_NONET` + structured `XmlParseException` |
| Markdown file consumption | `ndConsumeMarkdownFile()` | `unsafe_html = false` + `realpath()` base-dir containment |
| XPath querying | `arrGetByXpath()` | Registered namespaces + `DomDocException` on syntax error |

```php
$doc = new Xao\DomDoc('page');
$doc->ndConsumeMarkdownFile(__DIR__ . '/article.md', null, __DIR__);
```
