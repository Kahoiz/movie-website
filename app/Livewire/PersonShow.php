<?php

namespace App\Livewire;

use App\Services\MovieClient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A cast or crew member's own page: photo, key facts, and everything they are credited on, split
 * into parts they played and jobs they did.
 *
 * Reached from the cast and crew carousels on a title's detail page. An unknown id redirects to the
 * frontpage rather than showing a dead page, matching MediaShow.
 */
#[Layout('components.layouts.app')]
class PersonShow extends Component
{
    /** TMDB person id, from the route. Locked so it can't be tampered with client-side. */
    #[Locked]
    public int $personId;

    public function mount(int $id): mixed
    {
        $this->personId = $id;

        // No person with this id? Send the visitor back to the frontpage rather than showing a dead
        if (app(MovieClient::class)->person($id) === null) {
            return $this->redirect(url('/'), navigate: true);
        }

        return null;
    }

    public function render()
    {
        // Present because mount() redirected away when it wasn't (cache hit here).
        $person = app(MovieClient::class)->person($this->personId);

        return view('livewire.person-show', [
            'person' => $person,
        ]);
    }
}
