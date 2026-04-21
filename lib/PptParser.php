<?php

class PptParser {
    private string $filePath;

    public function __construct(string $filePath) {
        $this->filePath = $filePath;
    }

    public function extractSlides(): array {
        $zip = new ZipArchive();
        if ($zip->open($this->filePath) !== true) {
            return [];
        }

        $slides = [];
        $slideIndex = 1;

        while (true) {
            $slidePath = "ppt/slides/slide{$slideIndex}.xml";
            $content = $zip->getFromName($slidePath);
            if ($content === false) {
                break;
            }

            $text = $this->extractTextFromSlideXml($content);
            $slides[] = [
                'slide' => $slideIndex,
                'text' => trim($text)
            ];
            $slideIndex++;
        }

        $zip->close();
        return $slides;
    }

    private function extractTextFromSlideXml(string $xml): string {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

        $textNodes = $xpath->query('//a:t');
        $parts = [];
        $lastParent = null;

        foreach ($textNodes as $node) {
            $paragraph = $node->parentNode;
            while ($paragraph && $paragraph->localName !== 'p') {
                $paragraph = $paragraph->parentNode;
            }

            if ($paragraph !== $lastParent && $lastParent !== null) {
                $parts[] = "\n";
            }
            $lastParent = $paragraph;
            $parts[] = $node->textContent;
        }

        return implode('', $parts);
    }

    public function saveAsJson(string $lessonId): string {
        $slides = $this->extractSlides();
        $outputDir = BASE_PATH . '/uploads/ppt_data';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        $outputPath = $outputDir . '/' . $lessonId . '.json';
        file_put_contents($outputPath, json_encode($slides, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $outputPath;
    }

    public function generateSlideImages(string $lessonId): array {
        $outputDir = BASE_PATH . '/uploads/ppt_slides/' . $lessonId;
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $existingImages = glob($outputDir . '/slide-*.png');
        if (!empty($existingImages)) {
            sort($existingImages);
            $images = [];
            foreach ($existingImages as $img) {
                $images[] = '/uploads/ppt_slides/' . $lessonId . '/' . basename($img);
            }
            return $images;
        }

        $tmpDir = sys_get_temp_dir() . '/ppt_convert_' . $lessonId;
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $pptFile = realpath($this->filePath);
        if (!$pptFile) {
            return [];
        }

        $loPath = trim(shell_exec('which libreoffice 2>/dev/null') ?: '');
        $pdftoppmPath = trim(shell_exec('which pdftoppm 2>/dev/null') ?: '');
        if (empty($loPath) || empty($pdftoppmPath)) {
            $this->cleanupDir($tmpDir);
            return $this->generateSlideImagesFromText($lessonId, $outputDir);
        }

        $cmd = 'HOME=/tmp libreoffice --headless --convert-to pdf --outdir ' . escapeshellarg($tmpDir) . ' ' . escapeshellarg($pptFile) . ' 2>&1';
        exec($cmd, $output, $returnCode);

        $pdfFiles = glob($tmpDir . '/*.pdf');
        if (empty($pdfFiles)) {
            $this->cleanupDir($tmpDir);
            return $this->generateSlideImagesFromText($lessonId, $outputDir);
        }

        $pdfFile = $pdfFiles[0];

        $cmd2 = 'pdftoppm -png -r 300 ' . escapeshellarg($pdfFile) . ' ' . escapeshellarg($outputDir . '/slide') . ' 2>&1';
        exec($cmd2, $output2, $returnCode2);

        $this->cleanupDir($tmpDir);

        $generatedImages = glob($outputDir . '/slide-*.png');
        if (empty($generatedImages)) {
            return $this->generateSlideImagesFromText($lessonId, $outputDir);
        }

        sort($generatedImages);
        $images = [];
        foreach ($generatedImages as $img) {
            $images[] = '/uploads/ppt_slides/' . $lessonId . '/' . basename($img);
        }

        return $images;
    }

    public function generateTranslatedSlideImages(string $lessonId, string $langCode, callable $translateFn): array {
        $outputDir = BASE_PATH . '/uploads/ppt_slides/' . $lessonId . '/' . $langCode;
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $existingImages = glob($outputDir . '/slide-*.png');
        if (!empty($existingImages)) {
            sort($existingImages);
            $images = [];
            foreach ($existingImages as $img) {
                $images[] = '/uploads/ppt_slides/' . $lessonId . '/' . $langCode . '/' . basename($img);
            }
            return $images;
        }

        $zip = new ZipArchive();
        if ($zip->open($this->filePath) !== true) {
            return [];
        }

        $tmpDir = sys_get_temp_dir() . '/ppt_translate_' . $lessonId . '_' . $langCode . '_' . uniqid();
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $translatedPptx = $tmpDir . '/translated.pptx';
        copy($this->filePath, $translatedPptx);
        $zip->close();

        $tZip = new ZipArchive();
        if ($tZip->open($translatedPptx) !== true) {
            $this->cleanupDir($tmpDir);
            return [];
        }

        $slideIndex = 1;
        while (true) {
            $slidePath = "ppt/slides/slide{$slideIndex}.xml";
            $content = $tZip->getFromName($slidePath);
            if ($content === false) break;

            $translatedXml = $this->translateSlideXml($content, $langCode, $translateFn);
            $tZip->addFromString($slidePath, $translatedXml);
            $slideIndex++;
        }
        $tZip->close();

        $loPath = trim(shell_exec('which libreoffice 2>/dev/null') ?: '');
        $pdftoppmPath = trim(shell_exec('which pdftoppm 2>/dev/null') ?: '');
        if (empty($loPath) || empty($pdftoppmPath)) {
            $this->cleanupDir($tmpDir);
            return $this->generateSlideImagesFromText($lessonId, $outputDir, $langCode, $translateFn);
        }

        $cmd = 'HOME=/tmp libreoffice --headless --convert-to pdf --outdir ' . escapeshellarg($tmpDir) . ' ' . escapeshellarg($translatedPptx) . ' 2>&1';
        exec($cmd, $output, $returnCode);

        $pdfFiles = glob($tmpDir . '/*.pdf');
        if (empty($pdfFiles)) {
            $this->cleanupDir($tmpDir);
            return $this->generateSlideImagesFromText($lessonId, $outputDir, $langCode, $translateFn);
        }

        $cmd2 = 'pdftoppm -png -r 200 ' . escapeshellarg($pdfFiles[0]) . ' ' . escapeshellarg($outputDir . '/slide') . ' 2>&1';
        exec($cmd2, $output2, $returnCode2);

        $this->cleanupDir($tmpDir);

        $generatedImages = glob($outputDir . '/slide-*.png');
        if (empty($generatedImages)) {
            return $this->generateSlideImagesFromText($lessonId, $outputDir, $langCode, $translateFn);
        }

        sort($generatedImages);
        $images = [];
        foreach ($generatedImages as $img) {
            $images[] = '/uploads/ppt_slides/' . $lessonId . '/' . $langCode . '/' . basename($img);
        }
        return $images;
    }

    private function translateSlideXml(string $xml, string $langCode, callable $translateFn): string {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

        $paragraphs = $xpath->query('//a:p');
        foreach ($paragraphs as $para) {
            $runs = $xpath->query('.//a:r', $para);
            $fullText = '';
            foreach ($runs as $run) {
                $tNodes = $xpath->query('.//a:t', $run);
                foreach ($tNodes as $t) {
                    $fullText .= $t->textContent;
                }
            }

            $fullText = trim($fullText);
            if (empty($fullText)) continue;

            $translated = $translateFn($fullText, $langCode);
            if (empty($translated) || $translated === $fullText) continue;

            $firstRun = true;
            foreach ($runs as $run) {
                $tNodes = $xpath->query('.//a:t', $run);
                foreach ($tNodes as $t) {
                    if ($firstRun) {
                        $t->textContent = $translated;
                        $firstRun = false;
                    } else {
                        $t->textContent = '';
                    }
                }
            }
        }

        return $dom->saveXML();
    }

    public function generateSlideImagesFromText(string $lessonId, string $outputDir, string $langCode = '', ?callable $translateFn = null, array $preTranslatedTexts = [], ?array $slidesOverride = null, int $expectedCount = 0): array {
        if ($slidesOverride !== null) {
            $slides = $slidesOverride;
        } else {
            $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '.json';
            if (!file_exists($jsonPath)) {
                $slides = $this->extractSlides();
                if (empty($slides)) return [];
            } else {
                $slides = json_decode(file_get_contents($jsonPath), true);
                if (empty($slides)) return [];
            }
        }

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $existingImages = glob($outputDir . '/slide-*.png');
        if (!empty($existingImages) && ($expectedCount === 0 || count($existingImages) === $expectedCount)) {
            sort($existingImages);
            $images = [];
            foreach ($existingImages as $img) {
                $relPath = str_replace(BASE_PATH, '', $img);
                $images[] = $relPath;
            }
            return $images;
        }

        $width = 1280;
        $height = 720;
        $poppinsRegular = BASE_PATH . '/assets/fonts/Poppins-Regular.ttf';
        $poppinsBold = BASE_PATH . '/assets/fonts/Poppins-Bold.ttf';
        $fontRegular = file_exists($poppinsRegular) ? $poppinsRegular : '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        $fontBold = file_exists($poppinsBold) ? $poppinsBold : '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        if (!file_exists($fontRegular)) $fontRegular = '';
        if (!file_exists($fontBold)) $fontBold = $fontRegular;

        $scriptFont = $this->getScriptFont($langCode);
        if ($scriptFont) {
            $fontRegular = $scriptFont;
            $fontBold = $scriptFont;
        }

        $bgColors = [
            [25, 42, 86],
            [30, 60, 114],
            [20, 50, 80],
            [40, 30, 90],
            [10, 60, 100],
        ];

        $images = [];
        foreach ($slides as $i => $slideData) {
            $slideNum = $i + 1;
            $text = $slideData['text'] ?? '';
            if (empty($text) && (isset($slideData['title']) || isset($slideData['description']))) {
                $text = trim(($slideData['title'] ?? '') . "\n" . ($slideData['description'] ?? ''));
            }
            if (!empty($preTranslatedTexts) && isset($preTranslatedTexts[$i]) && !empty($preTranslatedTexts[$i])) {
                $text = $preTranslatedTexts[$i];
            } elseif ($translateFn && !empty($langCode) && $langCode !== 'en') {
                $text = $translateFn($text, $langCode);
            }

            $img = imagecreatetruecolor($width, $height);
            imagesavealpha($img, true);

            $customBg = $slideData['bg_color'] ?? '';
            if (!empty($customBg) && preg_match('/^#([0-9a-fA-F]{6})$/', $customBg)) {
                $r = hexdec(substr($customBg, 1, 2));
                $g = hexdec(substr($customBg, 3, 2));
                $b = hexdec(substr($customBg, 5, 2));
                $bgColor = [$r, $g, $b];
            } else {
                $bgColor = $bgColors[$i % count($bgColors)];
            }
            $bg = imagecolorallocate($img, $bgColor[0], $bgColor[1], $bgColor[2]);
            imagefill($img, 0, 0, $bg);

            $accentColor = imagecolorallocatealpha($img, 255, 255, 255, 115);
            imagefilledrectangle($img, 0, $height - 6, $width, $height, $accentColor);

            $white = imagecolorallocate($img, 255, 255, 255);
            $lightGray = imagecolorallocate($img, 180, 195, 220);
            $dimWhite = imagecolorallocate($img, 220, 230, 245);

            $slideLabel = 'Slide ' . $slideNum;
            if ($fontRegular) {
                imagettftext($img, 11, 0, $width - 100, 30, $lightGray, $fontRegular, $slideLabel);
            } else {
                imagestring($img, 3, $width - 80, 15, $slideLabel, $lightGray);
            }

            $lines = explode("\n", $text);
            $y = 80;
            $marginX = 60;
            $maxWidth = $width - ($marginX * 2);
            $isFirstLine = true;

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) {
                    $y += 20;
                    continue;
                }

                if ($fontRegular) {
                    $fontSize = $isFirstLine ? 26 : 16;
                    $font = $isFirstLine ? $fontBold : $fontRegular;
                    $color = $isFirstLine ? $white : $dimWhite;
                    $lineSpacing = $isFirstLine ? 40 : 28;

                    $wrappedLines = $this->wrapTextTTF($line, $font, $fontSize, $maxWidth);
                    foreach ($wrappedLines as $wl) {
                        if ($y > $height - 40) break 2;
                        imagettftext($img, $fontSize, 0, $marginX, $y, $color, $font, $wl);
                        $y += $lineSpacing;
                    }

                    if ($isFirstLine) {
                        $y += 10;
                        $dividerColor = imagecolorallocatealpha($img, 255, 255, 255, 95);
                        imageline($img, $marginX, $y, $width - $marginX, $y, $dividerColor);
                        $y += 20;
                    }
                } else {
                    $font = $isFirstLine ? 5 : 4;
                    $color = $isFirstLine ? $white : $dimWhite;
                    $words = explode(' ', $line);
                    $currentLine = '';
                    foreach ($words as $word) {
                        $testLine = $currentLine ? $currentLine . ' ' . $word : $word;
                        $testWidth = imagefontwidth($font) * strlen($testLine);
                        if ($testWidth > $maxWidth && $currentLine) {
                            if ($y > $height - 30) break 3;
                            imagestring($img, $font, $marginX, $y, $currentLine, $color);
                            $y += imagefontheight($font) + 4;
                            $currentLine = $word;
                        } else {
                            $currentLine = $testLine;
                        }
                    }
                    if ($currentLine) {
                        imagestring($img, $font, $marginX, $y, $currentLine, $color);
                        $y += imagefontheight($font) + 6;
                    }

                    if ($isFirstLine) {
                        $y += 10;
                    }
                }

                $isFirstLine = false;
            }

            $filename = sprintf('slide-%02d.png', $slideNum);
            $filepath = $outputDir . '/' . $filename;
            imagepng($img, $filepath);
            imagedestroy($img);

            $relPath = str_replace(BASE_PATH, '', $filepath);
            $images[] = $relPath;
        }

        return $images;
    }

    private function wrapTextTTF(string $text, string $font, float $size, int $maxWidth): array {
        $words = explode(' ', $text);
        $lines = [];
        $currentLine = '';

        foreach ($words as $word) {
            $testLine = $currentLine ? $currentLine . ' ' . $word : $word;
            $bbox = imagettfbbox($size, 0, $font, $testLine);
            $testWidth = abs($bbox[2] - $bbox[0]);

            if ($testWidth > $maxWidth && $currentLine) {
                $lines[] = $currentLine;
                $currentLine = $word;
            } else {
                $currentLine = $testLine;
            }
        }
        if ($currentLine) {
            $lines[] = $currentLine;
        }

        return $lines;
    }

    private function getScriptFont(string $langCode): string {
        $langCode = strtolower(explode('-', str_replace('_', '-', $langCode))[0]);

        $fontMap = [
            'hi' => 'NotoSansDevanagari-Regular.ttf',
            'mr' => 'NotoSansDevanagari-Regular.ttf',
            'ne' => 'NotoSansDevanagari-Regular.ttf',
            'sa' => 'NotoSansDevanagari-Regular.ttf',
            'bn' => 'NotoSansBengali-Regular.ttf',
            'as' => 'NotoSansBengali-Regular.ttf',
            'te' => 'NotoSansTelugu-Regular.ttf',
            'ta' => 'NotoSansTamil-Regular.ttf',
            'gu' => 'NotoSansGujarati-Regular.ttf',
            'kn' => 'NotoSansKannada-Regular.ttf',
            'ml' => 'NotoSansMalayalam-Regular.ttf',
            'pa' => 'NotoSansGurmukhi-Regular.ttf',
            'or' => 'NotoSansOriya-Regular.ttf',
            'si' => 'NotoSansSinhala-Regular.ttf',
            'ur' => 'NotoSansArabic-Regular.ttf',
            'ar' => 'NotoSansArabic-Regular.ttf',
            'fa' => 'NotoSansArabic-Regular.ttf',
            'th' => 'NotoSansThai-Regular.ttf',
            'ja' => 'NotoSansJP-Regular.ttf',
            'ko' => 'NotoSansKR-Regular.ttf',
            'zh' => 'NotoSansSC-Regular.ttf',
        ];

        if (!isset($fontMap[$langCode])) {
            return '';
        }

        $fontFile = $fontMap[$langCode];
        $projectFontsDir = BASE_PATH . '/assets/fonts';
        $fontPath = $projectFontsDir . '/' . $fontFile;

        if (file_exists($fontPath)) {
            return $fontPath;
        }

        $localFontsDir = ($_SERVER['HOME'] ?? '/home/runner') . '/.local/share/fonts';
        $localPath = $localFontsDir . '/' . $fontFile;
        if (file_exists($localPath)) {
            return $localPath;
        }

        return '';
    }

    private function cleanupDir(string $dir): void {
        if (!is_dir($dir)) return;
        $files = glob($dir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) unlink($file);
        }
        @rmdir($dir);
    }
}
