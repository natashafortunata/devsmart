<?php

namespace Tests;

use Illuminate\Support\Arr;
use Illuminate\Testing\Constraints\SeeInOrder;
use Illuminate\Testing\TestResponse;
use Illuminate\Testing\TestResponseAssert as PHPUnit;
use Symfony\Component\HttpFoundation\Response;

/**
 * Respons tes untuk frontend React (Inertia): teks yang tampil di halaman dikirim server sebagai props JSON, sehingga
 * assertSee/assertDontSee mencari di isi props yang sudah didekode (serta JSON formulir yang dimuat saat dialog dibuka).
 * Respons lain (PDF, unduhan, Blade biasa) tetap memakai perilaku bawaan Laravel.
 *
 * @extends TestResponse<Response>
 */
class PageResponse extends TestResponse
{
    private ?string $pageText = null;

    private bool $pageTextResolved = false;

    /**
     * Seluruh nilai props halaman (atau JSON) dalam urutan kirim, satu nilai per baris.
     */
    public function pageText(): ?string
    {
        if (! $this->pageTextResolved) {
            $this->pageTextResolved = true;
            $data = $this->pageData();
            // Kerangka HTML (meta, judul) ikut dicari, tanpa blok JSON halaman itu sendiri.
            $shell = preg_replace('/<script data-page="app" type="application\/json">.*?<\/script>/s', '', (string) $this->getContent());
            $this->pageText = $data === null ? null : $shell."\n".implode("\n", $this->flatten($data));
        }

        return $this->pageText;
    }

    /**
     * @return array<mixed>|null
     */
    private function pageData(): ?array
    {
        $content = (string) $this->getContent();

        if (preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $content, $match)) {
            return json_decode($match[1], true)['props'] ?? [];
        }

        if (str_contains((string) $this->headers->get('Content-Type'), 'json')) {
            $data = json_decode($content, true);

            return is_array($data) ? $data : null;
        }

        return null;
    }

    /**
     * @param  array<mixed>  $data
     * @return list<string>
     */
    private function flatten(array $data): array
    {
        $lines = [];

        foreach ($data as $value) {
            if (is_array($value)) {
                array_push($lines, ...$this->flatten($value));
            } elseif (is_string($value) || is_int($value) || is_float($value)) {
                $lines[] = (string) $value;
            }
        }

        return $lines;
    }

    public function assertSee($value, $escape = true)
    {
        if ($this->pageText() === null) {
            return parent::assertSee($value, $escape);
        }

        foreach (Arr::wrap($value) as $item) {
            PHPUnit::withResponse($this)->assertStringContainsString((string) $item, $this->pageText());
        }

        return $this;
    }

    public function assertDontSee($value, $escape = true)
    {
        if ($this->pageText() === null) {
            return parent::assertDontSee($value, $escape);
        }

        foreach (Arr::wrap($value) as $item) {
            PHPUnit::withResponse($this)->assertStringNotContainsString((string) $item, $this->pageText());
        }

        return $this;
    }

    public function assertSeeText($value, $escape = true)
    {
        return $this->pageText() === null ? parent::assertSeeText($value, $escape) : $this->assertSee($value);
    }

    public function assertDontSeeText($value, $escape = true)
    {
        return $this->pageText() === null ? parent::assertDontSeeText($value, $escape) : $this->assertDontSee($value);
    }

    public function assertSeeInOrder(array $values, $escape = true)
    {
        if ($this->pageText() === null) {
            return parent::assertSeeInOrder($values, $escape);
        }

        PHPUnit::withResponse($this)->assertThat($values, new SeeInOrder($this->pageText()));

        return $this;
    }
}
