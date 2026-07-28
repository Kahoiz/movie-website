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

    /**
     * Keys of the filmography sections the visitor has opened up in full.
     *
     * Held server-side rather than revealing pre-rendered cards with Alpine: a busy filmography runs
     * to a couple of hundred credits across the three sections, and shipping all of them on every
     * page load to hide most of them costs every visitor who never expands anything.
     *
     * Locked, so this can only change through toggleSection() — the client can't post an arbitrary
     * value back. Livewire still lets the server mutate it.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $expanded = [];

    public function mount(int $id): mixed
    {
        $this->personId = $id;

        // No person with this id? Send the visitor back to the frontpage rather than showing a dead
        // page — and say so, because a redirect nobody asked for is baffling on its own.
        if (app(MovieClient::class)->person($id) === null) {
            session()->flash('toast', "We couldn't find that person.");

            return $this->redirect(url('/'), navigate: true);
        }

        return null;
    }

    /**
     * Open a filmography section up to its full length, or collapse it back to the capped view.
     */
    public function toggleSection(string $section): void
    {
        $this->expanded = in_array($section, $this->expanded, true)
            ? array_values(array_diff($this->expanded, [$section]))
            : [...$this->expanded, $section];
    }

    public function render()
    {
        // Present because mount() redirected away when it wasn't (cache hit here).
        $person = app(MovieClient::class)->person($this->personId);

        // Set here rather than with #[Title], which only takes a constant expression and so can't
        // carry the person's name.
        return view('livewire.person-show', [
            'person' => $person,
        ])->title($person->name.' — CouchPotato');
    }
}
