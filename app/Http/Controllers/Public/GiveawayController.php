<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Giveaway;
use App\Models\Participant;
use App\Services\GiveawayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página pública donde se participa en un sorteo.
 */
class GiveawayController extends Controller
{
    public function __construct(private GiveawayService $giveaways) {}

    public function show(Giveaway $giveaway): Response
    {
        abort_unless($giveaway->active, 404);

        return Inertia::render('public/Participate', [
            'giveaway' => [
                ...$giveaway->only(['id', 'name', 'description']),
                // Sin la opción correcta: se califica en el servidor.
                'questions' => $this->giveaways->visible($giveaway)
                    ->map->only(['id', 'question', 'type', 'option_a', 'option_b', 'option_c', 'option_d']),
            ],
            'action' => route('giveaways.participate', $giveaway),
        ]);
    }

    public function participate(Request $request, Giveaway $giveaway): JsonResponse
    {
        abort_unless($giveaway->active, 404);

        $data = $request->validate([
            'instagram' => ['required', 'string', 'max:255'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:10'],
        ]);

        $participant = $this->giveaways->participate($giveaway, $data['instagram'], $data['answers'] ?? []);

        $responses = $participant->responses()->get(['question_id', 'is_correct']);

        return response()->json([
            'folio' => $participant->folio,
            'all_correct' => $responses->every('is_correct'),
            'correct' => $responses->where('is_correct', true)->pluck('question_id')->values(),
        ], 201);
    }

    public function result(Giveaway $giveaway, Participant $participant): Response
    {
        abort_unless($participant->giveaway_id === $giveaway->id, 404);

        return Inertia::render('public/ParticipantResult', [
            'participant' => $participant->only(['folio', 'instagram']),
        ]);
    }
}
