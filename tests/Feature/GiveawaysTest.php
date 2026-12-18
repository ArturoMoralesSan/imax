<?php

namespace Tests\Feature;

use App\Models\Giveaway;
use App\Models\Participant;
use App\Models\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class GiveawaysTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    private Giveaway $giveaway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClinic();

        $this->actingAs($this->admin)->post('/admin/giveaways', $this->data())->assertSessionHasNoErrors();
        $this->giveaway = Giveaway::firstOrFail();
    }

    private function data(): array
    {
        return [
            'name' => 'Congreso', 'active' => true, 'description' => "## Hola\n* uno",
            'starts_at' => '2026-01-01T09:00', 'ends_at' => '2026-01-02T09:00',
            'questions' => [
                ['question' => '¿Color?', 'type' => 'multiple', 'show_user' => true, 'option_a' => 'Azul', 'option_b' => 'Rojo', 'option_c' => 'Verde', 'option_d' => 'Gris', 'correct_option' => 'B'],
                ['question' => '¿Nos sigues?', 'type' => 'boolean', 'show_user' => true],
            ],
        ];
    }

    private function participate(string $instagram, string $option): Participant
    {
        [$multiple, $boolean] = $this->giveaway->questions()->orderBy('order')->pluck('id')->all();
        $response = $this->postJson("/sorteos/{$this->giveaway->id}/participate", [
            'instagram' => $instagram, 'answers' => [$multiple => $option, $boolean => 'yes'],
        ])->assertCreated();
        $this->assertSame($option === 'B', $response->json('all_correct'));
        $this->assertSame($option === 'B' ? [$multiple] : [], $response->json('correct'));

        return Participant::where('folio', $response->json('folio'))->firstOrFail();
    }

    private function validateYes(Participant $p, string $answer = 'yes')
    {
        $boolean = $this->giveaway->questions()->where('type', 'boolean')->value('id');

        return $this->actingAs($this->admin)->postJson('/admin/giveaways/validate', ['participant_id' => $p->id, 'responses' => [$boolean => $answer]])->assertOk();
    }

    public function test_participar_no_revela_la_respuesta_ni_permite_repetir(): void
    {
        auth()->logout();
        $this->get("/sorteos/{$this->giveaway->id}/participar")->assertOk()->assertDontSee('correct_option');
        $this->participate('@paciente', 'B');
        $this->postJson("/sorteos/{$this->giveaway->id}/participate", ['instagram' => ' @PACIENTE '])->assertJsonValidationErrors('instagram');

        $this->giveaway->update(['active' => false]);
        $this->get("/sorteos/{$this->giveaway->id}/participar")->assertNotFound();
    }

    public function test_el_premio_depende_de_respuestas_y_actividades(): void
    {
        $this->validateYes($this->participate('uno', 'B'))->assertJsonPath('participant.prize_type', 'Premio principal')->assertJsonPath('participant.status', 'validated');
        $this->validateYes($this->participate('dos', 'A'))->assertJsonPath('participant.prize_type', 'Consolación');
        $this->validateYes($this->participate('tres', 'B'), 'no')->assertJsonPath('participant.prize_type', 'Consolación');
    }

    public function test_buscar_folio(): void
    {
        $p = $this->participate('uno', 'B');
        $this->getJson('/admin/giveaways/validate/'.str_replace('IMAX-', '', strtolower($p->folio)))
            ->assertOk()->assertJsonPath('participant.id', $p->id)->assertJsonCount(1, 'participant.boolean_questions');
        $this->getJson('/admin/giveaways/validate/ZZ99')->assertNotFound();
        $this->assertSame('started', $p->refresh()->status);
    }

    public function test_editar_conserva_las_respuestas(): void
    {
        $this->participate('uno', 'B');
        $data = $this->data();
        foreach ($this->giveaway->questions()->orderBy('order')->get() as $i => $q) {
            $data['questions'][$i]['id'] = $q->id;
        }
        $data['questions'][0]['question'] = 'Cambiada';
        $this->actingAs($this->admin)->put("/admin/giveaways/{$this->giveaway->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame(1, Response::count());

        $this->delete("/admin/giveaways/{$this->giveaway->id}");
        $this->assertModelExists($this->giveaway);
    }

    public function test_el_rol_de_sorteos_valida_pero_no_ve_servicios(): void
    {
        $user = $this->userWithRole('sorteos');
        $this->actingAs($user)->get('/admin/giveaways/validate')->assertOk();
        $this->get('/admin/services')->assertForbidden();
    }
}
