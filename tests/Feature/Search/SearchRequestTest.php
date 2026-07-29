<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\Search;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature Test Suite for Blood Search Requests
 * Tests creating, filtering, resolving requests, self-resolution prevention, and blood group mismatch validation.
 */
class SearchRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test authenticated user can post a new blood search request.
     */
    public function test_user_can_create_blood_search_request(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')
            ->postJson('/api/v1/searches', [
                'content' => 'Urgent need for 2 units of A+ blood at City Hospital',
                'blood_group' => 'A+',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'content',
                    'blood_group',
                    'search_status',
                    'request_by',
                    'request_time',
                ],
            ]);

        $this->assertDatabaseHas('searches', [
            'blood_group' => 'A+',
            'request_by' => $user->id,
            'search_status' => false,
        ]);
    }

    /**
     * Test filtering search requests by blood group and resolution status.
     */
    public function test_can_filter_search_requests_by_blood_group_and_status(): void
    {
        $user = User::factory()->create();

        Search::factory()->create([
            'blood_group' => 'A+',
            'search_status' => false,
        ]);
        Search::factory()->create([
            'blood_group' => 'A+',
            'search_status' => true,
        ]);
        Search::factory()->create([
            'blood_group' => 'B+',
            'search_status' => false,
        ]);

        $response = $this->actingAs($user, 'web')
            ->getJson('/api/v1/searches?blood_group=' . urlencode('A+') . '&search_status=false');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.blood_group', 'A+')
            ->assertJsonPath('data.0.search_status', false);
    }

    /**
     * Test resolving a search request updates status, resolve_by, and resolve_time.
     */
    public function test_donor_can_resolve_search_request(): void
    {
        $requester = User::factory()->create(['blood_group' => 'O+']);
        $resolver = User::factory()->create(['blood_group' => 'O+']);

        $search = Search::factory()->create([
            'request_by' => $requester->id,
            'blood_group' => 'O+',
            'search_status' => false,
        ]);

        $response = $this->actingAs($resolver, 'web')
            ->postJson("/api/v1/searches/{$search->id}/resolve");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Search request resolved successfully.',
            ]);

        $this->assertDatabaseHas('searches', [
            'id' => $search->id,
            'search_status' => true,
            'resolve_by' => $resolver->id,
        ]);

        $search->refresh();
        $this->assertNotNull($search->resolve_time);
    }

    /**
     * Test self-donation/resolution prevention (user cannot resolve their own request).
     */
    public function test_user_cannot_resolve_own_search_request(): void
    {
        $user = User::factory()->create(['blood_group' => 'AB+']);

        $search = Search::factory()->create([
            'request_by' => $user->id,
            'blood_group' => 'AB+',
            'search_status' => false,
        ]);

        $response = $this->actingAs($user, 'web')
            ->postJson("/api/v1/searches/{$search->id}/resolve");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot resolve your own search request.',
            ]);

        $this->assertDatabaseHas('searches', [
            'id' => $search->id,
            'search_status' => false,
            'resolve_by' => null,
        ]);
    }

    /**
     * Test blood group mismatch prevention when resolving a request.
     */
    public function test_cannot_resolve_request_with_incompatible_blood_group(): void
    {
        $requester = User::factory()->create(['blood_group' => 'A-']);
        $resolver = User::factory()->create(['blood_group' => 'B+']); // Incompatible donor for A- recipient

        $search = Search::factory()->create([
            'request_by' => $requester->id,
            'blood_group' => 'A-',
            'search_status' => false,
        ]);

        $response = $this->actingAs($resolver, 'web')
            ->postJson("/api/v1/searches/{$search->id}/resolve");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Donor blood group does not match or is incompatible with requested blood group.',
            ]);

        $this->assertDatabaseHas('searches', [
            'id' => $search->id,
            'search_status' => false,
            'resolve_by' => null,
        ]);
    }
}
