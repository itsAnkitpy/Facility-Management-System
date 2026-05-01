<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Facility;
use Livewire\Component;
use Livewire\Attributes\Locked;

class Home extends Component
{
    use DetectsBookingContext;

    public $facilities = [];
    public $search = '';
    public $siteId;

    // Cache context for Livewire updates
    #[Locked]
    public bool $isDashboard = false;

    public function mount(string $context = 'kiosk')
    {
        // Resolve and cache context from route defaults (fail-fast on invalid)
        $this->isDashboard = $this->resolveContext($context);

        // Get site ID from context (dashboard user or kiosk device)
        $this->siteId = $this->getContextSiteId();

        $this->loadFacilities();
    }

    public function loadFacilities()
    {
        $query = Facility::where('site_id', $this->siteId)
            ->where('status', 'active');

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        $this->facilities = $query->with('media')->orderBy('name')->get();
    }

    public function updatedSearch()
    {
        $this->loadFacilities();
    }

    public function selectFacility($facilityId)
    {
        // Use cached context for consistent URLs
        if ($this->isDashboard) {
            return redirect()->route('user.book.facility', ['facility' => $facilityId]);
        }
        return redirect()->route('kiosk.select-slot', ['facility' => $facilityId]);
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.home', [
            'isDashboard' => $this->isDashboard,
            'trackRoute' => $this->isDashboard ? route('user.my-bookings') : route('kiosk.track'),
            'updateRegistrationRoute' => $this->isDashboard ? route('user.registration') : route('kiosk.resident.register.update'),
            'newResidentRoute' => route('kiosk.resident.register'),
            'reportIssueRoute' => $this->isDashboard ? null : route('kiosk.issue.report'),
            'trackIssueRoute' => $this->isDashboard ? null : route('kiosk.issue.track'),
        ])->layout($layout);
    }
}
