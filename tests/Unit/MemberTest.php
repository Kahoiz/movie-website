<?php

namespace Tests\Unit;

use App\DTO\Member;
use PHPUnit\Framework\TestCase;

class MemberTest extends TestCase
{
    public function test_a_cast_member_carries_the_person_id_so_the_card_can_link(): void
    {
        $member = Member::fromCast([
            'id' => 287,
            'name' => 'Brad Pitt',
            'character' => 'Tyler Durden',
            'profile_path' => '/bp.jpg',
        ]);

        $this->assertSame(287, $member->id);
        $this->assertSame('Brad Pitt', $member->name);
        $this->assertSame('Tyler Durden', $member->role);
    }

    public function test_a_crew_member_carries_the_person_id_too(): void
    {
        $member = Member::fromCrew([
            'id' => 7467,
            'name' => 'David Fincher',
            'job' => 'Director',
        ]);

        $this->assertSame(7467, $member->id);
        $this->assertSame('Director', $member->role);
    }

    public function test_the_person_url_points_at_their_own_page(): void
    {
        $this->assertSame('/person/287', Member::fromCast(['id' => 287, 'name' => 'Brad Pitt'])->personUrl());
    }
}
