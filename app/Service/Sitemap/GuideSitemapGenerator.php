<?php

namespace SzentirasHu\Service\Sitemap;

use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Guide;
use SzentirasHu\Models\PassageNote;
use SzentirasHu\Models\PassageScene;

/**
 * The sitemap of the pages editors create and publish at any time: guides and famous passages,
 * with the pictures of the picture pages.
 * Served dynamically, unlike the static sitemap of the Bible text, so new pages appear at once.
 */
class GuideSitemapGenerator
{
    public function generate(): string
    {
        $urls = '';

        foreach (Guide::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('slug') as $slug) {
            $url = route('guides.show', ['guide' => $slug]);
            $urls .= '  <url><loc>'.htmlspecialchars($url, ENT_XML1)."</loc></url>\n";
        }

        $famousPassages = FamousPassage::query()->active()->with(['scenes.picture', 'notes.picture'])->get();
        if ($famousPassages->isNotEmpty()) {
            $urls .= '  <url><loc>'.htmlspecialchars(route('famousPassages.index'), ENT_XML1)."</loc></url>\n";
        }
        if ($famousPassages->contains(fn (FamousPassage $passage): bool => $passage->hasPublicPicturePage())) {
            $urls .= '  <url><loc>'.htmlspecialchars(route('famousPassages.pictures'), ENT_XML1)."</loc></url>\n";
        }
        foreach ($famousPassages as $passage) {
            $url = route('famousPassages.show', $passage);
            $urls .= '  <url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.$this->images($passage)."</url>\n";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n"
            .$urls
            .'</urlset>'."\n";
    }

    private function images(FamousPassage $passage): string
    {
        if (! $passage->hasPublicPicturePage()) {
            return '';
        }

        return $passage->scenes->map(fn (PassageScene $scene): ?string => $scene->picture?->url('large'))
            ->concat($passage->notes->map(fn (PassageNote $note): ?string => $note->picture?->url('small')))
            ->filter()
            ->unique()
            ->map(fn (string $url): string => '<image:image><image:loc>'.htmlspecialchars($url, ENT_XML1).'</image:loc></image:image>')
            ->implode('');
    }
}
