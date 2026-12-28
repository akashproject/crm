<?php

describe('AssetController', function (): void {
    it('serves administrator and shared assets with accurate mime types', function (string $url, string $expectedContentType): void {
        $response = $this->get($url);

        $response->assertOk();
        expect($response->headers->get('Content-Type'))->toContain($expectedContentType);
    })->with([
        'css' => ['http://admin.crm.local/assets/administrator/vendor/css/core.css', 'text/css'],
        'js' => ['http://admin.crm.local/assets/administrator/js/main.js', 'application/javascript'],
        'woff2' => ['http://admin.crm.local/assets/administrator/vendor/fonts/boxicons/boxicons.woff2', 'font/woff2'],
        'root logo png' => ['http://crm.local/assets/logo.png', 'image/png'],
    ]);

    it('rejects missing assets, path traversal, dotfiles, and non-asset extensions with 404', function (string $path): void {
        $this->get("http://admin.crm.local/assets/{$path}")
            ->assertNotFound();
    })->with([
        'missing file' => 'administrator/css/does-not-exist.css',
        'dotdot traversal' => '../.env',
        'encoded traversal' => '%2e%2e%2f.env',
        'nested traversal' => 'administrator/../../composer.json',
        'encoded backslash traversal' => '..%5Ccomposer.json',
        'hidden file' => '.env',
    ]);
});
