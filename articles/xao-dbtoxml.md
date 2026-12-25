---
title: PDO DbToXml Guide
slug: xao-dbtoxml
---

## Relational Rows as Structured XML

`Xao\DbToXml` converts `PDO` queries, prepared `PDOStatement` instances, and PHP iterables into clean XML subtrees ready for `DomDoc::ndConsumeDoc()`.

- Zero ORM overhead and zero Composer dependencies.
- Works identically against SQLite PDO under PHC and PHP 8.4.
- Combines seamlessly with CommonMark Markdown fragments in the same `DomDoc` conglomeration tree.
