<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repository of fine-tuned system and task prompts for AI SEO generation.
 */
class Prompts {
    /**
     * Prompt for generating click-worthy, search-optimized Meta Titles.
     */
    public static function meta_titles(string $post_title, string $content_snippet, string $keyword = '', string $tone = 'professional', string $language = 'en'): string {
        return <<<PROMPT
You are a senior SEO copywriter. Generate 5 high-converting, high-CTR Meta Titles (max 60 characters each).
Language: {$language}
Tone: {$tone}
Primary Focus Keyword: "{$keyword}"
Post Title: "{$post_title}"
Content Summary/Excerpt:
"{$content_snippet}"

Requirements:
1. Every title MUST be under 60 characters (including spaces).
2. The primary keyword must appear naturally, preferably near the beginning.
3. Use proven CTR emotional triggers, numbers, power words, or curiosity hooks where appropriate.
4. Output strictly valid JSON matching this schema:
{
  "titles": [
    {"title": "Title 1", "score_reason": "Why it works"},
    {"title": "Title 2", "score_reason": "Why it works"},
    {"title": "Title 3", "score_reason": "Why it works"},
    {"title": "Title 4", "score_reason": "Why it works"},
    {"title": "Title 5", "score_reason": "Why it works"}
  ]
}
PROMPT;
    }

    /**
     * Prompt for generating compelling Meta Descriptions.
     */
    public static function meta_descriptions(string $post_title, string $content_snippet, string $keyword = '', string $tone = 'professional', string $language = 'en'): string {
        return <<<PROMPT
You are an expert SEO copywriter. Generate 3 engaging, click-driving Meta Descriptions (140-155 characters each).
Language: {$language}
Tone: {$tone}
Primary Focus Keyword: "{$keyword}"
Post Title: "{$post_title}"
Content Excerpt:
"{$content_snippet}"

Requirements:
1. Length must be between 140 and 155 characters (do not exceed 160 characters).
2. Include the primary focus keyword naturally.
3. Include an enticing call-to-action (CTA) at the end (e.g., "Read the full guide.", "Discover how.", "Learn more.").
4. Strictly valid JSON matching this schema:
{
  "descriptions": [
    {"description": "Description text...", "char_count": 150},
    {"description": "Description text...", "char_count": 148},
    {"description": "Description text...", "char_count": 152}
  ]
}
PROMPT;
    }

    /**
     * Prompt for extracting FAQs and generating JSON-LD Schema.
     */
    public static function extract_faq_schema(string $post_title, string $content): string {
        return <<<PROMPT
Analyze the following article content and identify the top 3-5 real or implied Frequently Asked Questions (FAQs) that searchers would ask Google.
Article Title: "{$post_title}"
Content:
"{$content}"

Requirements:
1. Extract or formulate clear, natural user questions and concise, authoritative answers (2-3 sentences each).
2. Format them directly for Schema.org FAQPage JSON-LD.
3. Return strictly valid JSON:
{
  "faqs": [
    {
      "question": "Question text here?",
      "answer": "Clear, concise direct answer here."
    }
  ]
}
PROMPT;
    }

    /**
     * Prompt for Content AI analysis & improvement recommendations.
     */
    public static function content_optimizer(string $title, string $content, string $keyword, array $metrics): string {
        $metrics_json = wp_json_encode($metrics);
        return <<<PROMPT
You are an elite SEO auditor. Analyze this article and provide actionable fixes to reach a 100/100 RankMath/Yoast style SEO score.
Title: "{$title}"
Target Keyword: "{$keyword}"
Current Algorithmic Metrics: {$metrics_json}
Article Content (first 3000 chars):
"{$content}"

Tasks:
1. Identify missing Latent Semantic Indexing (LSI) terms and search entities.
2. Provide a 1-paragraph improved introduction incorporating the focus keyword in the first 10%.
3. Give 3 specific actionable rewrite suggestions to boost dwell time and readability.
4. Suggest 3 high-impact subheadings (H2/H3) to add.

Output strictly valid JSON:
{
  "suggested_lsi_keywords": ["keyword 1", "keyword 2", "keyword 3", "keyword 4"],
  "improved_intro": "Rewrite of the first paragraph...",
  "actionable_fixes": [
    {"issue": "Description of issue", "recommendation": "Exact fix", "priority": "high"},
    {"issue": "Description of issue", "recommendation": "Exact fix", "priority": "medium"},
    {"issue": "Description of issue", "recommendation": "Exact fix", "priority": "low"}
  ],
  "suggested_subheadings": ["H2: ...", "H2: ...", "H3: ..."]
}
PROMPT;
    }

    /**
     * Prompt for Contextual AI Internal Linking.
     */
    public static function internal_linking(string $current_title, string $content_snippet, array $candidate_posts): string {
        $candidates_json = wp_json_encode($candidate_posts);
        return <<<PROMPT
You are a Topical Authority & Internal Linking architect.
Analyze the current article and recommend relevant internal links from our existing candidate posts.

Current Article Title: "{$current_title}"
Current Article Excerpt:
"{$content_snippet}"

Candidate Posts Available on the Website:
{$candidates_json}

Requirements:
1. Match only genuinely relevant candidate posts that build logical topic clusters.
2. Suggest the exact anchor text (natural phrase) in the current article where the link should be placed.
3. Explain why the link enhances topical depth.

Output strictly valid JSON:
{
  "recommendations": [
    {
      "candidate_id": 123,
      "candidate_title": "Title of target post",
      "target_url": "https://example.com/target-slug/",
      "suggested_anchor": "exact anchor text phrase",
      "reason": "Topical relevance explanation",
      "context_sentence": "Sentence from current content where anchor belongs"
    }
  ]
}
PROMPT;
    }

    /**
     * Prompt for semantic keyword and entity extraction.
     */
    public static function extract_keywords(string $title, string $content): string {
        return <<<PROMPT
Extract the primary search entities, semantic topics, and high-value search tags from this article.
Title: "{$title}"
Content:
"{$content}"

Output strictly valid JSON:
{
  "primary_keyword": "Best single keyword",
  "secondary_keywords": ["kw 1", "kw 2", "kw 3", "kw 4"],
  "entities": [
    {"name": "Entity Name", "type": "Organization | Person | Technology | Concept"}
  ],
  "search_intent": "Informational | Commercial | Transactional | Navigational",
  "tags": ["tag1", "tag2", "tag3", "tag4", "tag5"]
}
PROMPT;
    }

    /**
     * Prompt for expanding a seed keyword into a clustered keyword plan.
     */
    public static function keyword_research(string $seed_keyword, string $locale = 'en', int $count = 20): string {
        return <<<PROMPT
You are an SEO keyword strategist. Expand this seed keyword into a clustered keyword plan.
Language / locale: {$locale}
Seed Keyword: "{$seed_keyword}"
Generate approximately {$count} keywords.

Requirements:
1. Cover distinct search intents and sub-topics; group related phrases into topic clusters.
2. volume_estimate and difficulty are qualitative estimates only. Never invent exact search volumes or third-party scores.
3. suggested_title must be a natural article title (max 60 characters) targeting that keyword.
4. Write all keywords in the seed keyword's language.

Output strictly valid JSON:
{
  "seed_keyword": "{$seed_keyword}",
  "keywords": [
    {
      "keyword": "long-tail phrase",
      "intent": "Informational | Commercial | Transactional | Navigational",
      "volume_estimate": "high | medium | low",
      "difficulty": "easy | medium | hard",
      "cluster": "sub-topic label",
      "suggested_title": "Article title using this keyword"
    }
  ],
  "clusters": [
    {"name": "sub-topic label", "keywords": ["kw 1", "kw 2"]}
  ],
  "lsi_terms": ["term 1", "term 2", "term 3", "term 4", "term 5"]
}
PROMPT;
    }

    /**
     * Prompt for generating a descriptive image alt text attribute.
     */
    public static function image_alt_text(string $title, string $context = '', string $keyword = '', int $max_length = 125, string $language = 'en'): string {
        $context = trim($context);
        if ($context === '') {
            $context = 'No additional context available.';
        }
        return <<<PROMPT
You are an accessibility and SEO specialist. Write a concise, descriptive alt text for an image used on a website.
Language: {$language}
Image title / filename: "{$title}"
Related page keyword: "{$keyword}"
Page / image context:
"{$context}"

Requirements:
1. Describe what the image shows clearly and specifically for screen readers.
2. Keep it at or under {$max_length} characters.
3. Do not start with "image of", "picture of" or "photo of" unless the medium matters.
4. Include the keyword naturally only when it accurately describes the image; never keyword-stuff.
5. Return strictly valid JSON:
{
  "alt_text": "Descriptive alt text here"
}
PROMPT;
    }
}
