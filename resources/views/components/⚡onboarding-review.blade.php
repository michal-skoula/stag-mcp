<?php

use App\Exceptions\StagException;
use App\Jobs\PrefillOnboardingFromStag;
use App\Models\User;
use App\Services\Onboarding\OnboardingAnswers;
use App\Services\Onboarding\OnboardingQuestion;
use App\Services\Stag\ReferenceData;
use App\Services\Stag\StagClientFactory;
use App\Services\Stag\StagSchools;
use Livewire\Attributes\Computed;
use Livewire\Component;

/*
 * What onboarding read from STAG, for the user to confirm or correct. Roles
 * are not asked: STAG states them, and choosing one is a preference.
 */
new class extends Component
{
    public string $status = 'none';

    public ?string $programme = null;

    public ?string $faculty = null;

    public ?string $studyStart = null;

    public ?string $city = null;

    public bool $cityGuessed = false;

    public bool $saved = false;

    public bool $limited = false;

    public function mount(): void
    {
        $this->load();
    }

    /** Fills the form from the confirmed answer, else the suggestion. */
    public function load(): void
    {
        $answers = app(OnboardingAnswers::class)->forUser($this->user()->unsetRelation('onboardingSuggestion'));
        $this->status = $answers['status'];

        foreach ($answers['questions'] as $question) {
            /* A cleared answer stays empty rather than falling back to the suggestion. */
            $value = $question['needs_answer'] ? $question['suggested'] : $question['confirmed'];

            match ($question['question']) {
                OnboardingQuestion::Programme->value => $this->programme = $value,
                OnboardingQuestion::Faculty->value => $this->faculty = $value,
                OnboardingQuestion::StudyStart->value => $this->studyStart = $value === null ? null : (string) $value,
                OnboardingQuestion::City->value => [$this->city, $this->cityGuessed] = [$value, $question['needs_answer'] && $question['guessed']],
                default => null,
            };
        }
    }

    /**
     * @return list<array{short_name: string, name: string, supported: bool}>
     */
    #[Computed]
    public function schools(): array
    {
        try {
            return (new StagSchools(new ReferenceData(app(StagClientFactory::class)->for($this->user()))))->list()->data;
        } catch (StagException) {
            return [];
        }
    }

    public function retry(): void
    {
        $this->limited = ! PrefillOnboardingFromStag::queueFor($this->user());
        $this->load();
    }

    public function save(OnboardingAnswers $answers): void
    {
        $this->saved = false;

        $this->validate([
            'programme' => ['nullable', 'string', 'max:255'],
            'faculty' => ['nullable', 'string', 'max:20'],
            'studyStart' => ['nullable', 'integer', 'between:1990,'.(now()->year + 1)],
            'city' => ['nullable', 'string', 'max:255'],
        ], attributes: ['studyStart' => __('validation.attributes.study_start')]);

        $entered = [
            OnboardingQuestion::Programme->value => $this->programme,
            OnboardingQuestion::Faculty->value => $this->faculty,
            OnboardingQuestion::StudyStart->value => blank($this->studyStart) ? null : (int) $this->studyStart,
            OnboardingQuestion::City->value => $this->city,
        ];

        $shown = [];

        foreach ($answers->forUser($this->user()->unsetRelation('onboardingSuggestion'))['questions'] as $question) {
            $shown[$question['question']] = $question['needs_answer'] ? $question['suggested'] : $question['confirmed'];
        }

        /* A blank field is an answer only if it had a value to clear. Otherwise
         * it is left open for a later read from STAG to fill. */
        $values = [];

        foreach ($entered as $key => $value) {
            if (filled($value) || filled($shown[$key] ?? null)) {
                $values[$key] = filled($value) ? $value : null;
            }
        }

        if ($values !== []) {
            $answers->confirm($this->user(), $values);
        }

        $this->cityGuessed = false;
        $this->saved = true;
        $this->dispatch('city-saved');
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div @if ($status === 'pending') wire:poll.3s="load" @endif>
    <h2 class="text-2xl">{{ __('account.review.title') }}</h2>

    @if ($status === 'pending')
        <p class="mt-2 text-muted" role="status">{{ __('account.review.loading') }}</p>
    @else
        <p class="mt-1 text-muted">{{ __('account.review.intro') }}</p>

        @if ($status === 'failed' || $status === 'none')
            <div class="mt-3 flex flex-wrap items-center gap-3">
                @if ($status === 'failed')
                    <p class="text-danger">{{ __('account.review.failed') }}</p>
                @endif
                <button type="button" wire:click="retry" class="btn btn-quiet">{{ __('account.review.retry') }}</button>
            </div>
        @endif

        @if ($limited)
            <p class="mt-2 text-sm text-muted">{{ __('account.review.retry_limit') }}</p>
        @endif

        <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
            @if ($this->schools !== [])
                <div class="sm:col-span-2">
                    <label for="school" class="label">{{ __('account.review.school') }}</label>
                    <select id="school" class="field" aria-describedby="school-hint">
                        @foreach ($this->schools as $school)
                            <option @disabled(! $school['supported']) @selected($school['supported'])>{{ $school['short_name'] }}, {{ $school['name'] }}</option>
                        @endforeach
                    </select>
                    <p id="school-hint" class="mt-1 text-sm text-muted">{{ __('account.review.school_hint') }}</p>
                </div>
            @endif

            <div class="sm:col-span-2">
                <label for="programme" class="label">{{ __('account.review.programme') }}</label>
                <input wire:model="programme" id="programme" class="field">
                @error('programme') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="faculty" class="label">{{ __('account.review.faculty') }}</label>
                <input wire:model="faculty" id="faculty" class="field">
                @error('faculty') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="studyStart" class="label">{{ __('account.review.study_start') }}</label>
                <input wire:model="studyStart" id="studyStart" class="field" inputmode="numeric" aria-describedby="study-hint">
                <p id="study-hint" class="mt-1 text-sm text-muted">{{ __('account.review.study_start_hint') }}</p>
                @error('studyStart') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="review-city" class="label">{{ __('account.review.city') }}</label>
                <input wire:model="city" id="review-city" class="field">
                @error('city') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                @if ($cityGuessed)
                    <p class="mt-1 text-sm text-muted">{{ __('account.review.city_guess') }}</p>
                @endif
            </div>

            <div class="flex items-center gap-4 sm:col-span-2">
                <button type="submit" class="btn btn-ink">{{ __('account.review.save') }}</button>
                @if ($saved)
                    <p class="text-sm text-success" role="status">{{ __('account.review.saved') }}</p>
                @endif
            </div>
        </form>
    @endif
</div>
