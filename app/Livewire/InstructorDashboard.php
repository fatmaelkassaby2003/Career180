<?php

namespace App\Livewire;

use App\Models\PayoutBatch;
use App\Models\PayoutTransaction;
use App\Models\RevenueAllocation;
use App\Models\InstructorBalance;
use App\Jobs\ProcessInstructorPayout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;

class InstructorDashboard extends Component
{
    public $instructorId;
    public $balance;
    public $allocations;
    public $payoutBatches;

    public function mount($instructorId)
    {
        $this->instructorId = $instructorId;
        $this->loadData();
    }

    public function loadData()
    {
        $this->balance = InstructorBalance::where('user_id', $this->instructorId)->first();
        
        $this->allocations = RevenueAllocation::where('instructor_id', $this->instructorId)
            ->with(['course', 'subscription'])
            ->latest()
            ->take(10)
            ->get();

        $this->payoutBatches = PayoutBatch::where('instructor_id', $this->instructorId)
            ->with('transactions')
            ->latest()
            ->take(10)
            ->get();
    }

    public function requestPayout()
    {
        $balance = InstructorBalance::where('user_id', $this->instructorId)
            ->lockForUpdate()
            ->first();

        if (!$balance || $balance->pending_balance <= 0) {
            session()->flash('error', 'لا يوجد رصيد متاح للسحب');
            return;
        }

        DB::transaction(function () use ($balance) {
            $batch = PayoutBatch::create([
                'instructor_id' => $this->instructorId,
                'amount' => $balance->pending_balance,
                'status' => 'pending',
                'idempotency_key' => 'payout_' . $this->instructorId . '_' . now()->timestamp . '_' . Str::random(8),
            ]);

            ProcessInstructorPayout::dispatch($batch);
        });

        session()->flash('success', 'تم إرسال طلب السحب بنجاح!');
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.instructor-dashboard');
    }
}