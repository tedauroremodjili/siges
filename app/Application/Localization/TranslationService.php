<?php

namespace App\Application\Localization;

use App\Domain\Identity\Models\User;
use App\Domain\Localization\Contracts\MachineTranslator;
use App\Domain\Localization\Models\TranslationRecord;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Translates dynamic content without ever touching the original: each
 * translation is a new revision (source & target locale, machine/manual, validation).
 */
class TranslationService
{
    public function __construct(private readonly MachineTranslator $machine) {}

    public function machineAvailable(): bool
    {
        return $this->machine->isAvailable();
    }

    public function translate(Model $model, string $field, string $sourceLocale, string $targetLocale, User $user, ?string $manualText = null): TranslationRecord
    {
        if ($sourceLocale === $targetLocale) {
            throw new BusinessRuleViolation(__('Source and target languages must differ.'));
        }
        $text = $manualText;
        $isMachine = false;
        if ($text === null || trim($text) === '') {
            $text = $this->machine->translate((string) $model->{$field}, $sourceLocale, $targetLocale);
            $isMachine = true;
            if ($text === null) {
                throw new BusinessRuleViolation(__('Automatic translation is not available. Please enter the translation manually.'));
            }
        }

        return DB::transaction(function () use ($model, $field, $sourceLocale, $targetLocale, $user, $text, $isMachine) {
            $query = TranslationRecord::where('translatable_type', $model->getMorphClass())
                ->where('translatable_id', $model->getKey())->where('field', $field)->where('target_locale', $targetLocale);
            $revision = (int) $query->max('revision') + 1;
            (clone $query)->update(['is_current' => false]);

            return TranslationRecord::create([
                'translatable_type' => $model->getMorphClass(), 'translatable_id' => $model->getKey(),
                'field' => $field, 'source_locale' => $sourceLocale, 'target_locale' => $targetLocale,
                'translated_text' => $text, 'is_machine' => $isMachine, 'is_validated' => false,
                'translated_by' => $user->id, 'revision' => $revision, 'is_current' => true,
            ]);
        });
    }

    public function validate(TranslationRecord $record, User $user): void
    {
        $record->update(['is_validated' => true, 'validated_by' => $user->id]);
    }
}
