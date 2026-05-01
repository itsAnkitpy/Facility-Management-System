<?php

namespace App\Livewire\Kiosk;

use App\Models\Issue;
use Livewire\Component;

class IssueSuccess extends Component
{
    public $publicId;
    public $issue;

    public function mount($id)
    {
        $this->publicId = $id;
        $this->issue = Issue::where('public_id', $id)->first();

        if (!$this->issue) {
            \Log::warning('IssueSuccess: Issue not found', ['public_id' => $id]);
        }
    }

    public function render()
    {
        return view('livewire.kiosk.issue-success')
            ->layout('layouts.kiosk', ['showBack' => true, 'title' => 'Report Submitted']);
    }
}
