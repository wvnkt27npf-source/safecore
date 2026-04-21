<?php

class Lang {
    private string $langDir;
    private string $currentLang;
    private array $translations = [];

    public function __construct(string $langDir, string $currentLang = 'en') {
        $this->langDir = rtrim($langDir, '/');
        $this->currentLang = $currentLang;
        $this->loadTranslations();
    }

    private function loadTranslations(): void {
        $file = $this->langDir . '/' . $this->currentLang . '.json';
        if (file_exists($file)) {
            $content = file_get_contents($file);
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $this->translations = $decoded;
            }
        }
    }

    public function get(string $key, string $default = ''): string {
        $keys = explode('.', $key);
        $value = $this->translations;
        foreach ($keys as $k) {
            if (!is_array($value) || !isset($value[$k])) {
                return $default ?: $key;
            }
            $value = $value[$k];
        }
        return is_string($value) ? $value : ($default ?: $key);
    }

    public function setLang(string $lang): void {
        $this->currentLang = $lang;
        $_SESSION['lang'] = $lang;
        $this->loadTranslations();
    }

    public function getCurrentLang(): string {
        return $this->currentLang;
    }
}
