<?php

namespace Tests;

use PHPUnit\Framework\Attributes\Test;

class RawContentTest extends TestCase
{
    #[Test]
    public function markdown_collection_item_has_raw_content()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $yaml_header = implode("\n", ['---', 'title: Test Post', '---']);
        $markdown_content = '### Collection Item Content';
        $files = $this->setupSource([
            '_posts' => [
                'test-post.md' => $yaml_header . "\n" . $markdown_content,
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();
        $this->assertNotNull($post->getRawContent());
        $this->assertEquals($markdown_content, $post->getRawContent());
    }

    #[Test]
    public function raw_content_excludes_front_matter()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $yaml_header = implode("\n", ['---', 'title: Test Post', 'author: John Doe', '---']);
        $markdown_content = "This is the **markdown** content.\n\nWith multiple paragraphs.";
        $files = $this->setupSource([
            '_posts' => [
                'test-post.md' => $yaml_header . "\n" . $markdown_content,
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();
        $rawContent = $post->getRawContent();

        // Should not contain YAML front matter
        $this->assertStringNotContainsString('---', $rawContent);
        $this->assertStringNotContainsString('title:', $rawContent);
        $this->assertStringNotContainsString('author:', $rawContent);

        // Should contain the actual markdown content
        $this->assertStringContainsString('This is the **markdown** content.', $rawContent);
        $this->assertStringContainsString('With multiple paragraphs.', $rawContent);
    }

    #[Test]
    public function raw_content_preserves_markdown_syntax()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $yaml_header = implode("\n", ['---', 'title: Test', '---']);
        $markdown_content = implode("\n", [
            '# Heading 1',
            '',
            '## Heading 2',
            '',
            'This is **bold** and this is *italic*.',
            '',
            '- List item 1',
            '- List item 2',
            '',
            '[Link text](https://example.com)',
        ]);
        $files = $this->setupSource([
            '_posts' => [
                'test-post.md' => $yaml_header . "\n" . $markdown_content,
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();
        $rawContent = $post->getRawContent();

        // Should preserve markdown syntax
        $this->assertStringContainsString('# Heading 1', $rawContent);
        $this->assertStringContainsString('## Heading 2', $rawContent);
        $this->assertStringContainsString('**bold**', $rawContent);
        $this->assertStringContainsString('*italic*', $rawContent);
        $this->assertStringContainsString('- List item 1', $rawContent);
        $this->assertStringContainsString('[Link text](https://example.com)', $rawContent);
    }

    #[Test]
    public function raw_content_differs_from_processed_content()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $yaml_header = implode("\n", ['---', 'title: Test', '---']);
        $markdown_content = 'This is **bold text**.';
        $files = $this->setupSource([
            '_posts' => [
                'test-post.md' => $yaml_header . "\n" . $markdown_content,
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();
        $rawContent = $post->getRawContent();
        $processedContent = $post->getContent();

        // Raw content should have markdown syntax
        $this->assertStringContainsString('**bold text**', $rawContent);

        // Processed content should have HTML
        $this->assertStringContainsString('<strong>bold text</strong>', $processedContent);

        // They should be different
        $this->assertNotEquals($rawContent, $processedContent);
    }

    #[Test]
    public function raw_content_works_with_multiple_collection_items()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $files = $this->setupSource([
            '_posts' => [
                'first-post.md' => "---\ntitle: First\n---\nFirst post content.",
                'second-post.md' => "---\ntitle: Second\n---\nSecond post content.",
                'third-post.md' => "---\ntitle: Third\n---\nThird post content.",
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $posts = $jigsaw->getSiteData()->posts;

        $this->assertCount(3, $posts);

        foreach ($posts as $post) {
            $this->assertNotNull($post->getRawContent());
            $this->assertStringNotContainsString('---', $post->getRawContent());
        }

        // Verify each has correct content
        $firstPost = $posts->firstWhere('title', 'First');
        $this->assertEquals('First post content.', $firstPost->getRawContent());

        $secondPost = $posts->firstWhere('title', 'Second');
        $this->assertEquals('Second post content.', $secondPost->getRawContent());

        $thirdPost = $posts->firstWhere('title', 'Third');
        $this->assertEquals('Third post content.', $thirdPost->getRawContent());
    }

    #[Test]
    public function raw_content_handles_markdown_with_no_front_matter()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $markdown_content = 'Just markdown content, no front matter.';
        $files = $this->setupSource([
            '_posts' => [
                'test-post.md' => $markdown_content,
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();

        // Should return the content as-is when there's no front matter
        $this->assertEquals($markdown_content, $post->getRawContent());
    }

    #[Test]
    public function blade_collection_items_have_null_raw_content()
    {
        $config = collect(['collections' => ['posts' => []]]);
        $files = $this->setupSource([
            '_posts' => [
                'test-post.blade.php' => "---\ntitle: Blade Post\n---\n<p>Blade content</p>",
            ],
        ]);

        $jigsaw = $this->buildSite($files, $config);

        $post = $jigsaw->getSiteData()->posts->first();

        // Blade items should not have raw content (only markdown items do)
        $this->assertNull($post->getRawContent());
    }
}
