#!/usr/bin/env -S php -dextension=modules/html_inspector.so
<?php

function extract_anchors(string $html_utf8, string $document_uri)
{
    $doc = new HtmlInspector\HtmlDocument($html_utf8);
    $base_node = $doc->select(0)->child()->name('html')->child()->name('head')->child()
        ->name('base')->iterate();
    $base = HtmlInspector\resolve_iri($doc->get_attribute($base_node, 'href'), $document_uri);
    $base ??= $document_uri;
    $selector = $doc->select(0)->descendant()->name('a')->attribute_starts_with('href', '#')->not();
    while (($node_a = $selector->iterate()) !== -1) {
        $href = $doc->get_attribute($node_a, 'href');
        $uri = HtmlInspector\resolve_iri($href, $base);
        print("$uri\n");
    }
}

function benchmark_HtmlInspector()
{
    $html = file_get_contents('./test-html.html');

    $time = microtime(true);
    $num = 0;
    for ($i = 0; $i < 200; ++$i) {
        $doc = new HtmlInspector\HtmlDocument($html);
        $selector = $doc->select(0)->descendant()->name('a');
        while (($node = $selector->iterate()) != -1) {
            //$doc->get_outer_html($node);
            $href = $doc->get_attribute($node, 'href');
            $num += strlen($href);
        }
    }
    print($i / (microtime(true) - $time) . " / second");
    print(" (" . $num / $i . ")\n");
}

function benchmark_libxml2()
{
    $html = file_get_contents('./test-html.html');

    $time = microtime(true);
    $num = 0;
    for ($i = 0; $i < 100; ++$i) {
        $doc = new DOMDocument;
        $doc->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        foreach ($xpath->query('//a') as $a) {
            $num += strlen($a->getAttribute('href'));
        }
    }
    print($i / (microtime(true) - $time) . " / second");
    print(" (" . $num / $i . ")\n");
}

function main()
{
    extract_anchors(file_get_contents("test-html.html"), "https://example.org/");
    benchmark_HtmlInspector();
    benchmark_libxml2();
}

main();
