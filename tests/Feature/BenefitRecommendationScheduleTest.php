<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\Program;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitRecommendationScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_crop_and_land_rules_are_critical_without_a_separate_setting(): void
    {
        [$user, $benefit] = $this->createScenario();
        $program = $benefit->program;
        $admin = User::factory()->create(['role' => 'admin', 'admin_registration_status' => 'approved']);

        $this->actingAs($admin)->post(route('admin.programs.store'), [
            'program_id' => $program->id,
            'program_benefit_id' => $benefit->id,
            'description' => 'Corn training requirements',
            'start_at' => now()->subHour()->toDateTimeString(),
            'end_at' => now()->addDay()->toDateTimeString(),
            'eligibility' => [
                'crop_types' => ['Corn'],
                'min_land_size' => 1,
                'requires_rsbsa' => true,
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['crop_types', 'min_land_size'], $benefit->eligibilityRules()->sole()->critical_requirements);
        $eligibility = app(\App\Services\EligibilityService::class);
        $farmer = $user->farmer;
        foreach ([
            ['Corn', 1, true, 'eligible'],
            ['Corn', 1, false, 'partially_eligible'],
            ['Rice', 1, true, 'not_eligible'],
            ['Corn', 0.99, true, 'not_eligible'],
        ] as [$crop, $landSize, $rsbsa, $expected]) {
            $farmer->forceFill([
                'crop_type' => $crop,
                'land_size' => $landSize,
                'rsbsa_status' => $rsbsa,
                'association_membership' => false,
            ]);
            $this->assertSame($expected, $eligibility->evaluate($farmer, $program->fresh(), $benefit->fresh())['status']);
        }
    }

    public function test_missing_valid_id_is_partially_eligible_even_as_the_only_requirement(): void
    {
        [$user, $benefit] = $this->createScenario();
        $program = $benefit->program;
        $admin = User::factory()->create(['role' => 'admin', 'admin_registration_status' => 'approved']);

        $this->actingAs($admin)->post(route('admin.programs.store'), [
            'program_id' => $program->id,
            'program_benefit_id' => $benefit->id,
            'description' => 'Valid ID required for this benefit',
            'start_at' => now()->subHour()->toDateTimeString(),
            'end_at' => now()->addDay()->toDateTimeString(),
            'eligibility' => ['requires_valid_id' => true],
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->get(route('farmer.recommendations'))->assertOk()
            ->assertSeeText('Partially Eligible')
            ->assertSeeText('Valid ID required. Upload a valid ID in My Profile.')
            ->assertDontSee('data-benefit-id="'.$benefit->id.'"', false);

        $farmer = $user->farmer;
        $service = app(\App\Services\EligibilityService::class);
        $rule = $benefit->eligibilityRules()->sole();
        $rule->update(['crop_types' => ['Corn']]);
        $this->assertSame('not_eligible', $service->evaluate($farmer, $program, $benefit->fresh())['status']);

        $farmer->forceFill(['crop_type' => 'Corn', 'valid_id_path' => 'farmer-valid-ids/test.pdf']);
        $this->assertSame('eligible', $service->evaluate($farmer, $program, $benefit->fresh())['status']);
    }

    public function test_legacy_crop_rule_disqualifies_farmer_without_critical_metadata(): void
    {
        [$user, $benefit] = $this->createScenario();
        $benefit->eligibilityRules()->create([
            'program_id' => $benefit->program_id,
            'crop_types' => ['Corn'],
            'min_land_size' => 1,
        ]);

        $this->actingAs($user)->get(route('farmer.recommendations', ['status' => 'not_eligible']))
            ->assertOk()
            ->assertSeeText($benefit->name)
            ->assertSeeText('Crop type must be: Corn')
            ->assertSeeText('You do not meet the eligibility requirements for this benefit.')
            ->assertDontSeeText('Complete missing requirements to become eligible.');

        $this->assertSame('not_eligible', app(\App\Services\EligibilityService::class)
            ->evaluate($user->farmer, $benefit->program, $benefit)['status']);
    }

    public function test_active_benefit_appears_in_recommendations(): void
    {
        [$user, $benefit] = $this->createScenario();

        $benefit->configurations()->create([
            'description' => 'Active configuration',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);

        $benefit->program->update(['start_at' => now()->addDays(2)]);

        $this->actingAs($user)
            ->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertSeeText($benefit->name)
            ->assertSeeText(now()->subDay()->format('M j, Y').' – '.now()->addDay()->format('M j, Y'));
    }

    public function test_creating_one_schedule_does_not_reopen_a_legacy_sibling(): void
    {
        [$user, $selected] = $this->createScenario();
        $program = $selected->program;
        $program->update(['start_at' => now()->subDays(3), 'end_at' => now()->subDay()]);
        $sibling = $program->benefits()->create(['name' => 'Legacy Sibling Benefit']);
        $sibling->forceFill(['eligibility_configured_at' => now()->subDays(3)])->save();
        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_registration_status' => 'approved',
        ]);

        $this->actingAs($admin)->post(route('admin.programs.store'), [
            'program_id' => $program->id,
            'program_benefit_id' => $selected->id,
            'description' => 'Selected benefit schedule',
            'start_at' => now()->subHour()->toDateTimeString(),
            'end_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('benefit_configurations', 1);
        $this->assertDatabaseMissing('recommendations', ['program_benefit_id' => $sibling->id]);

        $this->actingAs($user)->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertSeeText($selected->name)
            ->assertDontSeeText($sibling->name);
    }

    public function test_training_benefit_application_requires_full_eligibility(): void
    {
        [$user, $benefit] = $this->createScenario();
        $program = $benefit->program;
        $program->update(['name' => 'Training and Technology Demonstrations']);
        $benefit->eligibilityRules()->create([
            'program_id' => $program->id,
            'crop_types' => ['Rice'],
            'requires_association' => true,
        ]);
        $application = [
            'program_benefit_id' => $benefit->id,
            'service_description' => 'I want to learn how to space rice seedlings.',
            'preferred_service_date' => today()->addDay()->toDateString(),
        ];

        $this->actingAs($user)->get(route('farmer.recommendations'))->assertOk()
            ->assertSeeText('Complete missing requirements to become eligible.')
            ->assertDontSee('data-benefit-id="'.$benefit->id.'"', false);
        $this->postJson(route('farmer.applications.store', $program), $application)
            ->assertUnprocessable();
        $this->assertDatabaseCount('applications', 0);

        $user->farmer->update(['association_membership' => true]);
        $this->get(route('farmer.recommendations'))->assertOk()
            ->assertSeeText('Apply Now')
            ->assertSee('data-benefit-id="'.$benefit->id.'"', false);
        $this->postJson(route('farmer.applications.store', $program), $application)->assertOk();

        $this->assertDatabaseHas('applications', [
            'farmer_id' => $user->farmer->id,
            'program_benefit_id' => $benefit->id,
            'status' => 'pending',
        ]);
    }

    public function test_upcoming_benefit_is_hidden_from_recommendations(): void
    {
        [$user, $benefit] = $this->createScenario();

        $benefit->configurations()->create([
            'description' => 'Upcoming configuration',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(10),
        ]);

        $this->actingAs($user)
            ->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertDontSeeText($benefit->name);

        $this->get(route('farmer.eligibility'))
            ->assertRedirect(route('farmer.recommendations'));
    }

    public function test_expired_benefit_is_hidden_from_recommendations(): void
    {
        [$user, $benefit] = $this->createScenario();

        $benefit->configurations()->create([
            'description' => 'Expired configuration',
            'start_at' => now()->subDays(10),
            'end_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertDontSeeText($benefit->name);

        $this->get(route('farmer.eligibility'))
            ->assertRedirect(route('farmer.recommendations'));
    }

    public function test_inactive_parent_blocks_recommendations_for_current_configuration(): void
    {
        [$user, $benefit] = $this->createScenario();
        $benefit->program->update(['is_active' => false]);
        $benefit->configurations()->create([
            'description' => 'Current configuration',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);

        app(RecommendationService::class)->generateForFarmer($user->farmer);
        $this->assertDatabaseMissing('recommendations', ['program_benefit_id' => $benefit->id]);

        $this->actingAs($user)
            ->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertDontSeeText($benefit->name);

        $this->get(route('farmer.eligibility'))
            ->assertRedirect(route('farmer.recommendations'));
    }

    public function test_pcic_new_application_and_claim_are_recommended_year_round(): void
    {
        [$user] = $this->createScenario();

        $pcic = Program::create([
            'name' => 'Philippine Crop Insurance Corporation (PCIC)',
            'description' => 'PCIC benefits',
            'is_active' => false,
        ]);
        $claim = $pcic->benefits()->create(['name' => 'Claim for Indemnity', 'always_active' => true]);
        $newApplication = $pcic->benefits()->create(['name' => 'New Application']);
        $legacy = $pcic->benefits()->create(['name' => 'Legacy PCIC Benefit', 'always_active' => true]);

        app(RecommendationService::class)->generateForFarmer($user->farmer);
        $this->assertDatabaseHas('recommendations', ['program_benefit_id' => $claim->id]);
        $this->assertDatabaseHas('recommendations', ['program_benefit_id' => $newApplication->id]);

        $response = $this->actingAs($user)->get(route('farmer.recommendations'))->assertOk();
        $this->assertEqualsCanonicalizing([$claim->id, $newApplication->id], $response->viewData('recommendations')->where('program.id', $pcic->id)->pluck('benefit.id')->all());
        $response->assertSeeText('Open year-round');

        $admin = User::factory()->create(['role' => 'admin', 'admin_registration_status' => 'approved']);
        $this->actingAs($admin)->get(route('admin.programs.index', ['status' => 'active']))->assertOk()
            ->assertSeeText('Philippine Crop Insurance Corporation (PCIC)')->assertSeeText('Currently Active')
            ->assertSeeText('Open year-round')->assertSeeText('No end date');
        $this->get(route('admin.programs.index', ['status' => 'inactive']))->assertOk()
            ->assertDontSeeText('Philippine Crop Insurance Corporation (PCIC)');
        $response->assertDontSeeText($legacy->name);
    }

    public function test_service_request_requires_all_eligibility_requirements(): void
    {
        [$user, $benefit] = $this->createScenario();
        $program = $benefit->program;
        $program->update(['name' => 'Equipment and Machinery Support']);
        $benefit->eligibilityRules()->create([
            'program_id' => $program->id,
            'crop_types' => ['Rice'],
            'requires_association' => true,
        ]);

        $this->actingAs($user)->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertSeeText('Complete missing requirements to become eligible.')
            ->assertDontSee('data-benefit-id="'.$benefit->id.'"', false);

        $data = [
            'program_benefit_id' => $benefit->id,
            'service_description' => 'Requesting a combine harvester for the rice field.',
            'preferred_service_date' => now()->addDay()->toDateString(),
        ];

        $this->post(route('farmer.applications.store', $program), $data)
            ->assertSessionHas('error', 'You cannot apply for this benefit yet. Missing requirements: Farmers association membership required.');
        $this->postJson(route('farmer.applications.store', $program), $data)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You cannot apply for this benefit yet. Missing requirements: Farmers association membership required.');
        $this->assertDatabaseCount('applications', 0);

        $user->farmer->update(['association_membership' => true]);

        $this->get(route('farmer.recommendations'))
            ->assertSee('data-benefit-id="'.$benefit->id.'"', false);

        $this->postJson(route('farmer.applications.store', $program), ['program_benefit_id' => $benefit->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_description', 'preferred_service_date']);

        $this->postJson(route('farmer.applications.store', $program), $data)
            ->assertOk()
            ->assertJsonPath('redirect', route('farmer.recommendations'))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_all_benefit_form_types_return_field_errors_for_the_modal(): void
    {
        foreach ([
            ['Philippine Crop Insurance Corporation (PCIC)', 'Claim for Indemnity', ['date_of_loss', 'cause_of_loss', 'area_damaged', 'damage_photo']],
            ['Philippine Crop Insurance Corporation (PCIC)', 'New Application', ['variety_planted', 'area_to_insure', 'expected_harvest_date']],
            ['Agricultural Loans', 'Loan', ['loan_amount', 'project_description', 'privacy_consent']],
            ['Seed Subsidies', 'Seeds', ['confirm_intent']],
            ['Fertilizer Subsidies', 'Fertilizer', ['confirm_intent']],
        ] as [$programName, $benefitName, $required]) {
            [$user, $benefit] = $this->createScenario();
            $benefit->program->update(['name' => $programName]);
            $benefit->update(['name' => $benefitName]);

            $this->actingAs($user)->postJson(route('farmer.applications.store', $benefit->program), [
                'program_benefit_id' => $benefit->id,
            ])->assertUnprocessable()->assertJsonValidationErrors($required);
        }

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_reset_pcic_is_hidden_until_admin_configures_a_new_schedule(): void
    {
        [$user] = $this->createScenario();
        $pcic = Program::create([
            'name' => Program::PCIC_NAME,
            'description' => 'Crop insurance',
            'is_active' => false,
        ]);
        $pcic->forceFill(['pcic_requires_schedule' => true])->save();
        $benefit = $pcic->benefits()->create(['name' => 'New Application']);
        $claim = $pcic->benefits()->create(['name' => 'Claim for Indemnity', 'always_active' => true]);
        $benefit->configurations()->create([
            'description' => 'Old schedule',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(5),
            'eligibility_snapshot' => [],
        ])->forceFill(['superseded_at' => now()])->save();

        $this->actingAs($user)->get(route('farmer.recommendations'))->assertOk()->assertDontSeeText($pcic->name);

        $admin = User::factory()->create(['role' => 'admin', 'admin_registration_status' => 'approved']);
        $this->actingAs($admin)->get(route('admin.programs.create'))->assertOk()->assertSeeText($pcic->name);
        $this->post(route('admin.programs.store'), [
            'program_id' => $pcic->id,
            'program_benefit_id' => $benefit->id,
            'description' => 'New schedule',
            'start_at' => now()->subHour()->toDateTimeString(),
            'end_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->get(route('farmer.recommendations'))->assertOk()
            ->assertSeeText($pcic->name)->assertSeeText($benefit->name)
            ->assertViewHas('recommendations', fn ($rows) => ! $rows->pluck('benefit.id')->contains($claim->id))
            ->assertSee('data-benefit-id="'.$benefit->id.'"', false);
    }

    public function test_application_pause_includes_pcic_and_preserves_application_history(): void
    {
        config(['app.benefit_applications_paused' => true]);

        [$user, $benefit] = $this->createScenario();
        $pcic = \App\Models\Program::create([
            'name' => \App\Models\Program::PCIC_NAME,
            'description' => 'Crop insurance',
            'is_active' => true,
        ]);
        $pcicBenefit = $pcic->benefits()->create(['name' => 'New Application']);
        $application = \App\Models\Application::create([
            'farmer_id' => $user->farmer->id,
            'program_id' => $benefit->program_id,
            'program_benefit_id' => $benefit->id,
            'status' => 'pending',
            'applied_at' => now(),
        ]);

        $this->actingAs($user)->get(route('farmer.recommendations'))
            ->assertOk()
            ->assertSeeText('Benefit applications are temporarily paused.')
            ->assertDontSeeText('Apply Now');

        foreach ([$benefit, $pcicBenefit] as $closedBenefit) {
            $this->postJson(route('farmer.applications.store', $closedBenefit->program_id), [
                'program_benefit_id' => $closedBenefit->id,
            ])->assertForbidden();
        }

        $this->get(route('farmer.applications.index'))->assertOk()->assertSeeText($benefit->name);
        $this->assertModelExists($application);
        $this->assertDatabaseCount('applications', 1);
    }

    private function createScenario(): array
    {
        $user = User::factory()->create(['role' => 'farmer']);

        $farmer = Farmer::create([
            'user_id' => $user->id,
            'full_name' => 'Schedule Test Farmer',
            'address' => 'Sample Address',
            'barangay' => 'Bulan',
            'contact_number' => '09123456789',
            'birthdate' => '1990-01-01',
            'crop_type' => 'Rice',
            'land_size' => 1.5,
            'rsbsa_number' => 'RSBSA-SCHEDULE-' . uniqid(),
            'profile_completed' => true,
            'is_active' => true,
        ]);

        $farmer->is_active = true;
        $farmer->save();

        $program = Program::create([
            'name' => 'Schedule Test Program',
            'description' => 'Benefit schedule testing',
            'is_active' => true,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(20),
        ]);

        $benefit = $program->benefits()->create([
            'name' => 'Schedule Test Benefit',
            'description' => 'Test benefit',
            ]);

        $benefit->eligibility_configured_at = now();
        $benefit->save();

        return [$user, $benefit];
    }
}
