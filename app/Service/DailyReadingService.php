<?php

namespace SzentirasHu\Service;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SzentirasHu\Models\DailyReading;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\NumberingSchemeService;
use SzentirasHu\Service\Reference\ParsingException;

class DailyReadingService
{
    /** Base URL for the napi-lelki-batyu JSON API */
    public const API_BASE_URL = 'https://szentjozsefhackathon.github.io/napi-lelki-batyu/';

    /**
     * The readings of the mass; the passion is the gospel of Palm Sunday and Good Friday. The psalm,
     * the antiphons and the alleluia also have a reference, but they are sung.
     */
    private const READING_TITLE_PATTERN = '/(^|\s)(olvasmány|szentlecke|evangélium|passió)$/u';

    public function __construct(
        private readonly NumberingSchemeService $numberingSchemeService,
    ) {}

    /**
     * Fetch and parse the daily reading data for the given date, storing every mass of the day
     * in the database. Returns the record of the first mass on success, or null on failure.
     */
    public function fetchAndStore(\DateTimeInterface $date): ?DailyReading
    {
        $dateString = $date->format('Y-m-d');
        $url = self::API_BASE_URL . $dateString . '.json';

        /** @var DailyReading $record */
        $record = DailyReading::updateOrCreate(
            ['date' => $dateString, 'mass_number' => 0],
            ['status' => DailyReading::STATUS_FETCHING, 'error_message' => null],
        );

        try {
            $response = Http::timeout(15)->get($url);

            if (!$response->successful()) {
                throw new \RuntimeException("HTTP {$response->status()} fetching {$url}");
            }

            $data = $response->json();

            if (!is_array($data)) {
                throw new \RuntimeException('Invalid JSON response from daily reading API.');
            }

            $masses = $this->parseResponse($data);

            DB::transaction(function () use ($record, $masses, $dateString): void {
                foreach ($masses as $massNumber => $mass) {
                    $massRecord = $massNumber === 0
                        ? $record
                        : DailyReading::query()->firstOrNew(['date' => $dateString, 'mass_number' => $massNumber]);
                    $massRecord->fill([...$mass, 'status' => DailyReading::STATUS_FETCHED, 'error_message' => null])->save();
                }
                DailyReading::query()->whereDate('date', $dateString)->where('mass_number', '>=', count($masses))->delete();
            });

            Log::info("Daily reading for {$dateString} fetched successfully.", [
                'celebrations' => array_column($masses, 'celebration_name'),
            ]);

            return $record;
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch daily reading for {$dateString}: {$e->getMessage()}");

            $record->status = DailyReading::STATUS_FAILED;
            $record->error_message = $e->getMessage();
            $record->save();

            return null;
        }
    }

    /**
     * Extract the name, the raw parts and the converted references of every mass of the day.
     *
     * @param array<string, mixed> $data
     * @return non-empty-list<array{celebration_name: string|null, raw_parts: list<array<string, mixed>>, processed_refs: list<string>}>
     * @throws \RuntimeException
     */
    private function parseResponse(array $data): array
    {
        $celebrations = $data['celebration'] ?? null;

        if (!is_array($celebrations) || empty($celebrations)) {
            throw new \RuntimeException('No celebrations found in daily reading response.');
        }

        $masses = [];
        foreach ($this->massesOfTheDay($celebrations) as $celebration) {
            [$readingParts, $processedRefs] = $this->parseReadings($celebration);
            if (empty($processedRefs) || in_array($processedRefs, array_column($masses, 'processed_refs'), true)) {
                continue;
            }
            $masses[] = [
                'celebration_name' => $celebration['name'] ?? null,
                'raw_parts' => $readingParts,
                'processed_refs' => $processedRefs,
            ];
        }

        if (empty($masses)) {
            throw new \RuntimeException('No valid references found in daily reading parts.');
        }

        return $masses;
    }

    /**
     * The main celebration (celebrationKey 0) and the other masses of the same feast, such as the
     * vigil and the mass of the day. Those have the same level; optional memorials and the feasts of
     * a diocese or an order have a different one.
     *
     * @param array<int, array<string, mixed>> $celebrations
     * @return list<array<string, mixed>>
     */
    private function massesOfTheDay(array $celebrations): array
    {
        $main = $celebrations[0];
        foreach ($celebrations as $celebration) {
            if (isset($celebration['celebrationKey']) && (int) $celebration['celebrationKey'] === 0) {
                $main = $celebration;
                break;
            }
        }

        if (!isset($main['level'])) {
            return [$main];
        }

        $others = array_filter(
            $celebrations,
            fn (array $celebration): bool => $celebration !== $main && (int) ($celebration['level'] ?? -1) === (int) $main['level'],
        );

        return [$main, ...array_values($others)];
    }

    /**
     * The parts and the references belong together by their index.
     *
     * @param array<string, mixed> $celebration
     * @return array{0: list<array<string, mixed>>, 1: list<string>}
     */
    private function parseReadings(array $celebration): array
    {
        $readingParts = [];
        $processedRefs = [];
        foreach ($celebration['parts'] ?? [] as $part) {
            if (isset($part[0])) {
                $part = $this->chooseVariant($part, (string) ($celebration['yearLetter'] ?? ''), (string) ($celebration['yearParity'] ?? ''));
            }
            if (empty($part['ref']) || !$this->isReading($part)) {
                continue;
            }

            $ref = $this->cleanRef($part['ref']);
            if (empty($ref)) {
                continue;
            }

            $convertedRef = $this->convertRef($ref);
            if ($convertedRef !== null && !in_array($convertedRef, $processedRefs, true)) {
                $readingParts[] = $part;
                $processedRefs[] = $convertedRef;
            }
        }

        return [$readingParts, $processedRefs];
    }

    /**
     * Choose from the forms of the same reading. The "cause" tells when a form is used: in a year of
     * the cycle ("II. évben", "„A” és „B” évben"), or as a shorter form. The form of the current year
     * comes first, then the one without a condition.
     *
     * @param non-empty-list<array<string, mixed>> $variants
     * @return array<string, mixed>
     */
    private function chooseVariant(array $variants, string $yearLetter, string $yearParity): array
    {
        $ofThisYear = [];
        $unconditional = [];
        $ofNoOtherYear = [];
        foreach ($variants as $variant) {
            $cause = (string) ($variant['cause'] ?? '');
            preg_match_all('/„([ABC])”|\b(I{1,2})\.\s*(?=év)/u', $cause, $years);
            $years = array_filter([...$years[1], ...$years[2]]);
            if (array_intersect($years, [$yearLetter, $yearParity]) !== []) {
                $ofThisYear[] = $variant;
            } elseif ($cause === '') {
                $unconditional[] = $variant;
            } elseif ($years === []) {
                $ofNoOtherYear[] = $variant;
            }
        }

        return $ofThisYear[0] ?? $unconditional[0] ?? $ofNoOtherYear[0] ?? $variants[0];
    }

    /**
     * @param array<string, mixed> $part
     */
    private function isReading(array $part): bool
    {
        return preg_match(self::READING_TITLE_PATTERN, mb_strtolower(trim((string) ($part['short_title'] ?? '')))) === 1;
    }

    /**
     * Clean a raw reference string from the API:
     * - Takes the first option before " vagy:" / " vagy " / " rövidebb:" (alternatives)
     * - Replaces a letter "l" typed for the digit 1 ("Zsolt 103,l-2a", "Mt 5,l6")
     * - Replaces the commas between the verses of a psalm with "."
     * - Replaces " és " with "." (verse list separator)
     * - Strips surrounding whitespace
     */
    public function cleanRef(string $ref): string
    {
        // Remove alternative readings - keep only part before "vagy:" or "vagy "
        $ref = preg_replace('/ vagy:.*$/iu', '', $ref) ?? $ref;
        $ref = preg_replace('/ vagy .*$/iu', '', $ref) ?? $ref;
        $ref = preg_replace('/ rövidebb:.*$/iu', '', $ref) ?? $ref;

        // Only at the start of a verse number, as "l" can also mark a part of a verse ("17l")
        $ref = preg_replace_callback(
            '/(?<=[,.\-–])(\s*)(l+)(?=\d|\s*[-–]\s*\d)/u',
            fn (array $match): string => $match[1].str_repeat('1', strlen($match[2])),
            $ref,
        ) ?? $ref;

        $ref = $this->fixPsalmVerseSeparators($ref);

        // Replace "és" (and) between verse numbers with "."
        $ref = preg_replace('/ és /iu', '.', $ref) ?? $ref;

        return trim($ref);
    }

    /**
     * The source sometimes separates the verses of a psalm with a comma: "Zsolt 32,1-2.4-5,18-19".
     * That would be read as a range up to chapter 5, but a responsorial psalm never runs over into
     * the next psalm, so every comma after the first one is a verse separator. The exception is
     * another psalm after "és": "Zsolt 36,39a és 102,8". Its number is not smaller than that of the
     * first psalm, unlike the verse in "Zsolt 8,2a és 5,6-7".
     */
    private function fixPsalmVerseSeparators(string $ref): string
    {
        return preg_replace_callback(
            '/(Zsolt\s*(\d+)\s*,)([^;]*)/u',
            function (array $psalm): string {
                $verses = preg_replace_callback(
                    '/( és\s+)?(\d+)([a-z]*)\s*,(?=\s*\d)/iu',
                    function (array $match) use ($psalm): string {
                        $startsAnotherPsalm = $match[1] !== '' && $match[3] === '' && (int) $match[2] >= (int) $psalm[2];

                        return $startsAnotherPsalm ? $match[0] : $match[1].$match[2].$match[3].'.';
                    },
                    $psalm[3],
                );

                return $psalm[1].($verses ?? $psalm[3]);
            },
            $ref,
        ) ?? $ref;
    }

    /**
     * Convert a cleaned reference string from Vulgata psalm numbering to the
     * default numbering scheme. Returns null if the reference cannot be parsed.
     */
    public function convertRef(string $ref): ?string
    {
        try {
            $canonical = CanonicalReference::fromString($ref);
            $converted = $this->numberingSchemeService->convertReference($canonical, 'vulgata');
            // Remove spaces for URL-safe storage
            return str_replace(' ', '', $converted->toString());
        } catch (ParsingException $e) {
            Log::warning("Could not parse daily reading reference '{$ref}': {$e->getMessage()}");
            return null;
        }
    }
}
