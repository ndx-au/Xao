<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use Xao\DomDoc;
use Xao\Exceptions\DomDocException;
use Xao\Exceptions\XmlParseException;
use Xao\MarkdownToXml;
use Xao\Xslt\PhcNativeXsltDriver;
use Xao\Xslt\Transformer;

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        echo "FAIL: {$message}\n";
        exit(1);
    }
}

$tmpRoot = sys_get_temp_dir() . '/xao_markdown_test_' . uniqid('', true);
$subDir = $tmpRoot . '/articles';
mkdir($subDir, 0700, true);

$sampleMd = <<<'MD'
---
title: Sample Article
---

# Aggregated Heading

A paragraph with **bold** text and `inline_code`.

| Feature | Status |
|---|---|
| CommonMark | Ready |

- [x] Safe default
- [ ] Unsafe HTML

<script>alert('xss')</script>

```php
echo "Xao";
```
MD;

$outsideMd = $tmpRoot . '/secret.md';
$insideMd = $subDir . '/sample.md';
file_put_contents($outsideMd, "# Secret Outside Root\n");
file_put_contents($insideMd, $sampleMd);

try {
    // 1. Default option normalization enforces safe unsafe_html = false and gfm = true
    $defaults = MarkdownToXml::normalizeOptions();
    assertTrue($defaults['unsafe_html'] === false, 'Default unsafe_html must be false');
    assertTrue($defaults['gfm'] === true, 'Default gfm must be true');
    assertTrue($defaults['sourcepos'] === false, 'Default sourcepos must be false');

    $withFm = MarkdownToXml::normalizeOptions(['front_matter_delimiter' => '---', 'sourcepos' => true]);
    assertTrue($withFm['front_matter_delimiter'] === '---', 'front_matter_delimiter should be preserved');
    assertTrue($withFm['sourcepos'] === true, 'sourcepos should be preserved');
    assertTrue($withFm['unsafe_html'] === false, 'unsafe_html must stay false unless explicitly enabled');

    // 2. Invalid options rejected with structured DomDocException
    $badOptions = [
        ['unknown_flag' => true],
        ['unsafe_html' => 'yes'],
        ['gfm' => 1],
        ['front_matter_delimiter' => '   '],
    ];
    foreach ($badOptions as $opts) {
        $threw = false;
        try {
            MarkdownToXml::normalizeOptions($opts);
        } catch (DomDocException $e) {
            $threw = $e->getErrorCode() === 'MARKDOWN_INVALID_OPTION';
        }
        assertTrue($threw, 'Invalid Markdown options must throw MARKDOWN_INVALID_OPTION');
    }

    // 3. Path traversal & containment known-bad controls (run identically on PHC and PHP 8.4)
    $traversalCases = [
        [$subDir . '/../../etc/passwd', 'XML_PATH_TRAVERSAL'],
        [$subDir . '/../secret.md', 'XML_PATH_TRAVERSAL'],
        [$outsideMd, 'XML_PATH_TRAVERSAL'],
        [$subDir . "/sample.md\0.txt", 'XML_PATH_TRAVERSAL'],
        [$subDir . '/does-not-exist.md', 'XML_FILE_NOT_FOUND'],
    ];
    foreach ($traversalCases as [$badPath, $expectedCode]) {
        $threw = false;
        $actualCode = '';
        try {
            $doc = new DomDoc('page');
            $doc->ndConsumeMarkdownFile($badPath, null, $subDir);
        } catch (XmlParseException $e) {
            $threw = true;
            $actualCode = $e->getErrorCode();
        }
        assertTrue($threw, "ndConsumeMarkdownFile must reject {$badPath}");
        assertTrue(
            $actualCode === $expectedCode,
            "Expected error code {$expectedCode} for {$badPath}, got {$actualCode}"
        );
    }

    // 4. Live CommonMark XML 1.0 tests when PHC markdown-xml extension is available
    if (MarkdownToXml::isAvailable()) {
        $xml = MarkdownToXml::toXml($sampleMd, ['front_matter_delimiter' => '---']);
        assertTrue(str_contains($xml, MarkdownToXml::COMMONMARK_XML_NS), 'CommonMark XML must declare namespace');
        assertTrue(!str_contains($xml, '<script>'), 'Default unsafe_html=false must never emit raw <script> tag');
        assertTrue(str_contains($xml, '<frontmatter'), 'front_matter_delimiter must emit a <frontmatter> element');

        // DomDoc::ndConsumeMarkdown() preserves http://commonmark.org/xml/1.0 namespace
        $doc = new DomDoc('page');
        $doc->ndAppendToRoot('title', 'Markdown Conglomeration');
        $articleNode = $doc->ndAppendToRoot('article', null, ['slug' => 'sample']);
        $doc->ndConsumeMarkdown($sampleMd, $articleNode, ['front_matter_delimiter' => '---']);

        $serialized = $doc->toXml(true);
        assertTrue(str_contains($serialized, 'xmlns="http://commonmark.org/xml/1.0"'), 'Serialized DomDoc must preserve CommonMark namespace');
        assertTrue(!str_contains($serialized, '<script>'), 'Serialized DomDoc must not contain raw <script>');

        $ns = ['cm' => MarkdownToXml::COMMONMARK_XML_NS];
        $headings = $doc->arrGetByXpath('//cm:heading[@level="1"]', null, $ns);
        assertTrue(count($headings) === 1, 'Expected 1 CommonMark level-1 heading via namespaced XPath');
        assertTrue(trim($headings[0]->textContent) === 'Aggregated Heading', 'Expected heading text match');

        $tables = $doc->arrGetByXpath('//cm:table', null, $ns);
        assertTrue(count($tables) === 1, 'Expected GFM table element');

        $tasks = $doc->arrGetByXpath('//cm:taskitem', null, $ns);
        assertTrue(count($tasks) === 2, 'Expected 2 GFM task items');

        // DomDoc::ndConsumeMarkdownFile() with baseDir containment
        $fileDoc = new DomDoc('catalog_detail');
        $items = $fileDoc->ndAppendToRoot('items');
        $item = $fileDoc->ndAppendToNode($items, 'item');
        $fileDoc->ndAppendToNode($item, 'slug', 'sample');
        $fileDoc->ndAppendToNode($item, 'title', 'Sample Item');
        $fileDoc->ndAppendToNode($item, 'category', 'core');
        $fileDoc->ndAppendToNode($item, 'summary', 'Summary line');
        $fileDoc->ndAppendToNode($item, 'body', 'Body line');
        $fileDoc->ndAppendToRoot('notes');
        $fileArticle = $fileDoc->ndAppendToRoot('article', null, ['slug' => 'sample']);
        $fileDoc->ndConsumeMarkdownFile($insideMd, $fileArticle, $subDir, ['front_matter_delimiter' => '---']);

        // End-to-end native XSLT 3.0 rendering through stylesheets/catalog-detail.xsl + commonmark.xsl
        if (PhcNativeXsltDriver::isAvailable()) {
            $xslRoot = dirname(__DIR__) . '/stylesheets';
            $transformer = new Transformer(new PhcNativeXsltDriver($xslRoot), $xslRoot);
            $html = $transformer->transform($fileDoc, 'catalog-detail.xsl', [
                'siteTitle' => 'Xao Test',
                'csrfToken' => str_repeat('a', 64),
                'flashMessage' => '',
            ]);
            assertTrue(str_contains($html, 'data-source="markdown"'), 'Rendered HTML must contain markdown article section');
            assertTrue(str_contains($html, 'Aggregated Heading'), 'Rendered HTML must contain Markdown heading');
            assertTrue(str_contains($html, '<table>'), 'Rendered HTML must contain GFM table');
            assertTrue(str_contains($html, '<code>inline_code</code>'), 'Rendered HTML must contain inline code');
            assertTrue(!str_contains($html, 'title: Sample Article'), 'commonmark.xsl must suppress <cm:frontmatter> in rendered HTML');
            assertTrue(!str_contains($html, '<script>alert'), 'Known-bad control: raw <script> must never appear in HTML');
        }
    } else {
        // On non-PHC runtimes without markdown-xml, calls fail cleanly with MARKDOWN_EXTENSION_UNAVAILABLE
        $caught = false;
        try {
            MarkdownToXml::toXml('# Hello');
        } catch (DomDocException $e) {
            $caught = $e->getErrorCode() === 'MARKDOWN_EXTENSION_UNAVAILABLE';
        }
        assertTrue($caught, 'Missing markdown-xml extension must throw MARKDOWN_EXTENSION_UNAVAILABLE');
    }
} finally {
    @unlink($insideMd);
    @unlink($outsideMd);
    @rmdir($subDir);
    @rmdir($tmpRoot);
}

echo "markdown_to_xml_test: ok\n";
