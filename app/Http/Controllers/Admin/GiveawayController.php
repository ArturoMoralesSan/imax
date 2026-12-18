<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Giveaway;
use App\Models\Participant;
use App\Services\GiveawayService;
use App\Support\Toast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GiveawayController extends Controller
{
    public function __construct(private GiveawayService $giveaways) {}

    public function index(): Response
    {
        return Inertia::render('admin/giveaways/Index', [
            'giveaways' => Giveaway::query()
                ->withCount(['questions', 'participants'])
                ->orderByDesc('id')
                ->get()
                ->map(fn (Giveaway $g) => [
                    ...$g->only(['id', 'name', 'active', 'questions_count', 'participants_count']),
                    'starts_at' => $g->starts_at?->format('d/m/Y h:i A'),
                    'ends_at' => $g->ends_at?->format('d/m/Y h:i A'),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/giveaways/Form', ['giveaway' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->giveaways->save(new Giveaway, $this->validated($request));
        Toast::success('Se ha agregado un sorteo correctamente.');

        return to_route('admin.giveaways.index');
    }

    public function edit(Giveaway $giveaway): Response
    {
        return Inertia::render('admin/giveaways/Form', [
            'giveaway' => [
                ...$giveaway->only(['id', 'name', 'description', 'active']),
                'starts_at' => $giveaway->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $giveaway->ends_at?->format('Y-m-d\TH:i'),
                'participants_count' => $giveaway->participants()->count(),
                'questions' => $giveaway->questions->map->only([
                    'id', 'question', 'type', 'show_user', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option',
                ]),
            ],
        ]);
    }

    public function update(Request $request, Giveaway $giveaway): RedirectResponse
    {
        $this->giveaways->save($giveaway, $this->validated($request));
        Toast::success('Se ha actualizado un sorteo correctamente.');

        return to_route('admin.giveaways.index');
    }

    public function destroy(Giveaway $giveaway): RedirectResponse
    {
        if ($giveaway->participants()->exists()) {
            Toast::error('No se puede eliminar un sorteo con participantes. Desactívalo para cerrarlo.');

            return back();
        }

        $giveaway->delete();
        Toast::success('Sorteo eliminado.');

        return back();
    }

    public function participants(Giveaway $giveaway): Response
    {
        return Inertia::render('admin/giveaways/Participants', [
            'giveaway' => $giveaway->only(['id', 'name']),
            'questionsTotal' => $giveaway->questions()->count(),
            'participants' => $giveaway->participants()
                ->withCount(['responses as correct_answers' => fn ($q) => $q->where('is_correct', true)])
                ->orderByDesc('id')
                ->paginate(50)
                ->through(fn (Participant $p) => [
                    ...$p->only(['id', 'folio', 'instagram', 'correct_answers', 'prize_type', 'prize_delivered', 'status']),
                    'created_at' => $p->created_at?->format('d/m/Y h:i A'),
                ]),
        ]);
    }

    public function validator(): Response
    {
        return Inertia::render('admin/giveaways/Validate');
    }

    /**
     * Busca un folio, con o sin "IMAX-".
     */
    public function find(string $folio): JsonResponse
    {
        $folio = 'IMAX-'.preg_replace('/^IMAX-/', '', mb_strtoupper(trim($folio)));
        $participant = Participant::query()->where('folio', $folio)->first();

        if (! $participant) {
            return response()->json(['message' => 'No se encontró ningún participante con ese folio.'], 404);
        }

        return response()->json(['participant' => $this->present($participant)]);
    }

    public function validateParticipant(Request $request): JsonResponse
    {
        $data = $request->validate([
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
            'responses' => ['present', 'array'],
            'responses.*' => [Rule::in(['yes', 'no'])],
        ]);

        $participant = Participant::query()->findOrFail($data['participant_id']);
        $this->giveaways->validate(
            $participant,
            array_map(fn ($answer) => $answer === 'yes', $data['responses']),
            $request->user(),
        );

        return response()->json([
            'message' => 'La participación fue validada correctamente.',
            'participant' => $this->present($participant->refresh()),
        ]);
    }

    private function present(Participant $participant): array
    {
        $participant->load(['giveaway.questions', 'responses.question']);

        return [
            ...$participant->only(['id', 'folio', 'instagram', 'status', 'prize_type', 'prize_delivered']),
            'giveaway' => $participant->giveaway->name,
            'multiple_responses' => $participant->responses
                ->filter(fn ($r) => $r->question?->type === 'multiple')
                ->map(fn ($r) => ['id' => $r->id, 'question' => $r->question->question, 'answer' => $r->answer, 'is_correct' => $r->is_correct])
                ->values(),
            'boolean_questions' => $this->giveaways->pending($participant)->map->only(['id', 'question'])->values(),
        ];
    }

    private function validated(Request $request): array
    {
        $option = ['nullable', 'required_if:questions.*.type,multiple', 'string', 'max:500'];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.question' => ['required', 'string', 'max:500'],
            'questions.*.type' => ['required', Rule::in(['boolean', 'multiple'])],
            'questions.*.show_user' => ['required', 'boolean'],
            'questions.*.option_a' => $option,
            'questions.*.option_b' => $option,
            'questions.*.option_c' => $option,
            'questions.*.option_d' => $option,
            'questions.*.correct_option' => ['nullable', 'required_if:questions.*.type,multiple', Rule::in(['A', 'B', 'C', 'D'])],
        ], [
            'questions.*.option_a.required_if' => 'Escribe la opción A.',
            'questions.*.option_b.required_if' => 'Escribe la opción B.',
            'questions.*.option_c.required_if' => 'Escribe la opción C.',
            'questions.*.option_d.required_if' => 'Escribe la opción D.',
            'questions.*.correct_option.required_if' => 'Elige la opción correcta.',
        ], [
            'name' => 'nombre',
            'starts_at' => 'inicio',
            'ends_at' => 'finalización',
            'questions' => 'preguntas',
            'questions.*.question' => 'pregunta',
        ]);
    }
}
