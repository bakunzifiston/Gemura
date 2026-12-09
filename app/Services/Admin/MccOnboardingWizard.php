<?php

namespace App\Services\Admin;

use App\Enums\LocationType;
use App\Models\Location;
use App\Models\MccOnboardingSubmission;

/**
 * The state of the MCC onboarding wizard. The draft lives in the session (nothing is created for the MCC until it is submitted) and
 * has the same shape as the stored submission payload, so a finished draft is the payload.
 *
 * @phpstan-type Field array{0: string, 1: string, 2: string, required?: bool, options?: list<string>, when?: array{0: string, 1: string, 2: string}, conditions?: list<string>}
 */
class MccOnboardingWizard
{
    public const SESSION_KEY = 'mcc_onboarding_draft';

    public const LEVELS = ['provinceId', 'districtId', 'sectorId', 'cellId', 'villageId'];

    /** @return array<int, array{fields: list<array<int|string, mixed>>}> */
    public function sections(): array
    {
        return config('mcc_onboarding.sections');
    }

    public function stepCount(): int
    {
        return count($this->sections());
    }

    /** @return array<string, mixed> */
    public function draft(): array
    {
        return (array) session(self::SESSION_KEY, []);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /** Stores what was entered on one step; values that do not fit the field are dropped, not guessed. */
    public function save(int $step, array $input): void
    {
        $draft = $this->draft();

        foreach ($this->sections()[$step]['fields'] as $field) {
            [$group, $key, $type] = $field;
            $raw = $type === 'location' ? ($input[$group] ?? []) : ($input[$group][$key] ?? null);
            $clean = $this->clean($field, $raw);

            if ($type === 'location') {
                foreach (self::LEVELS as $level) {
                    $draft[$group][$level] = $clean[$level] ?? '';
                }
            } else {
                $draft[$group][$key] = $clean;
            }
        }

        session([self::SESSION_KEY => $draft]);
    }

    public function value(array $draft, string $group, string $key, mixed $default = ''): mixed
    {
        return $draft[$group][$key] ?? $default;
    }

    public function isRequired(array $field, array $draft): bool
    {
        if (isset($field['when'])) {
            [$other, $op, $expected] = $field['when'];
            $actual = (string) $this->value($draft, $field[0], $other);

            return $actual !== '' && match ($op) {
                'neq' => $actual !== $expected,
                'prefix' => str_starts_with($actual, $expected),
                default => false,
            };
        }

        return (bool) ($field['required'] ?? false);
    }

    public function isAnswered(array $field, array $draft): bool
    {
        [$group, $key, $type] = $field;

        return match ($type) {
            'location' => collect(self::LEVELS)->every(fn ($l) => filled($draft[$group][$l] ?? null)),
            'tanks' => collect($draft[$group][$key] ?? [])->contains(fn ($row) => filled($row['capacityLitres'] ?? null)),
            'assessment' => collect(config('mcc_onboarding.assessment'))->every(fn ($c) => in_array($draft[$group][$key][$c] ?? null, ['pass', 'fail'], true)),
            'multi' => ($draft[$group][$key] ?? []) !== [],
            default => filled($draft[$group][$key] ?? null),
        };
    }

    /** @return array{answered: int, required: int} */
    public function progress(array $draft): array
    {
        $answered = $required = 0;

        foreach ($this->sections() as $section) {
            foreach ($section['fields'] as $field) {
                if ($this->isRequired($field, $draft)) {
                    $required++;
                    $answered += $this->isAnswered($field, $draft) ? 1 : 0;
                }
            }
        }

        return ['answered' => $answered, 'required' => $required];
    }

    /** @return array<int, int> required questions still unanswered, per step */
    public function missingByStep(array $draft): array
    {
        $missing = [];

        foreach ($this->sections() as $step => $section) {
            $count = collect($section['fields'])->filter(fn ($f) => $this->isRequired($f, $draft) && ! $this->isAnswered($f, $draft))->count();
            if ($count > 0) {
                $missing[$step] = $count;
            }
        }

        return $missing;
    }

    /** @return array{pass_count: int, decision: string, gaps: list<string>} */
    public function assessment(array $draft): array
    {
        $answers = $draft['section7']['assessment'] ?? [];
        $criteria = config('mcc_onboarding.assessment');
        $passed = collect($criteria)->filter(fn ($c) => ($answers[$c] ?? null) === 'pass')->count();
        $gaps = collect($criteria)->filter(fn ($c) => ($answers[$c] ?? null) === 'fail')->map(fn ($c) => __("mcc_wizard.criteria.$c"))->values()->all();
        $decision = $passed >= config('mcc_onboarding.decision.pass_at') ? 'PASS' : ($passed >= config('mcc_onboarding.decision.conditional_at') ? 'CONDITIONAL' : 'FAIL');

        return ['pass_count' => $passed, 'decision' => $decision, 'gaps' => $gaps];
    }

    /** @return array<string, mixed> the stored payload, with the same keys as the earlier submissions */
    public function payload(array $draft): array
    {
        $result = $this->assessment($draft);
        $payload = $draft['top'] ?? [];
        $payload['section1Location'] = $draft['section1Location'] ?? [];

        foreach (['section2', 'section3', 'section4', 'section5', 'section6'] as $section) {
            $payload[$section] = $draft[$section] ?? [];
        }

        $payload['section4']['rejectionRankings'] = (object) ($payload['section4']['rejectionRankings'] ?? []);
        $payload['section7'] = [
            'assessment' => $draft['section7']['assessment'] ?? [], 'notes' => filled($draft['section7']['notes'] ?? null) ? ['reviewer' => $draft['section7']['notes']] : (object) [],
            'decision' => $result['decision'], 'passCount' => $result['pass_count'], 'keyGaps' => implode('; ', $result['gaps']),
        ];

        return $payload + ['submittedAt' => now()->toIso8601String(), 'source' => 'platform_admin'];
    }

    /** @return list<array{id: string, name: string}> */
    public function locations(?string $parent): array
    {
        return Location::query()
            ->when($parent === null, fn ($q) => $q->where('location_type', LocationType::Province), fn ($q) => $q->where('parent_id', $parent))
            ->orderBy('name')->get(['id', 'name'])->map(fn ($l) => ['id' => (string) $l->id, 'name' => $l->name])->all();
    }

    /** The stored payload with the basic columns filling what the payload lacks (older records keep some of these only in columns). */
    public function payloadOf(MccOnboardingSubmission $submission): array
    {
        $payload = (array) json_decode(json_encode($submission->section_payload), true);
        $columns = ['businessName' => $submission->business_name, 'commonName' => $submission->common_name, 'managerFirstName' => $submission->manager_first_name, 'managerLastName' => $submission->manager_last_name, 'managerPhone' => $submission->manager_phone, 'managerIdNumber' => $submission->manager_id_number];

        foreach ($columns as $key => $value) {
            if (blank($payload[$key] ?? null) && filled($value)) {
                $payload[$key] = $value;
            }
        }

        foreach (['provinceId' => 'location_province_id', 'districtId' => 'location_district_id', 'sectorId' => 'location_sector_id', 'cellId' => 'location_cell_id', 'villageId' => 'location_village_id'] as $level => $column) {
            if (blank($payload['section1Location'][$level] ?? null) && filled($submission->{$column})) {
                $payload['section1Location'][$level] = $submission->{$column};
            }
        }

        return $payload;
    }

    /** A stored submission as wizard answers, so the same fields can show and edit it. @return array<string, mixed> */
    public function draftFromPayload(array $payload): array
    {
        $draft = ['top' => [], 'section1Location' => (array) ($payload['section1Location'] ?? [])];

        foreach ($this->sections()[1]['fields'] as $field) {
            if ($field[0] === 'top') {
                $draft['top'][$field[1]] = $payload[$field[1]] ?? '';
            }
        }

        foreach (['section2', 'section3', 'section4', 'section5', 'section6', 'section7'] as $section) {
            $draft[$section] = json_decode(json_encode($payload[$section] ?? []), true) ?: [];
        }

        $notes = (array) ($draft['section7']['notes'] ?? []);
        $draft['section7']['notes'] = (string) ($notes['reviewer'] ?? '');

        return $draft;
    }

    /**
     * What an edit form sent, cleaned field by field and laid over the stored payload. Whatever the form does not carry (including keys
     * this version does not know) is kept as it was; a blank national ID means "unchanged".
     *
     * @return array{payload: array<string, mixed>, changed: list<string>}
     */
    public function applyEdit(array $existing, array $input): array
    {
        $draft = $this->draftFromPayload($existing);
        $before = $draft;

        foreach ($this->sections() as $section) {
            foreach ($section['fields'] as $field) {
                [$group, $key, $type] = $field;
                $clean = $this->clean($field, $type === 'location' ? ($input[$group] ?? []) : ($input[$group][$key] ?? null));

                if ($type === 'location') {
                    foreach (self::LEVELS as $level) {
                        $old = $draft[$group][$level] ?? '';
                        $draft[$group][$level] = ($clean[$level] ?? '') === '' && filled($old) && ! $this->isId($old) ? $old : ($clean[$level] ?? '');
                    }
                } elseif (! ($key === 'managerIdNumber' && $clean === '')) {
                    $draft[$group][$key] = $clean;
                }
            }
        }

        $changed = collect($this->sections())->flatMap(fn ($section) => $section['fields'])
            ->filter(fn ($f) => ($before[$f[0]][$f[1]] ?? null) !== ($draft[$f[0]][$f[1]] ?? null) || ($f[2] === 'location' && ($before[$f[0]] ?? []) !== ($draft[$f[0]] ?? [])))
            ->map(fn ($f) => $f[1])->values()->all();

        $payload = $existing;
        foreach ($draft['top'] as $key => $value) {
            $payload[$key] = $value;
        }
        $payload['section1Location'] = array_merge((array) ($existing['section1Location'] ?? []), $draft['section1Location']);
        foreach (['section2', 'section3', 'section4', 'section5', 'section6'] as $section) {
            $payload[$section] = array_merge((array) ($existing[$section] ?? []), $draft[$section]);
        }

        $result = $this->assessment($draft);
        $complete = count($draft['section7']['assessment'] ?? []) === count(config('mcc_onboarding.assessment'));
        $oldNotes = (array) json_decode(json_encode($existing['section7']['notes'] ?? []), true);
        $payload['section7'] = array_merge((array) ($existing['section7'] ?? []), ['assessment' => $draft['section7']['assessment'] ?? []]);
        $payload['section7']['notes'] = filled($draft['section7']['notes']) ? array_merge($oldNotes, ['reviewer' => $draft['section7']['notes']]) : (object) array_diff_key($oldNotes, ['reviewer' => 1]);
        if ($complete) {
            $payload['section7'] = array_merge($payload['section7'], ['decision' => $result['decision'], 'passCount' => $result['pass_count'], 'keyGaps' => implode('; ', $result['gaps'])]);
        }

        return ['payload' => $payload, 'changed' => $changed, 'assessment' => $complete ? $result : null];
    }

    /** The phone must look like one; if any location level is given the five must be a real chain. Returns a message, or null when fine. */
    public function problem(array $payload): ?string
    {
        if (! preg_match('/^[0-9+ ]{9,15}$/', (string) ($payload['managerPhone'] ?? ''))) {
            return __('mcc_wizard.bad_phone');
        }

        $location = (array) ($payload['section1Location'] ?? []);
        if (collect(self::LEVELS)->every(fn ($l) => blank($location[$l] ?? null)) || collect(self::LEVELS)->contains(fn ($l) => filled($location[$l] ?? null) && ! $this->isId($location[$l]))) {
            return null;
        }

        $parent = null;
        foreach (array_combine(self::LEVELS, [LocationType::Province, LocationType::District, LocationType::Sector, LocationType::Cell, LocationType::Village]) as $level => $type) {
            $row = Location::query()->where('id', $location[$level] ?? null)->where('location_type', $type)->when($parent, fn ($q) => $q->where('parent_id', $parent))->first();
            if ($row === null) {
                return __('mcc_wizard.bad_location');
            }
            $parent = $row->id;
        }

        return null;
    }

    /**
     * Everything that was onboarded, laid out for reading: sections of label + lines. The national ID number is masked.
     *
     * @return array{meta: array<string, mixed>, sections: list<array{title: string, rows: list<array{label: string, lines: list<string>}>}>}
     */
    public function details(array $payload): array
    {
        $draft = $this->draftFromPayload($payload);
        // Some older records hold place NAMES (not ids) in the location fields; only real ids are looked up, the rest is shown as saved.
        $names = Location::query()->whereIn('id', collect(self::LEVELS)->map(fn ($l) => $draft['section1Location'][$l] ?? null)->filter(fn ($v) => $this->isId($v))->all())->pluck('name', 'id');
        $sections = [];

        foreach ($this->sections() as $step => $section) {
            $rows = [];

            foreach ($section['fields'] as $field) {
                [$group, $key, $type] = $field;
                $value = $draft[$group][$key] ?? null;
                $lines = match ($type) {
                    'location' => [collect(self::LEVELS)->map(fn ($l) => $names[$draft[$group][$l] ?? ''] ?? ($this->isId($draft[$group][$l] ?? null) ? null : ($draft[$group][$l] ?? null)))->filter()->implode(' › ')],
                    'tanks' => collect((array) $value)->map(fn ($t) => trim(($t['tankNumber'] ?? '').' — '.($t['capacityLitres'] ?? '').' L'.(filled($t['yearOrAge'] ?? null) ? ', '.$t['yearOrAge'].' y' : '').(filled($t['condition'] ?? null) ? ', '.$t['condition'] : '')))->all(),
                    'multi' => [implode(', ', (array) $value)],
                    'ranking' => collect((array) $value)->filter()->sort()->map(fn ($rank, $name) => "$rank. $name")->values()->all(),
                    'assessment' => collect(config('mcc_onboarding.assessment'))->map(fn ($c) => __("mcc_wizard.criteria.$c").': '.(isset($value[$c]) ? __('mcc_wizard.'.$value[$c]) : '—'))->all(),
                    default => [$key === 'managerIdNumber' && filled($value) ? str_repeat('•', max(0, mb_strlen((string) $value) - 3)).mb_substr((string) $value, -3) : (string) $value],
                };
                $lines = array_values(array_filter($lines, fn ($l) => trim((string) $l) !== ''));
                $rows[] = ['label' => __('mcc_wizard.q.'.$key), 'lines' => $lines];
            }

            $sections[] = ['step' => $step, 'title' => $step.'. '.__('mcc_wizard.sections.'.$step), 'rows' => $rows];
        }

        return ['sections' => $sections, 'meta' => [
            'decision' => $payload['section7']['decision'] ?? null, 'pass_count' => $payload['section7']['passCount'] ?? null, 'gaps' => $payload['section7']['keyGaps'] ?? null, 'submitted_at' => $payload['submittedAt'] ?? null,
        ]];
    }

    private function isId(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    private function clean(array $field, mixed $raw): mixed
    {
        $options = $field['options'] ?? [];

        return match ($field[2]) {
            'number' => is_scalar($raw) && is_numeric(trim((string) $raw)) && (float) $raw >= 0 ? trim((string) $raw) : '',
            'select' => is_string($raw) && in_array($raw, $options, true) ? $raw : '',
            'multi' => array_values(array_intersect($options, array_map('strval', (array) $raw))),
            'ranking' => collect($options)->mapWithKeys(fn ($o) => [$o => in_array(((array) $raw)[$o] ?? '', ['1', '2', '3'], true) ? ((array) $raw)[$o] : ''])->all(),
            'tanks' => collect((array) $raw)->filter(fn ($r) => is_array($r))->map(fn ($r) => [
                'tankNumber' => mb_substr(trim((string) ($r['tankNumber'] ?? '')), 0, 60),
                'capacityLitres' => is_numeric($r['capacityLitres'] ?? null) && (float) $r['capacityLitres'] > 0 ? trim((string) $r['capacityLitres']) : '',
                'yearOrAge' => is_numeric($r['yearOrAge'] ?? null) ? trim((string) $r['yearOrAge']) : '',
                'condition' => in_array($r['condition'] ?? '', $field['conditions'] ?? [], true) ? $r['condition'] : '',
            ])->filter(fn ($r) => $r['capacityLitres'] !== '')->values()->all(),
            'assessment' => collect(config('mcc_onboarding.assessment'))->mapWithKeys(fn ($c) => [$c => in_array(((array) $raw)[$c] ?? '', ['pass', 'fail'], true) ? ((array) $raw)[$c] : ''])->filter()->all(),
            'location' => collect(self::LEVELS)->mapWithKeys(fn ($l) => [$l => is_string(((array) $raw)[$l] ?? null) && preg_match('/^[0-9a-f-]{36}$/i', $raw[$l]) ? $raw[$l] : ''])->all(),
            default => is_string($raw) ? mb_substr(trim($raw), 0, $field[2] === 'textarea' ? 1000 : 255) : '',
        };
    }
}
