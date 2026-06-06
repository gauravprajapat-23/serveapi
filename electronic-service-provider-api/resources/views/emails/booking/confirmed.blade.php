<x-mail::message>
# Booking Confirmed

Dear {{ $customerName }},

Your booking has been confirmed. Here are the details:

**Booking Number:** {{ $bookingNumber }}
**Date:** {{ $bookingDate }}
**Time Slot:** {{ $timeSlot }}
**Address:** {{ $address }}

---

**Services Booked:**

| Service | Qty | Price |
|---------|-----|-------|
@foreach($items as $item)
| {{ $item['name'] }} | {{ $item['quantity'] }} | ₹{{ $item['price'] }} |
@endforeach

---

**Subtotal:** ₹{{ $subtotal }}
**Tax (18%):** ₹{{ $tax }}
**Total:** ₹{{ $total }}

@if($specialInstructions)
**Special Instructions:** {{ $specialInstructions }}
@endif

Thank you for choosing our service!

<x-mail::button :url="url('/')">
View Booking
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
