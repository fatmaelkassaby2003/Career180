<div class="p-6 max-w-4xl mx-auto">
    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    {{-- Balance Card --}}
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-bold mb-4">💰 رصيد المدرب</h2>
        
        @if($balance)
        <div class="grid grid-cols-3 gap-4">
            <div class="bg-yellow-50 p-4 rounded-lg text-center">
                <p class="text-sm text-gray-500">رصيد معلق</p>
                <p class="text-2xl font-bold text-yellow-600">
                    {{ number_format($balance->pending_balance, 2) }} ج.م
                </p>
            </div>
            <div class="bg-green-50 p-4 rounded-lg text-center">
                <p class="text-sm text-gray-500">تم دفعه</p>
                <p class="text-2xl font-bold text-green-600">
                    {{ number_format($balance->paid_balance, 2) }} ج.م
                </p>
            </div>
            <div class="bg-blue-50 p-4 rounded-lg text-center">
                <p class="text-sm text-gray-500">إجمالي الأرباح</p>
                <p class="text-2xl font-bold text-blue-600">
                    {{ number_format($balance->total_earned, 2) }} ج.م
                </p>
            </div>
        </div>

        @if($balance->pending_balance > 0)
        <div class="mt-4">
            <button 
                wire:click="requestPayout"
                wire:loading.attr="disabled"
                class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 disabled:opacity-50"
            >
                <span wire:loading.remove>💸 طلب سحب الرصيد</span>
                <span wire:loading>جاري المعالجة...</span>
            </button>
        </div>
        @endif
        @else
            <p class="text-gray-500">لا يوجد رصيد</p>
        @endif
    </div>

    {{-- Revenue Allocations --}}
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-bold mb-4">📊 سجل الإيرادات</h2>
        
        @if($allocations->isEmpty())
            <p class="text-gray-500">لا توجد إيرادات بعد</p>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-3 text-right">الكورس</th>
                    <th class="p-3 text-right">المبلغ الإجمالي</th>
                    <th class="p-3 text-right">حصة المنصة</th>
                    <th class="p-3 text-right">حصتك</th>
                    <th class="p-3 text-right">الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($allocations as $allocation)
                <tr class="border-t">
                    <td class="p-3">{{ $allocation->course->title }}</td>
                    <td class="p-3">{{ number_format($allocation->gross_amount, 2) }} ج.م</td>
                    <td class="p-3">{{ number_format($allocation->platform_fee, 2) }} ج.م</td>
                    <td class="p-3 font-bold text-green-600">
                        {{ number_format($allocation->instructor_amount, 2) }} ج.م
                    </td>
                    <td class="p-3">
                        @if($allocation->status === 'pending')
                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs">معلق</span>
                        @elseif($allocation->status === 'paid')
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs">مدفوع</span>
                        @else
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs">مسترد</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    {{-- Payout Batches --}}
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4">💳 سجل المدفوعات</h2>
        
        @if($payoutBatches->isEmpty())
            <p class="text-gray-500">لا توجد مدفوعات بعد</p>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-3 text-right">المبلغ</th>
                    <th class="p-3 text-right">الحالة</th>
                    <th class="p-3 text-right">التاريخ</th>
                    <th class="p-3 text-right">المحاولات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payoutBatches as $batch)
                <tr class="border-t">
                    <td class="p-3 font-bold">{{ number_format($batch->amount, 2) }} ج.م</td>
                    <td class="p-3">
                        @if($batch->status === 'completed')
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs">مكتمل</span>
                        @elseif($batch->status === 'pending')
                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs">معلق</span>
                        @elseif($batch->status === 'processing')
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs">جاري</span>
                        @else
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs">فشل</span>
                        @endif
                    </td>
                    <td class="p-3">{{ $batch->created_at->format('Y-m-d H:i') }}</td>
                    <td class="p-3">{{ $batch->transactions->count() }} محاولة</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>