<?php

if (!class_exists('RecursiveDOMIterator')) {
    class RecursiveDOMIterator implements RecursiveIterator {
        private int $pos = 0;
        private DOMNodeList $nodeList;
        public function __construct(DOMNode $node) {
            $this->nodeList = $node->childNodes;
        }
        public function current(): DOMNode { return $this->nodeList->item($this->pos); }
        public function key(): int { return $this->pos; }
        public function next(): void { $this->pos++; }
        public function rewind(): void { $this->pos = 0; }
        public function valid(): bool { return $this->pos < $this->nodeList->length; }
        public function hasChildren(): bool {
            $n = $this->nodeList->item($this->pos);
            return $n && $n->hasChildNodes();
        }
        public function getChildren(): RecursiveDOMIterator {
            return new self($this->nodeList->item($this->pos));
        }
    }
}

function sanitizeStudyHtml(string $html): string {
    if (trim($html) === '') return '';

    $allowedTags = [
        'h1','h2','h3','h4','h5','h6','p','br','strong','em','b','i','u','s',
        'ul','ol','li','a','span','div','blockquote','pre','code',
        'table','thead','tbody','tr','th','td','hr','sub','sup','mark','del',
    ];
    $allowedAttrsGlobal  = ['class','style','id'];
    $allowedAttrsPerTag  = [
        'a'  => ['href','title','target','rel'],
        'td' => ['colspan','rowspan'],
        'th' => ['colspan','rowspan','scope'],
        'ol' => ['type','start'],
    ];
    $safeSchemesForHref = ['http','https','mailto'];

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML(
        '<?xml encoding="utf-8"?><div id="__wrap">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    $nodesToRemove = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDOMIterator($dom),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE) continue;
        $tagName = strtolower($node->nodeName);
        if (!in_array($tagName, $allowedTags, true)) {
            $nodesToRemove[] = $node;
            continue;
        }
        $attrsToRemove = [];
        if ($node->hasAttributes()) {
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->name);
                $attrVal  = $attr->value;
                if (preg_match('/^on/i', $attrName)) {
                    $attrsToRemove[] = $attrName;
                    continue;
                }
                if (in_array($attrName, ['href','src','action'], true)) {
                    $scheme = strtolower(parse_url($attrVal, PHP_URL_SCHEME) ?? '');
                    if ($scheme !== '' && !in_array($scheme, $safeSchemesForHref, true)) {
                        $attrsToRemove[] = $attrName;
                        continue;
                    }
                }
                if ($attrName === 'style') {
                    $attr->value = preg_replace('/expression\s*\(|javascript\s*:/i', '', $attrVal);
                    continue;
                }
                $allowed = array_merge($allowedAttrsGlobal, $allowedAttrsPerTag[$tagName] ?? []);
                if (!in_array($attrName, $allowed, true)) {
                    $attrsToRemove[] = $attrName;
                }
            }
        }
        foreach ($attrsToRemove as $a) $node->removeAttribute($a);
    }

    foreach ($nodesToRemove as $node) {
        if (!$node->parentNode) continue;
        while ($node->firstChild) {
            $node->parentNode->insertBefore($node->firstChild, $node);
        }
        $node->parentNode->removeChild($node);
    }

    $wrap   = $dom->getElementById('__wrap');
    $result = '';
    if ($wrap) {
        foreach ($wrap->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }
    }
    return $result;
}
