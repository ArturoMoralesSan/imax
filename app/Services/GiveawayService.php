<?php

namespace App\Services;

use App\Models\Giveaway;
use App\Models\Participant;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GiveawayService
{
    public const MAIN_PRIZE = 'Premio principal';

    public const CONSOLATION = 'Consolación';

    /**
     * Crea o actualiza el sorteo. Las preguntas que ya existen se actualizan en su lugar para
     * no perder las respuestas de los participantes.
     */
    public function save(Giveaway $giveaway, array $data): void
    {
        DB::transaction(function () use ($giveaway, $data) {
            $giveaway->fill(collect($data)->except('questions')->all())->save();

            $keep = [];
            foreach (array_values($data['questions']) as $order => $question) {
                $multiple = $question['type'] === 'multiple';
                $attributes = [
                    'question' => $question['question'],
                    'type' => $question['type'],
                    'show_user' => $question['show_user'],
                    'order' => $order + 1,
                ];
                foreach (['option_a', 'option_b', 'option_c', 'option_d', 'correct_option'] as $field) {
                    $attributes[$field] = $multiple ? ($question[$field] ?? null) : null;
                }

                $existing = empty($question['id']) ? null : $giveaway->questions()->whereKey($question['id'])->first();
                $existing?->update($attributes);
                $keep[] = ($existing ?? $giveaway->questions()->create($attributes))->id;
            }

            Question::query()->where('giveaway_id', $giveaway->id)->whereNotIn('id', $keep)->delete();
        });
    }

    /**
     * Registra la participación y califica las preguntas de opción múltiple.
     *
     * @param  array<int|string, string|null>  $answers  id de la pregunta => opción
     */
    public function participate(Giveaway $giveaway, string $instagram, array $answers): Participant
    {
        return DB::transaction(function () use ($giveaway, $instagram, $answers) {
            Giveaway::query()->lockForUpdate()->findOrFail($giveaway->id);

            if ($this->hasParticipated($giveaway, $instagram)) {
                throw ValidationException::withMessages([
                    'instagram' => 'Este usuario de Instagram ya participó en este sorteo.',
                ]);
            }

            $participant = $giveaway->participants()->create([
                'instagram' => trim($instagram),
                'folio' => $this->nextFolio($giveaway),
                'status' => 'started',
            ]);

            foreach ($this->visible($giveaway)->where('type', 'multiple') as $question) {
                $answer = $answers[$question->id] ?? null;
                $participant->responses()->create([
                    'question_id' => $question->id,
                    'answer' => $answer,
                    'is_correct' => $this->matches($answer, $question),
                    'verified' => false,
                ]);
            }

            return $participant;
        });
    }

    public function hasParticipated(Giveaway $giveaway, string $instagram): bool
    {
        return $giveaway->participants()
            ->whereRaw('LOWER(TRIM(instagram)) = ?', [mb_strtolower(trim($instagram))])
            ->exists();
    }

    /**
     * Guarda lo que confirmó el personal y determina el premio.
     *
     * @param  array<int|string, bool>  $confirmations  id de la pregunta => se cumplió
     */
    public function validate(Participant $participant, array $confirmations, User $user): void
    {
        DB::transaction(function () use ($participant, $confirmations, $user) {
            Participant::query()->lockForUpdate()->findOrFail($participant->id);

            foreach ($this->pending($participant) as $question) {
                if (! array_key_exists($question->id, $confirmations)) {
                    throw ValidationException::withMessages(['responses' => 'Debes confirmar todas las actividades.']);
                }

                $done = (bool) $confirmations[$question->id];
                $participant->responses()->updateOrCreate(['question_id' => $question->id], [
                    'answer' => $done ? 'yes' : 'no',
                    'is_correct' => $done,
                    'verified' => true,
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                ]);
            }

            $participant->update([
                'prize_type' => $this->prize($participant),
                'status' => 'validated',
                'prize_delivered' => true,
            ]);
        });
    }

    /**
     * Actividades que el personal aún no confirma.
     *
     * @return Collection<int, Question>
     */
    public function pending(Participant $participant): Collection
    {
        $verified = $participant->responses()->where('verified', true)->pluck('question_id');

        return $participant->giveaway->questions
            ->where('type', 'boolean')
            ->whereNotIn('id', $verified)
            ->values();
    }

    /**
     * Preguntas que ve el participante.
     *
     * @return Collection<int, Question>
     */
    public function visible(Giveaway $giveaway): Collection
    {
        return $giveaway->questions->where('show_user', true)->values();
    }

    /**
     * Premio principal solo si todas las preguntas visibles para el participante son correctas.
     */
    private function prize(Participant $participant): string
    {
        $responses = $participant->responses()->get()->keyBy('question_id');

        $allCorrect = $this->visible($participant->giveaway)->every(function (Question $question) use ($responses) {
            $response = $responses->get($question->id);

            return $question->type === 'multiple'
                ? $this->matches($response?->answer, $question)
                : (bool) $response?->is_correct;
        });

        return $allCorrect ? self::MAIN_PRIZE : self::CONSOLATION;
    }

    private function matches(?string $answer, Question $question): bool
    {
        return $answer !== null
            && mb_strtoupper(trim($answer)) === mb_strtoupper(trim((string) $question->correct_option));
    }

    /**
     * IMAX- + dos caracteres al azar + consecutivo del sorteo.
     */
    private function nextFolio(Giveaway $giveaway): string
    {
        $number = str_pad((string) ($giveaway->participants()->count() + 1), 2, '0', STR_PAD_LEFT);

        do {
            $folio = 'IMAX-'.strtoupper(Str::random(2)).$number;
        } while (Participant::query()->where('folio', $folio)->exists());

        return $folio;
    }
}
