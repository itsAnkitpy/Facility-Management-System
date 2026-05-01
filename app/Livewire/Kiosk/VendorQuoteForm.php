<?php

namespace App\Livewire\Kiosk;

use App\Models\VendorQuote;
use Livewire\Component;

class VendorQuoteForm extends Component
{
    public $token;
    public $quote;
    public $issue;
    public $vendor;

    // Form fields
    public $amount = '';
    public $notes = '';

    // UI state
    public $errorMessage = '';
    public $submitted = false;

    public function mount($token)
    {
        $this->token = $token;

        // Find the quote by token
        $this->quote = VendorQuote::where('token', $token)
            ->with(['issue.category', 'vendor'])
            ->first();

        if (!$this->quote) {
            \Log::warning('VendorQuoteForm: Invalid token', ['token' => $token]);
            abort(404, 'Quote request not found');
        }

        // Check if already submitted
        if ($this->quote->status !== VendorQuote::STATUS_PENDING) {
            $this->submitted = true;
        }

        // Check if expired (48 hours)
        if ($this->quote->created_at->diffInHours(now()) > 48) {
            $this->errorMessage = 'This quote request has expired.';
            $this->submitted = true;
        }

        $this->issue = $this->quote->issue;
        $this->vendor = $this->quote->vendor;

        \Log::info('VendorQuoteForm loaded', [
            'quote_id' => $this->quote->id,
            'vendor' => $this->vendor->name,
            'issue' => $this->issue->public_id,
        ]);
    }

    public function submitQuote()
    {
        $this->validate([
            'amount' => 'required|numeric|min:0|max:999999.99',
            'notes' => 'nullable|max:1000',
        ]);

        try {
            $this->quote->submitQuote($this->amount, $this->notes);
            $this->submitted = true;

            \Log::info('VendorQuote submitted', [
                'quote_id' => $this->quote->id,
                'amount' => $this->amount,
            ]);

            // TODO: Notify admin about new quote
            // Notification::sendNow($admins, new VendorQuoteReceivedNotification($this->quote));

        } catch (\Exception $e) {
            $this->errorMessage = 'Failed to submit quote. Please try again.';
            \Log::error('VendorQuote submission failed', ['error' => $e->getMessage()]);
        }
    }

    public function render()
    {
        return view('livewire.kiosk.vendor-quote-form')
            ->layout('layouts.kiosk', ['showBack' => false, 'title' => 'Submit Quote']);
    }
}
