<?php

namespace SzentirasHu\Test\Ai;

use SzentirasHu\Test\Common\TestCase;

class CommentarySectionViewTest extends TestCase
{
    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function viewData(array $overrides = []): array
    {
        return array_merge([
            'containerCommentaries' => [],
            'containerReference' => '1Kir 9',
            'containerIndex' => 0,
            'translation' => (object) ['abbrev' => 'SZIT'],
            'canGenerateCommentary' => false,
            'commentaryGenerationPossible' => true,
            'isEditor' => false,
        ], $overrides);
    }

    public function test_info_panel_does_not_claim_feature_is_unavailable(): void
    {
        $html = view('textDisplay.commentarySection', $this->viewData())->render();

        $this->assertStringNotContainsString('fejlesztés alatt', $html);
        $this->assertStringNotContainsString('hamarosan elérhető', $html);
        $this->assertStringContainsString('Jelentkezz be', $html);
        $this->assertStringContainsString('/login', $html);
    }

    public function test_generate_button_shown_when_user_may_generate(): void
    {
        $html = view('textDisplay.commentarySection', $this->viewData([
            'canGenerateCommentary' => true,
        ]))->render();

        $this->assertStringContainsString('Új MI-kommentár készítése</button>', $html);
        $this->assertStringContainsString(route('editor.commentaries.generate'), $html);
        // The script takes over the form by this class, without it the click reloads the whole page.
        $this->assertStringContainsString('class="commentary-request"', $html);
        $this->assertStringContainsString("'form.commentary-request'", file_get_contents(resource_path('assets/js/commentary-status-polling.js')));
    }

    public function test_an_existing_commentary_is_offered_before_requesting_a_new_one(): void
    {
        $html = view('textDisplay.commentarySection', $this->viewData([
            'containerCommentaries' => [[
                'exact' => false,
                'status' => 'completed',
                'commentary_reference' => '1Kir 8-10',
                'commentary_text' => 'Kommentár szövege',
                'verification_level' => 'none',
            ]],
        ]))->render();

        $this->assertMatchesRegularExpression(
            '/aria-controls="related-0-0".*>1Kir 8-10<\/button>.*Új MI-kommentár kérése.*id="related-0-0".*nincs ellenőrizve.*Kommentár szövege/s',
            $html,
        );
    }
}
