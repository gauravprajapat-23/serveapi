<x-mail::message>
# Booking Status Update

Dear {{ $customerName }},

Your booking **{{ $bookingNumber }}** status has been updated.

**Previous Status:** {{ ucfirst(str_replace('_', ' ', $oldStatus)) }}
**New Status:** {{ ucfirst(str_replace('_', ' ', $newStatus)) }}

**Booking Date:** {{ $bookingDate }}
**Total Amount:** ₹{{ $total }}

@if($newStatus === 'cancelled' && $cancelledReason)
**Cancellation Reason:** {{ $cancelledReason }}
@endif

@if($newStatus === 'completed')
We hope you enjoyed our service! Please leave a review.
@endif

<x-mail::button :url="url('/')">
View Booking Details
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
