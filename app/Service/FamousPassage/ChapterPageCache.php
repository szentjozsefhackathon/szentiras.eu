<?php

namespace SzentirasHu\Service\FamousPassage;

use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Service\Cdn\CacheTagCollector;
use SzentirasHu\Service\Cdn\CloudflareCacheService;

/**
 * Text pages of a passage's book link to the passage, and they are cached on the CDN in every
 * translation, so they are purged when the passage changes.
 */
class ChapterPageCache
{
    public function __construct(
        protected TranslationRepository $translationRepository,
        protected CloudflareCacheService $cloudflareCacheService,
    ) {}

    /**
     * @param list<string> $usxCodes
     */
    public function purge(array $usxCodes): void
    {
        $tags = [];
        foreach ($this->translationRepository->getAll() as $translation) {
            foreach (array_unique($usxCodes) as $usxCode) {
                $tags[] = CacheTagCollector::textTag($translation->abbrev, $usxCode);
            }
        }
        $this->cloudflareCacheService->purgeTags($tags);
    }
}
