<?php

declare(strict_types=1);

namespace Xao;

use DOMDocument;
use Throwable;
use Xao\Exceptions\DomDocException;
use Xao\Exceptions\XmlParseException;

/**
 * CommonMark XML 1.0 Markdown conversion backed by PHC's default-on
 * `markdown-xml` extension (`phc_markdown_to_xml()` / `phc_markdown_to_dom()`).
 */
final class MarkdownToXml
{
    public const COMMONMARK_XML_NS = 'http://commonmark.org/xml/1.0';

    /** @var list<string> */
    private const ALLOWED_OPTIONS = [
        'gfm',
        'sourcepos',
        'unsafe_html',
        'front_matter_delimiter',
    ];

    public static function isAvailable(): bool
    {
        return function_exists('phc_markdown_to_xml') && function_exists('phc_markdown_to_dom');
    }

    /**
     * Validate and normalize options for PHC's markdown-xml extension.
     * Enforces safe defaults (`unsafe_html = false`, `gfm = true`).
     *
     * @param array<string, mixed> $options
     * @return array<string, bool|string>
     */
    public static function normalizeOptions(array $options = []): array
    {
        foreach ($options as $key => $_value) {
            if (!is_string($key) || !in_array($key, self::ALLOWED_OPTIONS, true)) {
                throw new DomDocException(
                    'Unsupported Markdown option: ' . (string) $key,
                    'MARKDOWN_INVALID_OPTION',
                    ['option' => (string) $key]
                );
            }
        }

        $normalized = [
            'gfm' => true,
            'sourcepos' => false,
            'unsafe_html' => false,
        ];

        foreach (['gfm', 'sourcepos', 'unsafe_html'] as $boolKey) {
            if (array_key_exists($boolKey, $options)) {
                if (!is_bool($options[$boolKey])) {
                    throw new DomDocException(
                        "Markdown option '{$boolKey}' must be a boolean.",
                        'MARKDOWN_INVALID_OPTION',
                        ['option' => $boolKey]
                    );
                }
                $normalized[$boolKey] = $options[$boolKey];
            }
        }

        if (array_key_exists('front_matter_delimiter', $options) && $options['front_matter_delimiter'] !== null) {
            if (!is_string($options['front_matter_delimiter']) || trim($options['front_matter_delimiter']) === '') {
                throw new DomDocException(
                    "Markdown option 'front_matter_delimiter' must be a non-empty string.",
                    'MARKDOWN_INVALID_OPTION',
                    ['option' => 'front_matter_delimiter']
                );
            }
            $normalized['front_matter_delimiter'] = $options['front_matter_delimiter'];
        }

        return $normalized;
    }

    /**
     * Convert Markdown source into a CommonMark XML 1.0 string.
     *
     * @param array<string, mixed> $options
     */
    public static function toXml(string $markdown, array $options = []): string
    {
        $normalized = self::normalizeOptions($options);

        if (!function_exists('phc_markdown_to_xml')) {
            throw new DomDocException(
                'PHC markdown-xml extension (phc_markdown_to_xml) is not available.',
                'MARKDOWN_EXTENSION_UNAVAILABLE'
            );
        }

        try {
            $xml = phc_markdown_to_xml($markdown, $normalized);
        } catch (Throwable $e) {
            throw new XmlParseException(
                'Failed to convert Markdown to CommonMark XML: ' . $e->getMessage(),
                'MARKDOWN_PARSE_ERROR',
                [],
                0,
                $e
            );
        }

        if (!is_string($xml) || trim($xml) === '') {
            throw new XmlParseException(
                'Markdown conversion returned empty XML output.',
                'MARKDOWN_PARSE_ERROR'
            );
        }

        return $xml;
    }

    /**
     * Convert Markdown source into a CommonMark XML 1.0 DOMDocument.
     *
     * @param array<string, mixed> $options
     */
    public static function toDom(string $markdown, array $options = []): DOMDocument
    {
        $normalized = self::normalizeOptions($options);

        if (!function_exists('phc_markdown_to_dom')) {
            throw new DomDocException(
                'PHC markdown-xml extension (phc_markdown_to_dom) is not available.',
                'MARKDOWN_EXTENSION_UNAVAILABLE'
            );
        }

        try {
            $dom = phc_markdown_to_dom($markdown, $normalized);
        } catch (Throwable $e) {
            throw new XmlParseException(
                'Failed to convert Markdown to DOMDocument: ' . $e->getMessage(),
                'MARKDOWN_PARSE_ERROR',
                [],
                0,
                $e
            );
        }

        if (!$dom instanceof DOMDocument) {
            throw new XmlParseException(
                'Markdown conversion did not return a DOMDocument.',
                'MARKDOWN_PARSE_ERROR'
            );
        }

        return $dom;
    }

    /**
     * Convert Markdown source into a Xao DomDoc wrapping the CommonMark XML 1.0 tree.
     *
     * @param array<string, mixed> $options
     */
    public static function toDomDoc(string $markdown, array $options = []): DomDoc
    {
        return new DomDoc(self::toDom($markdown, $options));
    }

    /**
     * Safely read a Markdown file (with optional base-directory containment) and convert it to CommonMark XML 1.0.
     *
     * @param array<string, mixed> $options
     */
    public static function fromFileToXml(string $filePath, ?string $baseDir = null, array $options = []): string
    {
        $normalized = self::normalizeOptions($options);
        $contents = self::readSafeMarkdownFile($filePath, $baseDir);
        return self::toXml($contents, $normalized);
    }

    /**
     * Safely read a Markdown file (with optional base-directory containment) and convert it to a CommonMark DOMDocument.
     *
     * @param array<string, mixed> $options
     */
    public static function fromFileToDom(string $filePath, ?string $baseDir = null, array $options = []): DOMDocument
    {
        $normalized = self::normalizeOptions($options);
        $contents = self::readSafeMarkdownFile($filePath, $baseDir);
        return self::toDom($contents, $normalized);
    }

    /**
     * Safely read a Markdown file and wrap the CommonMark XML 1.0 tree in a DomDoc.
     *
     * @param array<string, mixed> $options
     */
    public static function fromFileToDomDoc(string $filePath, ?string $baseDir = null, array $options = []): DomDoc
    {
        return new DomDoc(self::fromFileToDom($filePath, $baseDir, $options));
    }

    /**
     * Enforce traversal and realpath() base-directory containment before reading a Markdown file.
     */
    public static function resolveSafeMarkdownPath(string $filePath, ?string $baseDir = null): string
    {
        if (str_contains($filePath, "\0")) {
            throw new XmlParseException(
                'Markdown file path contains illegal NUL byte.',
                'XML_PATH_TRAVERSAL',
                ['file' => $filePath]
            );
        }

        if ($baseDir !== null) {
            $normalizedSlashes = str_replace('\\', '/', $filePath);
            foreach (explode('/', $normalizedSlashes) as $segment) {
                if ($segment === '..') {
                    throw new XmlParseException(
                        'Markdown file path escapes allowed base directory.',
                        'XML_PATH_TRAVERSAL',
                        ['file' => $filePath]
                    );
                }
            }
        }

        return DomDoc::resolveSafeFilePath($filePath, $baseDir);
    }

    private static function readSafeMarkdownFile(string $filePath, ?string $baseDir): string
    {
        $resolved = self::resolveSafeMarkdownPath($filePath, $baseDir);
        $contents = file_get_contents($resolved);
        if ($contents === false) {
            throw new XmlParseException(
                'Failed to read Markdown file: ' . $filePath,
                'XML_FILE_READ_ERROR',
                ['file' => $filePath]
            );
        }
        return $contents;
    }
}
