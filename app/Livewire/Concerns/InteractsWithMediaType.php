<?php

namespace App\Livewire\Concerns;

use App\Enums\MediaType;
use Livewire\Attributes\Locked;

/**
 * Shared handling for components whose media type comes from the route.
 *
 * Keeps one definition of "how a URL segment becomes a MediaType, and what happens when it isn't
 * one", so the rule can't drift between the detail page and the genre listing.
 */
trait InteractsWithMediaType
{
    /**
     * Which kind of title this component is showing.
     *
     * Holds the enum rather than its backing value, so nothing downstream has to re-parse it.
     */
    #[Locked]
    public MediaType $mediaType;

    /**
     * Resolve the route's media type segment, queueing a redirect to the frontpage when it isn't one.
     *
     * Returns whether it resolved, so the caller's mount() can bail out — carrying on would leave
     * $mediaType uninitialised and blow up further down. The redirect itself is already queued:
     * Livewire's redirect() returns void and stores the redirect on the component, so there is
     * nothing meaningful to hand back.
     */
    protected function resolveMediaType(?string $segment): bool
    {
        $type = MediaType::fromRouteSegment($segment);

        if ($type === null) {
            session()->flash('toast', "That page doesn't exist.");

            $this->redirect(url('/'), navigate: true);

            return false;
        }

        $this->mediaType = $type;

        return true;
    }
}
