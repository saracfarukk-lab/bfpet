@php
    $question = is_array($row) ? ($row['question'] ?? '') : '';
    $answer = is_array($row) ? ($row['answer'] ?? '') : '';
@endphp

<div data-repeater-row class="space-y-2 rounded-lg border border-ink-200 p-4">
    <input name="faq[{{ $index }}][question]" type="text" maxlength="500" placeholder="Soru"
           value="{{ $question }}" class="kg-field" @disabled(! $canWrite)>
    @error("faq.{$index}.question") <p class="kg-error">{{ $message }}</p> @enderror
    <textarea name="faq[{{ $index }}][answer]" rows="3" maxlength="5000" placeholder="Cevap"
              class="kg-field" @disabled(! $canWrite)>{{ $answer }}</textarea>
    @error("faq.{$index}.answer") <p class="kg-error">{{ $message }}</p> @enderror
    @if ($canWrite)
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">Kaldır</button>
    @endif
</div>
